{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($partes as $p)
<sitemap><loc>{{ url("sitemap-{$p}.xml") }}</loc></sitemap>
@endforeach
</sitemapindex>
