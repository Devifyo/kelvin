@extends('layouts.app')

@section('meta_robots', 'noindex, follow')
@section('title', $welcomeContent->seo_title ?? 'Kevin Thompson Ph.D. Consulting')
@if(!empty($welcomeContent->seo_description))
    @section('meta_description', $welcomeContent->seo_description)
@endif

@push('styles')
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
    <section class="introduction" id="hero">
        <svg class="contours" viewBox="0 0 1400 620" preserveAspectRatio="none" fill="none" aria-hidden="true">
            @for($i = 0; $i < 36; $i++)
                <path d="M 0 {{ 515 + $i * 4 }} C 440 {{ 770 - $i * 4 }}, 575 {{ 60 + $i * 13 }}, 930 {{ 290 + $i * 6 }} S 1310 {{ 420 - $i * 10 }}, 1460 {{ 248 - $i * 6 }}"/>
            @endfor
        </svg>
        <div class="intro-copy">
            <div class="eyebrow">{{ $welcomeContent->hero_kicker ?? 'Agile Hardware Consulting' }}</div>
            <h1>{{ $welcomeContent->hero_h1_em ?? 'Reduce risk.' }} <em>{{ $welcomeContent->hero_h1_strong ?? 'Ship faster.' }}</em></h1>
            <p>{{ $intro && $intro !== $original ? $intro : 'I’m Dr. Kevin Thompson. I help engineering teams find design risks early and bring complex hardware products to market faster.' }}</p>
            <div class="actions">
                <a class="action" href="{{ $contact }}">Talk to Kevin
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 12h17m-7-7 7 7-7 7"/></svg>
                </a>
                <a class="outline-link" href="#services">Explore services</a>
            </div>
        </div>
        @if($portrait)
            <a class="portrait" id="principal" href="{{ route('about') }}" aria-label="About Dr. Kevin Thompson">
                <img src="{{ $portraitSrc }}" fetchpriority="high" width="667" height="1000" alt="Dr. Kevin Thompson">
                <span class="portrait-caption">
                    <span>{{ $welcomeContent->principal_h2_name ?? 'Dr. Kevin' }} {{ $welcomeContent->principal_h2_em ?? 'Thompson' }}
                        <small>Ph.D. in Physics · Princeton University</small>
                    </span>
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 19 19 5M5 5h14v14"/></svg>
                </span>
            </a>
        @endif
    </section>

    @include('landing-pages.partials.trusted-by')

    <section id="services" class="chapter">
        <div class="chapter-intro">
            <div class="kicker">{{ $welcomeContent->offer_kicker ?? 'What We Offer' }}</div>
            <h2>{{ $welcomeContent->offer_title ?? 'Consulting &' }} <em>{{ $welcomeContent->offer_title_em ?? 'Training Services' }}</em></h2>
            <p>Start with an assessment of your delivery process, work with me on a specific project, or bring a hands-on class to your team.</p>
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

    <section class="chapter demonstration" aria-labelledby="demo-heading">
        <div class="demo-text">
            <div class="kicker">Agile in practice</div>
            <h2 id="demo-heading">What would you <em>test first?</em></h2>
            <p>Take this three-stage compressor. How much clearance do the rotating blades need inside the casing? That’s a question a team can investigate before it builds the whole machine.</p>
            <p class="model-directions" hidden>Choose <strong>Cutaway</strong> to see how the blades fit. Then select <strong>Explode</strong> to separate the stages.</p>
            <a class="text-link" href="{{ route('papers') }}">Explore the resource library ↗</a>
        </div>
        @include('landing-pages.partials.compressor')
    </section>

    @include('landing-pages.partials.faq')

    <section class="invitation chapter">
        <h2>What’s slowing your team down?</h2>
        <a class="action" href="{{ $contact }}">Talk to Kevin <span aria-hidden="true">↗</span></a>
    </section>
@endsection

@push('scripts')
<script type="module">
    const model = document.querySelector('.engine');
    const loadModel = new IntersectionObserver(entries => {
        if (!entries.some(entry => entry.isIntersecting)) return;
        loadModel.disconnect();
        if (matchMedia('(prefers-reduced-motion: reduce)').matches || navigator.connection?.saveData) return;
        import('/js/engine.js').catch(() => {
            // The static model is already visible when WebGL is unavailable.
        });
    }, { rootMargin: '400px' });
    loadModel.observe(model);
    const controls = model.querySelector('.engine-controls');
    new MutationObserver(() => {
        document.querySelector('.model-directions').hidden = controls.hidden;
    }).observe(controls, { attributes: true, attributeFilter: ['hidden'] });
</script>
@endpush
