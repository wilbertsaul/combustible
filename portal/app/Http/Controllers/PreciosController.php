<?php

namespace App\Http\Controllers;

use App\Importador\Texto;
use App\Sitio\Consulta;
use App\Sitio\Formato;
use Illuminate\Http\Request;

class PreciosController extends Controller
{
    private const POR_PAGINA = 20;

    public function __invoke(Request $request, string $ruta = '')
    {
        if (! $this->consulta->ultima()) {
            return response()->view('sin-datos', status: 503)->header('Retry-After', '600');
        }
        [$zona, $pedido] = $this->leerRuta($ruta);
        $panel = $this->consulta->panel($zona);
        abort_if($panel === [], 404);
        $ids = array_column($panel, 'id');
        $comb = $pedido ?? (in_array(1, $ids) ? 1 : $ids[0]);
        // Regular es el valor por defecto: una sola dirección por contenido.
        if ($pedido === 1 || ($pedido && ! in_array($pedido, $ids))) {
            return redirect(Consulta::url($zona), $pedido === 1 ? 301 : 302);
        }

        $precios = $this->consulta->precios($zona, $comb);
        $resumen = Consulta::resumen($precios);
        $nGrifos = $precios->pluck('grifo_id')->unique()->count();
        $barato = $resumen ? $precios->where('fuera', false)->where('precio', $resumen['minimo'])->sortByDesc('publicado_en')->first() : null;

        // Filtros de la lista: no crean páginas para buscadores.
        $orden = $request->query('orden') === 'precio' ? 'precio' : 'fecha';
        $dias = in_array($request->query('dias'), ['7', '30'], true) ? (int) $request->query('dias') : 0;
        $texto = mb_substr(trim(is_string($request->query('q')) ? $request->query('q') : ''), 0, 60);
        $ver = max(self::POR_PAGINA, min(2000, (int) (is_string($request->query('ver')) ? $request->query('ver') : 0)));

        $lista = collect();
        if ($zona->nivel()) {
            $palabras = array_filter(explode(' ', Texto::busqueda($texto)));
            $lista = $precios
                ->when($dias, fn ($l) => $l->filter(fn ($p) => Formato::dias($p->publicado_en) <= $dias))
                ->when($palabras, fn ($l) => $l->filter(fn ($p) => ! array_filter($palabras, fn ($w) => ! str_contains($p->busqueda, $w))));
            $lista = $orden === 'precio'
                ? $lista->sort(fn ($a, $b) => [$a->fuera, $a->precio, $b->publicado_en] <=> [$b->fuera, $b->precio, $a->publicado_en])->values()
                : $lista->sort(fn ($a, $b) => [$b->publicado_en, $a->precio] <=> [$a->publicado_en, $b->precio])->values();
        }

        // Comparación con las zonas que contiene o, en un distrito, con sus vecinos.
        $base = $zona->nivel() === 3 ? $zona->padre() : $zona;
        $hijas = $this->consulta->hijas($base);
        $r = $this->consulta->resumenes($hijas->pluck('id')->all(), $comb);
        $comparacion = $hijas->filter(fn ($h) => isset($r[$h->id][$comb]))
            ->map(fn ($h) => (object) ['zona' => $h, 'r' => $r[$h->id][$comb]])
            ->sortBy(fn ($f) => (float) $f->r->mediana)->values();

        // Posición frente a la zona mayor: un dato propio de cada página.
        $mayor = null;
        if ($zona->nivel() && $resumen) {
            $p = $zona->padre();
            $m = $this->consulta->resumenes([$p->id()], $comb)[$p->id()][$comb] ?? null;
            $mayor = $m ? ['zona' => $p, 'diferencia' => round($resumen['mediana'] - (float) $m->mediana, 2)] : null;
        }

        $filtrada = $request->getQueryString() !== null;

        return response()->view('precios', $this->banner($zona, $comb, 'precios', $panel) + [
            'resumen' => $resumen, 'nGrifos' => $nGrifos, 'barato' => $barato, 'lista' => $lista, 'ver' => $ver, 'orden' => $orden,
            'dias' => $dias, 'texto' => $texto, 'base' => $base, 'comparacion' => $comparacion, 'mayor' => $mayor,
            'nacional' => $zona->nivel() ? null : ['grifos' => \DB::table('precios')->where('vigente', true)->distinct()->count('grifo_id'), 'distritos' => \DB::table('zonas')->where('nivel', 3)->count()],
            'indexar' => ! $filtrada && ($zona->nivel() === 0 || $nGrifos >= config('combustible.minimo_indexar')),
            'canonica' => url(Consulta::url($zona, $comb)),
        ]);
    }
}
