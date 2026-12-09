{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
@foreach ($urls as $url => $changed)
@php
    $district = preg_match('#/districts/([a-z-]+)$#', $url, $m) ? (\App\Services\ReferencePages::media()[$m[1]] ?? null) : null;
    $images = $district ? collect([$district['hero'] ?? null])->merge(collect($district['places'] ?? [])->pluck('image'))->filter()->pluck('src')->unique() : collect();
@endphp
  <url><loc>{{ $url }}</loc>@if ($changed)<lastmod>{{ $changed->toAtomString() }}</lastmod>@endif @foreach ($images as $src)<image:image><image:loc>{{ \App\Services\PublicPage::absolute($src) }}</image:loc></image:image>@endforeach</url>
@endforeach
</urlset>
