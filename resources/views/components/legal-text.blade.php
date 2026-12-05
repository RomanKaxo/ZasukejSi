@props(['key'])
{{-- Právní text z config/legal.php + odkazy na podmínky (audit 1. 12. 2026, K3). --}}
<span data-legal="{{ $key }}" @if(\App\Support\Legal::isPlaceholder($key)) data-legal-placeholder @endif>{{ \App\Support\Legal::text($key) }}</span>
@php($legalLinks = \App\Support\Legal::links())
@if($legalLinks)
    <span class="legal-links">
        @foreach($legalLinks as $legalLink)
            <a href="{{ $legalLink['url'] }}" target="_blank" rel="noopener" class="underline">{{ $legalLink['label'] }}</a>@if(! $loop->last) · @endif
        @endforeach
    </span>
@endif
