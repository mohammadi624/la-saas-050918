@php
    $__seoMeta = null;
    try {
        if (app()->bound(\Sazeh\Core\Seo\SeoManager::class)) {
            $__seoOverrides = [];
            foreach (['seoTitle', 'seoDescription', 'seoKeywords', 'seoCanonical', 'seoImage', 'seoRobots', 'seoOgType', 'seoSchema'] as $__ok) {
                if (isset($$__ok)) {
                    $__seoOverrides[$__ok] = $$__ok;
                }
            }
            $__seoMeta = app(\Sazeh\Core\Seo\SeoManager::class)->metaPayload($__seoOverrides);
        }
    } catch (\Throwable) {
    }
@endphp
@if(is_array($__seoMeta))
    @if($__seoMeta['description'] !== '')
        <meta name="description" content="{{ $__seoMeta['description'] }}">
    @endif
    @if($__seoMeta['keywords'] !== '')
        <meta name="keywords" content="{{ $__seoMeta['keywords'] }}">
    @endif
    <meta name="robots" content="{{ $__seoMeta['robots'] }}">
    <link rel="canonical" href="{{ $__seoMeta['canonical'] }}">
    @if($__seoMeta['image'] !== '')
        <link rel="icon" href="{{ $__seoMeta['image'] }}">
    @endif
    <meta property="og:locale" content="{{ $__seoMeta['locale'] }}">
    <meta property="og:type" content="{{ $__seoMeta['ogType'] }}">
    <meta property="og:site_name" content="{{ $__seoMeta['siteName'] }}">
    <meta property="og:title" content="{{ $__seoMeta['title'] }}">
    @if($__seoMeta['description'] !== '')
        <meta property="og:description" content="{{ $__seoMeta['description'] }}">
    @endif
    <meta property="og:url" content="{{ $__seoMeta['canonical'] }}">
    @if($__seoMeta['image'] !== '')
        <meta property="og:image" content="{{ $__seoMeta['image'] }}">
    @endif
    <meta name="twitter:card" content="{{ $__seoMeta['image'] !== '' ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $__seoMeta['title'] }}">
    @if($__seoMeta['description'] !== '')
        <meta name="twitter:description" content="{{ $__seoMeta['description'] }}">
    @endif
    @if($__seoMeta['image'] !== '')
        <meta name="twitter:image" content="{{ $__seoMeta['image'] }}">
    @endif
    @foreach($__seoMeta['schemas'] as $__schemaItem)
        <script type="application/ld+json">{!! json_encode($__schemaItem, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endforeach
@endif
