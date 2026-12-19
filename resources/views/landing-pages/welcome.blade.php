@extends('layouts.app')

@if(!empty($welcomeContent->seo_title))
    @section('title', $welcomeContent->seo_title)
    @section('meta_title', $welcomeContent->seo_title)
@endif

@if(!empty($welcomeContent->seo_description))
    @section('meta_description', $welcomeContent->seo_description)
@endif

@if(!empty($welcomeContent->seo_keywords))
    @section('meta_keywords', $welcomeContent->seo_keywords)
@endif

@push('styles')
    <link rel="preload" as="image" href="/img/frontend/engine.webp">
    <link rel="stylesheet" href="/css/frontend/landing.css">
@endpush

@section('content')
    <section id="hero">
        <div class="engine">
            <img src="/img/frontend/engine.webp" alt="Concept model of a three-stage axial compressor" width="1400" height="1050" fetchpriority="high">
            <div class="engine-key" hidden aria-live="polite">
                <span class="rotor-key">Rotor · turning</span>
                <span>Stator · fixed</span>
            </div>
            <div class="engine-tools">
                <span class="model-caption">Fig. 01 / Axial compressor</span>
                <div class="engine-controls" role="group" aria-label="Compressor controls" hidden>
                    <button type="button" data-action="spin" aria-label="Pause rotor">
                        <svg viewBox="0 0 20 20" aria-hidden="true" fill="currentColor" stroke="none">
                            <path class="pause-icon" d="M5 3h3v14H5zM12 3h3v14h-3z"/>
                            <path class="play-icon" d="M5 2l12 8-12 8z"/>
                        </svg>
                    </button>
                    <button type="button" data-action="split">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m2 7 10-5 10 5-10 5zM2 12l10 5 10-5M2 17l10 5 10-5"/></svg>
                        <span>Explode</span>
                    </button>
                    <button type="button" data-action="cut" aria-pressed="false">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3v18M12 8l4-4M12 13l7-7M12 18l9-9M15 20l6-6"/></svg>
                        Cutaway
                    </button>
                    <button type="button" data-action="reset" title="Reset view" aria-label="Reset view">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4v6h6M4 10a8 8 0 1 1 2 8"/></svg>
                    </button>
                </div>
            </div>
        </div>
        <div class="hero-copy">
            <div class="eyebrow">
                {{ $welcomeContent->hero_kicker ?? 'Agile Hardware Consulting' }}
            </div>

            <h1 class="hero-h1">
                <em>{{ $welcomeContent->hero_h1_em ?? 'Reduce risk.' }}</em>
                <strong>{{ $welcomeContent->hero_h1_strong ?? 'Ship faster.' }}</strong>
            </h1>

            @php
                // Use shorter landing copy for the original seed, preserving customized CMS text.
                $intro = $welcomeContent->hero_p1 ?? null;
                $original = 'We help hardware-development organizations reduce development risk and shorten time-to-market by applying Agile principles to prototype-driven learning, early system integration, and risk-focused development.';
            @endphp
            <p class="hero-p">{{ $intro && $intro !== $original ? $intro : 'We help hardware teams test critical assumptions, integrate systems earlier, and bring products to market faster with Agile.' }}</p>
            <div class="cta-row">
                <a href="{{ $welcomeContent->hero_cta_primary_link ?? route('services.training') }}" class="cta-primary">
                    {{ $welcomeContent->hero_cta_primary_text ?? 'Our Services' }}
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 12h17m-7-7 7 7-7 7"/></svg>
                </a>
                <a href="{{ $welcomeContent->hero_cta_secondary_link ?? route('contact') }}" class="cta-secondary">
                    {{ $welcomeContent->hero_cta_secondary_text ?? 'Get in Touch' }}
                </a>
            </div>
        </div>
    </section>

    @include('landing-pages.partials.trusted-by')

    <section class="challenges split">
        <div class="sticky-intro">
            <div class="kicker">Hardware development</div>
            <h2 class="section-h">{{ $welcomeContent->pain_title ?? 'If your organization is experiencing...' }}
                <em>{{ $welcomeContent->pain_footer ?? '...we can help.' }}</em>
            </h2>
            <p class="hero-p2">
                {{ $welcomeContent->hero_p2 ?? 'We understand how hardware development differs from software development, and how to apply Agile processes to the hardware world.' }}
            </p>
            <a class="inline-link" href="{{ route('contact') }}">Discuss your project ↗</a>
        </div>
        <ul class="issues">
            @php
                $painPoints = $welcomeContent && !empty($welcomeContent->pain_list)
                    ? $welcomeContent->pain_list
                    : [
                        'Discovery of critical problems too late during system integration.',
                        'Development cycles that are extending significantly beyond projections.',
                        'Late-stage design changes resulting in severe cost overruns.',
                        'Hardware and software engineering teams operating at misaligned velocities.',
                        'Extended design phases occurring prior to the validation of core assumptions.'
                    ];
            @endphp
            @foreach($painPoints as $index => $point)
            <li>
                <span class="index" aria-hidden="true">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                <span>{{ $point }}</span>
            </li>
            @endforeach
        </ul>

    </section>

    <section id="services" class="split">
        <div class="sticky-intro">
            <div class="kicker">{{ $welcomeContent->offer_kicker ?? 'What We Offer' }}</div>
            <h2 class="section-h">{{ $welcomeContent->offer_title ?? 'Consulting &' }} <em>{{ $welcomeContent->offer_title_em ?? 'Training Services' }}</em></h2>
            @php
                $offer = $welcomeContent->offer_body ?? null;
                $originalOffer = 'We offer a variety of consulting and training services. We can work with all levels at a client, from the hands-on engineers to the C-suite. We take the time to understand the unique needs of each client, and tailor consulting services accordingly.';
                $groups = ['Consulting' => $consultingServices, 'Training' => $trainingClasses];
            @endphp
            <p class="svc-desc">{{ $offer && $offer !== $originalOffer ? $offer : 'Work with Dr. Thompson on a delivery challenge or bring a hands-on Agile class to your team.' }}</p>
            <div class="switcher" hidden>
                @foreach ($groups as $group => $items)
                    <button type="button" aria-controls="group-{{ $group }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $group }}</button>
                @endforeach
            </div>
        </div>
        <div>
            @foreach ($groups as $group => $items)
                <div id="group-{{ $group }}" class="offers">
                <h3 class="svc-group-title">{{ $group }}</h3>
                @forelse ($items as $item)
                    <a class="svc-item" href="{{ $group === 'Consulting' ? route('services.training', ['slug' => $item->slug]) : route('training', ['slug' => $item->slug]) }}">
                        <span>{{ $item->title }}
                            @if($item->short_description)
                                <small>{{ $item->short_description }}</small>
                            @endif
                        </span>
                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 12h17m-7-7 7 7-7 7"/></svg>
                    </a>
                @empty
                    <p>No {{ strtolower($group) }} services available at this time.</p>
                @endforelse
                </div>
            @endforeach
        </div>
    </section>

    <section id="principal">
        @php
            $portraitEnabled = $welcomeContent->principal_portrait_enabled ?? true;
            $portraitSrc = ($welcomeContent && $welcomeContent->principal_portrait_image)
                ? \Illuminate\Support\Facades\Storage::url($welcomeContent->principal_portrait_image)
                : '/img/frontend/Dr.%20Kevin%20Thompson.webp';
        @endphp
        <div class="bio">
            <div class="bio-head">
                @if($portraitEnabled)
                <figure class="bio-portrait">
                    <img src="{{ $portraitSrc }}"
                         alt="Portrait of Dr. Kevin Thompson, Ph.D. — Agile hardware development consultant"
                         width="320" height="400" loading="lazy" decoding="async">
                </figure>
                @endif
                <div class="bio-head-text">
                    <div class="kicker">{{ $welcomeContent->principal_kicker ?? 'Our Principal' }}</div>
                    <h2 class="section-h">{{ $welcomeContent->principal_h2_name ?? 'Dr. Kevin' }} <em>{{ $welcomeContent->principal_h2_em ?? 'Thompson' }}</em></h2>
                </div>
            </div>
            <p>
                {{ $welcomeContent->principal_p1 ?? 'Our Principal, Dr. Kevin Thompson, Ph.D. (Physics) is one of the most experienced Agile consultants in the field, having successfully completed more than 100 client engagements.' }}
            </p>
            <p>
                {{ $welcomeContent->principal_p2 ?? 'Dr. Thompson has helped numerous clients improve their ability to deliver both software and hardware products. He successfully pioneered Agile hardware development and remains a thought leader in the field. He has helped clients develop a variety of hardware products, from laboratory equipment to telecommunications products to jet engines.' }}
            </p>
            <p>
                {!! $welcomeContent->principal_p3 ?? 'He has written extensively on Agile topics, including in his book, <em>Solutions for Agile Governance in the Enterprise (Sage): Agile Project, Program, and Portfolio Management for Development of Hardware and Software Products.</em>' !!}
            </p>

            <div class="book">
                <div class="book-img">
                    <img src="{{ $welcomeContent->principal_book_image ?? 'https://m.media-amazon.com/images/I/61+CCARmhVL._SY522_.jpg' }}" alt="{{ $welcomeContent->principal_book_title ?? 'Book Cover' }}" width="320" height="480" loading="lazy" decoding="async">
                </div>
                <div class="book-details">
                    <strong>{{ $welcomeContent->principal_book_title ?? 'Solutions for Agile Governance in the Enterprise (Sage)' }}</strong>
                    <p>{{ $welcomeContent->principal_book_desc ?? 'Agile Project, Program, and Portfolio Management for Development of Hardware and Software Products.' }}</p>
                    <a href="{{ $welcomeContent->principal_book_url ?? 'https://www.amazon.com/Solutions-Agile-Governance-Enterprise-SAGE/dp/0578420589' }}"
                        target="_blank" rel="noopener noreferrer" class="book-link">
                        View on Amazon
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </section>

    @include('landing-pages.partials.faq')
@endsection

@push('scripts')
<script type="module" src="/js/engine.js"></script>
<script type="module">
    const switcher = document.querySelector('.switcher');
    const choices = switcher.querySelectorAll('button');
    function select(choice) {
        for (const button of choices) {
            button.setAttribute('aria-pressed', choice === button);
            document.getElementById(button.getAttribute('aria-controls')).hidden = choice !== button;
        }
    }
    choices.forEach(button => button.addEventListener('click', () => select(button)));
    select(choices[0]);
    switcher.hidden = false;

    const reveal = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                entry.target.classList.add('arrived');
                reveal.unobserve(entry.target);
            }
        }
    }, { rootMargin: '0px 0px -5%' });
    document.querySelectorAll('.sticky-intro, .issues li, .bio, .faq-head, .faq-item, .trusted-wrap')
        .forEach(element => reveal.observe(element));
</script>
@endpush
