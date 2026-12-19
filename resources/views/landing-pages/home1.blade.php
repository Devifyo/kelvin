@extends('layouts.app')

@section('meta_robots', 'noindex, follow')
@section('title', $welcomeContent->seo_title ?? 'Kevin Thompson Ph.D. Consulting')
@if(!empty($welcomeContent->seo_description))
    @section('meta_description', $welcomeContent->seo_description)
@endif

@push('styles')
    <link rel="preload" as="image" href="/img/frontend/gripper.jpg">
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
        <figure class="prototype">
            {{-- KJ Brix, Pexels photo 16544054. https://www.pexels.com/license/ --}}
            <div class="gripper">
                <img src="/img/frontend/gripper.jpg" fetchpriority="high" width="1600" height="1200"
                     alt="Close-up of the open jaws on an industrial robot arm">
                <svg viewBox="0 0 720 540" fill="none" aria-hidden="true">
                    <path class="leader" pathLength="1" d="M368 427V465L344 489H195"/>
                    <circle cx="368" cy="427" r="9" fill="#091827" stroke="currentColor"/>
                    <circle cx="368" cy="427" r="4" fill="currentColor"/>
                </svg>
            </div>
            <figcaption>
                <span>Prototype testing</span>
                Can the gripper clear the widest part?
            </figcaption>
        </figure>
        <div class="intro-copy">
            <div class="eyebrow">{{ $welcomeContent->hero_kicker ?? 'Agile hardware consulting' }}</div>
            <h1>{{ $welcomeContent->hero_h1_em ?? 'Reduce risk.' }} <strong>{{ $welcomeContent->hero_h1_strong ?? 'Ship faster.' }}</strong></h1>
            <p>{{ $intro && $intro !== $original ? $intro : 'Dr. Kevin Thompson helps hardware teams find integration problems early, before a design change puts the launch date at risk.' }}</p>
            <div class="actions">
                <a class="action" href="{{ $contact }}">{{ ($welcomeContent->hero_cta_secondary_text ?? 'Get in Touch') === 'Get in Touch' ? 'Talk to Kevin' : $welcomeContent->hero_cta_secondary_text }}
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 12h17m-7-7 7 7-7 7"/></svg>
                </a>
                <a class="outline-link" href="#challenges">Find your challenge <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v16m-7-7 7 7 7-7"/></svg></a>
            </div>
        </div>
    </section>

    @include('landing-pages.partials.trusted-by')

    @php
        $guides = config('hardware_challenges');
        $points = array_column($guides, 'title');
        $guideKeys = [];
        foreach ($guides as $key => $guide) {
            $guideKeys[$guide['seed']] = $guideKeys[$guide['title']] = $key;
        }
        $title = $welcomeContent->pain_title ?? null;
        $closing = $welcomeContent->pain_footer ?? null;
    @endphp
    <section id="challenges" class="chapter hardware-risks" aria-labelledby="risks-heading">
        <div class="chapter-intro">
            <div class="kicker">Hardware development</div>
            <h2 id="risks-heading">{{ $title && $title !== 'If your organization is experiencing...' ? $title : 'If your organization is experiencing ...' }}</h2>
            <p>{{ $welcomeContent->hero_p2 ?? 'We understand how hardware development differs from software development, and how to apply Agile processes to the hardware world.' }}</p>
        </div>
        <div>
            <ol class="issues">
                @foreach(($welcomeContent->pain_list ?? []) ?: $points as $point)
                    @php
                        $key = $guideKeys[$point] ?? null;
                        $guide = $guides[$key] ?? null;
                        $inquiry = $guide && in_array($contact, [route('contact'), route('contact', [], false)], true)
                            ? route('contact', ['challenge' => $key]) : $contact;
                    @endphp
                    <li>
                        <details name="challenge" @if($loop->first) open @endif>
                            <summary>
                                <span class="index" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                                {{ $guide['title'] ?? $point }}
                            </summary>
                            <div class="next-step">
                                @if($guide)
                                    <p>{{ $guide['step'] }}</p>
                                @endif
                                <a class="text-link" href="{{ $inquiry }}">Discuss this with Kevin
                                    <svg class="diagonal" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg>
                                </a>
                            </div>
                        </details>
                    </li>
                @endforeach
            </ol>
            <a class="text-link help-link" href="{{ $contact }}">
                {{ $closing && $closing !== '...we can help.' ? $closing : '... I can help.' }}
                <svg class="diagonal" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg>
            </a>
        </div>
    </section>

    <section id="services" class="chapter">
        <div class="chapter-intro">
            <div class="kicker">{{ $welcomeContent->offer_kicker ?? 'What We Offer' }}</div>
            <h2>{{ $welcomeContent->offer_title ?? 'Consulting &' }} <em>{{ $welcomeContent->offer_title_em ?? 'Training Services' }}</em></h2>
            @if(!$intro || $intro === $original)
                <p>{{ $original }}</p>
            @endif
            <p>{{ $welcomeContent->offer_body ?? 'Start with an assessment of your delivery process, work with Kevin on a specific project, or bring a hands-on class to your team.' }}</p>
            <a class="text-link" href="{{ $welcomeContent->hero_cta_primary_link ?? route('services.training') }}">{{ $welcomeContent->hero_cta_primary_text ?? 'View all services' }} <svg class="diagonal" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg></a>
        </div>
        <div class="service-list">
            @foreach ($consultingServices as $service)
                <details name="expertise" @if($loop->first) open @endif>
                    <summary><span>{{ sprintf('%02d', $loop->iteration) }}</span>{{ $service->title }}</summary>
                    <p>{{ $service->short_description }}</p>
                    <a class="text-link" href="{{ route('services.training', ['slug' => $service->slug]) }}">Explore consulting <svg class="diagonal" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg></a>
                </details>
            @endforeach
            @if($trainingClasses->isNotEmpty())
                <details name="expertise" @if($consultingServices->isEmpty()) open @endif>
                    <summary><span>{{ sprintf('%02d', $consultingServices->count() + 1) }}</span>Team training</summary>
                    @foreach($trainingClasses as $training)
                        <a class="course" href="{{ route('training', $training->slug) }}">{{ $training->title }} <svg class="diagonal" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg></a>
                        @if($training->short_description)
                            <p>{{ $training->short_description }}</p>
                        @endif
                    @endforeach
                </details>
            @endif
            @if($trainingClasses->isEmpty() && $consultingServices->isEmpty())
                <a class="text-link" href="{{ route('contact') }}">Discuss your team’s needs <svg class="diagonal" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg></a>
            @endif
        </div>
    </section>

    <section id="principal" class="chapter principal">
        <div class="principal-media">
            @if($portrait)
                <img src="{{ $portraitSrc }}" width="667" height="1000" alt="Dr. Kevin Thompson" loading="lazy">
            @endif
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
        <div>
            <div class="kicker">{{ $welcomeContent->principal_kicker ?? 'Our Principal' }}</div>
            <h2>{{ $welcomeContent->principal_h2_name ?? 'Dr. Kevin' }} <em>{{ $welcomeContent->principal_h2_em ?? 'Thompson' }}</em></h2>
            <p>
                {{ $welcomeContent->principal_p1 ?? 'Our Principal, Dr. Kevin Thompson, Ph.D. (Physics) is one of the most experienced Agile consultants in the field, having successfully completed more than 100 client engagements.' }}
            </p>
            <p>
                {{ $welcomeContent->principal_p2 ?? 'Dr. Thompson has helped numerous clients improve their ability to deliver both software and hardware products. He successfully pioneered Agile hardware development and remains a thought leader in the field. He has helped clients develop a variety of hardware products, from laboratory equipment to telecommunications products to jet engines.' }}
            </p>
            <p>
                {!! $welcomeContent->principal_p3 ?? 'He has written extensively on Agile topics, including in his book, <em>Solutions for Agile Governance in the Enterprise (Sage): Agile Project, Program, and Portfolio Management for Development of Hardware and Software Products.</em>' !!}
            </p>

            <a class="text-link" href="{{ route('about') }}">More about Kevin <svg class="diagonal" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg></a>
        </div>
    </section>

    @include('landing-pages.partials.faq')

    <section class="invitation chapter">
        <img class="invitation-photo" src="/img/frontend/electronics.webp" alt="" loading="lazy">
        <h2>What’s slowing <em>your team down?</em></h2>
        <a class="action" href="{{ $contact }}">Talk to Kevin <svg class="diagonal" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg></a>
    </section>
@endsection
