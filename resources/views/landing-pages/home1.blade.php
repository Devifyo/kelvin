@extends('layouts.app')

@section('meta_robots', 'noindex, follow')
@section('title', $welcomeContent->seo_title ?? 'Kevin Thompson Ph.D. Consulting')
@if(!empty($welcomeContent->seo_description))
    @section('meta_description', $welcomeContent->seo_description)
@endif

@push('styles')
    <link rel="preload" as="image" href="/img/frontend/robotics.webp">
    <link rel="stylesheet" href="/css/frontend/landing.css">
    <link rel="stylesheet" href="/css/frontend/home1.css">
@endpush

@section('content')
    @php
        $intro = $welcomeContent->hero_p1 ?? null;
        $original = 'We help hardware-development organizations reduce development risk and shorten time-to-market by applying Agile principles to prototype-driven learning, early system integration, and risk-focused development.';
        $stories = [
            [
                'label' => 'Robotics',
                'lines' => [$welcomeContent->hero_h1_em ?? 'Reduce risk.', $welcomeContent->hero_h1_strong ?? 'Ship faster.'],
                'body' => $intro && $intro !== $original ? $intro : 'We help hardware teams test ideas with real prototypes, catch design problems early, and get products to market faster.',
                'image' => '/img/frontend/robotics.webp',
            ],
            [
                'label' => 'Electronics',
                'lines' => ['Build less.', 'Learn more.'],
                'body' => 'Will the firmware work with the new board? Bring hardware and software engineers together to test it sooner.',
                'image' => '/img/frontend/electronics.webp',
            ],
            [
                'label' => 'Aerospace',
                'lines' => ['Test the fit.', 'Integrate early.'],
                'body' => 'Where could these parts interfere? Explore the compressor to see how the rotating blades fit inside the casing.',
            ],
        ];
    @endphp
    <section class="showcase" id="hero" aria-label="Agile hardware development examples">
        <div class="scenes" aria-live="polite">
            @foreach ($stories as $story)
                <div class="scene" id="scene-{{ $loop->index }}" @if(!$loop->first) hidden @endif>
                    @isset($story['image'])
                        <img class="scene-photo" alt="" src="{{ $story['image'] }}" fetchpriority="{{ $loop->first ? 'high' : 'low' }}">
                    @else
                        @include('landing-pages.partials.compressor')
                    @endisset
                    <div class="scene-text">
                        <div class="eyebrow">{{ $welcomeContent->hero_kicker ?? 'Agile Hardware Consulting' }}</div>
                        <h1>{{ $story['lines'][0] }} <span>{{ $story['lines'][1] }}</span></h1>
                        <p>{{ $story['body'] }}</p>
                        <div class="actions">
                            <a class="action" href="{{ $welcomeContent->hero_cta_primary_link ?? route('services.training') }}">
                                {{ $welcomeContent->hero_cta_primary_text ?? 'Our Services' }}
                                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 12h17m-7-7 7 7-7 7"/></svg>
                            </a>
                            <a class="text-link" href="{{ $welcomeContent->hero_cta_secondary_link ?? route('contact') }}">
                                {{ $welcomeContent->hero_cta_secondary_text ?? 'Get in Touch' }} <span aria-hidden="true">↗</span>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="scene-nav" hidden>
            <div class="choices" role="group" aria-label="Choose an industry">
                @foreach($stories as $story)
                    <button type="button" aria-controls="scene-{{ $loop->index }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                        <span>0{{ $loop->iteration }}</span>{{ $story['label'] }}
                        @if($loop->last)<small>3D</small>@endif
                    </button>
                @endforeach
            </div>
            <div class="arrows">
                @foreach(['Previous', 'Next'] as $direction)
                    <button type="button" aria-label="{{ $direction }} example">
                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 12h17m-7-7 7 7-7 7"/></svg>
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    @include('landing-pages.partials.trusted-by')

    <section id="services" class="chapter">
        <div class="chapter-intro">
            <div class="kicker">{{ $welcomeContent->offer_kicker ?? 'What We Offer' }}</div>
            <h2>{{ $welcomeContent->offer_title ?? 'Consulting &' }} {{ $welcomeContent->offer_title_em ?? 'Training Services' }}</h2>
        </div>
        <div class="service-layout">
            <img src="/img/frontend/electronics.webp" alt="Close-up of a processor on a circuit board" loading="lazy">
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
        </div>
    </section>

    <section id="principal" class="chapter">
        <div class="profile-copy">
            <div class="kicker">{{ $welcomeContent->principal_kicker ?? 'Our Principal' }}</div>
            <h2>{{ $welcomeContent->principal_h2_name ?? 'Dr. Kevin' }} {{ $welcomeContent->principal_h2_em ?? 'Thompson' }}</h2>
            <p>{{ $welcomeContent->principal_p1 ?? 'Dr. Kevin Thompson holds a Ph.D. in physics and works directly with hardware and software development teams.' }}</p>
            <p>{{ $welcomeContent->principal_p2 ?? 'His clients have developed laboratory equipment, telecommunications products and jet engines.' }}</p>
            <a class="text-link" href="{{ route('about') }}">Meet Kevin ↗</a>
        </div>
        @if($welcomeContent->principal_portrait_enabled ?? true)
            <img src="{{ !empty($welcomeContent->principal_portrait_image) ? Storage::url($welcomeContent->principal_portrait_image) : '/img/frontend/Dr.%20Kevin%20Thompson.webp' }}" alt="Dr. Kevin Thompson" loading="lazy">
        @endif
    </section>

    @include('landing-pages.partials.faq')

    <section class="invitation chapter">
        <h2>What’s slowing your team down?</h2>
        <a class="action" href="{{ route('contact') }}">Talk to Kevin <span aria-hidden="true">↗</span></a>
    </section>
@endsection

@push('scripts')
<script type="module">
    const controls = document.querySelector('.scene-nav');
    const choices = [...controls.querySelectorAll('.choices button')];
    const arrows = controls.querySelectorAll('.arrows button');
    let current = 0;

    function show(index) {
        current = (index + choices.length) % choices.length;
        if (current === 2 && !matchMedia('(prefers-reduced-motion: reduce)').matches && !navigator.connection?.saveData) {
            import('/js/engine.js').catch(() => {
                // The static compressor remains visible when the module is unavailable.
                choices[2].querySelector('small').hidden = true;
            });
        }
        choices.forEach((choice, i) => {
            choice.setAttribute('aria-pressed', i === current);
            document.getElementById(choice.getAttribute('aria-controls')).hidden = i !== current;
        });
    }
    choices[2].querySelector('small').hidden = matchMedia('(prefers-reduced-motion: reduce)').matches || navigator.connection?.saveData;
    choices.forEach((button, i) => button.addEventListener('click', () => show(i)));
    arrows[0].addEventListener('click', () => show(current - 1));
    arrows[1].addEventListener('click', () => show(current + 1));
    controls.hidden = false;
</script>
@endpush
