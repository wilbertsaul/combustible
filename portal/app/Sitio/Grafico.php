<?php

namespace App\Sitio;

use Carbon\CarbonImmutable;

/** Gráfico de líneas en SVG, dibujado en el servidor: se ve sin JavaScript. */
class Grafico
{
    /** @param list<array{fecha:string,m:float,a?:float,b?:float,r?:?float}> $serie */
    public static function svg(array $serie, int $ancho, int $alto, bool $escalones, string $descripcion): string
    {
        $banda = isset($serie[0]['a']) && max(array_column($serie, 'n')) >= 4;
        $izq = 46;
        $der = $ancho < 600 ? 12 : 20;
        $arriba = 14;
        $abajo = 30;

        $v = array_column($serie, 'm');
        if ($banda) {
            array_push($v, ...array_column($serie, 'a'), ...array_column($serie, 'b'));
        }
        array_push($v, ...array_filter(array_column($serie, 'r')));
        $lo = min($v);
        $hi = max($v);
        if ($hi - $lo < .4) {
            $lo -= .2;
            $hi += .2;
        }
        $paso = 10;
        foreach ([.1, .2, .25, .5, 1, 2, 5] as $p) {
            if (($hi - $lo) / $p <= 5) {
                $paso = $p;
                break;
            }
        }
        $lo = floor(round($lo / $paso, 6)) * $paso;
        $hi = ceil(round($hi / $paso, 6)) * $paso;

        $t0 = CarbonImmutable::parse($serie[0]['fecha']);
        $total = max(1, (int) $t0->diffInDays(CarbonImmutable::parse(end($serie)['fecha'])));
        $dia = fn ($p) => (int) $t0->diffInDays(CarbonImmutable::parse($p['fecha']));
        $x = fn ($d) => round($izq + $d / $total * ($ancho - $izq - $der), 1);
        $y = fn ($n) => round($arriba + ($hi - $n) / ($hi - $lo) * ($alto - $arriba - $abajo), 1);

        $linea = function (string $c, bool $esc = false) use ($serie, $dia, $x, $y) {
            $d = '';
            foreach ($serie as $p) {
                if (! isset($p[$c])) {
                    continue;
                }
                $px = $x($dia($p));
                $d .= $d === '' ? "M{$px} {$y($p[$c])}" : ($esc ? "H{$px}V{$y($p[$c])}" : "L{$px} {$y($p[$c])}");
            }

            return $d;
        };

        $g = '';
        for ($n = $lo; $n <= $hi + 1e-9; $n += $paso) {
            $g .= sprintf('<line x1="%d" x2="%d" y1="%s" y2="%s" stroke="var(--line)"/><text x="%d" y="%s" text-anchor="end">%s</text>', $izq, $ancho - $der, $y($n), $y($n), $izq - 8, $y($n) + 4, number_format($n, 2));
        }
        $marcas = min($ancho < 600 ? 3 : 5, $total + 1);
        for ($i = 0; $i < $marcas; $i++) {
            $d = (int) round($total * $i / max(1, $marcas - 1));
            $f = $t0->addDays($d);
            $g .= sprintf('<text x="%s" y="%d" text-anchor="%s">%s</text>', $x($d), $alto - 8, $i === 0 ? 'start' : ($i === $marcas - 1 ? 'end' : 'middle'), $f->format($total > 300 ? 'd/m/Y' : 'd/m'));
        }
        if ($banda) {
            $vuelta = '';
            foreach (array_reverse($serie) as $p) {
                $vuelta .= "L{$x($dia($p))} {$y($p['a'])}";
            }
            $g .= "<path d=\"{$linea('b')}{$vuelta}Z\" fill=\"var(--acc)\" opacity=\".13\"/>";
        }
        if (array_filter(array_column($serie, 'r'))) {
            $g .= "<path d=\"{$linea('r')}\" fill=\"none\" stroke=\"var(--mut)\" stroke-width=\"2\"/>";
        }
        $g .= "<path d=\"{$linea('m', $escalones)}\" fill=\"none\" stroke=\"var(--acc)\" stroke-width=\"2.5\" stroke-linejoin=\"round\"/>";
        $u = end($serie);
        $g .= "<circle cx=\"{$x($dia($u))}\" cy=\"{$y($u['m'])}\" r=\"5\" fill=\"var(--acc)\" stroke=\"var(--bg)\" stroke-width=\"2\"/>";

        // Posiciones para el detalle al pasar el cursor (public/js/sitio.js).
        $puntos = array_map(fn ($p) => array_filter([
            'x' => $x($dia($p)), 'y' => $y($p['m']), 'f' => Formato::fecha($p['fecha']), 'm' => Formato::soles($p['m']),
            'b' => $banda ? Formato::precio($p['a']).' a '.Formato::precio($p['b']) : null,
            'r' => isset($p['r']) ? Formato::soles($p['r']) : null,
        ], fn ($z) => $z !== null), $serie);

        return sprintf('<svg viewBox="0 0 %d %d" role="img" tabindex="0" aria-label="%s" data-puntos="%s" data-pie="%d">%s</svg>',
            $ancho, $alto, e($descripcion), e(json_encode($puntos, JSON_UNESCAPED_UNICODE)), $alto - $abajo, $g);
    }
}
