{{-- (20 December 2026, Sir Ferdinand) The home visit: our designers measure, advise and bring samples; the fee is
     deducted from the total when the client orders. $compact: the small card (contact page, design page). --}}
@php $hv = __('site.home_visit'); @endphp
@if (! empty($compact))
    <div class="hv-card" data-reveal>
        <span class="eyebrow">{{ $hv['eyebrow'] }}</span>
        <h3>{{ $hv['title'] }}</h3>
        <p>{{ $hv['text'] }}</p>
        <p class="hv-fee">@include('partials.icon', ['name' => 'check']) <span>{{ $hv['fee'] }}</span></p>
        <a href="{{ route('quote.create') }}?visit=1#quote-form" class="btn btn--primary btn--block">@include('partials.icon', ['name' => 'ruler']) {{ $hv['cta'] }}</a>
    </div>
@else
    <section class="section section--tight">
        <div class="wrap">
            <div class="hv" data-reveal>
                <figure class="hv-pic"><img src="{{ asset('images/factory/sample-case.webp') }}" alt="" loading="lazy"></figure>
                <div class="hv-body">
                    <span class="eyebrow">{{ $hv['eyebrow'] }}</span>
                    <h2>{{ $hv['title'] }}</h2>
                    <p class="lead">{{ $hv['text'] }}</p>
                    <ul class="hv-points">
                        @foreach ($hv['points'] as $pt)<li>@include('partials.icon', ['name' => 'check']) {{ $pt }}</li>@endforeach
                    </ul>
                    <p class="hv-fee">@include('partials.icon', ['name' => 'sparkle']) <span>{{ $hv['fee'] }}</span></p>
                    <a href="{{ route('quote.create') }}?visit=1#quote-form" class="btn btn--primary btn--lg">@include('partials.icon', ['name' => 'ruler']) {{ $hv['cta'] }}</a>
                </div>
            </div>
        </div>
    </section>
@endif
