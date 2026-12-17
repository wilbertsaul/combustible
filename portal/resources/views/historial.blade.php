@php
use App\Sitio\Consulta; use App\Sitio\Formato; use App\Sitio\Grafico; use App\Sitio\Historial;
$n = $zona->nivel();
$siglas = (bool) preg_match('/^G[LN]/', $comb['titulo']);
$bajo = $siglas ? $comb['titulo'] : mb_strtolower(mb_substr($comb['titulo'], 0, 1)).mb_substr($comb['titulo'], 1);
$lugar = $grifo ? Consulta::nombreGrifo($grifo) : $zona->lugar();
$encabezado = $grifo ? $lugar.': historial de '.$bajo : $comb['titulo'].' en '.$lugar.': historial';
$subtitulo = $grifo
    ? implode(', ', array_unique(array_merge(array_filter([$grifo->nombre ? $grifo->direccion : null]), array_reverse(array_column($zona->camino, 'nombre')))))
    : 'Mediana de '.Formato::grifos($actual->grifos ?? 0).' con precio publicado en los últimos 30 días.';
$titulo = $grifo ? 'Precios de '.$lugar.', '.$zona->nombre() : 'Historial del precio de '.$bajo.' en '.($n === 3 ? $zona->nombre().', '.$zona->padre()->nombre() : $zona->lugar());
$descripcion = $grifo
    ? 'Precio vigente de '.$bajo.' en '.$lugar.', '.$zona->nombre().': '.Formato::soles(collect($panel)->firstWhere('id', $comb['id'])['precio']).' por '.$comb['unidad'].', publicado el '.Formato::fecha($publicacion->en).'. Historial de cambios.'
    : 'Evolución del precio de '.$bajo.' en '.$zona->lugar().', con datos declarados a Osinergmin.';
