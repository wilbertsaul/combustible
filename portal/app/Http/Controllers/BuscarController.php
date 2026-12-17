<?php

namespace App\Http\Controllers;

use App\Importador\Texto;
use App\Sitio\Consulta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Busca zonas y grifos. Responde JSON al escribir y una página si no hay JavaScript. */
class BuscarController
{
    private const GRIFOS = 25;

    public function __invoke(Request $request)
    {
        $texto = mb_substr(trim(is_string($request->query('q')) ? $request->query('q') : ''), 0, 60);
        $vista = $request->query('vista') === 'historial' ? 'historial' : 'precios';
        $q = Texto::busqueda($texto);
        $resultados = $q === '' ? [] : $this->buscar($q, $vista);

        if ($request->expectsJson()) {
            return response()->json($resultados)->header('Cache-Control', 'public, max-age=300')->header('Vary', 'Accept');
        }

        return response()->view('buscar', compact('texto', 'resultados'))->header('X-Robots-Tag', 'noindex');
    }

    private function buscar(string $q, string $vista): array
    {
        $salida = [];
        $zonas = DB::table('zonas as z')->leftJoin('zonas as p', 'p.id', '=', 'z.padre_id')->leftJoin('zonas as d', 'd.id', '=', 'p.padre_id')
            ->where('z.busqueda', 'like', '%'.$q.'%')
            ->orderByRaw('z.busqueda like ? desc', [$q.'%'])->orderByDesc('z.nivel')->orderBy('z.nombre')->limit(5)
            ->get(['z.nombre', 'z.ruta', 'z.nivel', 'p.nombre as padre', 'd.nombre as abuelo']);
        foreach ($zonas as $z) {
            $tipo = ['', 'Departamento', 'Provincia', 'Distrito'][$z->nivel];
            $salida[] = ['nombre' => $z->nombre, 'detalle' => implode(', ', array_unique(array_filter([$tipo, $z->padre, $z->abuelo]))), 'url' => Consulta::url($z->ruta, 1, $vista)];
        }
        if (mb_strlen($q) > 1) {
            $grifos = DB::table('grifos as g')->join('zonas as t', 't.id', '=', 'g.distrito_id')->join('zonas as p', 'p.id', '=', 'g.provincia_id')->join('zonas as d', 'd.id', '=', 'g.departamento_id')
                ->whereExists(fn ($x) => $x->from('precios as pr')->whereColumn('pr.grifo_id', 'g.id')->where('pr.vigente', true));
            foreach (explode(' ', $q) as $palabra) {
                $grifos->where('g.busqueda', 'like', '%'.$palabra.'%');
            }
            $grifos->orderByRaw('g.busqueda like ? desc', [$q.'%'])->orderBy('g.nombre')->orderBy('g.direccion')->limit(self::GRIFOS);
            foreach ($grifos->get(['g.codigo_osinerg', 'g.slug', 'g.nombre', 'g.direccion', 't.nombre as distrito', 'p.nombre as provincia', 'd.nombre as departamento']) as $g) {
                $salida[] = [
                    'nombre' => Consulta::nombreGrifo($g),
                    'detalle' => 'Grifo, '.implode(', ', array_unique(array_filter([$g->nombre ? $g->direccion : null, $g->distrito, $g->provincia, $g->departamento]))),
                    'url' => Consulta::urlGrifo($g),
                ];
            }
        }

        return $salida;
    }
}
