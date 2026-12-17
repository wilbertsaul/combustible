@extends('plantilla')
@section('cuerpo')
<main class="w texto" id="contenido">
<h1>{{ $titulo }}</h1>
@if (config('combustible.responsable'))<p>Responsable del sitio: {{ config('combustible.responsable') }}.</p>@endif
@if (config('combustible.correo'))
<p>Escribe a <a href="mailto:{{ config('combustible.correo') }}">{{ config('combustible.correo') }}</a>.</p>
@else
<p>El correo de contacto estará disponible pronto.</p>
@endif
<h2>Para avisar de un error</h2>
<p>Incluye la dirección de la página, el nombre del grifo y qué dato está mal. Así podremos revisarlo con el archivo de Osinergmin.</p>
<h2>Si eres titular de un grifo</h2>
<p>Los precios salen de tu declaración a Osinergmin. Si la actualizas ahí, el cambio aparecerá en este sitio con la siguiente actualización.</p>
<p>Si el grifo cobra un precio distinto al declarado, sigue <a href="/guias/reportar-un-precio">estos pasos</a>.</p>
</main>
@endsection
