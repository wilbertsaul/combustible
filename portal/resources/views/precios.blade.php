@php
use App\Sitio\Consulta; use App\Sitio\Formato;
$n = $zona->nivel();
$lugar = $zona->lugar();
$encabezado = $n === 0 && $comb['id'] === 1
    ? 'Compara el precio del combustible en los grifos de todo el Perú'
    : $comb['titulo'].' en '.$lugar.($resumen ? ' desde '.Formato::soles($resumen['minimo']).' por '.$comb['unidad'] : '');
$subtitulo = $n === 0 && $comb['id'] === 1
    ? Formato::num($nacional['grifos']).' grifos en '.Formato::num($nacional['distritos']).' distritos, con la fecha de publicación de cada precio.'
    : Formato::grifos($nGrifos).($nGrifos === 1 ? ' declaró ' : ' declararon ').($comb['id'] <= 2 ? 'gasohol o gasolina '.mb_strtolower($comb['nombre']) : 'este combustible').'.'.($barato ? ' El más barato se publicó el '.Formato::fechaHora($barato->publicado_en).'.' : '');
$sede = $n === 3 ? $zona->nombre().', '.$zona->padre()->nombre() : ($n === 2 ? 'provincia de '.$zona->nombre() : $zona->nombre());
$titulo = $n === 0 && $comb['id'] === 1 ? 'Precio de la gasolina y otros combustibles en el Perú, por grifo' : 'Precio de '.mb_strtolower(mb_substr($comb['titulo'], 0, 1)).mb_substr($comb['titulo'], 1).' en '.$sede;
if (preg_match('/^G[LN]/', $comb['titulo']) && ! ($n === 0 && $comb['id'] === 1)) $titulo = 'Precio de '.$comb['titulo'].' en '.$sede;
$descripcion = $resumen
    ? $comb['titulo'].' en '.$lugar.': desde '.Formato::soles($resumen['minimo']).' hasta '.Formato::soles($resumen['maximo']).' por '.$comb['unidad'].' en '.Formato::grifos($nGrifos).'. Precio mediano: '.Formato::soles($resumen['mediana']).'. Con fecha de publicación.'
    : $comb['titulo'].' en '.$lugar.': precios declarados a Osinergmin, con fecha de publicación.';
