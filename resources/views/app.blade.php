<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if(request()->routeIs('obs.*')) style="background: transparent !important;" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title inertia>{{ $seo['title'] ?? 'TournaX' }}</title>
    @include('layouts.partials.favicon')
    @unless(request()->is('organizer', 'organizer/*', 'player', 'player/*', 'portal', 'portal/*', 'obs', 'obs/*'))
        @include('layouts.partials.gtm')
    @endunless

    @if(!empty($seo['description']))
        <meta name="description" content="{{ $seo['description'] }}" data-seo-managed="description">
    @endif
    @if(!empty($seo['canonical']))
        <link rel="canonical" href="{{ $seo['canonical'] }}" data-seo-managed="canonical">
    @endif
    @if(!empty($seo))
        <meta property="og:site_name" content="TournaX" data-seo-managed="og:site_name">
        <meta property="og:type" content="{{ $seo['ogType'] ?? 'website' }}" data-seo-managed="og:type">
        <meta property="og:title" content="{{ $seo['title'] ?? 'TournaX' }}" data-seo-managed="og:title">
        @if(!empty($seo['description']))
            <meta property="og:description" content="{{ $seo['description'] }}" data-seo-managed="og:description">
            <meta name="twitter:description" content="{{ $seo['description'] }}" data-seo-managed="twitter:description">
        @endif
        @if(!empty($seo['canonical']))
            <meta property="og:url" content="{{ $seo['canonical'] }}" data-seo-managed="og:url">
        @endif
        @if(!empty($seo['image']))
            <meta property="og:image" content="{{ $seo['image'] }}" data-seo-managed="og:image">
            <meta name="twitter:card" content="summary_large_image" data-seo-managed="twitter:card">
            <meta name="twitter:image" content="{{ $seo['image'] }}" data-seo-managed="twitter:image">
        @else
            <meta name="twitter:card" content="summary" data-seo-managed="twitter:card">
        @endif
        <meta name="twitter:title" content="{{ $seo['title'] ?? 'TournaX' }}" data-seo-managed="twitter:title">
        @if(!empty($seo['schema']))
            <script type="application/ld+json" id="tx-jsonld-schema">{!! json_encode($seo['schema'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endif
    @endif

    <!-- Google Fonts: Plus Jakarta Sans (UI) · Outfit (display) · JetBrains Mono (codes) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Outfit:wght@500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Scripts and Styles -->
    @vite(['resources/js/app.js', 'resources/css/app.css'])
    @inertiaHead
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body
    @if(request()->routeIs('obs.*'))
        class="bg-transparent text-slate-100 font-sans antialiased" style="background: transparent !important;"
    @else
        class="bg-slate-950 text-slate-100 font-sans antialiased selection:bg-orange-500 selection:text-white"
    @endif
>
    @inertia
</body>
</html>
