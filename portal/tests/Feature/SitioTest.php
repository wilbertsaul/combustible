<?php

namespace Tests\Feature;

use App\Importador\Importador;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\CreaExcel;
use Tests\TestCase;

class SitioTest extends TestCase
{
    use CreaExcel, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::store('paginas')->flush();
    }

    private function cargar(array $cambios = [], int $dias = 0): void
    {
        // Un archivo de hace $dias solo puede traer precios publicados antes.
        for ($i = 1; $dias && $i <= 12; $i++) {
            $cambios[$i] = ($cambios[$i] ?? []) + ['FCHA_REGISTRO' => $this->hace($dias + 1)];
        }
        app(Importador::class)->importar($this->excel($this->doce($cambios)), CarbonImmutable::now()->subDays($dias)->subMinute());
    }

    public function test_sin_datos_avisa_y_no_falla(): void
    {
        $this->get('/')->assertStatus(503)->assertSee('Estamos cargando los precios');
        $this->get('/estado')->assertStatus(503);
    }

    public function test_portada_y_zona_muestran_precios_en_el_html(): void
    {
        $this->cargar();
        $this->get('/')->assertOk()->assertSee('12 grifos en 2 distritos', false)->assertSee('index,follow', false);
        $this->get('/cusco/cusco/wanchaq')->assertOk()
            ->assertSee("Gasolina regular en Wanchaq desde S/\u{A0}17.10 por galón", false)
            ->assertSee('Grifo Numero 1 S.A.C.')->assertSee('17.80')->assertSee('Publicado el')->assertDontSee('Grifo Numero 9 S.A.C.')
            ->assertSee('<link rel="canonical" href="http://combustible.test/cusco/cusco/wanchaq">', false);
    }

    public function test_el_orden_por_defecto_es_el_mas_reciente_y_se_puede_ordenar_por_precio(): void
    {
        $this->cargar([8 => ['FCHA_REGISTRO' => $this->hace(0, '00:01:00')]]);
        $this->get('/cusco/cusco/wanchaq')->assertSeeInOrder(['Grifo Numero 8 ', 'Grifo Numero 1 ']);
        $this->get('/cusco/cusco/wanchaq?orden=precio')->assertSeeInOrder(['Grifo Numero 1 ', 'Grifo Numero 8 '])->assertSee('noindex', false);
        $this->get('/cusco/cusco/wanchaq?q=numero+3')->assertSee('Grifo Numero 3 ')->assertDontSee('Grifo Numero 4 ');
    }

    public function test_un_precio_antiguo_o_atipico_no_es_el_mas_barato(): void
    {
        $this->cargar([1 => ['PRECIO_VENTA' => 2], 2 => ['PRECIO_VENTA' => 15, 'FCHA_REGISTRO' => $this->hace(60)]]);
        $this->get('/cusco/cusco/wanchaq')->assertSee("desde S/\u{A0}17.30", false)->assertSee('Atípico, verifícalo')->assertSee('Precio antiguo');
    }

    public function test_direcciones(): void
    {
        $this->cargar([9 => ['COD_PRODUCTO' => '40']]);
        $this->get('/cusco/gasolina-regular')->assertRedirect('/cusco')->assertStatus(301);
        $this->get('/cusco/diesel-b5-s50')->assertOk()->assertSee('noindex', false);
        $this->get('/cusco/gnv')->assertRedirect('/cusco');
        $this->get('/lugar-que-no-existe')->assertNotFound()->assertSee('No encontramos esta página');
        $this->get('/cusco/cusco/wanchaq/algo')->assertNotFound();
        $this->get('/grifo/999')->assertNotFound();
        $this->get('/grifo/1/otro-nombre')->assertRedirect('/grifo/1/grifo-numero-1-sac');
    }

    public function test_una_zona_con_pocos_grifos_no_se_envia_a_google(): void
    {
        $this->cargar([12 => ['DISTRITO' => 'POROY']]);
        $this->get('/cusco/cusco/poroy')->assertOk()->assertSee('noindex', false);
        $this->get('/sitemap-zonas.xml')->assertOk()->assertSee('/cusco/cusco/wanchaq<', false)->assertDontSee('poroy');
        $this->get('/sitemap.xml')->assertOk()->assertSee('sitemap-grifos-1.xml');
        $this->assertNotFalse(simplexml_load_string($this->get('/sitemap-grifos-1.xml')->getContent()));
    }

    public function test_historial_real_de_zona_y_grifo(): void
    {
        $this->cargar([1 => ['FCHA_REGISTRO' => $this->hace(3)]], 2);
        $this->get('/historial/cusco')->assertOk()->assertSee('al menos dos días de datos');
        $this->cargar([1 => ['PRECIO_VENTA' => 16.60, 'FCHA_REGISTRO' => $this->hace(0, '00:01:00')]]);
        $this->get('/historial/cusco/cusco/wanchaq')->assertOk()->assertSee('<svg', false)->assertSee('Cambio por grifo')->assertSee("−\u{A0}S/\u{A0}0.50", false);
        $this->get('/grifo/1/grifo-numero-1-sac')->assertOk()->assertSee('<svg', false)->assertSeeInOrder(['Cambios de precio registrados', '16.60', "−\u{A0}S/\u{A0}0.50", '17.10', 'Primer registro'], false);
    }

    public function test_un_grifo_que_deja_de_vender_no_aparece(): void
    {
        $this->cargar([], 1);
        $this->cargar([1 => ['ULT_PRECIO_DIF_CERO' => 'NO']]);
        $this->get('/cusco/cusco/wanchaq')->assertDontSee('Grifo Numero 1 S.A.C.');
        $this->get('/grifo/1/grifo-numero-1-sac')->assertStatus(410);
        $this->assertSame([], array_filter($this->getJson('/buscar?q=numero 1 sac')->json(), fn ($r) => $r['url'] === '/grifo/1/grifo-numero-1-sac'));
    }

    public function test_las_paginas_guardadas_se_renuevan_con_cada_importacion(): void
    {
        $this->cargar([], 1);
        $this->get('/cusco')->assertSee('17.10');
        $this->get('/cusco')->assertHeader('X-Cache', 'si');
        $this->cargar([1 => ['PRECIO_VENTA' => 16.40]]);
        $this->get('/cusco')->assertHeaderMissing('X-Cache')->assertSee('16.40');
    }

    public function test_avisa_si_la_fuente_lleva_horas_sin_revisarse(): void
    {
        $this->cargar();
        $this->get('/')->assertDontSee('pueden estar desactualizados');
        DB::table('importaciones')->update(['iniciada_en' => now()->subHours(7)]);
        $this->get('/')->assertSee('pueden estar desactualizados');
        $this->get('/estado')->assertStatus(503)->assertJson(['estado' => 'atrasado']);
    }

    public function test_los_textos_del_excel_no_se_ejecutan(): void
    {
        $this->cargar([1 => ['RAZON' => '<script>alert(1)</script> S.A.C.', 'DIRECCION' => '"><img src=x onerror=alert(1)>']]);
        foreach (['/cusco/cusco/wanchaq', '/historial/cusco/cusco/wanchaq', '/grifo/1'] as $u) {
            $html = $this->followingRedirects()->get($u)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/<script>alert|<img/i', $html);
        }
    }

    public function test_buscador_y_cabeceras(): void
    {
        $this->cargar();
        $r = $this->getJson('/buscar?q=wanch&vista=historial')->assertOk()->json();
        $this->assertSame('/historial/cusco/cusco/wanchaq', $r[0]['url']);
        $this->get('/buscar?q=%25')->assertOk()->assertSee('Ninguna zona ni grifo coincide');
        $this->get('/buscar?q[]=1')->assertOk();
        $r = $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeaderMissing('Set-Cookie');
        $this->assertStringContainsString("script-src 'self'", $r->headers->get('Content-Security-Policy'));
    }

    public function test_paginas_informativas(): void
    {
        foreach (array_keys(\App\Http\Controllers\InformacionController::PAGINAS) as $p) {
            $this->get('/'.$p)->assertOk()->assertSee('<h1>', false);
        }
    }
}
