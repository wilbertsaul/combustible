<?php

namespace Tests\Feature;

use App\Importador\ImportacionInvalida;
use App\Importador\Importador;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\CreaExcel;
use Tests\TestCase;

class ImportadorTest extends TestCase
{
    use CreaExcel, RefreshDatabase;

    private function importar(string $ruta, int $horas = 0): object
    {
        return app(Importador::class)->importar($ruta, CarbonImmutable::now()->subHours(48)->addHours($horas));
    }

    private function fallaSinCambiar(string $ruta): void
    {
        $antes = DB::table('precios')->orderBy('id')->get()->toJson();
        try {
            $this->importar($ruta, 1);
            $this->fail('Debió rechazar el archivo.');
        } catch (ImportacionInvalida) {
            $this->assertSame($antes, DB::table('precios')->orderBy('id')->get()->toJson());
            $this->assertSame('error', DB::table('importaciones')->orderByDesc('id')->value('resultado'));
        }
    }

    public function test_importa_precios_zonas_y_resumen(): void
    {
        $r = $this->importar($this->excel($this->doce()));
        $this->assertSame('importada', $r->resultado);
        $this->assertEquals(12, $r->publicados);
        $this->assertEquals(12, DB::table('historial_precios')->count());
        $this->assertSame(['cusco', 'cusco/cusco', 'cusco/cusco/san-jeronimo', 'cusco/cusco/wanchaq'], DB::table('zonas')->orderBy('ruta')->pluck('ruta')->all());
        $this->assertSame('San Jerónimo', DB::table('zonas')->where('ruta', 'cusco/cusco/san-jeronimo')->value('nombre'));
        $peru = DB::table('resumen_diario')->where('zona_id', 0)->first();
        $this->assertEquals([17.65, 17.10, 18.20, 12], [(float) $peru->mediana, (float) $peru->minimo, (float) $peru->maximo, $peru->grifos]);
    }

    public function test_rechaza_un_archivo_sin_una_columna(): void
    {
        $this->importar($this->excel($this->doce()));
        $this->fallaSinCambiar($this->excel($this->doce(), array_values(array_diff($this->columnas, ['PRECIO_VENTA']))));
        $this->assertStringContainsString('PRECIO VENTA', DB::table('importaciones')->orderByDesc('id')->value('error'));
    }

    public function test_rechaza_archivos_vacios_truncados_o_que_no_son_excel(): void
    {
        $bueno = $this->excel($this->doce());
        $this->importar($bueno);
        $this->fallaSinCambiar($this->excel([]));
        file_put_contents($t = tempnam(sys_get_temp_dir(), 'x'), substr(file_get_contents($bueno), 0, 2500));
        $this->fallaSinCambiar($t);
        file_put_contents($t, '<html>403</html>');
        $this->fallaSinCambiar($t);
        file_put_contents($t, '');
        $this->fallaSinCambiar($t);
    }

    public function test_rechaza_un_archivo_con_muchas_menos_filas(): void
    {
        $this->importar($this->excel($this->doce()));
        $this->fallaSinCambiar($this->excel(array_slice($this->doce(), 0, 5)));
    }

    public function test_rechaza_un_archivo_con_muchas_fechas_invalidas(): void
    {
        $this->importar($this->excel($this->doce()));
        $this->fallaSinCambiar($this->excel($this->doce([1 => ['FCHA_REGISTRO' => 'basura'], 2 => ['FCHA_REGISTRO' => null]])));
    }

    public function test_si_falla_a_mitad_no_queda_nada_a_medias(): void
    {
        $this->importar($this->excel($this->doce()));
        $antes = [DB::table('precios')->get()->toJson(), DB::table('historial_precios')->get()->toJson(), DB::table('resumen_diario')->get()->toJson()];
        DB::listen(function ($q) {
            if (str_starts_with($q->sql, 'delete from `resumen_diario`')) {
                throw new \RuntimeException('corte');
            }
        });
        try {
            $this->importar($this->excel($this->doce([1 => ['PRECIO_VENTA' => 16.5]])), 1);
            $this->fail();
        } catch (\RuntimeException $e) {
            $this->assertSame('corte', $e->getMessage());
        }
        $this->assertSame($antes, [DB::table('precios')->get()->toJson(), DB::table('historial_precios')->get()->toJson(), DB::table('resumen_diario')->get()->toJson()]);
    }

