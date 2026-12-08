<!DOCTYPE html>
@php
    $siteName = $siteSettings['site_name'] ?? config('app.name');
    $primaryColor = $siteSettings['primary_color'] ?? '35ad4e';
    $secondaryColor = $siteSettings['secondary_color'] ?? '20231f';
    $primaryColor = preg_match('/^[A-Fa-f0-9]{6}$/', $primaryColor) ? $primaryColor : '35ad4e';
    $secondaryColor = preg_match('/^[A-Fa-f0-9]{6}$/', $secondaryColor) ? $secondaryColor : '20231f';
    $faviconPath = $siteSettings['favicon_path'] ?? 'images/nova-hospitality-logo.jpg';
    $analyticsId = $siteSettings['google_analytics_id'] ?? '';
@endphp
<html lang="{{ $siteSettings['default_language'] ?? config('app.locale') }}" style="--green: #{{ $primaryColor }}; --green-deep: #{{ $primaryColor }}; --ink: #{{ $secondaryColor }};">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#171a19">
    <meta name="description" content="{{ $siteSettings['meta_description'] ?? $siteSettings['site_description'] ?? 'Nova Hospitality — a new place to slow down, feel at home, and make every stay memorable. Discover our vision for thoughtful hospitality in Kawasoti, Nepal.' }}">
    @if (! empty($siteSettings['meta_keywords']))
        <meta name="keywords" content="{{ $siteSettings['meta_keywords'] }}">
    @endif
    <meta property="og:title" content="{{ $siteSettings['meta_title'] ?? $siteSettings['site_title'] ?? $siteName }}">
    <meta property="og:description" content="{{ $siteSettings['meta_description'] ?? $siteSettings['site_description'] ?? '' }}">
    <title>@yield('title', $siteSettings['site_title'] ?? $siteName.' — A New Chapter in Hospitality')</title>
    <link rel="icon" href="{{ asset($faviconPath) }}">
    @if (preg_match('/^(G-[A-Z0-9]+|UA-[0-9]+-[0-9]+)$/i', $analyticsId))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($analyticsId) }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', @json($analyticsId));
        </script>
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <x-navbar :site-settings="$siteSettings" />
    <main id="main-content">
        @yield('content')
    </main>
    <x-footer :site-settings="$siteSettings" />
</body>
</html>
