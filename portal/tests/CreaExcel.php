<?php

namespace Tests;

use Carbon\CarbonImmutable;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

/** Genera archivos con el formato del Excel EVPC. */
trait CreaExcel
{
    protected array $columnas = ['NRO_REGISTRO', 'RUC', 'RAZON', 'DEPARTAMENTO', 'PROVINCIA', 'DISTRITO', 'DIRECCION', 'FCHA_REGISTRO', 'COD_PRODUCTO', 'PRODUCTO', 'PRECIO_VENTA', 'UNIDAD', 'CODIGO_OSINERG', 'ACTIVIDAD', 'COD_ACTIVIDAD', 'MARCA', 'ULT_PRECIO_DIF_CERO', 'PRODUCTO_ACTIVO'];

    /** Cada elemento reemplaza columnas de la fila base. El orden de columnas es siempre el mismo. */
    protected function excel(array $filas, ?array $columnas = null): string
    {
        $columnas ??= $this->columnas;
        $ruta = tempnam(sys_get_temp_dir(), 'evpc').'.xlsx';
        $w = new Writer;
        $w->openToFile($ruta);
        $w->addRow(Row::fromValues(['REGISTRO DE PRECIOS']));
        $w->addRow(Row::fromValues($columnas));
        foreach ($filas as $f) {
            $base = array_replace($this->base($f), $f);
            $w->addRow(Row::fromValues(array_map(fn ($c) => $base[$c], $columnas)));
        }
        $w->close();

        return $ruta;
    }

    private function base(array $f): array
    {
        return [
            'NRO_REGISTRO' => 'R-'.($f['CODIGO_OSINERG'] ?? '1'), 'RUC' => '20123456789', 'RAZON' => 'GRIFO UNO S.A.C.', 'DEPARTAMENTO' => 'CUSCO', 'PROVINCIA' => 'CUSCO',
            'DISTRITO' => 'WANCHAQ', 'DIRECCION' => 'AV. DE LA CULTURA N° 100', 'FCHA_REGISTRO' => $this->hace(1), 'COD_PRODUCTO' => '126', 'PRODUCTO' => 'GASOHOL REGULAR',
            'PRECIO_VENTA' => 18.00, 'UNIDAD' => 'GALONES', 'CODIGO_OSINERG' => '1', 'ACTIVIDAD' => 'GRIFOS', 'COD_ACTIVIDAD' => '1', 'MARCA' => '', 'ULT_PRECIO_DIF_CERO' => 'SI', 'PRODUCTO_ACTIVO' => 'SI',
        ];
    }

    protected function hace(int $dias, string $hora = '10:30:00'): string
    {
        return CarbonImmutable::now()->subDays($dias)->format('d/m/Y').' '.$hora;
    }

    /** Doce grifos de Wanchaq y San Jerónimo con precios de 17.10 a 18.20. */
    protected function doce(array $cambios = []): array
    {
        $filas = [];
        for ($i = 1; $i <= 12; $i++) {
            $filas[] = ($cambios[$i] ?? []) + [
                'CODIGO_OSINERG' => (string) $i, 'RAZON' => "GRIFO NUMERO {$i} S.A.C.", 'DIRECCION' => "AV. DE LA CULTURA N° {$i}00",
                'DISTRITO' => $i <= 8 ? 'WANCHAQ' : 'SAN JERONIMO', 'PRECIO_VENTA' => round(17 + $i / 10, 2),
            ];
        }

        return $filas;
    }
}
