{{-- Chybové stránky ve vzhledu webu (audit 1. 12. 2026, V2).
     Záměrně bez databáze, Livewire a sestavených assetů: musí se vykreslit
     i ve chvíli, kdy něco z toho nefunguje (500, 503). --}}
@php
    $errorBrand = rescue(fn () => __('front.seo.brand'), 'ZašukejSi.cz', false);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('code') – @yield('title') | {{ $errorBrand }}</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px 16px;
             font-family:'Poppins',system-ui,-apple-system,'Segoe UI',sans-serif;color:#505050;
             background:linear-gradient(180deg,#FDF1F7 0%,#FFFFFF 60%)}
        .error-card{width:100%;max-width:520px;text-align:center;background:#fff;border-radius:24px;
             padding:48px 28px;box-shadow:0 10px 25px rgba(92,45,98,.12)}
        .error-brand{display:inline-block;font-weight:800;font-size:18px;letter-spacing:.02em;color:#5C2D62;
             text-decoration:none;margin-bottom:28px}
        .error-brand span{color:#DD3888}
        .error-code{font-size:72px;line-height:1;font-weight:800;color:#DD3888;margin:0}
        h1{font-size:24px;line-height:1.3;color:#5C2D62;margin:16px 0 8px}
        p{font-size:15px;line-height:1.6;margin:0 0 28px}
        .error-button{display:inline-flex;align-items:center;justify-content:center;min-height:50px;padding:0 28px;
             border-radius:8px;background:#DD3888;color:#fff;font-weight:600;text-decoration:none}
        .error-button:hover{background:#CA2474}
    </style>
</head>
<body>
    <main class="error-card">
        <a class="error-brand" href="{{ url('/') }}">{{ $errorBrand }}</a>
        <p class="error-code">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a class="error-button" href="{{ url('/') }}">{{ rescue(fn () => __('front.errors.home'), 'Home', false) }}</a>
    </main>
</body>
</html>
