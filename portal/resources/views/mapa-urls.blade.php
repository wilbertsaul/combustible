{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($urls as [$url, $fecha])
<url><loc>{{ $url }}</loc>@if ($fecha)<lastmod>{{ str_replace(' ', 'T', $fecha) }}-05:00</lastmod>@endif</url>
@endforeach
</urlset>
