<?php

namespace App\Http\Controllers;

use App\Sitio\Consulta;
use App\Sitio\Zona;

abstract class Controller
{
    public function __construct(protected Consulta $consulta) {}

    /** Separa la zona y el combustible de una dirección como "cusco/cusco/gasolina-premium". */
    protected function leerRuta(string $ruta): array
    {
        $partes = $ruta === '' ? [] : explode('/', $ruta);
        $comb = $partes ? Consulta::porSlug(end($partes)) : null;
        if ($comb) {
            array_pop($partes);
        }
        abort_if(count($partes) > 3, 404);
        $zona = Zona::porRuta(implode('/', $partes));
        abort_if($zona === null, 404);

        return [$zona, $comb];
    }

    /** Datos del banner, iguales en Precios e Historial. */
    protected function banner(Zona $zona, int $comb, string $vista, ?array $panel = null, ?object $grifo = null): array
    {
        $panel ??= $this->consulta->panel($zona);
        $opciones = [$this->consulta->hijas(new Zona)];
        for ($i = 1; $i <= 2; $i++) {
            $opciones[$i] = $zona->nivel() >= $i ? $this->consulta->hijas(new Zona(array_slice($zona->camino, 0, $i))) : collect();
        }

        return [
            'zona' => $zona, 'comb' => Consulta::combustible($comb), 'vista' => $vista, 'panel' => $panel, 'grifo' => $grifo,
            'opciones' => $opciones,
            'grifosDistrito' => $vista === 'historial' && $zona->nivel() === 3 ? $this->consulta->grifosDe($zona) : collect(),
            'ultima' => $this->consulta->ultima(), 'atrasado' => $this->consulta->atrasado(),
        ];
    }
}
