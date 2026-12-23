@extends('layouts.app')

{{-- Agile Hardware Development — a single page whose hero, body and SEO fields
     are edited in Admin. The layout owns <title>, canonical and the meta tags;
     this view only sets the sections. Hero = <x-page-header> (the page's only
     H1); body headings start at H2. All text is server-rendered. --}}
@section('title', $page->seoTitle())
@section('meta_description', $page->seoDescription())
@section('meta_keywords', $page->seoKeywords())
@section('og_type', 'article')
@if($page->og_image_url)
    @section('og_image', $page->og_image_url)
    @section('og_image_alt', $page->headerTitle())
@endif
@if($isPreview)
    @section('meta_robots', 'noindex, nofollow')
@endif

{{-- Article Open Graph tags + breadcrumb structured data (head), as on the blog pages --}}
@push('schema')
    @if($page->updated_at)<meta property="article:modified_time" content="{{ $page->updated_at->toIso8601String() }}">@endif
    <meta property="article:author" content="Dr. Kevin Thompson">
    @php
        $_crumbs = json_encode([
            '@context' => 'https://schema.org',
            '@type'    => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $page->headerTitle(), 'item' => route('agile-hardware')],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    @endphp
    <script type="application/ld+json">{!! $_crumbs !!}</script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/frontend/blog-view.css') }}?v={{ @filemtime(public_path('css/frontend/blog-view.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/frontend/paper-read.css') }}">
    <link rel="stylesheet" href="{{ asset('css/frontend/agile-hardware.css') }}?v={{ @filemtime(public_path('css/frontend/agile-hardware.css')) }}">
@endpush

@section('content')

@php $toc = $page->toc; @endphp

<div class="reading-progress-container">
    <div class="reading-progress-bar" id="reading-progress"></div>
</div>

@if($isPreview)
    <div class="ahd-draft-banner" role="status">
        <strong>Draft preview.</strong> Only signed-in admins can see this page. Visitors get "page not found"
        and the menu link stays hidden until it is published.
    </div>
@endif

<x-page-header page="agile-hardware" />

<section class="ahd-section">
    <div class="ahd-layout {{ count($toc) >= 2 ? 'has-toc' : '' }}">

        @if(count($toc) >= 2)
            <aside class="ahd-toc-side" aria-label="On this page">
                <div class="ahd-toc-title">On this page</div>
                <ol class="ahd-toc-list">
                    @foreach($toc as $item)
                        <li><a href="#{{ $item['id'] }}">{{ $item['text'] }}</a></li>
                    @endforeach
                </ol>
            </aside>
        @endif

        <article class="ahd-article">
            <div class="ahd-article-body">

                <div class="ahd-meta">
                    <img src="{{ asset('img/frontend/Dr.%20Kevin%20Thompson.webp') }}" alt="Dr. Kevin Thompson, Ph.D. — Agile hardware consultant" class="ahd-meta-avatar" width="44" height="44" loading="lazy" decoding="async">
                    <div>
                        <strong>Dr. Kevin Thompson, Ph.D.</strong>
                        <span>
                            @if($page->updated_at)Updated {{ $page->updated_at->format('F j, Y') }} &middot; @endif
                            {{ $page->read_minutes }} min read
                        </span>
                    </div>
                </div>

                @if(count($toc) >= 2)
                    <details class="ahd-toc-inline">
                        <summary>On this page</summary>
                        <ol class="ahd-toc-list">
                            @foreach($toc as $item)
                                <li><a href="#{{ $item['id'] }}">{{ $item['text'] }}</a></li>
                            @endforeach
                        </ol>
                    </details>
                @endif

                @if(filled(trim(strip_tags((string) $page->body, '<img>'))))
                    <div class="rich-content">
                        {!! $page->body_html !!}
                    </div>
                @elseif($isPreview)
                    <p class="ahd-empty">No page text yet. Add it in Admin → Agile Hardware Development.</p>
                @endif

                <div class="author-bio-box ahd-bio">
                    <img src="{{ asset('img/frontend/Dr.%20Kevin%20Thompson.webp') }}" alt="Dr. Kevin Thompson, Ph.D. — Agile hardware consultant" width="80" height="80" loading="lazy" decoding="async">
                    <div class="author-bio-text">
                        <p class="ahd-bio-name">Dr. Kevin Thompson, Ph.D.</p>
                        <p>Agile consultant and trainer specializing in Agile hardware development, with consulting and training engagements in more than 200 engineering organizations worldwide. <a href="{{ route('about') }}">About Dr. Thompson &rarr;</a></p>
                    </div>
                </div>

            </div>
        </article>

    </div>
</section>

@endsection

@push('scripts')
{{-- Page-level JSON-LD: Article, like the blog pages — author/publisher referenced by @id from the layout graph --}}
@php
    $_articleJsonLd = json_encode(array_filter([
        '@context'         => 'https://schema.org',
        '@type'            => 'Article',
        'mainEntityOfPage' => route('agile-hardware'),
        'url'              => route('agile-hardware'),
        'headline'         => $page->schemaHeadline(),
        'description'      => $page->seoDescription(),
        'image'            => $page->og_image_url,
        'datePublished'    => optional($page->created_at)->toAtomString(),
        'dateModified'     => optional($page->updated_at)->toAtomString(),
        'author'           => ['@id' => url('/') . '/#person'],
        'publisher'        => ['@id' => url('/') . '/#organization'],
        'articleSection'   => 'Agile Hardware Development',
        'keywords'         => $page->seoKeywords(),
        'wordCount'        => $page->word_count,
        'inLanguage'       => 'en-US',
    ], fn ($v) => $v !== null && $v !== ''), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_HEX_TAG);
@endphp
<script type="application/ld+json">{!! $_articleJsonLd !!}</script>

<script>
(function () {
    // Reading progress bar
    const bar = document.getElementById('reading-progress');
    if (bar) {
        window.addEventListener('scroll', () => {
            const top = document.documentElement.scrollTop || document.body.scrollTop;
            const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            bar.style.width = (height > 0 ? (top / height) * 100 : 0) + '%';
        }, { passive: true });
    }

    // Highlight the section being read in the side "On this page" list
    const links = document.querySelectorAll('.ahd-toc-side a');
    if (!links.length || !('IntersectionObserver' in window)) return;
    const byId = {};
    links.forEach(a => byId[decodeURIComponent(a.hash.slice(1))] = a);
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            links.forEach(a => a.classList.remove('active'));
            byId[entry.target.id]?.classList.add('active');
        });
    }, { rootMargin: '-15% 0px -70% 0px' });
    Object.keys(byId).forEach(id => {
        const el = document.getElementById(id);
        if (el) observer.observe(el);
    });

    // Close the mobile list after a jump
    document.querySelectorAll('.ahd-toc-inline a').forEach(a =>
        a.addEventListener('click', () => a.closest('details').removeAttribute('open')));
})();
</script>
@endpush
