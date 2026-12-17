@php $titulo = 'Buscar'; $descripcion = 'Busca precios de combustible por distrito, provincia o grifo.'; @endphp
@extends('plantilla')
@section('cuerpo')
<main class="w texto" id="contenido">
<h1>{{ $texto === '' ? 'Busca un distrito, una provincia o un grifo' : 'Resultados para «'.$texto.'»' }}</h1>
<form class="busca clara" action="/buscar" role="search"><label for="q">Distrito, provincia o grifo</label><input id="q" name="q" type="search" maxlength="60" value="{{ $texto }}"><div class="sug" id="sug" hidden></div></form>
@if ($resultados)
<ul class="resultados">@foreach ($resultados as $r)<li><a href="{{ $r['url'] }}">{{ $r['nombre'] }}</a><small>{{ $r['detalle'] }}</small></li>@endforeach</ul>
@elseif ($texto !== '')
<p>Ninguna zona ni grifo coincide. Revisa la ortografía o <a href="/">elige el departamento</a>.</p>
@endif
</main>
@endsection
