@extends('layouts.app')

@section('meta_robots', 'noindex, follow')
@section('title', $welcomeContent->seo_title ?? 'Kevin Thompson Ph.D. Consulting')
@if(!empty($welcomeContent->seo_description))
    @section('meta_description', $welcomeContent->seo_description)
@endif

@push('styles')
    <link rel="preload" as="image" href="/img/frontend/orbit.webp">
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
        $examples = [
            [
                'name' => 'Space systems',
                'image' => '/img/frontend/orbit.webp',
                'alt' => 'A satellite above the sunlit horizon of Earth',
                'title' => 'Agile for',
                'emphasis' => 'hardware.',
                'summary' => $intro && $intro !== $original ? $intro : 'Dr. Kevin Thompson helps engineering teams reduce risk and ship complex hardware faster through Agile consulting and training.',
            ],
            [
                'name' => 'Propulsion',
                'image' => '/img/frontend/propulsion.webp',
                'alt' => 'Close-up of a turbofan engine',
                'title' => 'Integrate',
                'emphasis' => 'earlier.',
                'summary' => 'A small mismatch between parts can delay an entire build. Test critical interfaces while there’s still time to change the design.',
            ],
            [
                'name' => 'Robotics',
                'image' => '/img/frontend/robotics.webp',
                'alt' => 'An industrial robot holding a small metal part',
                'title' => 'Prototype',
                'emphasis' => 'with purpose.',
                'summary' => 'Can the gripper hold the part? Give each prototype a question to answer before the team commits to a full build.',
            ],
        ];
    @endphp
    <section id="hero" class="cinema" aria-label="Agile hardware consulting">
        <div class="backdrop">
            @foreach($examples as $example)
                <img src="{{ $example['image'] }}" alt="{{ $example['alt'] }}"
                     fetchpriority="{{ $loop->first ? 'high' : 'low' }}"
                     aria-hidden="{{ $loop->first ? 'false' : 'true' }}">
            @endforeach
        </div>
        <div class="intro-copy">
            <div class="eyebrow">Consulting &amp; training</div>
            <div aria-live="polite" aria-atomic="true">
                @foreach($examples as $example)
                    <div class="story" id="story-{{ $loop->index }}" @if(!$loop->first) hidden @endif>
                        <h1>{{ $example['title'] }} <em>{{ $example['emphasis'] }}</em></h1>
                        <p>{{ $example['summary'] }}</p>
                    </div>
                @endforeach
            </div>
            <div class="actions">
                <a class="action" href="{{ $contact }}">Talk to Kevin
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 12h17m-7-7 7 7-7 7"/></svg>
                </a>
                <a class="outline-link" href="#services">Explore services <span aria-hidden="true">↓</span></a>
            </div>
        </div>
        <div class="filmstrip" hidden>
            <div class="frame-controls">
                @foreach(['Previous','Next'] as $label)
                    <button type="button" aria-label="{{ $label }} example">
                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 12h17m-7-7 7 7-7 7"/></svg>
                    </button>
                @endforeach
                <span class="position" aria-hidden="true"><b>01</b><i></i>03</span>
            </div>
            <div class="frames" role="group" aria-label="Engineering examples">
                @foreach($examples as $example)
                    <button type="button" aria-controls="story-{{ $loop->index }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                        <img src="{{ $example['image'] }}" alt="" width="70" height="46" fetchpriority="low">
                        <span>{{ $example['name'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    @include('landing-pages.partials.trusted-by')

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

    <section id="example" class="chapter demonstration" aria-labelledby="demo-heading">
        <div class="demo-text">
            <div class="kicker">Agile in practice</div>
            <h2 id="demo-heading">What would you <em>test first?</em></h2>
            <p>Take this three-stage compressor. How much clearance do the rotating blades need inside the casing? That’s a question a team can investigate before it builds the whole machine.</p>
            <p class="model-directions" hidden>Choose <strong>Cutaway</strong> to see how the blades fit. Then select <strong>Explode</strong> to separate the stages.</p>
            <a class="text-link" href="{{ route('papers') }}">Explore the resource library ↗</a>
        </div>
        @include('landing-pages.partials.compressor')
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
<script type="module">
    const strip = document.querySelector('.filmstrip');
    const frames = [...strip.querySelectorAll('.frames button')];
    const images = document.querySelectorAll('.backdrop img');
    const arrows = strip.querySelectorAll('.frame-controls button');
    let selected = 0;

    function selectFrame(index) {
        selected = (index + frames.length) % frames.length;
        frames.forEach((button, i) => {
            button.setAttribute('aria-pressed', i === selected);
            images[i].setAttribute('aria-hidden', i !== selected);
            document.getElementById(button.getAttribute('aria-controls')).hidden = i !== selected;
        });
        strip.querySelector('b').textContent = String(selected + 1).padStart(2, '0');
    }
    frames.forEach((button, i) => button.addEventListener('click', () => selectFrame(i)));
    arrows[0].addEventListener('click', () => selectFrame(selected - 1));
    arrows[1].addEventListener('click', () => selectFrame(selected + 1));
    strip.hidden = false;

    const cinema = document.querySelector('.cinema');
    let start;
    cinema.addEventListener('touchstart', event => {
        start = event.touches.length === 1 ? event.touches[0] : null;
    }, { passive: true });
    cinema.addEventListener('touchend', event => {
        if (!start) return;
        const end = event.changedTouches[0];
        const dx = end.clientX - start.clientX;
        const dy = end.clientY - start.clientY;
        if (Math.abs(dx) > Math.max(55, Math.abs(dy) * 1.8)) {
            selectFrame(selected + (dx < 0 ? 1 : -1));
        }
        start = null;
    }, { passive: true });
    cinema.addEventListener('touchcancel', () => { start = null; });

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
