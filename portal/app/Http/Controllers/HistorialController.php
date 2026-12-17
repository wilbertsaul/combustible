<?php

namespace App\Http\Controllers;

use App\Sitio\Consulta;
use App\Sitio\Historial;
use App\Sitio\Zona;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HistorialController extends Controller
{
    public function __construct(Consulta $consulta, private Historial $historial)
    {
        parent::__construct($consulta);
    }

    public function zona(Request $request, string $ruta = '')
    {
        abort_unless($this->consulta->ultima(), 503);
        [$zona, $pedido] = $this->leerRuta($ruta);
        $panel = $this->consulta->panel($zona);
        abort_if($panel === [], 404);
        $ids = array_column($panel, 'id');
        $comb = $pedido ?? (in_array(1, $ids) ? 1 : $ids[0]);
        if ($pedido === 1 || ($pedido && ! in_array($pedido, $ids))) {
            return redirect(Consulta::url($zona, 1, 'historial'), $pedido === 1 ? 301 : 302);
        }
        $dias = $this->periodo($request);
        $serie = $this->historial->zona($zona->id(), $comb, $dias);
        $inicio = $this->consulta->inicioHistorial();
        $hoy = $this->consulta->fechaResumen();
        $desde = $serie[0]['fecha'] ?? $hoy;

        // Cambio por zona contenida o, en un distrito, por grifo.
        $filas = collect();
        if ($zona->nivel() < 3) {
            $hijas = $this->consulta->hijas($zona);
            $antes = $this->consulta->resumenes($hijas->pluck('id')->all(), $comb, $desde);
            $ahora = $this->consulta->resumenes($hijas->pluck('id')->all(), $comb);
            foreach ($hijas as $h) {
                if ($b = $ahora[$h->id][$comb] ?? null) {
                    $a = $antes[$h->id][$comb] ?? null;
                    $filas->push((object) ['nombre' => $h->nombre, 'url' => Consulta::url($h->ruta, $comb, 'historial'), 'antes' => $a ? (float) $a->mediana : null, 'hoy' => (float) $b->mediana]);
                }
            }
        } else {
            $fin = CarbonImmutable::parse($desde)->endOfDay()->format('Y-m-d H:i:s');
            $precios = $this->consulta->precios($zona, $comb)->where('fuera', false);
            $tramos = DB::table('historial_precios')->whereIn('grifo_id', $precios->pluck('grifo_id'))->where('combustible', $comb)
                ->where('desde', '<=', $fin)->where(fn ($q) => $q->whereNull('hasta')->orWhere('hasta', '>', $fin))->get()
                ->keyBy(fn ($t) => $t->grifo_id.'|'.$t->producto);
            foreach ($precios as $p) {
                $a = $tramos[$p->grifo_id.'|'.$p->producto] ?? null;
                $filas->push((object) ['nombre' => Consulta::nombreGrifo($p), 'detalle' => trim(($p->nombre ? $p->direccion : '').($p->etiqueta ? ($p->nombre ? '. ' : '').$p->etiqueta : '')), 'url' => Consulta::urlGrifo($p, $comb), 'antes' => $a ? (float) $a->precio : null, 'hoy' => $p->precio]);
            }
        }
        $filas = $filas->sort(fn ($a, $b) => [$a->antes === null, -($a->antes ? $a->hoy / $a->antes : 0), $a->hoy] <=> [$b->antes === null, -($b->antes ? $b->hoy / $b->antes : 0), $b->hoy])->values();

        $actual = $this->consulta->resumenes([$zona->id()], $comb)[$zona->id()][$comb] ?? null;
        $completo = $inicio && CarbonImmutable::parse($inicio)->diffInDays(now()) >= config('combustible.dias_historial_indexar');

        return response()->view('historial', $this->banner($zona, $comb, 'historial', $panel) + [
            'serie' => $serie, 'cifras' => $this->historial->cifras($serie), 'dias' => $dias, 'inicio' => $inicio, 'desde' => $desde, 'filas' => $filas,
            'tramos' => collect(), 'actual' => $actual, 'publicacion' => null, 'mediana' => null, 'otros' => collect(),
            'base' => Consulta::url($zona, $comb, 'historial'),
            'indexar' => $completo && $request->getQueryString() === null && ($zona->nivel() === 0 || ($actual->grifos ?? 0) >= config('combustible.minimo_indexar')),
            'canonica' => url(Consulta::url($zona, $comb, 'historial')),
        ]);
    }

    public function grifo(Request $request, string $codigo, string $slug = '', ?string $combustible = null)
    {
        abort_unless($this->consulta->ultima(), 503);
        $g = DB::table('grifos')->where('codigo_osinerg', $codigo)->first();
        abort_if($g === null, 404);
        $zona = Zona::deGrifo($g);
        $precios = DB::table('precios')->where('grifo_id', $g->id)->where('vigente', true)->orderBy('combustible')->orderByDesc('publicado_en')->get();
        abort_if($precios->isEmpty(), 410);

        $ids = $precios->pluck('combustible')->unique()->values()->all();
        $pedido = $combustible === null ? null : Consulta::porSlug($combustible);
        abort_if($combustible !== null && $pedido === null, 404);
        $comb = $pedido ?? $ids[0];
        if (! in_array($comb, $ids)) {
            return redirect(Consulta::urlGrifo($g));
        }
        $correcta = Consulta::urlGrifo($g, $pedido && $pedido !== $ids[0] ? $pedido : 1);
        if ('/'.$request->path() !== $correcta) {
            return redirect($correcta.($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
        }

        $viejo = $this->consulta->limiteViejo();
        $panel = [];
        foreach ($precios->groupBy('combustible') as $c => $lista) {
            $panel[] = Consulta::combustible($c) + ['grifos' => 1, 'precio' => (float) $lista->min('precio')];
        }
        // Si vende gasohol y gasolina, el historial principal es el del precio más bajo.
        $actuales = $precios->where('combustible', $comb)->sortBy(fn ($p) => (float) $p->precio)->values();
        $p = $actuales[0];
        $dias = $this->periodo($request);
        $medianas = $this->historial->zona($zona->id(), $comb, $dias);
        $tramos = $this->historial->tramos($g->id, $p->producto);
        $serie = $this->historial->grifo($tramos, $medianas, $dias);
        $actual = $this->consulta->resumenes([$zona->id()], $comb)[$zona->id()][$comb] ?? null;

        return response()->view('historial', $this->banner($zona, $comb, 'historial', $panel, $g) + [
            'serie' => $serie, 'cifras' => $this->historial->cifras($serie), 'dias' => $dias, 'inicio' => $this->consulta->inicioHistorial(),
            'desde' => $serie[0]['fecha'] ?? null, 'filas' => collect(),
            'tramos' => $tramos->reverse()->values(), 'actual' => $actual,
            'publicacion' => (object) ['en' => $p->publicado_en, 'viejo' => $p->publicado_en < $viejo, 'atipico' => (bool) $p->atipico, 'etiqueta' => config("combustible.productos.{$p->producto}.etiqueta")],
            'mediana' => $actual && $actual->grifos > 1 ? (float) $actual->mediana : null,
            'otros' => $actuales->slice(1)->values(),
            'base' => $correcta,
            'indexar' => $pedido === null && $request->getQueryString() === null && $precios->contains(fn ($x) => $x->publicado_en >= $viejo && ! $x->atipico),
            'canonica' => url(Consulta::urlGrifo($g)),
        ]);
    }

    private function periodo(Request $request): int
    {
        $d = $request->query('periodo');

        return is_string($d) && isset(Historial::PERIODOS[(int) $d]) ? (int) $d : 30;
    }
}
