<?php

namespace App\Importador;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Carga un Excel en la base. Entra completo o no entra. */
class Importador
{
    public function __construct(private LectorExcel $lector) {}

    /**
     * @param  array{etag?:?string,modificado?:?string}  $origen
     * @return object fila de "importaciones"
     */
    public function importar(string $ruta, CarbonImmutable $archivoEn, array $origen = []): object
    {
        if (! DB::scalar("select get_lock('combustible_importar', 5)")) {
            throw new ImportacionInvalida('Ya hay otra importación en curso.');
        }
        $hash = is_file($ruta) ? hash_file('sha256', $ruta) : null;
        $id = DB::table('importaciones')->insertGetId([
            'iniciada_en' => now(), 'resultado' => 'error', 'archivo_en' => $archivoEn, 'sha256' => $hash,
            'etag' => $origen['etag'] ?? null, 'modificado' => $origen['modificado'] ?? null,
        ]);

        try {
            $ultima = self::ultima();
            if ($ultima && ($ultima->sha256 === $hash || $archivoEn->lte($ultima->archivo_en))) {
                return $this->cerrar($id, ['resultado' => 'sin_cambios']);
            }
            $filas = $this->lector->leer($ruta, $archivoEn);
            $this->validar($filas, $ultima);
            $r = DB::transaction(function () use ($filas, $archivoEn, $id) {
                $r = $this->guardar($filas, $archivoEn, $id);
                $this->cerrar($id, $r + [
                    'resultado' => 'importada', 'filas' => $this->lector->leidas, 'descartadas' => $this->lector->invalidas,
                ]);

                return $r;
            });
            Cache::store('paginas')->flush();

            return DB::table('importaciones')->find($id);
        } catch (Throwable $e) {
            $this->cerrar($id, ['error' => mb_substr($e->getMessage(), 0, 2000), 'filas' => $this->lector->leidas]);
            throw $e;
        } finally {
            DB::scalar("select release_lock('combustible_importar')");
        }
    }

    public static function ultima(): ?object
    {
        return DB::table('importaciones')->where('resultado', 'importada')->orderByDesc('archivo_en')->first();
    }

    private function cerrar(int $id, array $datos): object
    {
        DB::table('importaciones')->where('id', $id)->update($datos + ['terminada_en' => now()]);

        return DB::table('importaciones')->find($id);
    }

    private function validar(array $filas, ?object $ultima): void
    {
        $leidas = $this->lector->leidas;
        if ($leidas === 0 || $filas === []) {
            throw new ImportacionInvalida('El Excel no tiene filas de datos.');
        }
        if ($this->lector->invalidas > $leidas * .05) {
            throw new ImportacionInvalida("Demasiadas filas con datos inválidos: {$this->lector->invalidas} de {$leidas}.");
        }
        if ($ultima && $leidas < $ultima->filas * .7) {
            throw new ImportacionInvalida("El Excel trae {$leidas} filas y el anterior tenía {$ultima->filas}: puede estar incompleto.");
        }
        $publicables = count(array_filter($filas, fn ($f) => $f['publicable']));
        if ($publicables === 0 || ($ultima && $publicables < $ultima->publicados * .7)) {
            throw new ImportacionInvalida("Solo {$publicables} precios se pueden publicar: el contenido del Excel cambió.");
        }
    }

    private function guardar(array $filas, CarbonImmutable $archivoEn, int $id): array
    {
        $porGrifo = [];
        foreach ($filas as $f) {
            $g = &$porGrifo[$f['codigo']];
            if (! isset($g['datos']) || $f['fecha'] > $g['datos']['fecha']) {
                $g['datos'] = $f;
            }
            $previo = $g['precios'][$f['producto']] ?? null;
            if ($f['publicable'] && (! $previo || $f['fecha'] > $previo['fecha'])) {
                $g['precios'][$f['producto']] = $f;
            }
            unset($g);
        }
        // Un grifo sin ningún precio vigente no se crea.
        $porGrifo = array_filter($porGrifo, fn ($g) => ! empty($g['precios']));

        $zonas = $this->zonas($porGrifo);
        $ids = $this->grifos($porGrifo, $zonas);
        $cambios = $this->precios($porGrifo, $ids, $archivoEn, $id);
        $this->resumir($archivoEn);

        return ['publicados' => array_sum(array_map(fn ($g) => count($g['precios']), $porGrifo)), 'cambios' => $cambios];
    }

