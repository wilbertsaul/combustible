<?php

namespace App\Importador;

class Estadistica
{
    /** @param list<float> $v */
    public static function mediana(array $v): float
    {
        sort($v);
        $n = count($v);
        $m = intdiv($n, 2);

        return $n % 2 ? $v[$m] : round(($v[$m - 1] + $v[$m]) / 2, 2);
    }

    /** Percentil por posición más cercana, sobre una lista ya ordenada. */
    public static function percentil(array $ordenados, float $q): float
    {
        return $ordenados[(int) floor($q * (count($ordenados) - 1) + 0.5)];
    }

    /** @return array{mediana:float,bajo:float,alto:float,minimo:float,maximo:float} */
    public static function resumen(array $v): array
    {
        sort($v);

        return [
            'mediana' => self::mediana($v),
            'bajo' => self::percentil($v, .25),
            'alto' => self::percentil($v, .75),
            'minimo' => $v[0],
            'maximo' => $v[count($v) - 1],
        ];
    }
}
