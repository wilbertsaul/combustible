@extends('plantilla')
@section('cuerpo')
<main class="w texto" id="contenido">
<h1>{{ $titulo }}</h1>
@if (config('combustible.responsable'))<p>Responsable: {{ config('combustible.responsable') }}.</p>@endif
<h2>Datos de quienes visitan el sitio</h2>
<p>No pedimos registro ni datos personales. El servidor guarda por un tiempo limitado la dirección IP, la fecha y la página solicitada, para atender fallas y evitar abusos.</p>
<h2>Cookies</h2>
<p>Este sitio no usa cookies. Tampoco tiene por ahora publicidad ni herramientas de seguimiento. Si eso cambia, lo explicaremos aquí y pediremos tu consentimiento cuando corresponda.</p>
<h2>Enlaces externos</h2>
<p>«Buscar en el mapa» abre Google Maps con la dirección del grifo. Desde ese momento se aplican las condiciones de Google.</p>
<h2>Datos de los grifos</h2>
<p>Mostramos el nombre, la dirección y los precios que figuran en el archivo público de Osinergmin. No publicamos el RUC. Si el titular es una persona natural, tampoco guardamos su nombre.</p>
<h2>Tus derechos</h2>
<p>Si crees que un dato te identifica y quieres que lo revisemos, escríbenos desde la página de <a href="/contacto">contacto</a>.</p>
</main>
@endsection
