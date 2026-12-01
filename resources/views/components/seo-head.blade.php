{{-- SEO a sdílení (audit 1. 12. 2026, Z4): popis, kanonická adresa,
     jazykové verze, Open Graph a Twitter. Stránky mohou přepsat
     @section('meta_description'), @section('og_image'), @section('og_type'). --}}
@php
    $seoTitle = trim($__env->yieldContent('title', __('front.title'))).' | '.\App\Support\Seo::brand();
    $seoDescription = trim($__env->yieldContent('meta_description')) ?: __('front.seo.description');
    $seoCanonical = \App\Support\Seo::canonical();
    $seoImage = trim($__env->yieldContent('og_image')) ?: asset('images/header.jpg');
    $seoType = trim($__env->yieldContent('og_type')) ?: 'website';
@endphp
<meta name="description" content="{{ $seoDescription }}">
@if(\App\Support\Seo::noindex(request()))
<meta name="robots" content="noindex, nofollow">
@else
<link rel="canonical" href="{{ $seoCanonical }}">
@foreach(\App\Support\Seo::alternates() as $hreflang => $href)
<link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $href }}">
@endforeach
@endif
<meta property="og:site_name" content="{{ \App\Support\Seo::brand() }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $seoCanonical }}">
<meta property="og:type" content="{{ $seoType }}">
<meta property="og:image" content="{{ $seoImage }}">
<meta property="og:locale" content="{{ \App\Support\Seo::ogLocale() }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">
