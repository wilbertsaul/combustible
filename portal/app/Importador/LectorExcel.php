<?php

namespace App\Importador;

use DateTimeImmutable;
use DateTimeInterface;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;
use ZipArchive;

/** Lee el Excel EVPC en flujo y entrega filas limpias. Es una entrada externa: no se confía en ella. */
class LectorExcel
{
    private const MAX_BYTES = 30 * 1024 * 1024;

    private const MAX_DESCOMPRIMIDO = 400 * 1024 * 1024;

    private const COLUMNAS = [
        'registro' => 'NRO REGISTRO', 'ruc' => 'RUC', 'razon' => 'RAZON', 'departamento' => 'DEPARTAMENTO',
        'provincia' => 'PROVINCIA', 'distrito' => 'DISTRITO', 'direccion' => 'DIRECCION', 'fecha' => 'FCHA REGISTRO',
        'producto' => 'COD PRODUCTO', 'precio' => 'PRECIO VENTA', 'unidad' => 'UNIDAD', 'codigo' => 'CODIGO OSINERG',
        'ultimo' => 'ULT PRECIO DIF CERO', 'activo' => 'PRODUCTO ACTIVO',
    ];

    public int $leidas = 0;

    public int $invalidas = 0;

    /**
     * @return list<array{registro:string,ruc:string,razon:string,departamento:string,provincia:string,distrito:string,direccion:string,fecha:string,producto:string,precio:float,codigo:string,publicable:bool}>
     */
    public function leer(string $ruta, DateTimeInterface $archivoEn): array
    {
        $this->leidas = $this->invalidas = 0;
        $this->validarArchivo($ruta);
        $limite = DateTimeImmutable::createFromInterface($archivoEn)->modify('+1 day');
        $productos = config('combustible.productos');
        $filas = [];
        $mapa = null;
        $vistas = 0;

        $lector = new Reader(cachingStrategyFactory: new TextosEnMemoria);
        try {
            $lector->open($ruta);
            foreach ($lector->getSheetIterator() as $hoja) {
                foreach ($hoja->getRowIterator() as $fila) {
                    $c = $fila->toArray();
                    if ($mapa === null) {
                        $mapa = $this->encabezado($c);
                        if ($mapa === null && ++$vistas > 20) {
                            break;
                        }

                        continue;
                    }
                    $d = [];
                    foreach ($mapa as $campo => $i) {
                        $d[$campo] = $c[$i] ?? null;
                    }
                    if (trim((string) ($d['codigo'] ?? '')) === '' && trim((string) ($d['precio'] ?? '')) === '') {
                        continue;
                    }
                    $this->leidas++;
                    $limpia = $this->limpiar($d, $productos, $limite);
                    if ($limpia === null) {
                        $this->invalidas++;
                    } elseif ($limpia !== []) {
                        $filas[] = $limpia;
                    }
                }
                break; // solo la primera hoja
            }
        } catch (ImportacionInvalida $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new ImportacionInvalida('No se pudo leer el Excel: '.$e->getMessage(), previous: $e);
        } finally {
            $lector->close();
        }

        if ($mapa === null) {
            throw new ImportacionInvalida('No se encontró el encabezado: cambió el formato del archivo.');
        }

        return $filas;
    }

    private function validarArchivo(string $ruta): void
    {
        $bytes = is_file($ruta) ? filesize($ruta) : 0;
        if (! $bytes || $bytes > self::MAX_BYTES) {
            throw new ImportacionInvalida('El archivo está vacío o supera el tamaño permitido.');
        }
        $zip = new ZipArchive;
        if ($zip->open($ruta, ZipArchive::RDONLY) !== true || $zip->locateName('xl/workbook.xml') === false) {
            throw new ImportacionInvalida('El archivo no es un Excel completo: puede estar truncado o ser una página de error.');
        }
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $total += $zip->statIndex($i)['size'] ?? 0;
        }
        $zip->close();
        if ($total > self::MAX_DESCOMPRIMIDO) {
            throw new ImportacionInvalida('El archivo descomprimido es demasiado grande.');
        }
    }

    /** @return array<string,int>|null */
    private function encabezado(array $celdas): ?array
    {
        $n = array_map(Texto::norma(...), $celdas);
        if (! in_array('PRODUCTO', $n, true) && ! in_array('COD PRODUCTO', $n, true)) {
            return null;
        }
        $mapa = [];
        $faltan = [];
        foreach (self::COLUMNAS as $campo => $nombre) {
            $i = array_search($nombre, $n, true);
            $i === false ? $faltan[] = $nombre : $mapa[$campo] = $i;
        }
        if ($faltan) {
            throw new ImportacionInvalida('Faltan columnas en el Excel: '.implode(', ', $faltan).'.');
        }

        return $mapa;
    }

    /** null: fila con datos inválidos. []: producto que el sitio no publica. */
    private function limpiar(array $d, array $productos, DateTimeImmutable $limite): ?array
    {
        $producto = trim((string) $d['producto']);
        if (ctype_digit($producto)) {
            $producto = str_pad($producto, 2, '0', STR_PAD_LEFT);
        }
        if (! isset($productos[$producto])) {
            return [];
        }
        $precio = $this->precio($d['precio']);
        $fecha = $this->fecha($d['fecha']);
        $codigo = trim((string) $d['codigo']);
        $zona = [Texto::norma($d['departamento']), Texto::norma($d['provincia']), Texto::norma($d['distrito'])];
        if ($precio === null || $precio < 0 || $precio > 9999 || $fecha === null || $fecha > $limite
            || $codigo === '' || strlen($codigo) > 20 || in_array('', $zona, true)
            || Texto::norma($d['unidad']) !== $productos[$producto]['unidad']) {
            return null;
        }

        return [
            'registro' => mb_substr(trim((string) $d['registro']), 0, 40),
            'ruc' => trim((string) $d['ruc']),
            'razon' => (string) $d['razon'],
            'departamento' => $zona[0], 'provincia' => $zona[1], 'distrito' => $zona[2],
            'direccion' => (string) $d['direccion'],
            'fecha' => $fecha->format('Y-m-d H:i:s'),
            'producto' => $producto,
            'precio' => $precio,
            'codigo' => $codigo,
            'publicable' => $precio > 0 && Texto::norma($d['ultimo']) === 'SI' && Texto::norma($d['activo']) === 'SI',
        ];
    }

    private function precio(mixed $v): ?float
    {
        if (is_string($v)) {
            $v = str_replace(',', '.', trim($v));
        }

        return is_numeric($v) ? round((float) $v, 2) : null;
    }

    private function fecha(mixed $v): ?DateTimeImmutable
    {
        if ($v instanceof DateTimeInterface) {
            return new DateTimeImmutable($v->format('Y-m-d H:i:s'));
        }
        foreach (['d/m/Y H:i:s', 'd/m/Y h:i:s A', 'd/m/Y H:i', '!d/m/Y', 'Y-m-d H:i:s', '!Y-m-d'] as $f) {
            $x = DateTimeImmutable::createFromFormat($f, trim((string) $v));
            $e = DateTimeImmutable::getLastErrors();
            if ($x && (! $e || ! $e['warning_count'])) {
                return $x;
            }
        }

        return null;
    }
}
