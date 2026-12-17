@php
use App\Sitio\Consulta; use App\Sitio\Formato; use App\Sitio\Zona;
$n = $zona->nivel();
$enlace = fn ($z) => Consulta::url($z, $comb['id'], $vista);
$principales = array_slice($panel, 0, 5);
$otros = array_slice($panel, 5);
$abierto = in_array($comb['id'], array_column($otros, 'id'));
$urlComb = fn ($c) => $grifo ? Consulta::urlGrifo($grifo, $c['id']) : Consulta::url($zona, $c['id'], $vista);
@endphp
<header class="hero"><div class="w"><div class="izq">
@if ($n)
<nav class="mig" aria-label="Ubicación">
<a href="{{ $enlace(new Zona) }}">Perú</a>
@foreach ($zona->camino as $i => $z)
<span aria-hidden="true">/</span>
@if ($i === $n - 1 && ! $grifo)<span aria-current="page">{{ $z->nombre }}</span>@else<a href="{{ $enlace($z->ruta) }}">{{ $z->nombre }}</a>@endif

@endforeach
@if ($grifo)<span aria-hidden="true">/</span><span aria-current="page">{{ Consulta::nombreGrifo($grifo) }}</span>@endif

</nav>
@endif
<h1>{{ $encabezado }}</h1>
<p>{{ $subtitulo }}</p>
<form class="busca" action="/buscar" role="search">
<input type="hidden" name="vista" value="{{ $vista }}">
<label for="q">Busca un distrito, una provincia o un grifo</label>
<input id="q" name="q" type="search" autocomplete="off" maxlength="60" placeholder="Por ejemplo, Miraflores o Repsol">
<div class="sug" id="sug" hidden></div>
</form>
<div class="sel solo-js">
@foreach (['Departamento', 'Provincia', 'Distrito'] as $i => $t)
<label>{{ $t }}<select data-ir @disabled($n < $i)>
<option value="{{ $enlace(new Zona(array_slice($zona->camino, 0, min($i, $n)))) }}">{{ $n < $i ? 'Elige '.($i === 1 ? 'un departamento' : 'una provincia') : ($i === 1 ? 'Todas' : 'Todos') }}</option>
@foreach ($opciones[$i] as $o)
<option value="{{ $enlace($o->ruta) }}" @selected(($zona->camino[$i]->id ?? null) === $o->id)>{{ $o->nombre }}</option>
@endforeach
</select></label>
@endforeach
@if ($vista === 'historial')
<label>Grifo<select data-ir @disabled($n < 3)>
<option value="{{ $enlace($zona) }}">{{ $n < 3 ? 'Elige un distrito' : 'Todos' }}</option>
@foreach ($grifosDistrito as $g)
<option value="{{ Consulta::urlGrifo($g, $comb['id']) }}" @selected($grifo && $grifo->id === $g->id)>{{ Consulta::nombreGrifo($g) }}{{ $g->nombre ? ', '.$g->direccion : '' }}</option>
@endforeach
</select></label>
@endif
</div></div>
<nav class="sign" aria-label="Elige el combustible">
<p>{{ $grifo ? 'Precios vigentes de este grifo' : 'Precio mediano en '.$zona->lugar() }}</p>
@foreach ($principales as $c)
@include('combustible-enlace')
@endforeach
@if ($otros)
<details class="mas" @if ($abierto) open @endif><summary>{{ count($otros) === 1 ? 'Ver 1 combustible más' : 'Ver '.count($otros).' combustibles más' }}</summary>
<div>@foreach ($otros as $c)@include('combustible-enlace')@endforeach</div></details>
@endif
</nav>
</div></header>
