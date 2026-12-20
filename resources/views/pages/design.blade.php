@extends('layouts.app')
@section('title', __('site.seo.design.title'))
@section('meta_description', __('site.seo.design.description'))
@section('body_class', 'page-solid page-design')

@php
    $d = __('site.design');
    $steps = $d['steps'];
    $boardColours = \App\Support\BoardColours::all();
    $layoutSets = [];   // (20 Dec 2026) no layout step any more: the style pictures show each room's general photo
    $i18n = ['step' => $d['step'], 'of' => $d['of'], 'sending' => $d['sending'], 'error' => $d['error'], 'required' => $d['email_required']];
    // (20 Dec 2026) countertop step removed
    $unusedTopSwatch = ['sintered' => 'linear-gradient(135deg,#fff,#e9e9e9 40%,#bdbdbd 41%,#fff 43%,#f2f2f2)', 'marble' => 'linear-gradient(135deg,#f6f3ee,#d9d2c5 45%,#9e9689 47%,#efe9df)', 'granite' => 'radial-gradient(circle at 30% 30%,#7b7b7b,#2c2c2c 60%)', 'board' => 'linear-gradient(135deg,#d9c3a0,#b38c5a)', 'none' => 'repeating-linear-gradient(45deg,#eee 0 4px,#fff 4px 8px)'];
    $sumRows = ['room' => $steps[0], 'style' => $steps[1], 'colour' => $steps[2]];
@endphp

