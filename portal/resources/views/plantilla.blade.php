@php use App\Sitio\Formato; $v = fn ($f) => asset($f).'?'.substr(md5_file(public_path($f)), 0, 8); @endphp
<!DOCTYPE html>
<html lang="es-PE">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $titulo }} | {{ config('combustible.sitio') }}</title>
<meta name="description" content="{{ $descripcion }}">
@if (! empty($canonica))<link rel="canonical" href="{{ $canonica }}">@endif

<meta name="robots" content="{{ ! empty($indexar) ? 'index,follow' : 'noindex,follow' }}">
<meta property="og:title" content="{{ $titulo }}">
<meta property="og:description" content="{{ $descripcion }}">
<meta property="og:type" content="website">
<meta property="og:locale" content="es_PE">
<meta name="theme-color" content="#c8102e">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="preload" href="{{ asset('fuentes/barlow-condensed-700.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('fuentes/barlow-400.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ $v('css/sitio.css') }}">
<script src="{{ $v('js/sitio.js') }}" defer></script>
@stack('cabeza')
</head>
<body @class(['hist' => ($vista ?? null) === 'historial'])>
<a class="saltar" href="#contenido">Ir al contenido</a>
<div class="w top">
<a class="marca" href="/">{{ config('combustible.sitio') }}</a>
<nav class="tabs" aria-label="Secciones">
<a href="{{ isset($zona) ? App\Sitio\Consulta::url($zona, $comb['id']) : '/' }}" @if (($vista ?? null) === 'precios') aria-current="page" @endif>Precios</a>
<a href="{{ isset($zona) ? App\Sitio\Consulta::url($zona, $comb['id'], 'historial') : '/historial' }}" @if (($vista ?? null) === 'historial') aria-current="page" @endif>Historial</a>
</nav>
</div>
@if (! empty($atrasado))
<p class="aviso" role="status"><span class="w">Los precios pueden estar desactualizados: hace más de {{ config('combustible.horas_aviso') }} horas que no se pudo revisar el archivo de Osinergmin.</span></p>
@endif
@yield('cuerpo')
<footer class="w">
@if (! empty($ultima))
<p>Archivo de Osinergmin del {{ Formato::fechaHora($ultima->archivo_en) }}. La fecha de publicación es el día y la hora en que el grifo declaró ese precio. Confírmalo en el surtidor.</p>
@endif
<p>Sitio independiente, sin relación con Osinergmin, con el Estado ni con las marcas de grifos. Fuente: <a href="{{ config('combustible.pagina') }}" rel="noopener">Osinergmin, registros de últimos precios</a>. También puedes consultar <a href="{{ config('combustible.facilito') }}" rel="noopener">Facilito</a>, el servicio oficial.</p>
<nav class="pie" aria-label="Información">
<a href="/metodologia">De dónde salen estos precios</a>
<a href="/guias/tipos-de-combustible">Tipos de combustible</a>
<a href="/guias/fecha-de-un-precio">Fecha de un precio</a>
<a href="/guias/reportar-un-precio">Reportar un precio</a>
<a href="/contacto">Contacto y errores</a>
<a href="/privacidad">Privacidad</a>
<a href="/terminos">Términos</a>
</nav>
</footer>
</body>
</html>
