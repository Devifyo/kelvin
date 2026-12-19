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
                <img src="/img/frontend/vision.webp" alt="Industrial robotic arm with a parallel gripper and two docking stations">
            </div>
            <div class="view-tools">
                <span class="arm-status" role="status">Drag to rotate</span>
                <button class="run-arm" type="button">Test grip</button>
                <button class="reset-view" aria-label="Reset robot" title="Reset robot">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 10a8 8 0 1 1 1 7M4 4v6h6"/></svg>
                </button>
            </div>
        </div>
        <div class="intro-copy">
            <div class="eyebrow">{{ $welcomeContent->hero_kicker ?? 'Agile hardware consulting' }}</div>
            <h1>{{ $welcomeContent->hero_h1_em ?? 'Reduce risk.' }} <strong>{{ $welcomeContent->hero_h1_strong ?? 'Ship faster.' }}</strong></h1>
            <p>{{ $intro ?: $original }}</p>
            <div class="actions">
                <a class="action" href="{{ $contact }}">{{ $welcomeContent->hero_cta_secondary_text ?? 'Talk to Kevin' }}
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 12h17m-7-7 7 7-7 7"/></svg>
                </a>
                <a class="outline-link" href="#services">Explore services <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v16m-7-7 7 7 7-7"/></svg></a>
            </div>
        </div>
    </section>

    @include('landing-pages.partials.trusted-by')

    @php
        // Use the supplied Home1 wording in place of the original seed copy.
        // Keep custom entries and subsequently added CMS items editable.
        $seedPoints = [
            'Don\'t discover the real problems until integration',
            'Have development cycles that are too long',
            'Discover too many risks only when they blow up—late',
            'Have late design changes that are extremely expensive',
            'Have hardware and software teams moving at different speeds',
            'Don\'t get real customer feedback until it\'s too late',
            'Have engineers spend months designing before testing assumptions',
        ];
        $points = [
            'Late discovery of critical integration problems',
            'Development cycles that are too long',
            "Technical risks that aren't identified until they become expensive to address",
            'Costly late-stage design changes',
            'Hardware and software teams moving at different speeds',
            'Customer feedback arriving too late to influence development',
            'Engineers spending months designing before validating assumptions',
        ];
        $copy = array_combine($seedPoints, $points);
        $title = $welcomeContent->pain_title ?? null;
        $closing = $welcomeContent->pain_footer ?? null;
    @endphp
    <section class="chapter hardware-risks" aria-labelledby="risks-heading">
        <div class="chapter-intro">
            <div class="kicker">Hardware development</div>
            <h2 id="risks-heading">{{ $title && $title !== 'If your organization is experiencing...' ? $title : 'If your organization is experiencing ...' }}</h2>
            <p>{{ $welcomeContent->hero_p2 ?? 'We understand how hardware development differs from software development, and how to apply Agile processes to the hardware world.' }}</p>
        </div>
        <div>
            <ol class="issues">
                @foreach(($welcomeContent->pain_list ?? []) ?: $points as $point)
                    <li><span class="index" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span><span>{{ $copy[$point] ?? $point }}</span></li>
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

@push('scripts')
    <script type="module" src="/js/vision.js"></script>
@endpush