@section('content')
<section class="section design-top">
    <div class="wrap">
        <div class="section-head design-head">
            <span class="eyebrow">{{ $d['eyebrow'] }}</span>
            <h1 class="h2">{{ $d['title'] }}</h1>
            <p class="lead">{{ $d['lead'] }}</p>
        </div>

        <div class="designer">
            <form class="form-card" id="designer" data-steps="{{ json_encode($steps, JSON_UNESCAPED_UNICODE) }}" action="{{ route('design.submit') }}" method="POST" enctype="multipart/form-data" novalidate
                  data-i18n="{{ json_encode($i18n, JSON_UNESCAPED_UNICODE) }}">
                @csrf
                <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                <div class="stepper" aria-hidden="true">@foreach ($steps as $i => $s)<span @class(['is-current' => $i === 0])></span>@endforeach</div>
                <p class="step-label" id="step-label">{{ $d['step'] }} 1 {{ $d['of'] }} {{ count($steps) }} · {{ $steps[0] }}</p>

                {{-- 1. What --}}
                <fieldset class="pane is-active" data-step="0" style="border:0;padding:0;margin:0">
                    <legend class="q">{{ $d['q_room'] }}</legend>
                    <div class="options">
                        @foreach ($d['rooms'] as $key => $label)
                            <div class="opt opt--img opt--room">
                                <input type="radio" name="room" value="{{ $key }}" id="room-{{ $key }}" data-label="{{ $label }}">
                                <label for="room-{{ $key }}"><span class="opt-img">@if (is_file(public_path("images/design/rooms/$key.webp")))<img src="{{ asset("images/design/rooms/$key.webp") }}?v={{ filemtime(public_path("images/design/rooms/$key.webp")) }}" alt="" loading="lazy">@else @include('pages.partials.style-sketch', ['set' => $key, 'style' => 'twotone', 'prefix' => 'rm']) @endif</span><span class="opt-text"><strong>{{ $label }}</strong></span></label>
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                {{-- 2. Style (sample pictures of the chosen room) --}}
                <fieldset class="pane" data-step="1" style="border:0;padding:0;margin:0">
                    <legend class="q">{{ $d['q_style'] }}</legend>
                    <div class="options options--3">
                        @foreach ($d['styles'] as $key => $s)
                            <div class="opt opt--img">
                                <input type="radio" name="style" value="{{ $key }}" id="style-{{ $key }}" data-label="{{ $s['name'] }}">
                                <label for="style-{{ $key }}">
                                    <span class="opt-img">
                                        @foreach (array_keys(\App\Support\DesignPictures::SETS) as $set)
                                            {{-- The chosen layout in this style (a reception counter, a walk-in closet …), when there is a photo of it. --}}
                                            @foreach (array_keys($layoutSets[$set] ?? []) as $lay)
                                                @if ($lp = \App\Support\DesignPictures::layoutUrl($set, $lay, $key))
                                                    <span class="opt-art" data-style-set="{{ $set }}" data-style-layout="{{ $lay }}" hidden><img src="{{ $lp }}" alt="" loading="lazy"></span>
                                                @endif
                                            @endforeach
                                            @php $pic = \App\Support\DesignPictures::url($set, $key); @endphp
                                            <span class="opt-art" data-style-set="{{ $set }}" data-style-layout="" @if ($set !== 'kitchen') hidden @endif>
                                                @if ($pic)
                                                    <img src="{{ $pic }}" alt="" loading="lazy">
                                                @else
                                                    @include('pages.partials.style-sketch', ['set' => $set, 'style' => $key])
                                                @endif
                                            </span>
                                        @endforeach
                                    </span>
                                    <span class="opt-text"><strong>{{ $s['name'] }}</strong><small>{{ $s['text'] }}</small></span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                {{-- 3. Colour: the chosen style on top, the board colours below --}}
                <fieldset class="pane" data-step="2" style="border:0;padding:0;margin:0">
                    <legend class="q">{{ $d['q_colour_step'] }}</legend>
                    <div class="colour-preview" id="colour-thumb" data-preview="{{ route('design.preview') }}" hidden></div>
                    <p class="hint" style="margin:0 0 12px">{{ $d['colour_step_hint'] }}</p>
                    <div class="colour-pick" data-colour-pick>
                        <div class="cp-tabs" data-cp-groups>
                            <button type="button" class="filter filter--sm" data-group="all" aria-pressed="false">{{ __('site.colours.finishes.all') }}</button>
                            @foreach (__('site.colours.tabs') as $g => $glabel)
                                <button type="button" class="filter filter--sm" data-group="{{ $g }}" aria-pressed="{{ $g === 'board' ? 'true' : 'false' }}">{{ $glabel }}</button>
                            @endforeach
                        </div>
                        <div class="cp-tabs cp-tabs--finish" data-cp-finishes>
                            @foreach (__('site.colours.finishes') as $f => $flabel)
                                <button type="button" class="filter filter--sm" data-cfinish="{{ $f }}" aria-pressed="{{ $f === 'all' ? 'true' : 'false' }}">{{ $flabel }}</button>
                            @endforeach
                        </div>
                        <div class="cp-grid">
                            <div class="cp" data-group="any" data-cfinish="any">
                                <input type="radio" name="colour" value="advise" id="colour-advise" data-label="{{ $d['colour_advise'] }}">
                                <label for="colour-advise"><i class="cp-chip cp-chip--advise" aria-hidden="true">?</i><b>{{ $d['colour_advise'] }}</b></label>
                            </div>
                            @foreach ($boardColours as $code => $col)
                                @php $cname = $col['name'].($col['finish'] === 'gloss' && ! str_contains($col['name'], 'Gloss') ? ' Gloss' : ''); @endphp
                                <div class="cp" data-group="{{ $col['group'] }}" data-cfinish="{{ $col['finish'] }}">
                                    <input type="radio" name="colour" value="{{ $code }}" id="colour-{{ $loop->index }}" data-label="{{ $cname }}{{ $col['group'] === 'hpl' ? ' · HPL' : '' }}">
                                    <label for="colour-{{ $loop->index }}" title="{{ $cname }} · {{ $code }}"><i class="cp-chip @if ($col['finish'] === 'gloss') is-gloss @endif" style="background:{{ $col['hex'] }}">@if (! empty($col['image']))<img src="{{ asset($col['image']) }}" alt="" loading="lazy">@endif</i><b>{{ $cname }}</b><small>{{ $code }}</small></label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </fieldset>

                {{-- 4. E-mail: the design is sent there --}}
                <fieldset class="pane" data-step="3" style="border:0;padding:0;margin:0">
                    <legend class="q">{{ $d['q_email'] }}</legend>
                    <p class="email-why">@include('partials.icon', ['name' => 'mail']) <span>{{ $d['email_why'] }}</span></p>
                    <div class="field"><label for="email">{{ $d['email_label'] }} *</label><input id="email" name="email" type="email" inputmode="email" autocomplete="email" maxlength="150" placeholder="name@example.com" required></div>
                    <div class="field-row">
                        <div class="field"><label for="name">{{ $d['name_opt'] }}</label><input id="name" name="name" autocomplete="name" maxlength="150"></div>
                        <div class="field"><label for="mobile">{{ $d['mobile_opt'] }}</label><input id="mobile" name="mobile" type="tel" inputmode="tel" autocomplete="tel" placeholder="09XX XXX XXXX" maxlength="40"></div>
                    </div>
                    {{-- On phones the side summary is hidden: show the choices here before sending. --}}
                    <div class="review" id="review" hidden><p class="subq">{{ $d['summary'] }}</p><dl></dl></div>
                    <p class="hint">{{ $d['consent'] }}</p>
                    <div class="alert alert--err" id="form-error" role="alert" hidden></div>
                </fieldset>

                <div class="pane-nav">
                    <button type="button" class="btn btn--line" data-back hidden>{{ $d['back'] }}</button>
                    <button type="button" class="skip" data-skip>{{ $d['skip'] }}</button>
                    <span class="spacer"></span>
                    <button type="button" class="btn btn--primary" data-next>{{ $d['next'] }} <span class="arrow">@include('partials.icon', ['name' => 'arrow'])</span></button>
                    <button type="submit" class="btn btn--gold btn--lg" data-submit hidden>@include('partials.icon', ['name' => 'mail']) {{ $d['submit_design'] }}</button>
                </div>

                <div class="done" id="done" hidden>
                    <span class="big-check">@include('partials.icon', ['name' => 'check'])</span>
                    <h2>{{ $d['done_title'] }}</h2>
                    <p data-done-mailed>{!! str_replace(':email', '<strong data-done-email></strong>', e($d['done_text'])) !!}</p>
                    <p class="done-junk" data-done-junk>{{ $d['done_junk'] }}</p>
                    <p data-done-nomail hidden>{{ $d['done_nomail'] }}</p>
                    <div style="display:flex;flex-wrap:wrap;gap:10px;justify-content:center">
                        <a href="#" class="btn btn--line" data-done-link hidden>{{ $d['done_see'] }}</a>
                        <a href="tel:+63{{ ltrim(preg_replace('/\D+/', '', config('company.call_number')), '0') }}" class="btn btn--primary">@include('partials.icon', ['name' => 'phone']) {{ config('company.call_number') }}</a>
                        <a href="{{ config('company.messenger_url') }}" target="_blank" rel="noopener" class="btn btn--line">@include('partials.icon', ['name' => 'messenger']) Messenger</a>
                    </div>
                </div>
            </form>

            {{-- Summary of the choices (desktop only; on phones they are shown on the last step) --}}
            <aside class="summary" aria-live="polite">
                <h3>{{ $d['summary'] }}</h3>
                <div class="sum-thumb" id="sum-thumb" hidden></div>
                <p class="sum-empty" id="sum-empty">{{ $d['summary_empty'] }}</p>
                <dl id="summary-list">
                    @foreach ($sumRows as $k => $label)
                        <div data-sum="{{ $k }}" hidden><dt>{{ $label }}</dt><dd></dd></div>
                    @endforeach
                </dl>
                <div class="contact-mini">
                    <span>{{ __('site.quote.or_title') }}</span>
                    <a href="tel:+63{{ ltrim(preg_replace('/\D+/', '', config('company.call_number')), '0') }}">@include('partials.icon', ['name' => 'phone']) {{ config('company.call_number') }}</a>
                    <a href="{{ config('company.messenger_url') }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'messenger']) Messenger</a>
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/design.js') }}?v={{ filemtime(public_path('js/design.js')) }}" defer></script>
@endpush
