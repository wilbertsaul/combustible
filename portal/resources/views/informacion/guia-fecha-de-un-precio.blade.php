@extends('plantilla')
@section('cuerpo')
<main class="w texto" id="contenido">
<h1>{{ $titulo }}</h1>
<p>Junto a cada precio verás algo como «Publicado el 14/12/2026, 14:24 (hace 2 días)». Es el momento en que el grifo declaró ese precio a Osinergmin.</p>
<h2>Una fecha de hace días no significa que esté mal</h2>
<p>El grifo declara un precio cuando lo cambia. Si no lo ha cambiado, el último precio declarado sigue vigente aunque tenga varios días.</p>
<h2>Cuándo conviene verificarlo</h2>
<ul>
<li>Si el precio tiene más de 30 días. Lo marcamos como antiguo.</li>
<li>Si es mucho más bajo o más alto que los demás de la zona. Lo marcamos como atípico.</li>
<li>Si los grifos cercanos publicaron cambios hoy y este no.</li>
</ul>
<h2>Cómo ver solo precios recientes</h2>
<p>En la lista de cada zona, usa el filtro «Publicado» y elige los últimos 7 o 30 días.</p>
</main>
@endsection
