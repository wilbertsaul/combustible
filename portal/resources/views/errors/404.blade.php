@php $titulo = 'No encontramos esta página'; $descripcion = 'Página no encontrada.'; @endphp
@extends('plantilla')
@section('cuerpo')
<main class="w texto" id="contenido"><h1>No encontramos esta página</h1><p>La dirección no existe o ya no hay grifos con precio en esa zona.</p>
<form class="busca clara" action="/buscar" role="search"><label for="q">Busca un distrito, una provincia o un grifo</label><input id="q" name="q" type="search" maxlength="60"><div class="sug" id="sug" hidden></div></form>
<p><a href="/">Ver los precios de todo el Perú</a></p></main>
@endsection
