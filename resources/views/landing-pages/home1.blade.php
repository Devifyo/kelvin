@extends('layouts.app')

@section('meta_robots', 'noindex, follow')
@section('full_title', '1')
@section('title', $welcomeContent->seo_title)
@section('meta_description', $welcomeContent->seo_description)
@section('meta_keywords', $welcomeContent->seo_keywords)

@push('styles')
    <link rel="preload" as="image" href="/img/frontend/prototype-lab.webp">
    <link rel="stylesheet" href="/css/frontend/landing.css">
    <link rel="stylesheet" href="/css/frontend/home1.css">
@endpush

@section('content')
    <section id="hero" class="cinema" aria-label="Agile hardware consulting">
        <figure class="prototype">
            <div class="gripper">
                <img src="/img/frontend/prototype-lab.webp" fetchpriority="high" width="2752" height="1536"
                     alt="Illustration of a robotic gripper holding a machined gear in a prototype lab">
                <svg viewBox="0 0 2752 1536" fill="none" aria-hidden="true">
                    <path class="focus-mark" d="M1610 780h-44v44m335-44h44v44m0 257v44h-44m-291 0h-44v-44"/>
                </svg>
            </div>
        </figure>
        <div class="intro-copy">
            <div class="eyebrow">{{ $welcomeContent->hero_kicker }}</div>
            <h1>{{ $welcomeContent->hero_h1_em }} <strong>{{ $welcomeContent->hero_h1_strong }}</strong></h1>
            <p>{{ $welcomeContent->hero_p1 }}</p>
            <p>{{ $welcomeContent->hero_p2 }}</p>
            <div class="actions">
                <a class="action" href="{{ route('services.training') }}">{{ $welcomeContent->hero_cta_primary_text }}
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 12h17m-7-7 7 7-7 7"/></svg>
                </a>
                <a class="outline-link" href="{{ route('contact') }}">{{ $welcomeContent->hero_cta_secondary_text }}
                    <svg class="diagonal" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg>
                </a>
            </div>
        </div>
    </section>

    <section id="challenges" class="chapter hardware-risks" aria-labelledby="risks-heading">
        <div class="chapter-intro">
            <h2 id="risks-heading">{{ $welcomeContent->pain_title }}</h2>
            <img class="bench" src="/img/frontend/bench.webp" loading="lazy" alt="">
        </div>
        <div>
            <ol class="issues">
                @foreach($welcomeContent->pain_list as $key => $point)
                    <li>
                        <a href="{{ route('contact', ['challenge' => $key]) }}">
                            <span class="index">{{ sprintf('%02d', $loop->iteration) }}</span>
                            {{ $point }}
                            <svg class="diagonal" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg>
                        </a>
                    </li>
                @endforeach
            </ol>
            <a class="text-link help-link" href="{{ route('contact') }}">{{ $welcomeContent->pain_footer }}</a>
        </div>
    </section>

    <section id="principal" class="chapter principal">
        <div class="principal-media">
            <img src="/img/frontend/Dr.%20Kevin%20Thompson.webp" width="667" height="1000" alt="Dr. Kevin Thompson" loading="lazy">
        </div>
        <div class="principal-copy">
            <div class="kicker">{{ $welcomeContent->principal_kicker }}</div>
            <h2>{{ $welcomeContent->principal_h2_name }} <em>{{ $welcomeContent->principal_h2_em }}</em></h2>
            <p>{{ $welcomeContent->principal_p1 }}</p>
            <p>{{ $welcomeContent->principal_p2 }}</p>
            <p>{{ $welcomeContent->author_intro }} <em>{{ $welcomeContent->book_name }}</em> {{ $welcomeContent->author_end }}</p>
            <div class="book">
                <div class="book-img">
                    <img src="https://m.media-amazon.com/images/I/61+CCARmhVL._SY522_.jpg" alt="{{ $welcomeContent->principal_book_title }}" width="320" height="480" loading="lazy" decoding="async">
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
        </div>
    </section>

    <section id="services" class="chapter">
        <div class="chapter-intro">
            <div class="kicker">{{ $welcomeContent->offer_kicker }}</div>
            <h2>{{ $welcomeContent->offer_title }} <em>{{ $welcomeContent->offer_title_em }}</em></h2>
        </div>
        <div class="service-overview">
            <p>{{ $welcomeContent->offer_body }}</p>
        </div>
        <div class="service-list">
            <h3>{{ $welcomeContent->consulting_title }}</h3>
            @php
                // Illustrative Kie images are keyed by service so sorting stays independent.
                $serviceImages = [
                    'agile-assessment-services' => 'assessment',
                    'agile-advisory-engagement-coaching' => 'advisory',
                    'agile-transformation-consulting' => 'transformation',
                ];
            @endphp
            @foreach ($welcomeContent->consulting as $slug => $title)
                <a class="service" href="{{ route('services.training', ['slug' => $slug]) }}">
                    <div class="service-photo">
                        <img src="/img/frontend/{{ $serviceImages[$slug] }}.webp" loading="lazy" alt="">
                    </div>
                    <div class="service-name">
                        <span class="index">{{ sprintf('%02d', $loop->iteration) }}</span>
                        {{ $title }} <span aria-hidden="true">→</span>
                    </div>
                </a>
            @endforeach
            <div class="training">
                <h3>{{ $welcomeContent->training_title }}</h3>
                <div class="courses">
                    @foreach($welcomeContent->training as $slug => $title)
                        <a class="course" href="{{ route('training', $slug) }}">
                            <span class="index">{{ sprintf('%02d', $loop->iteration) }}</span>
                            {{ $title }} <span aria-hidden="true">→</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    @include('landing-pages.partials.trusted-by')
    @include('landing-pages.partials.faq')
@endsection