    /** @return array<string,array{0:int,1:int,2:int}> ids de departamento, provincia y distrito por clave */
    private function zonas(array $porGrifo): array
    {
        $existentes = DB::table('zonas')->pluck('id', 'ruta')->all();
        $salida = [];
        foreach ($porGrifo as $g) {
            $d = $g['datos'];
            $clave = "{$d['departamento']}|{$d['provincia']}|{$d['distrito']}";
            if (isset($salida[$clave])) {
                continue;
            }
            $ruta = '';
            $padre = null;
            foreach (['departamento', 'provincia', 'distrito'] as $i => $campo) {
                $nombre = Texto::zona($d[$campo]);
                $ruta = ltrim($ruta.'/'.Texto::slug($nombre), '/');
                $existentes[$ruta] ??= DB::table('zonas')->insertGetId([
                    'nivel' => $i + 1, 'padre_id' => $padre, 'nombre' => $nombre, 'ruta' => $ruta, 'busqueda' => Texto::busqueda($nombre),
                ]);
                $salida[$clave][] = $padre = $existentes[$ruta];
            }
        }

        return $salida;
    }

    /** @return array<string,int> id de cada grifo por código */
    private function grifos(array $porGrifo, array $zonas): array
    {
        $nombres = DB::table('zonas')->pluck('nombre', 'id');
        $lote = [];
        foreach ($porGrifo as $codigo => $g) {
            $d = $g['datos'];
            $z = $zonas["{$d['departamento']}|{$d['provincia']}|{$d['distrito']}"];
            // RUC 10, 15 y 17: persona natural. No se guarda su nombre, y el RUC no se guarda nunca.
            $natural = in_array(substr($d['ruc'], 0, 2), ['10', '15', '17'], true);
            $nombre = $natural ? null : (mb_substr(Texto::titulo($d['razon']), 0, 200) ?: null);
            $direccion = mb_substr(Texto::direccion($d['direccion']), 0, 300);
            $lote[] = [
                'codigo_osinerg' => (string) $codigo, 'nro_registro' => $d['registro'], 'nombre' => $nombre, 'direccion' => $direccion,
                'departamento_id' => $z[0], 'provincia_id' => $z[1], 'distrito_id' => $z[2],
                'slug' => rtrim(mb_substr(Texto::slug($nombre ?? 'grifo-en-'.$direccion), 0, 80), '-'),
                'busqueda' => mb_substr(Texto::busqueda(($nombre ?? 'Grifo en').' '.$direccion.' '.$nombres[$z[2]].' '.$nombres[$z[1]].' '.$nombres[$z[0]]), 0, 600),
            ];
        }
        foreach (array_chunk($lote, 1000) as $parte) {
            DB::table('grifos')->upsert($parte, ['codigo_osinerg'], ['nro_registro', 'nombre', 'direccion', 'departamento_id', 'provincia_id', 'distrito_id', 'slug', 'busqueda']);
        }

        return DB::table('grifos')->pluck('id', 'codigo_osinerg')->all();
    }

