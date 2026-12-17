@extends('plantilla')
@section('cuerpo')
<main class="w texto" id="contenido">
<h1>{{ $titulo }}</h1>
<h2>Regular y premium</h2>
<p>La diferencia principal es el octanaje, que indica cuánto resiste el combustible antes de encenderse solo dentro del motor. Premium tiene más octanaje que regular.</p>
<p>Más octanaje no significa más potencia en cualquier vehículo. Usa el que indica el manual del tuyo o la tapa del tanque.</p>
<h2>Gasohol y gasolina</h2>
<p>El gasohol es gasolina mezclada con una pequeña parte de alcohol carburante. La gasolina no lleva esa mezcla. Ambos se venden en versión regular y premium.</p>
<p>Algunos grifos cambian de uno a otro. Por eso este sitio los reúne en un mismo grupo e indica en cada precio cuál es.</p>
<h2>Diésel</h2>
<p>B5 significa que contiene 5 % de biodiésel. S-50 significa que tiene como máximo 50 partes por millón de azufre. Revisa en el manual cuál admite tu motor.</p>
<h2>GLP y gas natural</h2>
<ul>
<li><b>GLP:</b> gas licuado de petróleo. Se vende por galón.</li>
<li><b>GNV:</b> gas natural vehicular. Se vende por metro cúbico.</li>
<li><b>GNL vehicular:</b> gas natural en estado líquido. Se vende por kilogramo.</li>
</ul>
<p>No compares directamente el precio de un galón con el de un metro cúbico o un kilogramo: son cantidades distintas de energía.</p>
</main>
@endsection