$periodo = Historial::PERIODOS[$dias];
$corto = count($serie) < 2;
$banda = ! $grifo && $serie && max(array_column($serie, 'n')) >= 4;
$conRef = $grifo && $mediana !== null && count(array_filter(array_column($serie, 'r'))) > 1;
@endphp
@extends('plantilla')
@push('cabeza')
@include('migas')
@endpush
@section('cuerpo')
@include('banner')
<main class="w" id="contenido"><section id="his">
@if ($grifo)
<p class="res">
<b>{{ Formato::soles(collect($panel)->firstWhere('id', $comb['id'])['precio']) }}</b> por {{ $comb['unidad'] }}@if ($publicacion->etiqueta) de {{ mb_strtolower($publicacion->etiqueta) }}@endif, publicado el {{ Formato::fechaHora($publicacion->en) }} ({{ Formato::hace($publicacion->en) }}).
@if ($publicacion->atipico) Es un precio atípico en su departamento: verifícalo en el surtidor.
@elseif ($publicacion->viejo) Es un precio antiguo: verifícalo en el surtidor.
@elseif ($mediana !== null)
@php $dif = round(collect($panel)->firstWhere('id', $comb['id'])['precio'] - $mediana, 2); @endphp
{{ abs($dif) < .005 ? 'Es igual al precio mediano de' : 'Está '.Formato::soles(abs($dif)).($dif > 0 ? ' por encima' : ' por debajo').' del precio mediano de' }} {{ $zona->nombre() }}.
@endif
@foreach ($otros as $o) También vende {{ mb_strtolower(config("combustible.productos.{$o->producto}.etiqueta")) }} a {{ Formato::soles($o->precio) }}.@endforeach
<a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($grifo->direccion.', '.$zona->nombre().', Perú') }}">Buscar en el mapa</a>
</p>
@endif
<div class="cab"><p>@if ($inicio)Registramos los cambios de precio desde el {{ Formato::fecha($inicio) }}.@endif</p>
<nav class="per" aria-label="Periodo">@foreach (Historial::PERIODOS as $d => $t)<a rel="nofollow" href="{{ $base }}{{ $d === 30 ? '' : '?periodo='.$d }}" @if ($d === $dias) aria-current="true" @endif>{{ $t }}</a>@endforeach</nav></div>
@if ($cifras)
<dl class="kp">
<div><dt>{{ $grifo ? 'Precio vigente' : 'Precio mediano actual' }}</dt><dd class="n">{{ Formato::soles($cifras['hoy']['m']) }}</dd><dd>por {{ $comb['unidad'] }}</dd></div>
<div><dt>Cambio desde el {{ Formato::fecha($cifras['antes']['fecha']) }}</dt><dd class="n">{{ $corto ? '–' : Formato::cambio($cifras['cambio']) }}</dd><dd>{{ $corto ? 'Aún sin días anteriores' : Formato::porcentaje($cifras['antes']['m'], $cifras['hoy']['m']) }}</dd></div>
<div><dt>Más bajo del periodo</dt><dd class="n">{{ Formato::soles($cifras['bajo']['m']) }}</dd><dd>el {{ Formato::fecha($cifras['bajo']['fecha']) }}</dd></div>
<div><dt>Más alto del periodo</dt><dd class="n">{{ Formato::soles($cifras['alto']['m']) }}</dd><dd>el {{ Formato::fecha($cifras['alto']['fecha']) }}</dd></div>
</dl>
@endif
@if ($corto)
<p class="sim">El gráfico aparecerá cuando haya al menos dos días de datos. El historial se construye con cada actualización de Osinergmin.</p>
@else
<div class="ley"><span><i></i>{{ $grifo ? $lugar : 'Precio mediano' }}</span>@if ($banda)<span><i class="bd"></i>Rango de la mitad central de los grifos</span>@endif @if ($conRef)<span><i class="rf"></i>Mediana de {{ $zona->nombre() }}</span>@endif</div>
@php $texto = $encabezado.'. De '.Formato::soles($cifras['antes']['m']).' a '.Formato::soles($cifras['hoy']['m']).' en el periodo. Usa las flechas para recorrer las fechas.'; @endphp
<div class="gr ancho">{!! Grafico::svg($serie, 1100, 340, (bool) $grifo, $texto) !!}</div>
<div class="gr angosto">{!! Grafico::svg($serie, 360, 280, (bool) $grifo, $texto) !!}</div>
<details><summary>Ver los datos en una tabla</summary><table><thead><tr><th scope="col">Fecha</th><th scope="col">{{ $grifo ? 'Precio' : 'Mediana' }}</th>@if ($banda)<th scope="col">Desde</th><th scope="col">Hasta</th>@endif @if ($conRef)<th scope="col">Mediana del distrito</th>@endif</tr></thead><tbody>
@foreach (array_reverse($serie) as $p)
<tr><td>{{ Formato::fecha($p['fecha']) }}</td><td>{{ Formato::precio($p['m']) }}</td>@if ($banda)<td>{{ Formato::precio($p['a']) }}</td><td>{{ Formato::precio($p['b']) }}</td>@endif @if ($conRef)<td>{{ $p['r'] !== null ? Formato::precio($p['r']) : '–' }}</td>@endif</tr>
@endforeach
</tbody></table></details>
@endif
</section>
@if ($grifo)
<section><h2>Cambios de precio registrados</h2>
<table><thead><tr><th scope="col">Publicado</th><th scope="col">Precio</th><th scope="col">Cambio</th></tr></thead><tbody>
@foreach ($tramos as $i => $t)
@php $previo = $tramos[$i + 1] ?? null; @endphp
<tr><td>{{ Formato::fechaHora($t->desde) }}</td><td><span class="n">{{ Formato::precio($t->precio) }}</span></td><td>{{ $previo ? Formato::cambio($t->precio - $previo->precio) : 'Primer registro' }}</td></tr>
@endforeach
</tbody></table>
<p><a class="enlace" href="{{ Consulta::url($zona, $comb['id']) }}">Comparar con los demás grifos de {{ $zona->nombre() }}</a></p></section>
@elseif ($filas->isNotEmpty())
<section><h2>{{ $corto ? $comb['titulo'].' por '.$zona->tipoHijas() : 'Cambio por '.$zona->tipoHijas().' desde el '.Formato::fecha($desde) }}</h2>
<table><thead><tr><th scope="col">{{ ucfirst($zona->tipoHijas()) }}</th>@unless ($corto)<th scope="col">{{ Formato::fecha($desde) }}</th>@endunless<th scope="col">Actual</th>@unless ($corto)<th scope="col">Cambio</th>@endunless</tr></thead><tbody>
@foreach ($filas as $f)
<tr><td><a href="{{ $f->url }}">{{ $f->nombre }}</a>@if ($f->detalle ?? null)<br><small>{{ $f->detalle }}</small>@endif</td>@unless ($corto)<td>{{ $f->antes !== null ? Formato::precio($f->antes) : '–' }}</td>@endunless<td><span class="n">{{ Formato::precio($f->hoy) }}</span></td>@unless ($corto)<td>@if ($f->antes !== null){{ Formato::cambio($f->hoy - $f->antes) }}<br><small>{{ Formato::porcentaje($f->antes, $f->hoy) }}</small>@else<small>Sin dato anterior</small>@endif</td>@endunless</tr>
@endforeach
</tbody></table></section>
@endif
</main>
@endsection
