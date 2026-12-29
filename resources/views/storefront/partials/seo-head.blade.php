@php
    $storeName = $company->name ?? 'Padhi Cell Point';
    $finalTitle = $seoTitle ?? ($storeName . ' — Mobiles, Used Phones & Certified Repair Center');
    $finalDesc = $seoDescription ?? ('Shop genuine smartphones, Apple iPhones, Samsung Galaxy, OnePlus 5G, certified used mobiles, instant sell quotes & 30-minute phone repair at ' . $storeName . '.');
    $finalRobots = $seoRobots ?? 'index, follow';
    $finalUrl = $seoCanonical ?? url()->current();
    $finalImage = $seoImage ?? asset('images/padhi-logo.webp');
    $ga4Id = trim((string) (($company->ga4_measurement_id ?? '') ?: config('services.analytics.ga4_id', '')));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#131921">
    <title>{{ $finalTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($finalDesc), 160) }}">
    <meta name="robots" content="{{ $finalRobots }}">
    <link rel="canonical" href="{{ $finalUrl }}">

    <!-- Open Graph / WhatsApp / Social Preview -->
    <meta property="og:locale" content="en_IN">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:site_name" content="{{ $storeName }}">
    <meta property="og:title" content="{{ $finalTitle }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($finalDesc), 160) }}">
    <meta property="og:url" content="{{ $finalUrl }}">
    <meta property="og:image" content="{{ $finalImage }}">

    <!-- Twitter / X Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $finalTitle }}">
    <meta name="twitter:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($finalDesc), 160) }}">
    <meta name="twitter:image" content="{{ $finalImage }}">

    <!-- Brand Favicons -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/padhi-favicon.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"></noscript>

    @if(!empty($seoJsonLd))
        <script type="application/ld+json">{!! json_encode($seoJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif

    @if($ga4Id !== '')
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){ dataLayer.push(arguments); }
            var pcpConsent = null;
            try { pcpConsent = localStorage.getItem('pcp_cookie_consent'); } catch (e) {}
            gtag('consent', 'default', {
                'analytics_storage': pcpConsent === 'essential' ? 'denied' : 'granted',
                'ad_storage': 'denied'
            });
            gtag('js', new Date());
            gtag('config', '{{ $ga4Id }}');
            @if(session('track_event'))
                gtag('event', @json(session('track_event.name')), @json(session('track_event.params', [])));
            @endif
        </script>
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($ga4Id) }}"></script>
    @endif
</head>