    private function precios(array $porGrifo, array $ids, CarbonImmutable $archivoEn, int $importacion): int
    {
        $productos = config('combustible.productos');
        $antes = [];
        foreach (DB::table('precios')->get(['id', 'grifo_id', 'producto', 'precio', 'publicado_en', 'vigente']) as $p) {
            $antes["{$p->grifo_id}|{$p->producto}"] = $p;
        }

        $porProducto = $porDepartamento = [];
        foreach ($porGrifo as $g) {
            foreach ($g['precios'] as $prod => $f) {
                $porProducto[$prod][] = $f['precio'];
                $porDepartamento[$prod][$g['datos']['departamento']][] = $f['precio'];
            }
        }
        $minimo = config('combustible.minimo_atipico');
        $medianas = [];
        $mediana = function (string $prod, string $dep) use (&$medianas, $porDepartamento, $porProducto, $minimo) {
            $v = $porDepartamento[$prod][$dep];

            return $medianas[$prod][$dep] ??= Estadistica::mediana(count($v) >= $minimo ? $v : $porProducto[$prod]);
        };

        $actuales = $historial = [];
        $cerrar = [];      // "grifo|producto" => fecha en que dejó de regir
        foreach ($porGrifo as $codigo => $g) {
            $grifo = $ids[$codigo];
            foreach ($g['precios'] as $prod => $f) {
                $prod = (string) $prod;
                $clave = "{$grifo}|{$prod}";
                $comb = $productos[$prod]['combustible'];
                $m = $mediana($prod, $g['datos']['departamento']);
                $actuales[] = [
                    'grifo_id' => $grifo, 'producto' => $prod, 'combustible' => $comb, 'precio' => $f['precio'],
                    'publicado_en' => $f['fecha'], 'vigente' => true,
                    'atipico' => abs($f['precio'] / $m - 1) > config('combustible.atipico'),
                ];
                $a = $antes[$clave] ?? null;
                unset($antes[$clave]);
                if (! $a || ! $a->vigente || (float) $a->precio !== $f['precio'] || $a->publicado_en !== $f['fecha']) {
                    if ($a && $a->vigente) {
                        $cerrar[$clave] = max($f['fecha'], $a->publicado_en);
                    }
                    $historial[] = [
                        'grifo_id' => $grifo, 'producto' => $prod, 'combustible' => $comb, 'precio' => $f['precio'],
                        'desde' => $f['fecha'], 'hasta' => null, 'importacion_id' => $importacion,
                    ];
                }
            }
        }
        // Lo que estaba vigente y ya no aparece como disponible.
        $retirados = [];
        foreach ($antes as $clave => $a) {
            if ($a->vigente) {
                $cerrar[$clave] = $archivoEn->format('Y-m-d H:i:s');
                $retirados[] = $a->id;
            }
        }

        foreach ($cerrar as $clave => $hasta) {
            [$grifo, $prod] = explode('|', $clave);
            DB::table('historial_precios')->where('grifo_id', $grifo)->where('producto', $prod)->whereNull('hasta')->update(['hasta' => $hasta]);
        }
        foreach (array_chunk($retirados, 1000) as $parte) {
            DB::table('precios')->whereIn('id', $parte)->update(['vigente' => false]);
        }
        foreach (array_chunk($actuales, 1000) as $parte) {
            DB::table('precios')->upsert($parte, ['grifo_id', 'producto'], ['combustible', 'precio', 'publicado_en', 'vigente', 'atipico']);
        }
        foreach (array_chunk($historial, 1000) as $parte) {
            DB::table('historial_precios')->upsert($parte, ['grifo_id', 'producto', 'desde', 'precio'], ['hasta']);
        }

        return count($historial) + count($retirados);
    }

    /** Un resumen por zona, combustible y día, sin atípicos ni precios antiguos. */
    private function resumir(CarbonImmutable $archivoEn): void
    {
        $limite = $archivoEn->subDays(config('combustible.dias_vigencia'));
        $grupos = $grifos = [];
        $filas = DB::table('precios as p')->join('grifos as g', 'g.id', '=', 'p.grifo_id')
            ->where('p.vigente', true)->where('p.atipico', false)->where('p.publicado_en', '>=', $limite)
            ->get(['p.grifo_id', 'p.combustible', 'p.precio', 'g.departamento_id', 'g.provincia_id', 'g.distrito_id']);
        foreach ($filas as $f) {
            foreach ([0, $f->departamento_id, $f->provincia_id, $f->distrito_id] as $z) {
                // Gasohol y gasolina al mismo precio en un grifo cuentan una vez.
                $grupos["{$z}|{$f->combustible}"]["{$f->grifo_id}|{$f->precio}"] = (float) $f->precio;
                $grifos["{$z}|{$f->combustible}"][$f->grifo_id] = true;
            }
        }

        $fecha = $archivoEn->toDateString();
        $previa = DB::table('resumen_diario')->max('fecha');
        $anteriores = [];
        if ($previa) {
            foreach (DB::table('resumen_diario')->where('fecha', $previa)->get() as $r) {
                $anteriores["{$r->zona_id}|{$r->combustible}"] = $r;
            }
        }
        $campos = ['mediana', 'bajo', 'alto', 'minimo', 'maximo'];
        $lote = [];
        foreach ($grupos as $clave => $v) {
            [$zona, $comb] = explode('|', $clave);
            $r = Estadistica::resumen(array_values($v)) + ['grifos' => count($grifos[$clave])];
            $a = $anteriores[$clave] ?? null;
            $igual = $a && $a->grifos == $r['grifos'] && ! array_filter($campos, fn ($c) => abs((float) $a->$c - $r[$c]) > .004);
            $lote[] = ['zona_id' => $zona, 'combustible' => $comb, 'fecha' => $fecha] + $r + [
                'cambio_en' => $igual ? $a->cambio_en : $archivoEn->format('Y-m-d H:i:s'),
            ];
        }
        DB::table('resumen_diario')->where('fecha', $fecha)->delete();
        foreach (array_chunk($lote, 1000) as $parte) {
            DB::table('resumen_diario')->insert($parte);
        }
    }
}
