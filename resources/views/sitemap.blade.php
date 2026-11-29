{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($entri as $e)
    <url>
        <loc>{{ $e['loc'] }}</loc>
@isset($e['lastmod'])
        <lastmod>{{ $e['lastmod'] }}</lastmod>
@endisset
@isset($e['changefreq'])
        <changefreq>{{ $e['changefreq'] }}</changefreq>
@endisset
@isset($e['priority'])
        <priority>{{ $e['priority'] }}</priority>
@endisset
    </url>
@endforeach
</urlset>
