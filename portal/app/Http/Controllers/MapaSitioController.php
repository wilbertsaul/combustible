<?php

namespace App\Http\Controllers;

use App\Sitio\Consulta;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class MapaSitioController extends Controller
{
    private const POR_ARCHIVO = 5000;

    public function robots()
    {
        $t = app()->isProduction()
            ? "User-agent: *\nDisallow: /buscar\nDisallow: /estado\n\nSitemap: ".url('sitemap.xml')."\n"
            : "User-agent: *\nDisallow: /\n";

        return response($t)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function indice()
    {
        $partes = ['paginas', 'zonas'];
        for ($i = 1, $n = max(1, ceil($this->grifos()->count() / self::POR_ARCHIVO)); $i <= $n; $i++) {
            $partes[] = 'grifos-'.$i;
        }

        return $this->xml('mapa-indice', ['partes' => $partes]);
    }

    public function parte(string $parte)
    {
        $urls = [];
        if ($parte === 'paginas') {
            foreach (array_keys(InformacionController::PAGINAS) as $p) {
                $urls[] = [url($p), null];
            }
        } elseif ($parte === 'zonas') {
            $zonas = DB::table('resumen_diario as r')->leftJoin('zonas as z', 'z.id', '=', 'r.zona_id')->where('r.fecha', $this->consulta->fechaResumen())
                ->where(fn ($q) => $q->where('r.zona_id', 0)->orWhere('r.grifos', '>=', config('combustible.minimo_indexar')))
                ->orderBy('z.ruta')->orderBy('r.combustible')->get(['z.ruta', 'r.zona_id', 'r.combustible', 'r.cambio_en']);
            $inicio = $this->consulta->inicioHistorial();
            $conHistorial = $inicio && CarbonImmutable::parse($inicio)->diffInDays(now()) >= config('combustible.dias_historial_indexar');
            foreach ($zonas as $z) {
                if ($this->permitido((string) $z->ruta)) {
                    $urls[] = [url(Consulta::url((string) $z->ruta, $z->combustible)), $z->cambio_en];
                    if ($conHistorial) {
                        $urls[] = [url(Consulta::url((string) $z->ruta, $z->combustible, 'historial')), $z->cambio_en];
                    }
                }
            }
        } elseif (preg_match('/^grifos-(\d+)$/', $parte, $m) && $m[1] >= 1) {
            foreach ($this->grifos()->orderBy('g.id')->offset(($m[1] - 1) * self::POR_ARCHIVO)->limit(self::POR_ARCHIVO)->get() as $g) {
                $urls[] = [url(Consulta::urlGrifo($g)), $g->cambio];
            }
        }
        abort_if($urls === [], 404);

        return $this->xml('mapa-urls', ['urls' => $urls]);
    }

    private function grifos()
    {
        $solo = config('combustible.sitemap_departamentos');

        return DB::table('grifos as g')
            ->joinSub(DB::table('precios')->where('vigente', true)->where('atipico', false)->where('publicado_en', '>=', $this->consulta->limiteViejo())
                ->groupBy('grifo_id')->selectRaw('grifo_id, max(publicado_en) as cambio'), 'p', 'p.grifo_id', '=', 'g.id')
            ->when($solo, fn ($q) => $q->whereIn('g.departamento_id', DB::table('zonas')->where('nivel', 1)->whereIn('ruta', $solo)->pluck('id')))
            ->select('g.id', 'g.codigo_osinerg', 'g.slug', 'p.cambio');
    }

    private function permitido(string $ruta): bool
    {
        $solo = config('combustible.sitemap_departamentos');

        return ! $solo || $ruta === '' || in_array(explode('/', $ruta)[0], $solo, true);
    }

    private function xml(string $vista, array $datos)
    {
        return response()->view($vista, $datos)->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
