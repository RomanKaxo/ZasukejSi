@extends('layouts.app')

@section('title', $profile->display_name . ' - ' . __('front.profiles.detail'))
@section('meta_description', \App\Support\Seo::excerpt(collect([$profile->display_name, $profile->city, $profile->about])->filter()->implode(' · ')) ?? __('front.seo.description'))
@section('og_type', 'profile')
@if($seoProfileImage = $profile->getFirstImageUrl('medium'))
@section('og_image', $seoProfileImage)
@endif

@section('content')
<x-profile-detail :profile="$profile" />
@endsection