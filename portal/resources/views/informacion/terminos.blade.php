@extends('plantilla')
@section('cuerpo')
<main class="w texto" id="contenido">
<h1>{{ $titulo }}</h1>
<h2>Qué ofrece el sitio</h2>
<p>Una forma gratuita de consultar y comparar los precios de combustible que los grifos declaran a Osinergmin.</p>
<h2>Límites de la información</h2>
<p>El precio que vale es el que muestra el grifo al momento de la venta. Un precio puede haber cambiado, estar mal declarado o no estar disponible. No garantizamos que la información esté completa ni libre de errores.</p>
<h2>Independencia</h2>
<p>El sitio no pertenece a Osinergmin, al Estado ni a ninguna marca de grifos, y no cuenta con su respaldo.</p>
<h2>Uso del sitio</h2>
<p>No está permitido hacer consultas automáticas que afecten su funcionamiento. Si necesitas los datos, descárgalos de la <a href="{{ config('combustible.pagina') }}" rel="noopener">fuente oficial</a>.</p>
<h2>Cambios</h2>
<p>Podemos actualizar estas condiciones. La versión vigente es la que figura en esta página.</p>
</main>
@endsection
