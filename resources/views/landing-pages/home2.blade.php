@extends('layouts.app')

@section('meta_robots', 'noindex, follow')
@section('full_title', '1')
@section('title', $welcomeContent->seo_title)
@section('meta_description', $welcomeContent->seo_description)
@section('meta_keywords', $welcomeContent->seo_keywords)

@push('styles')
    <link rel="preload" as="image" href="/img/frontend/servo-plate.png">
    <link rel="stylesheet" href="/css/frontend/landing.css">
    <link rel="stylesheet" href="/css/frontend/home2.css">
@endpush

@section('content')
    @php
        $examples = [
            'integration' => 'prototype-lab', 'cycles' => 'transformation',
            'risk' => 'assessment', 'changes' => 'electronics',
            'coordination' => 'robotics', 'feedback' => 'advisory', 'prototypes' => 'bench',
        ];
        $partners = $featuredClients->keyBy('name');
        $marks = ['Airbus', 'Cisco', 'Ericsson', 'GoPro', 'Roche'];
    @endphp
    <svg aria-hidden="true" style="position:absolute;width:0;height:0" focusable="false">
        <defs>
            <filter id="motor-ink" color-interpolation-filters="sRGB" x="0" y="0" width="100%" height="100%">
                <feColorMatrix values=".97 0 0 0 .03
                                       .93 0 0 0 .07
                                       .88 0 0 0 .12
                                       0 0 0 1 0"/>
            </filter>
        </defs>
    </svg>
    <section class="cover" aria-labelledby="main-title">
        <figure class="plate">
            <img src="/img/frontend/servo-plate.png" width="1254" height="1254" fetchpriority="high"
                 alt="Exploded technical illustration of a geared electric motor">
            <a href="/img/frontend/servo-plate.png" aria-label="Enlarge motor illustration" aria-haspopup="dialog">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6M6 10h8m-4-4v8"/></svg>
            </a>
        </figure>
        <div class="opening">
            <div class="label">{{ $welcomeContent->hero_kicker }}</div>
            <h1 id="main-title">{{ $welcomeContent->hero_h1_em }} <em>{{ $welcomeContent->hero_h1_strong }}</em></h1>
            <p>{{ $welcomeContent->hero_p1 }}</p>
            <div class="links">
                <a class="primary" href="{{ route('contact') }}">{{ $welcomeContent->hero_cta_secondary_text }}
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20 20 4M5 4h15v15"/></svg>
                </a>
                <a href="#services">{{ $welcomeContent->hero_cta_primary_text }}
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2v19m-8-8 8 8 8-8"/></svg>
                </a>
            </div>
        </div>
    </section>
    <dialog class="inspection" aria-label="Motor illustration">
        <form method="dialog"><button aria-label="Close illustration"><svg viewBox="0 0 24 24"><path d="M5 5l14 14M5 19 19 5"/></svg></button></form>
        <div tabindex="0" aria-label="Scrollable drawing"></div>
    </dialog>

    <section class="partners" aria-label="{{ $welcomeContent->trusted_kicker }}">
        <h2>{{ $welcomeContent->trusted_kicker }}</h2>
        <div class="marks">
            @foreach($marks as $name)
                @php $client = $partners->get($name); @endphp
                <a href="{{ $client->website_url }}" target="_blank" rel="noopener nofollow">
                    <img src="{{ $name === 'Cisco' ? $client->logo_url : '/img/frontend/clients/'.$name.'.svg' }}" alt="{{ $name }}">
                </a>
            @endforeach
        </div>
        <a class="more" href="{{ route('clients') }}" aria-haspopup="dialog">{{ $clientLabel }}
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h18m-8-8 8 8-8 8"/></svg>
        </a>
        <dialog aria-labelledby="partners-title">
            <form method="dialog"><button aria-label="Close client list"><svg viewBox="0 0 24 24"><path d="m5 5 14 14M5 19 19 5"/></svg></button></form>
            <h2 id="partners-title">{{ $welcomeContent->trusted_title }} <em>{{ $welcomeContent->trusted_title_em }}</em></h2>
            <ul>
                @foreach($featuredClients as $client)
                    <li>
                        @if($client->website_url)
                            <a href="{{ $client->website_url }}" target="_blank" rel="noopener nofollow">
                        @endif
                        <img src="{{ $client->logo_url }}" alt="{{ $client->name }}" loading="lazy">
                        @if($client->website_url)
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
            <a class="primary" href="{{ route('clients') }}">{{ $welcomeContent->trusted_cta_text }}</a>
        </dialog>
    </section>

    <section id="services" class="chapter" aria-labelledby="services-title">
        <div class="chapter-intro">
            <div class="kicker">{{ $welcomeContent->offer_kicker }}</div>
            <h2 id="services-title">{{ $welcomeContent->offer_title }} <em>{{ $welcomeContent->offer_title_em }}</em></h2>
        </div>
        <div class="service-overview">
            <p>{{ $welcomeContent->offer_body }}</p>
        </div>
        <div class="consulting">
            <img src="/img/frontend/advisory.webp" alt="" loading="lazy" decoding="async">
            <h3>{{ $welcomeContent->consulting_title }}</h3>
            @foreach ($welcomeContent->consulting as $slug => $title)
                <a class="service-link" href="{{ route('services.training', ['slug' => $slug]) }}">
                    <span class="index">{{ sprintf('%02d', $loop->iteration) }}</span>
                    {{ $title }}
                    <span class="link-arrow" aria-hidden="true">→</span>
                </a>
            @endforeach
        </div>
        <div class="training">
            <h3>{{ $welcomeContent->training_title }}</h3>
            @php
                $courseIcons = [
                    'agile-overview-for-executives-and-managers' => 'M3 3h18M4 3v13h16V3M12 16v5m-4 0h8M7 12l3-3 3 2 4-5',
                    'agile-hardware-development-with-scrum' => 'M5 5h14v14H5zM9 9h6v6H9zM9 2v3m6-3v3m-6 14v3m6-3v3M2 9h3m-3 6h3m14-6h3m-3 6h3',
                    'agile-software-development-with-scrum-training' => 'M7 7l-5 5 5 5m10-10 5 5-5 5M14 4l-4 16',
                    'agile-project-management-with-kanban' => 'M3 4h18v16H3zM7.5 8v7M12 8v4m4.5-4v9',
                    'agile-program-management-training' => 'M9 3h6v5H9zM3 16h6v5H3zM15 16h6v5h-6zM12 8v4m-6 4v-4h12v4',
                    'agile-portfolio-management-course' => 'M3 7h18v13H3zM9 7V4h6v3M3 11q9 4 18 0M12 12v3',
                    'advanced-product-owner-training' => 'M12 2l9 5v10l-9 5-9-5V7zM3 7l9 5 9-5m-9 5v10M8 4.3l9 5',
                ];
            @endphp
            @foreach($welcomeContent->training as $slug => $title)
                <a class="course" href="{{ route('training', $slug) }}">
                    <span class="course-number">{{ sprintf('%02d', $loop->iteration) }}</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="{{ $courseIcons[$slug] ?? 'M3 5h18v14H3zM7 10h10m-10 4h6' }}"/>
                    </svg>
                    {{ $title }}
                    <span class="link-arrow" aria-hidden="true">→</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="chapter challenges" aria-labelledby="challenge-title">
        <h2 id="challenge-title">{{ $welcomeContent->pain_title }}</h2>
        <p>{{ $welcomeContent->hero_p2 }}</p>
        <div>
            <ol>
                @foreach($welcomeContent->pain_list as $key => $text)
                    <li>
                        <button type="button" aria-controls="challenge-panel" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                data-contact="{{ route('contact', ['challenge' => $key]) }}">
                            <span class="index">{{ sprintf('%02d', $loop->iteration) }}</span>
                            {{ $text }}
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h18m-8-8 8 8-8 8"/></svg>
                        </button>
                    </li>
                @endforeach
            </ol>
        </div>
        <div class="context" id="challenge-panel">
            <div class="example" aria-hidden="true">
                @foreach($welcomeContent->pain_list as $key => $text)
                    <img loading="lazy" decoding="async" @class(['selected' => $loop->first])
                         src="/img/frontend/{{ $examples[$key] }}.webp" alt="">
                @endforeach
            </div>
            <div class="panel-actions">
                <div class="progress" aria-hidden="true">
                    <span class="current">01</span>
                    <span class="track"></span>
                    {{ sprintf('%02d', count($welcomeContent->pain_list)) }}
                </div>
                <a class="help" href="{{ route('contact', ['challenge' => array_key_first($welcomeContent->pain_list)]) }}">
                    {{ $welcomeContent->pain_footer }}
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20 20 4M5 4h15v15"/></svg>
                </a>
            </div>
        </div>
    </section>

    <section id="principal" class="chapter principal" aria-labelledby="principal-name">
        <figure class="principal-media">
            <img src="/img/frontend/Dr.%20Kevin%20Thompson.webp" width="667" height="1000" alt="Dr. Kevin Thompson" loading="lazy" decoding="async">
            <figcaption>
                <div class="kicker">{{ $welcomeContent->principal_kicker }}</div>
                <h2 id="principal-name">{{ $welcomeContent->principal_h2_name }} {{ $welcomeContent->principal_h2_em }}</h2>
            </figcaption>
        </figure>
        <div class="principal-copy">
            @php
                // Keep the shared biography intact, including the periods in Ph.D.
                [$intro, $experience] = array_pad(explode(' Drawing on ', $welcomeContent->principal_p1, 2), 2, '');
                $count = 'more than 200';
            @endphp
            <p>{{ $intro }}</p>
            @if($experience)
                <p>Drawing on {!! str_replace($count, "<strong>{$count}</strong>", e($experience)) !!}</p>
            @endif
            <p>{{ $welcomeContent->principal_p2 }}</p>
            <p>{{ $welcomeContent->author_intro }} <em>{{ $welcomeContent->book_name }}</em> {{ $welcomeContent->author_end }}</p>
        </div>
        <div class="book">
            <div class="book-img">
                <img src="/img/frontend/sage-book.jpg" alt="{{ $welcomeContent->principal_book_title }}" width="320" height="480" loading="lazy" decoding="async">
            </div>
            <div class="book-details">
                <strong>{{ $welcomeContent->principal_book_title }}</strong>
                <p>{{ $welcomeContent->principal_book_desc }}</p>
                <a href="https://www.amazon.com/Solutions-Agile-Governance-Enterprise-SAGE/dp/0578420589"
                    target="_blank" rel="noopener noreferrer" class="book-link">
                    {{ $welcomeContent->book_link }}
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </section>

    @include('landing-pages.partials.faq', ['groupQuestions' => true])
@endsection

@push('scripts')
    <script src="/js/home2.js" defer></script>
@endpush
