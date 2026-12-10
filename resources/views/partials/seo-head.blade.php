{{--
    seo-head (v0.33.0) — the single <head> SEO block of every public page.
    Included from layouts/storefront, layouts/customer and landing.

    $seo (optional, from render()->layoutData(['seo' => ...])):
      ['title' => ..., 'description' => ..., 'canonical' => ...,
       'robots' => 'noindex, follow', 'schema' => '@@array-ld@@']
    When absent, sensible per-route defaults resolve from تنظیمات سئو.
    Also injects: webmaster verification metas, Google Analytics/GTM
    + JSON-LD structured data. («مجوزها» HTML snippets moved to the
    footer — partials/trust-badges — in v0.34.0.)
--}}
@php
    $seoPage = $seo ?? [];
    $seoSiteName = \App\Support\Seo::siteName();

    // robots meta — explicit value wins; internal app pages get noindex
    $seoRoute = request()->route()?->getName() ?? '';
    $seoInternalRoutes = ['shop.cart', 'shop.checkout', 'shop.orders', 'shop.orders.show', 'shop.favorites', 'shop.profile', 'shop.addresses', 'shop.login', 'shop.payment.go', 'shop.payment.result', 'shop.payment.callback'];
    $seoRobots = $seoPage['robots'] ?? (\App\Support\Seo::noindexInternal() && in_array($seoRoute, $seoInternalRoutes, true) ? 'noindex, follow' : 'index, follow');

    $seoTitle = $seoPage['title'] ?? null;
    $seoDescription = $seoPage['description'] ?? \App\Support\Seo::home()['description'];
    $seoCanonical = $seoPage['canonical'] ?? url()->current();
    $seoImage = \App\Support\Seo::ogImage();
    $seoAnalytics = \App\Support\Seo::analyticsId();
@endphp

<meta name="robots" content="{{ $seoRobots }}">
@unless(empty($seoDescription))
    <meta name="description" content="{{ $seoDescription }}">
@endunless
<link rel="canonical" href="{{ $seoCanonical }}">

{{-- Open Graph + Twitter cards --}}
<meta property="og:site_name" content="{{ $seoSiteName }}">
<meta property="og:locale" content="fa_IR">
<meta property="og:type" content="{{ $seoPage['og_type'] ?? 'website' }}">
<meta property="og:title" content="{{ $seoTitle ?? $seoSiteName }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $seoCanonical }}">
@if ($seoImage !== '')
    <meta property="og:image" content="{{ $seoImage }}">
@endif
<meta name="twitter:card" content="{{ $seoImage !== '' ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $seoTitle ?? $seoSiteName }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
@if ($seoImage !== '')
    <meta name="twitter:image" content="{{ $seoImage }}">
@endif

{{-- ownership verification (تأیید مالکیت — تنظیمات سئو) --}}
@foreach (\App\Support\Seo::webmasterMetas() as $seoMetaName => $seoMetaContent)
    <meta name="{{ $seoMetaName }}" content="{{ $seoMetaContent }}">
@endforeach

{{-- Google Analytics / Tag Manager --}}
@if (str_starts_with($seoAnalytics, 'GTM-'))
    <script>dataLayer = window.dataLayer || [];</script>
    <script async src="https://www.googletagmanager.com/gtm.js?id={{ $seoAnalytics }}"></script>
@elseif (str_starts_with($seoAnalytics, 'G-'))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $seoAnalytics }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '{{ $seoAnalytics }}');
    </script>
@elseif ($seoAnalytics !== '' && str_contains($seoAnalytics, 'google-analytics.com'))
    {{-- a pasted <script> snippet — printed verbatim (admin-only input) --}}
    {!! preg_match('/<script/i', $seoAnalytics) ? $seoAnalytics : '' !!}
@endif

{{-- JSON-LD structured data --}}
@if (\App\Support\Seo::schemaEnabled())
    @if (! empty($seoPage['schema']))
        <script type="application/ld+json">{!! $seoPage['schema'] !!}</script>
    @else
        @php
            $seoHome = \App\Support\Seo::home();
            $seoLd = [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => $seoSiteName,
                'url' => url('/'),
                'description' => $seoHome['description'],
            ];
            $seoLdOrg = [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => $seoSiteName,
                'url' => url('/'),
            ];
        @endphp
        <script type="application/ld+json">{!! json_encode($seoLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
        <script type="application/ld+json">{!! json_encode($seoLdOrg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endif
@endif

{{-- «مجوزها» HTML snippets are NOT injected here anymore — since v0.34.0
     every license (image and HTML) renders in the public footer via
     partials/trust-badges. Webmaster verification metas come from
     تنظیمات سئو (Seo::webmasterMetas) above. --}}
