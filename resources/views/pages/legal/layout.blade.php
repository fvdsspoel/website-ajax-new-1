@extends('layouts.app')
@section('title', $title.' | Ajax Trading Corporation')
@section('meta_description', $description)

@section('content')
<section class="page-hero">
    <div class="wrap">
        <span class="eyebrow">Ajax Trading Corporation</span>
        <h1>{{ $title }}</h1>
        <p class="lead">Effective 4 December 2026</p>
    </div>
</section>
<section class="section">
    <div class="wrap legal-text" style="max-width:820px">
        @yield('legal')
        <h2>Contact</h2>
        <p>Ajax Trading Corporation<br>{{ config('company.address') }}<br>Office: {{ config('company.office_address') }}<br>
            E-mail: <a href="mailto:{{ config('company.email') }}">{{ config('company.email') }}</a><br>
            Phone: {{ config('company.phone_primary') }} / {{ config('company.phone_secondary') }}</p>
        <p><a href="{{ route('legal.terms') }}">Terms of Service</a> · <a href="{{ route('legal.privacy') }}">Privacy Policy</a></p>
    </div>
</section>
<style>
.legal-text h2{font-size:1.25rem;margin:2rem 0 .5rem}.legal-text p,.legal-text li{line-height:1.7}.legal-text ul{padding-left:1.25rem;list-style:disc}
</style>
@endsection
