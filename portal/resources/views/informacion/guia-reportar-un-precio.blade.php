@extends('plantilla')
@section('cuerpo')
<main class="w texto" id="contenido">
<h1>{{ $titulo }}</h1>
<ol class="pasos">
<li><b>Comprueba que sea el mismo producto.</b> Gasohol y gasolina, o dos tipos de diésel, pueden tener precios distintos en el mismo grifo.</li>
<li><b>Mira la fecha.</b> El grifo pudo cambiar el precio después de la última actualización que muestra este sitio.</li>
<li><b>Consulta Facilito.</b> Es el servicio oficial de Osinergmin: <a href="{{ config('combustible.facilito') }}" rel="noopener">facilito.gob.pe</a>.</li>
<li><b>Guarda una prueba.</b> Sirven el comprobante de pago y una foto del panel de precios con la fecha.</li>
<li><b>Reporta el caso a Osinergmin.</b> Es la entidad que recibe las declaraciones y supervisa a los grifos. Sus canales vigentes están en <a href="https://www.osinergmin.gob.pe/" rel="noopener">osinergmin.gob.pe</a>.</li>
</ol>
<p>Este sitio no puede corregir ni sancionar los precios de un grifo. Si el error es nuestro, por ejemplo una zona equivocada, <a href="/contacto">avísanos</a>.</p>
</main>
@endsection
