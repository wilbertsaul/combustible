@php
$lista = [['Perú', url('/')]];
foreach ($zona->camino as $z) { $lista[] = [$z->nombre, url($z->ruta)]; }
if ($grifo) { $lista[] = [App\Sitio\Consulta::nombreGrifo($grifo), $canonica]; }
$datos = [];
if (count($lista) > 1) {
    $datos[] = ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(fn ($x, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $x[0], 'item' => $x[1]], $lista, array_keys($lista))];
} else {
    $datos[] = ['@type' => 'WebSite', 'name' => config('combustible.sitio'), 'url' => url('/')];
}
if ($grifo) {
    $datos[] = ['@type' => 'GasStation', 'name' => App\Sitio\Consulta::nombreGrifo($grifo), 'url' => $canonica,
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => $grifo->direccion, 'addressLocality' => $zona->nombre(), 'addressRegion' => $zona->camino[0]->nombre, 'addressCountry' => 'PE']];
}
@endphp
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => $datos], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
