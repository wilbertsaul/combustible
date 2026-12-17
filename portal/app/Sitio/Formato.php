<?php

namespace App\Sitio;

use Carbon\CarbonImmutable;

class Formato
{
    public static function soles(float|string $n): string
    {
        return "S/\u{A0}".number_format((float) $n, 2, '.', '');
    }

    public static function precio(float|string $n): string
    {
        return number_format((float) $n, 2, '.', '');
    }

    /** 5710 => 5 710 */
    public static function num(int $n): string
    {
        return number_format($n, 0, '', "\u{A0}");
    }

    public static function grifos(int $n): string
    {
        return self::num($n).($n === 1 ? ' grifo' : ' grifos');
    }

    public static function fechaHora(string|CarbonImmutable $f): string
    {
        return CarbonImmutable::parse($f)->format('d/m/Y, H:i');
    }

    public static function fecha(string|CarbonImmutable $f): string
    {
        return CarbonImmutable::parse($f)->format('d/m/Y');
    }

    public static function dias(string|CarbonImmutable $f): int
    {
        return max(0, (int) CarbonImmutable::parse($f)->startOfDay()->diffInDays(CarbonImmutable::today()));
    }

    public static function hace(string|CarbonImmutable $f): string
    {
        return match ($d = self::dias($f)) {
            0 => 'hoy', 1 => 'ayer', default => "hace {$d} días",
        };
    }

    public static function cambio(float $n): string
    {
        return abs($n) < .005 ? 'Sin cambio' : ($n > 0 ? '+' : '−')."\u{A0}".self::soles(abs($n));
    }

    public static function porcentaje(float $antes, float $ahora): string
    {
        $v = $antes > 0 ? ($ahora / $antes - 1) * 100 : 0;

        return abs($v) < .05 ? "0.0\u{A0}%" : ($v > 0 ? '+' : '−').number_format(abs($v), 1)."\u{A0}%";
    }
}