    public function test_no_publica_precios_en_cero_ni_productos_que_ya_no_se_venden(): void
    {
        $r = $this->importar($this->excel($this->doce([
            1 => ['PRECIO_VENTA' => 0], 2 => ['ULT_PRECIO_DIF_CERO' => 'NO'], 3 => ['PRODUCTO_ACTIVO' => 'NO'], 4 => ['COD_PRODUCTO' => '52'],
        ])));
        $this->assertEquals(8, $r->publicados);
        $this->assertNull(DB::table('grifos')->where('codigo_osinerg', '2')->first());
    }

    public function test_un_archivo_repetido_o_mas_antiguo_no_cambia_nada(): void
    {
        $a = $this->excel($this->doce());
        $this->importar($a);
        $this->assertSame('sin_cambios', $this->importar($a, 2)->resultado);
        $this->assertSame('sin_cambios', $this->importar($this->excel($this->doce([1 => ['PRECIO_VENTA' => 15]])), -3)->resultado);
        $this->assertEquals(17.10, (float) DB::table('precios')->min('precio'));
    }

    public function test_con_filas_duplicadas_conserva_la_mas_reciente(): void
    {
        $f = $this->doce();
        $f[] = ['FCHA_REGISTRO' => $this->hace(3), 'PRECIO_VENTA' => 15.55] + $f[0];
        $this->importar($this->excel($f));
        $this->assertEquals([17.10], DB::table('precios as p')->join('grifos as g', 'g.id', '=', 'p.grifo_id')->where('codigo_osinerg', '1')->pluck('precio')->map(fn ($x) => (float) $x)->all());
    }

    public function test_un_grifo_con_dos_registros_usa_los_datos_del_mas_reciente(): void
    {
        $f = $this->doce();
        $f[] = ['NRO_REGISTRO' => 'VIEJO', 'RAZON' => 'NOMBRE ANTERIOR', 'FCHA_REGISTRO' => $this->hace(200), 'COD_PRODUCTO' => '124', 'ULT_PRECIO_DIF_CERO' => 'NO'] + $f[0];
        $this->importar($this->excel($f));
        $this->assertSame('Grifo Numero 1 S.A.C.', DB::table('grifos')->where('codigo_osinerg', '1')->value('nombre'));
    }

    public function test_el_historial_guarda_solo_cambios_y_cierra_el_precio_anterior(): void
    {
        $this->importar($this->excel($this->doce()));
        $r = $this->importar($this->excel($this->doce([1 => ['PRECIO_VENTA' => 16.90, 'FCHA_REGISTRO' => $this->hace(0, '00:01:00')], 2 => ['ULT_PRECIO_DIF_CERO' => 'NO']])), 24);
        $this->assertEquals(2, $r->cambios);
        $h = DB::table('historial_precios as h')->join('grifos as g', 'g.id', '=', 'h.grifo_id')->where('codigo_osinerg', '1')->orderBy('desde')->get();
        $this->assertCount(2, $h);
        $this->assertSame($h[1]->desde, $h[0]->hasta);
        $this->assertNull($h[1]->hasta);
        $this->assertEquals(0, DB::table('precios as p')->join('grifos as g', 'g.id', '=', 'p.grifo_id')->where('codigo_osinerg', '2')->value('vigente'));
        $this->assertNotNull(DB::table('historial_precios as h')->join('grifos as g', 'g.id', '=', 'h.grifo_id')->where('codigo_osinerg', '2')->value('hasta'));
        $this->assertEquals(2, DB::table('resumen_diario')->where('zona_id', 0)->count());
    }

    public function test_atipicos_y_antiguos_no_cuentan_en_el_resumen(): void
    {
        $this->importar($this->excel($this->doce([1 => ['PRECIO_VENTA' => 2], 2 => ['PRECIO_VENTA' => 12, 'FCHA_REGISTRO' => $this->hace(60)]])));
        $this->assertEquals(1, DB::table('precios')->where('atipico', true)->count());
        $this->assertEquals(17.30, (float) DB::table('resumen_diario')->where('zona_id', 0)->value('minimo'));
    }

