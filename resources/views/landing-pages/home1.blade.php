@extends('layouts.app')

@section('meta_robots', 'noindex, follow')
@section('title', $welcomeContent->seo_title ?? 'Kevin Thompson Ph.D. Consulting')
@if(!empty($welcomeContent->seo_description))
    @section('meta_description', $welcomeContent->seo_description)
@endif

@push('styles')
    <link rel="preload" as="image" href="/img/frontend/vision.webp">
    <link rel="stylesheet" href="/css/frontend/landing.css">
    <link rel="stylesheet" href="/css/frontend/home1.css">
@endpush

@section('content')
    @php
        $intro = $welcomeContent->hero_p1 ?? null;
        $original = 'We help hardware-development organizations reduce development risk and shorten time-to-market by applying Agile principles to prototype-driven learning, early system integration, and risk-focused development.';
        $portrait = $welcomeContent->principal_portrait_enabled ?? true;
        $portraitSrc = !empty($welcomeContent->principal_portrait_image)
            ? Storage::url($welcomeContent->principal_portrait_image)
            : '/img/frontend/Dr.%20Kevin%20Thompson.webp';
        $contact = $welcomeContent->hero_cta_secondary_link ?? route('contact');
    @endphp
    <section id="hero" class="cinema" aria-label="Agile hardware consulting">
        <div class="vision">
            <div class="viewport">
                <img src="/img/frontend/vision.webp" alt="Exploded machine vision camera showing the lens, mount, sensor and housing">
            </div>
            <div class="view-tools">
                <span>Drag to rotate</span>
                <div role="group" aria-label="Camera assembly">
                    <button data-spread="0" aria-pressed="false">Assembled</button>
                    <button data-spread="1" aria-pressed="true">Exploded</button>
                </div>
                <button class="reset-view" aria-label="Reset camera angle" title="Reset angle">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 10a8 8 0 1 1 1 7M4 4v6h6"/></svg>
                </button>
            </div>
        </div>
        <div class="intro-copy">
            <div class="eyebrow">Engineering consulting &amp; training</div>
            <h1>Agile for <strong>Hardware.</strong></h1>
            <p>{{ $intro && $intro !== $original ? $intro : 'Dr. Kevin Thompson helps engineering teams reduce risk, test ideas earlier, and bring complex hardware to market faster.' }}</p>
            <div class="actions">
                <a class="action" href="{{ $contact }}">Talk to Kevin
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 12h17m-7-7 7 7-7 7"/></svg>
                </a>
                <a class="outline-link" href="#services">Explore services <span aria-hidden="true">↓</span></a>
            </div>
        </div>
    </section>

    @include('landing-pages.partials.trusted-by', ['featuredClients' => $featuredClients->take(6)])

    <section id="services" class="chapter">
        <div class="chapter-intro">
            <div class="kicker">{{ $welcomeContent->offer_kicker ?? 'What We Offer' }}</div>
            <h2>{{ $welcomeContent->offer_title ?? 'Consulting &' }} <em>{{ $welcomeContent->offer_title_em ?? 'Training Services' }}</em></h2>
            <p>Start with an assessment of your delivery process, work with Kevin on a specific project, or bring a hands-on class to your team.</p>
            <a class="text-link" href="{{ $welcomeContent->hero_cta_primary_link ?? route('services.training') }}">View all services <span aria-hidden="true">↗</span></a>
        </div>
        <div class="service-list">
            @foreach ($consultingServices as $service)
                <details name="expertise" @if($loop->first) open @endif>
                    <summary><span>{{ sprintf('%02d', $loop->iteration) }}</span>{{ $service->title }}</summary>
                    <p>{{ $service->short_description }}</p>
                    <a class="text-link" href="{{ route('services.training', ['slug' => $service->slug]) }}">Explore consulting ↗</a>
                </details>
            @endforeach
            @if($trainingClasses->isNotEmpty())
                <details name="expertise" @if($consultingServices->isEmpty()) open @endif>
                    <summary><span>{{ sprintf('%02d', $consultingServices->count() + 1) }}</span>Team training</summary>
                    @foreach($trainingClasses as $training)
                        <a class="course" href="{{ route('training', $training->slug) }}">{{ $training->title }} ↗</a>
                    @endforeach
                </details>
            @endif
            @if($trainingClasses->isEmpty() && $consultingServices->isEmpty())
                <a class="text-link" href="{{ route('contact') }}">Discuss your team’s needs ↗</a>
            @endif
        </div>
    </section>

    <section id="principal" class="chapter principal">
        @if($portrait)
            <img src="{{ $portraitSrc }}" width="667" height="1000" alt="Dr. Kevin Thompson" loading="lazy">
        @endif
        <div>
            <div class="kicker">{{ $welcomeContent->principal_kicker ?? 'Our Principal' }}</div>
            <h2>{{ $welcomeContent->principal_h2_name ?? 'Dr. Kevin' }} <em>{{ $welcomeContent->principal_h2_em ?? 'Thompson' }}</em></h2>
            <p>{{ $welcomeContent->principal_p2 ?? 'Dr. Thompson has worked with engineering teams developing laboratory equipment, telecommunications products and jet engines.' }}</p>
            <a class="text-link" href="{{ route('about') }}">More about Kevin ↗</a>
        </div>
    </section>

    @include('landing-pages.partials.faq')

    <section class="invitation chapter">
        <img class="invitation-photo" src="/img/frontend/electronics.webp" alt="" loading="lazy">
        <h2>What’s slowing <em>your team down?</em></h2>
        <a class="action" href="{{ $contact }}">Talk to Kevin <span aria-hidden="true">↗</span></a>
    </section>
@endsection

@push('scripts')
    <script type="module" src="/js/vision.js"></script>
@endpush
