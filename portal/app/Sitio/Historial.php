<?php

namespace App\Sitio;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Historial
{
    public const PERIODOS = [30 => '30 días', 90 => '90 días', 365 => '1 año'];

    /** Serie diaria de una zona. @return list<array{fecha:string,m:float,a:float,b:float,n:int}> */
    public function zona(int $zona, int $comb, int $dias): array
    {
        return DB::table('resumen_diario')->where('zona_id', $zona)->where('combustible', $comb)
            ->where('fecha', '>=', CarbonImmutable::today()->subDays($dias)->toDateString())->orderBy('fecha')->get()
            ->map(fn ($r) => ['fecha' => $r->fecha, 'm' => (float) $r->mediana, 'a' => (float) $r->bajo, 'b' => (float) $r->alto, 'n' => (int) $r->grifos])
            ->all();
    }

    /** Periodos en que rigió cada precio de un grifo, del más antiguo al más nuevo. */
    public function tramos(int $grifo, string $producto): Collection
    {
        return DB::table('historial_precios')->where('grifo_id', $grifo)->where('producto', $producto)
            ->where(fn ($q) => $q->whereNull('hasta')->orWhereColumn('hasta', '>', 'desde'))
            ->orderBy('desde')->orderBy('id')->get();
    }

    /** Precio de un grifo al final de cada día. Los días sin precio conocido no aparecen. */
    public function grifo(Collection $tramos, array $mediana, int $dias): array
    {
        $ref = array_column($mediana, 'm', 'fecha');
        $hoy = CarbonImmutable::today();
        $serie = [];
        for ($d = $hoy->subDays($dias); $d->lte($hoy); $d = $d->addDay()) {
            $fin = $d->endOfDay()->format('Y-m-d H:i:s');
            $t = $tramos->last(fn ($t) => $t->desde <= $fin && ($t->hasta === null || $t->hasta > $fin));
            if ($t) {
                $f = $d->toDateString();
                $serie[] = ['fecha' => $f, 'm' => (float) $t->precio, 'r' => $ref[$f] ?? null];
            }
        }

        return $serie;
    }

    /** @return array{hoy:array,cambio:float,antes:array,bajo:array,alto:array}|null */
    public function cifras(array $serie): ?array
    {
        if (! $serie) {
            return null;
        }
        $bajo = $alto = $serie[0];
        foreach ($serie as $p) {
            $bajo = $p['m'] <= $bajo['m'] ? $p : $bajo;
            $alto = $p['m'] >= $alto['m'] ? $p : $alto;
        }
        $hoy = end($serie);

        return ['hoy' => $hoy, 'antes' => $serie[0], 'cambio' => round($hoy['m'] - $serie[0]['m'], 2), 'bajo' => $bajo, 'alto' => $alto];
    }
}