    public function test_no_guarda_ruc_ni_nombre_de_personas_naturales(): void
    {
        $this->importar($this->excel($this->doce([1 => ['RUC' => '10456789012', 'RAZON' => 'PEREZ QUISPE JUAN']])));
        $g = DB::table('grifos')->where('codigo_osinerg', '1')->first();
        $this->assertNull($g->nombre);
        $this->assertStringNotContainsStringIgnoringCase('quispe', json_encode($g));
        $todo = DB::table('grifos')->get()->toJson();
        $this->assertStringNotContainsString('20123456789', $todo);
        $this->assertStringNotContainsString('10456789012', $todo);
    }

    public function test_una_unidad_distinta_no_se_mezcla(): void
    {
        $f = [];
        foreach (range(0, 2) as $k) {
            foreach ($this->doce() as $x) {
                $x['CODIGO_OSINERG'] .= "-{$k}";
                $f[] = $x;
            }
        }
        $f[0]['UNIDAD'] = 'LITROS';
        $r = $this->importar($this->excel($f));
        $this->assertEquals([35, 1], [$r->publicados, $r->descartadas]);
    }

    public function test_en_el_cambio_de_anio_busca_el_enlace_en_la_pagina_oficial(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01 08:00', 'America/Lima'));
        $archivo = file_get_contents($this->excel($this->doce()));
        Http::fake([
            '*SCOP-DOCS/2027/*' => Http::response('no', 404),
            '*/documentos-scop' => Http::response('<a href="/seccion/x/2026/Ultimos-Precios-Registrados-EVPC.xlsx">Excel</a>'),
            '*seccion/x/2026/*' => Http::response($archivo, 200, ['Last-Modified' => 'Fri, 01 Jan 2027 12:00:00 GMT', 'ETag' => '"a"']),
        ]);
        $this->artisan('combustible:actualizar')->assertSuccessful();
        $this->assertSame('2027-01-01 07:00:00', Importador::ultima()->archivo_en);
    }

    public function test_una_descarga_fallida_conserva_los_precios(): void
    {
        $this->importar($this->excel($this->doce()));
        Http::fake(['*' => Http::response('bloqueado', 403)]);
        $this->artisan('combustible:actualizar')->assertFailed();
        $this->assertEquals(12, DB::table('precios')->where('vigente', true)->count());
        $this->assertStringContainsString('403', DB::table('importaciones')->orderByDesc('id')->value('error'));
    }

    public function test_sin_cambios_en_la_fuente_cuenta_como_revision_correcta(): void
    {
        $this->importar($this->excel($this->doce()));
        Http::fake(['*' => Http::response('', 304)]);
        $this->artisan('combustible:actualizar')->assertSuccessful();
        $this->assertSame('sin_cambios', DB::table('importaciones')->orderByDesc('id')->value('resultado'));
    }

    public function test_la_primera_vez_carga_las_copias_guardadas_en_orden(): void
    {
        $dir = sys_get_temp_dir().'/copias'.uniqid();
        mkdir($dir);
        $csv = "consultado_lima,resultado,last_modified,sha256\n";
        foreach ([[2, 17.10], [1, 16.80]] as [$d, $p]) {
            $f = $this->excel($this->doce([1 => ['PRECIO_VENTA' => $p, 'FCHA_REGISTRO' => $this->hace($d, '06:00:00')]]));
            $h = hash_file('sha256', $f);
            $t = CarbonImmutable::now()->subDays($d)->setTime(12, 0);
            rename($f, $dir.'/evpc_'.$t->format('Ymd_His').'_'.substr($h, 0, 8).'.xlsx');
            $csv .= "x,versión nueva,\"".$t->utc()->format('D, d M Y H:i:s').' GMT",'.$h."\n";
        }
        file_put_contents($dir.'/versiones.csv', $csv);
        config(['combustible.copias' => $dir]);
        Http::fake(['*' => Http::response('', 304)]);
        $this->artisan('combustible:actualizar')->assertSuccessful();
        $this->assertEquals(2, DB::table('importaciones')->where('resultado', 'importada')->count());
        $this->assertEquals(2, DB::table('resumen_diario')->where('zona_id', 0)->count());
        $this->assertEquals(16.80, (float) DB::table('precios')->min('precio'));
    }
}
