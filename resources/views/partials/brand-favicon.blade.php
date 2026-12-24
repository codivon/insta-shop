{{-- Favicon chain — included in every layout's <head>. A user-uploaded
     favicon (admin → تنظیمات عمومی → برندینگ) always wins; otherwise the
     v0.50.0 Mallona brand defaults ship: SVG mark for modern browsers +
     multi-size ICO (16/32/48) as the classic fallback. --}}
@php $faviconUrl = \App\Support\Branding::faviconUrl(); @endphp
@if ($faviconUrl)
    <link rel="icon" type="image/x-icon" href="{{ $faviconUrl }}">
@else
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
@endif
