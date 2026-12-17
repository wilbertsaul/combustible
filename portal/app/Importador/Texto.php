<?php

namespace App\Importador;

use Illuminate\Support\Str;

/** Normaliza textos para comparar y ajusta mayúsculas para mostrar. No corrige los nombres. */
class Texto
{
    private const SIGLAS = ['SAC', 'EIRL', 'SRL', 'SA', 'SCRL', 'SAA', 'SACS', 'SCR', 'GLP', 'GNV', 'KM', 'CIA', 'EESS', 'II', 'III', 'IV', 'SCRLTDA', 'AAHH', 'PJ', 'UPIS'];

    private const MENORES = ['de', 'del', 'la', 'las', 'los', 'el', 'y', 'e', 'en', 'con', 'a', 'al'];

    // Comillas y guiones de Windows-1252 que llegan como caracteres de control.
    private const CONTROL = ["\u{91}" => '‘', "\u{92}" => '’', "\u{93}" => '“', "\u{94}" => '”', "\u{96}" => '–', "\u{97}" => '—'];

    // El archivo trae los nombres de zonas sin tildes.
    private const TILDES = [
        'Ancash' => 'Áncash', 'Apurimac' => 'Apurímac', 'Huanuco' => 'Huánuco', 'Junin' => 'Junín', 'Martin' => 'Martín',
        'Jeronimo' => 'Jerónimo', 'Sebastian' => 'Sebastián', 'Jose' => 'José', 'Maria' => 'María', 'Jesus' => 'Jesús',
        'Simon' => 'Simón', 'Bolivar' => 'Bolívar', 'Ramon' => 'Ramón', 'Andres' => 'Andrés', 'Tomas' => 'Tomás',
        'Rimac' => 'Rímac', 'Lurin' => 'Lurín', 'Ancon' => 'Ancón', 'Maranon' => 'Marañón', 'Marañon' => 'Marañón',
        'Concepcion' => 'Concepción', 'Convencion' => 'Convención', 'Asuncion' => 'Asunción', 'Leon' => 'León',
        'Agustin' => 'Agustín', 'Joaquin' => 'Joaquín', 'Ines' => 'Inés', 'Roman' => 'Román',
        'Victor' => 'Víctor', 'Union' => 'Unión', 'Caceres' => 'Cáceres',
        'Jaen' => 'Jaén', 'Chilon' => 'Chilón', 'Celendin' => 'Celendín', 'Chepen' => 'Chepén', 'Viru' => 'Virú',
        'Sanchez' => 'Sánchez', 'Carrion' => 'Carrión', 'Rodriguez' => 'Rodríguez', 'Moron' => 'Morón', 'Guzman' => 'Guzmán',
        'Huaman' => 'Huamán', 'Cordova' => 'Córdova',
        'Garcia' => 'García', 'Nicolas' => 'Nicolás', 'Belen' => 'Belén',
        'Morropon' => 'Morropón', 'Peru' => 'Perú', 'Corazon' => 'Corazón',
       
        'Tupac' => 'Túpac', 'Alvarez' => 'Álvarez', 'Galvez' => 'Gálvez',
    ];

    /** MAYÚSCULAS, sin tildes, sin guiones bajos y con espacios simples. La ñ se conserva. */
    public static function norma(mixed $v): string
    {
        $t = str_replace(['Ñ', 'ñ'], "\u{1}", (string) $v);
        $t = preg_replace('/\p{Mn}/u', '', normalizer_normalize($t, \Normalizer::FORM_D) ?: '') ?? '';
        $t = str_replace(["\u{1}", '_'], ['Ñ', ' '], $t);

        return trim(preg_replace('/\s+/u', ' ', mb_strtoupper($t)) ?? '');
    }

    /** Minúsculas, sin tildes ni símbolos: lo que se compara en el buscador. */
    public static function busqueda(string $v): string
    {
        $t = mb_strtolower(preg_replace('/\p{Mn}/u', '', normalizer_normalize($v, \Normalizer::FORM_D) ?: '') ?? '');
        $t = preg_replace("/[’'¿]/u", '', $t) ?? '';

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $t) ?? '');
    }

    public static function titulo(mixed $v): string
    {
        $texto = trim(preg_replace('/\s+/u', ' ', strtr((string) $v, self::CONTROL)) ?? '');
        $salida = [];
        foreach ($texto === '' ? [] : explode(' ', $texto) as $i => $p) {
            $may = mb_strtoupper($p);
            $letras = preg_replace('/[^A-Z]/', '', $may);
            if (in_array($letras, self::SIGLAS, true)
                || preg_match('/&.*;/', $p)
                || preg_match('/^([A-ZÑ]\.){2,}[A-Z]?$/u', $may)
                || preg_match('/\d/', $p)
                || (strlen($letras) === 1 && ! in_array($letras, ['A', 'Y', 'E'], true))) {
                $salida[] = $may;
            } elseif ($i > 0 && in_array(mb_strtolower($p), self::MENORES, true)) {
                $salida[] = mb_strtolower($p);
            } else {
                $salida[] = preg_replace_callback('/\p{L}+/u', fn ($m) => mb_strtoupper(mb_substr($m[0], 0, 1)).mb_strtolower(mb_substr($m[0], 1)), $p);
            }
        }

        return implode(' ', $salida);
    }

    public static function direccion(mixed $v): string
    {
        return preg_replace_callback('/(\b(?:Mz|Manzana|Lote|Lt|Sector|Zona|Bloque)(?:\. ?| ))([aey])\b/u', fn ($m) => $m[1].mb_strtoupper($m[2]), self::titulo($v)) ?? '';
    }

    public static function zona(string $norma): string
    {
        if (str_contains($norma, 'CALLAO')) {
            return 'Callao';
        }

        return implode(' ', array_map(fn ($p) => self::TILDES[$p] ?? $p, explode(' ', self::titulo($norma))));
    }

    public static function slug(string $v): string
    {
        return Str::slug(str_replace(['°', 'º'], ' ', $v)) ?: 'zona';
    }
}
