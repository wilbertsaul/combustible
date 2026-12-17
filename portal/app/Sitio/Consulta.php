<?php

namespace App\Sitio;

use App\Importador\Estadistica;
use App\Importador\Importador;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Lecturas que comparten las páginas de precios e historial. */
class Consulta
{
    private ?object $ultima = null;

    private bool $leida = false;

    public function ultima(): ?object
    {
        if (! $this->leida) {
            $this->ultima = Importador::ultima();
            $this->leida = true;
        }

        return $this->ultima;
    }

    /** Verdadero si pasaron demasiadas horas sin una revisión correcta de la fuente. */
    public function atrasado(): bool
    {
        $ok = DB::table('importaciones')->whereIn('resultado', ['importada', 'sin_cambios'])->max('iniciada_en');

        return ! $ok || CarbonImmutable::parse($ok)->lt(now()->subHours(config('combustible.horas_aviso')));
    }

    public static function combustible(int $id): array
    {
        return config("combustible.combustibles.{$id}") + ['id' => $id];
    }

    public static function porSlug(string $slug): ?int
    {
        foreach (config('combustible.combustibles') as $id => $c) {
            if ($c['slug'] === $slug) {
                return $id;
            }
        }

        return null;
    }

    /** Ruta del sitio. Regular es el combustible por defecto y no aparece en la dirección. */
    public static function url(Zona|string $zona, int $comb = 1, string $vista = 'precios'): string
    {
        $partes = [$vista === 'historial' ? 'historial' : null, $zona instanceof Zona ? $zona->ruta() : $zona, $comb === 1 ? null : self::combustible($comb)['slug']];

        return '/'.implode('/', array_filter($partes));
    }

    public static function urlGrifo(object $g, int $comb = 1): string
    {
        return "/grifo/{$g->codigo_osinerg}/{$g->slug}".($comb === 1 ? '' : '/'.self::combustible($comb)['slug']);
    }

    public static function nombreGrifo(object $g): string
    {
        return $g->nombre ?? 'Grifo en '.$g->direccion;
    }

    /**
     * Precios vigentes de un combustible en una zona. Si un grifo declara gasohol y gasolina
     * al mismo precio, es una sola fila.
     *
     * @return Collection<int,object>
     */
    public function precios(Zona $zona, int $comb): Collection
    {
        $q = DB::table('precios as p')->join('grifos as g', 'g.id', '=', 'p.grifo_id')
            ->join('zonas as d', 'd.id', '=', 'g.distrito_id')
            ->where('p.combustible', $comb)->where('p.vigente', true)
            ->select('p.grifo_id', 'p.producto', 'p.precio', 'p.publicado_en', 'p.atipico', 'g.codigo_osinerg', 'g.nombre', 'g.direccion', 'g.slug', 'g.busqueda', 'd.nombre as distrito');
        if ($c = $zona->columna()) {
            $q->where("g.{$c}", $zona->id());
        }
        $viejo = $this->limiteViejo();

        return $q->get()->groupBy(fn ($p) => $p->grifo_id.'|'.$p->precio)->map(function ($grupo) use ($viejo) {
            $p = $grupo->sortByDesc('publicado_en')->first();
            $etiquetas = $grupo->map(fn ($x) => config("combustible.productos.{$x->producto}.etiqueta"))->filter()->unique()->sort()->values();
            $p->etiqueta = $etiquetas->count() > 1 ? 'Gasohol y gasolina' : ($etiquetas[0] ?? '');
            $p->precio = (float) $p->precio;
            $p->atipico = (bool) $p->atipico;
            $p->viejo = $p->publicado_en < $viejo;
            $p->fuera = $p->atipico || $p->viejo;

            return $p;
        })->values();
    }

    public function limiteViejo(): string
    {
        return CarbonImmutable::now()->subDays(config('combustible.dias_vigencia'))->format('Y-m-d H:i:s');
    }

    /** @return array{mediana:float,bajo:float,alto:float,minimo:float,maximo:float}|null */
    public static function resumen(Collection $precios): ?array
    {
        $v = $precios->where('fuera', false)->pluck('precio')->all();

        return $v ? Estadistica::resumen($v) : null;
    }

    /** Combustibles con su mediana para el panel. @return list<array> */
    public function panel(Zona $zona): array
    {
        $medianas = $this->resumenes([$zona->id()]);
        $q = DB::table('precios as p')->where('p.vigente', true)->groupBy('p.combustible')
            ->selectRaw('p.combustible, count(distinct p.grifo_id) as n');
        if ($c = $zona->columna()) {
            $q->join('grifos as g', 'g.id', '=', 'p.grifo_id')->where("g.{$c}", $zona->id());
        }
        $salida = [];
        foreach ($q->pluck('n', 'combustible')->sortKeys() as $comb => $n) {
            $salida[] = self::combustible($comb) + ['grifos' => (int) $n, 'precio' => $medianas[$zona->id()][$comb]->mediana ?? null];
        }

        return $salida;
    }

    /** Resumen del último día por zona y combustible. */
    public function resumenes(array $zonas, ?int $comb = null, ?string $fecha = null): array
    {
        $fecha ??= $this->fechaResumen();
        $salida = [];
        if ($fecha) {
            $q = DB::table('resumen_diario')->where('fecha', $fecha)->whereIn('zona_id', $zonas);
            foreach ($comb ? $q->where('combustible', $comb)->get() : $q->get() as $r) {
                $salida[$r->zona_id][$r->combustible] = $r;
            }
        }

        return $salida;
    }

    public function fechaResumen(): ?string
    {
        return $this->ultima() ? CarbonImmutable::parse($this->ultima()->archivo_en)->toDateString() : null;
    }

    public function inicioHistorial(): ?string
    {
        return DB::table('resumen_diario')->min('fecha');
    }

    /** @return Collection<int,object> */
    public function hijas(Zona $zona): Collection
    {
        return DB::table('zonas')->where('nivel', $zona->nivel() + 1)
            ->when($zona->nivel(), fn ($q) => $q->where('padre_id', $zona->id()))
            ->orderBy('nombre')->get();
    }

    /** Grifos de un distrito para el selector. */
    public function grifosDe(Zona $zona): Collection
    {
        return DB::table('grifos as g')->where('g.distrito_id', $zona->id())
            ->whereExists(fn ($q) => $q->from('precios as p')->whereColumn('p.grifo_id', 'g.id')->where('p.vigente', true))
            ->get(['g.id', 'g.codigo_osinerg', 'g.slug', 'g.nombre', 'g.direccion'])
            ->sortBy(fn ($g) => self::nombreGrifo($g))->values();
    }
}