$rango = $resumen ? round($resumen['maximo'] - $resumen['minimo'], 2) : 0;
$tipo = $base->tipoHijas();
@endphp
@extends('plantilla')
@push('cabeza')
@include('migas')
@endpush
@section('cuerpo')
@include('banner')
<main class="w" id="contenido">
@if ($n && $resumen && ($rango >= .005 || $mayor))
<p class="res">
@if ($rango >= .005)
En {{ $lugar }}, el grifo más caro cobra <b>{{ Formato::soles($rango) }}</b> más por {{ $comb['unidad'] }} que el más barato.
Si cargas <input id="gal" type="number" min="1" max="999" value="10" aria-label="Cantidad de {{ $comb['unidades'] }}" data-rango="{{ $rango }}"> {{ $comb['unidades'] }}, la diferencia es <b id="aho">{{ Formato::soles($rango * 10) }}</b>.
@endif
@if ($mayor)
El precio mediano {{ $zona->deLugar() }} {{ abs($mayor['diferencia']) < .005 ? 'es igual al' : 'está '.Formato::soles(abs($mayor['diferencia'])).($mayor['diferencia'] > 0 ? ' por encima del' : ' por debajo del') }} {{ preg_replace('/^del /', 'del ', 'precio mediano '.$mayor['zona']->deLugar()) }}.
@endif
</p>
@endif
@if ($n)
<section id="lista"><h2>{{ $comb['titulo'] }} en {{ $lugar }}: {{ Formato::grifos($lista->pluck('grifo_id')->unique()->count()) }}</h2>
<form class="bar" method="get" action="#lista" data-auto>
<label>Buscar por nombre o dirección<input name="q" type="search" maxlength="60" value="{{ $texto }}"></label>
<label>Ordenar por<select name="orden"><option value="">Publicado más reciente</option><option value="precio" @selected($orden === 'precio')>Más barato primero</option></select></label>
<label>Publicado<select name="dias"><option value="">En cualquier fecha</option><option value="7" @selected($dias === 7)>En los últimos 7 días</option><option value="30" @selected($dias === 30)>En los últimos 30 días</option></select></label>
<button class="btn aplicar">Aplicar</button>
</form>
<ol>
@forelse ($lista->take($ver) as $p)
@php $mejor = $resumen && ! $p->fuera && $p->precio - $resumen['minimo'] < .005; @endphp
<li @class(['best' => $mejor])><div><b>{{ Consulta::nombreGrifo($p) }}</b><small>{{ implode(', ', array_filter([$p->nombre ? $p->direccion : null, $n < 3 ? $p->distrito : null])) }}</small></div>
<div class="f">@if ($p->etiqueta)<small>{{ $p->etiqueta }}</small>@endif<small @class(['viejo' => $p->viejo])>Publicado el <time datetime="{{ str_replace(' ', 'T', $p->publicado_en) }}-05:00">{{ Formato::fechaHora($p->publicado_en) }}</time> ({{ Formato::hace($p->publicado_en) }})</small>
<a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($p->direccion.', '.$p->distrito.', Perú') }}">Buscar en el mapa</a> <a href="{{ Consulta::urlGrifo($p, $comb['id']) }}">Ver historial</a></div>
<div class="p"><span class="n">{{ Formato::precio($p->precio) }}</span><small @class(['viejo' => $p->fuera])>{{ $p->atipico ? 'Atípico, verifícalo' : ($p->viejo ? 'Precio antiguo' : ($mejor ? 'El más barato' : '+ '.Formato::soles($p->precio - $resumen['minimo']))) }}</small></div></li>
@empty
<li class="vacio"><div>Ningún grifo coincide. Cambia la búsqueda o la fecha.</div></li>
@endforelse
</ol>
@if ($lista->count() > $ver)
<a class="btn" rel="nofollow" href="?{{ http_build_query(array_filter(['q' => $texto, 'orden' => $orden === 'precio' ? 'precio' : null, 'dias' => $dias ?: null]) + ['ver' => $ver + 40]) }}#g{{ $ver }}" data-mas>Ver {{ min(40, $lista->count() - $ver) }} precios más</a>
@endif
<p class="nota">Los precios que se alejan más de 40 % de la mediana de su departamento y los publicados hace más de 30 días se muestran con aviso y no cuentan para los resúmenes.@if ($comb['id'] <= 2) {{ $comb['nombre'] }} reúne gasohol y gasolina; cada precio indica cuál es.@endif</p>
</section>
@endif
@if ($comparacion->count() > 1)
@php $a = (float) $comparacion->first()->r->mediana; $b = (float) $comparacion->last()->r->mediana; @endphp
<section><h2>{{ $n === 3 ? $zona->nombre().' frente a otros distritos de '.$base->lugar() : $comb['titulo'].' por '.$tipo }}</h2>
<p>De la mediana más baja a la más alta. Precios en soles por {{ $comb['unidad'] }}.</p>
<table><thead><tr><th scope="col">{{ ucfirst($tipo) }}</th><th scope="col">Grifos</th><th scope="col">Desde</th><th scope="col">Mediana</th><td class="g"></td></tr></thead><tbody>
@foreach ($comparacion as $f)
<tr @class(['aqui' => $f->zona->id === $zona->id()])><td><a href="{{ Consulta::url($f->zona->ruta, $comb['id']) }}">{{ $f->zona->nombre }}</a></td><td>{{ Formato::num($f->r->grifos) }}</td><td>{{ Formato::precio($f->r->minimo) }}</td><td><span class="n">{{ Formato::precio($f->r->mediana) }}</span></td><td class="g"><div class="tr"><i style="left:{{ $b > $a ? round(($f->r->mediana - $a) / ($b - $a) * 100, 1) : 0 }}%"></i></div></td></tr>
@endforeach
</tbody></table></section>
@endif
</main>
@endsection
