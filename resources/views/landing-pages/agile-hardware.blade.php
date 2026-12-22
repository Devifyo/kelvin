@extends('layouts.app')

{{-- Agile Hardware Development — a single page whose hero, body and SEO fields
     are edited in Admin. The layout owns <title>, canonical and the meta tags;
     this view only sets the sections. Hero = <x-page-header> (the page's only
     H1); body headings start at H2. All text is server-rendered. --}}
@section('title', $page->meta_title ?: 'Agile Hardware Development: Applying Scrum to Hardware Engineering')
@section('meta_description', $page->meta_description ?: 'How Dr. Kevin Thompson adapts Agile principles and the Scrum framework to hardware engineering: long lead times, specialized disciplines, integration risk and release planning.')
@section('meta_keywords', $page->meta_keywords ?: 'agile hardware development, scrum for hardware, agile hardware consulting, hardware product development, Kevin Thompson')
@if($page->og_image)
    @section('og_image', \Illuminate\Support\Facades\Storage::url($page->og_image))
@endif
@if($isPreview)
    @section('meta_robots', 'noindex, nofollow')
@endif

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
                        <p>Agile consultant and trainer specializing in Agile hardware development, with consulting and training engagements in more than 100 engineering organizations worldwide. <a href="{{ route('about') }}">About Dr. Thompson &rarr;</a></p>
                    </div>
                </div>

            </div>
        </article>

    </div>
</section>

@endsection

@push('scripts')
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
