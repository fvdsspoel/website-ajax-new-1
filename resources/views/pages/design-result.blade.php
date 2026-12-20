@extends('layouts.app')
@section('title', __('site.design.result_eyebrow').' | Ajax Trading Corporation')
@section('meta_description', __('site.design.result_lead'))
@section('body_class', 'page-solid page-design-result')
@push('head')
    {{-- A visitor's own design page: never in Google. --}}
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
@php
    $call = config('company.call_number');
    $tel = 'tel:+63'.ltrim(preg_replace('/\D+/', '', $call), '0');
@endphp
<section class="section design-result" style="padding-top:calc(var(--head) + 28px)">
    <div class="wrap">
        <div class="result-grid">
            <div>
                <span class="eyebrow">{{ __('site.design.result_eyebrow') }}</span>
                <h1 class="h2 result-title">{{ __('site.design.result_title') }}</h1>
                <p class="lead">{{ __('site.design.result_lead') }}</p>
                <figure class="result-pic">
                    <img src="{{ $drawing }}" alt="{{ $l['style'] }} {{ $l['room'] }}">
                    @if ($colourInfo)
                        <figcaption class="colour-preview-tag"><i class="cp-chip @if ($colourInfo['finish'] === 'gloss') is-gloss @endif" style="background:{{ $colourInfo['hex'] }}">@if (! empty($colourInfo['image']))<img src="{{ asset($colourInfo['image']) }}" alt="">@endif</i> {{ $colourInfo['name'] }}</figcaption>
                    @endif
                </figure>
                @if ($boardPhoto)
                    <p class="subq" style="margin:18px 0 8px">{{ __('site.design.result_board', ['name' => $colourInfo['name'] ?? '']) }}</p>
                    <figure class="result-pic result-pic--board"><img src="{{ $boardPhoto }}" alt="{{ $colourInfo['name'] ?? '' }}" loading="lazy"></figure>
                @elseif ($picture)
                    <p class="subq" style="margin:18px 0 8px">{{ __('site.design.result_photo') }}</p>
                    <figure class="result-pic result-pic--photo"><img src="{{ $picture }}" alt="" loading="lazy"></figure>
                @endif
                <p class="hint">{{ __('site.design.result_sample') }}</p>
                <dl class="result-list">
                    <div><dt>{{ __('site.design.steps.0') }}</dt><dd>{{ $l['room'] }}</dd></div>
                    @if ($l['style'])<div><dt>{{ __('site.design.steps.1') }}</dt><dd>{{ $l['style'] }}</dd></div>@endif
                    @if ($l['colour_name'])<div><dt>{{ __('site.design.steps.2') }}</dt><dd>{{ $l['colour_name'] }}</dd></div>@endif
                </dl>
                <div style="margin-top:22px">@include('pages.partials.home-visit', ['compact' => true])</div>
            </div>
            <aside class="result-help">
                <h2>{{ __('site.design.result_help_title') }}</h2>
                <p>{{ __('site.design.result_help_text') }}</p>
                <div class="result-actions">
                    <a href="{{ $tel }}" class="btn btn--gold btn--lg">@include('partials.icon', ['name' => 'phone']) {{ $call }}</a>
                    <a href="{{ config('company.messenger_url') }}" target="_blank" rel="noopener" class="btn btn--primary">@include('partials.icon', ['name' => 'messenger']) Messenger</a>
                    <a href="viber://chat?number=%2B{{ config('company.viber_number') }}" class="btn btn--line">@include('partials.icon', ['name' => 'viber']) Viber</a>
                </div>
                <p class="result-measure">@include('partials.icon', ['name' => 'ruler']) <span>{{ __('site.design.result_measure') }}</span></p>
                <a href="{{ route('design') }}" class="link-arrow">{{ __('site.design.result_again') }} @include('partials.icon', ['name' => 'arrow'])</a>
            </aside>
        </div>
    </div>
</section>
@endsection
