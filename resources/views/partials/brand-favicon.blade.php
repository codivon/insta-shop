{{-- User-uploaded favicon (admin → تنظیمات عمومی). Included in every layout's <head>. --}}
@php $faviconUrl = \App\Support\Branding::faviconUrl(); @endphp
@if ($faviconUrl)
    <link rel="icon" type="image/x-icon" href="{{ $faviconUrl }}">
@endif
