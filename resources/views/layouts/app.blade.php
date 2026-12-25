<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>

    @php
        use App\Models\AppSetting;
        use Illuminate\Support\Facades\Storage;

        // Brand
        $_c          = AppSetting::resolvedColors();
        $_favicon    = AppSetting::get('favicon');
        $_faviconUrl = $_favicon ? Storage::disk('public')->url($_favicon) : null;
        $_appIcon    = AppSetting::get('app_icon');
        $_appIconUrl = $_appIcon ? Storage::disk('public')->url($_appIcon) : null;
        $_appName    = AppSetting::get('app_name');

        // SEO settings (all cached)
        $_titleSuffix    = AppSetting::get('seo_title_suffix', '');
        $_defaultDesc    = AppSetting::get('seo_default_desc')
            ?: 'Expert consulting, training, and methodologies bridging the gap between hardware engineering and Agile software development.';
        $_ogImageRaw     = AppSetting::get('seo_og_image', '');
        // The AppSetting may hold either a full URL (legacy / external CDN)
        // or a relative storage path uploaded via admin (e.g. "app-settings/og-image.webp").
        $_ogImage = '';
        if ($_ogImageRaw) {
            $_ogImage = preg_match('#^https?://#i', $_ogImageRaw)
                ? $_ogImageRaw
                : asset('storage/' . ltrim(preg_replace('#^/?storage/#', '', $_ogImageRaw), '/'));
        }
        $_twitterHandle  = ltrim(AppSetting::get('seo_twitter_handle', ''), '@');
        $_linkedinUrl    = AppSetting::get('seo_linkedin_url', '');
        // Search Console hands out "google-site-verification=TOKEN"; the meta
        // tag wants the bare token, so accept either form from the admin.
        $_googleVerify   = trim(preg_replace('/^\s*google-site-verification\s*=\s*/i', '', (string) AppSetting::get('seo_google_verify', '')));
        $_bingVerify     = AppSetting::get('seo_bing_verify', '');
        $_ga4Id          = AppSetting::get('seo_ga4_id', '');
        $_gtmId          = AppSetting::get('seo_gtm_id', '');
        $_adsId          = AppSetting::get('seo_google_ads_id', '');
        $_schemaJobTitle = AppSetting::get('seo_schema_job_title') ?: 'Agile Hardware Development Consultant & Trainer';
        $_schemaOrgName  = AppSetting::get('seo_schema_org_name')  ?: 'Kevin Thompson Ph.D. Consulting';
        // sameAs is how search and AI engines resolve WHICH "Kevin Thompson"
        // this is. Beyond LinkedIn/X, `seo_sameas_urls` takes one profile URL
        // per line (ORCID, Google Scholar, Amazon author page, Scrum Alliance,
        // Wikidata, …) so more identity sources can be added without a deploy.
        $_extraSameAs = preg_split('/\r\n|\r|\n/', (string) AppSetting::get('seo_sameas_urls', '')) ?: [];
        $_sameAs = array_values(array_unique(array_filter(array_map('trim', array_merge([
            $_linkedinUrl,
            $_twitterHandle ? 'https://x.com/' . $_twitterHandle : '',
        ], $_extraSameAs)), fn ($u) => $u !== '' && preg_match('#^https?://#i', $u))));

        $_suffix  = $_titleSuffix ? ' ' . ltrim($_titleSuffix) : '';
        $_pageUrl = url()->current();
    @endphp

    {{-- Google Consent Mode v2 — MUST run before GTM/GA4 so ad & analytics
         storage stay denied until the visitor accepts via the cookie banner.
         Returning visitors who already accepted are granted immediately. --}}
    @if($_gtmId || $_ga4Id || $_adsId)
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        (function () {
            var m = document.cookie.match(/(?:^|; )cookie_consent=([^;]+)/);
            var granted = m && decodeURIComponent(m[1]) === 'accepted' ? 'granted' : 'denied';
            gtag('consent', 'default', {
                ad_storage: granted,
                ad_user_data: granted,
                ad_personalization: granted,
                analytics_storage: granted,
                functionality_storage: 'granted',
                security_storage: 'granted',
                wait_for_update: 500
            });
        })();
    </script>
    @endif

    {{-- Google Tag Manager (head) --}}
    @if($_gtmId)
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ $_gtmId }}');</script>
    @endif

    {{-- Core meta --}}
    <title>@yield('title', $_appName){{ $_suffix }}</title>
    <meta name="description" content="@yield('meta_description', $_defaultDesc)">
    <meta name="keywords"    content="@yield('meta_keywords', 'Agile Hardware, Scrum, Embedded Systems, Agile Consulting, Software Engineering')">
    <meta name="author"      content="Dr. Kevin Thompson">
    <link rel="canonical"    href="{{ $_pageUrl }}" />

    {{-- Robots: pages are indexable by default; a view may opt out (e.g. the
         thank-you confirmation page) with @section('meta_robots', 'noindex, follow'). --}}
    @hasSection('meta_robots')
    <meta name="robots" content="@yield('meta_robots')">
    @endif

    {{-- Search engine verification --}}
    @if($_googleVerify)
    <meta name="google-site-verification" content="{{ $_googleVerify }}" />
    @endif
    @if($_bingVerify)
    <meta name="msvalidate.01" content="{{ $_bingVerify }}" />
    @endif

    {{-- Open Graph --}}
    @php
        // Resolve the og:image with a three-tier fallback so every page has a preview.
        // 1) page-level @section('og_image')   2) seo_og_image AppSetting   3) headshot fallback
        $_ogImageDefault = $_ogImage ?: asset('img/frontend/Dr.%20Kevin%20Thompson.webp');
    @endphp
    <meta property="og:type"        content="@yield('og_type', 'website')">
    <meta property="og:url"         content="{{ $_pageUrl }}">
    <meta property="og:site_name"   content="{{ $_appName }}">
    <meta property="og:title"       content="@yield('title', $_appName){{ $_suffix }}">
    <meta property="og:description" content="@yield('meta_description', $_defaultDesc)">
    <meta property="og:locale"      content="en_US">
    <meta property="og:image"       content="@yield('og_image', $_ogImageDefault)">
    <meta property="og:image:alt"   content="@yield('og_image_alt', 'Dr. Kevin Thompson, Ph.D. — Agile hardware development consultant')">
    @if($_ogImage)
    <meta property="og:image:width"  content="1200">
    <meta property="og:image:height" content="630">
    @endif

    {{-- Twitter / X Card --}}
    <meta name="twitter:card"        content="summary_large_image">
    <meta name="twitter:url"         content="{{ $_pageUrl }}">
    <meta name="twitter:title"       content="@yield('title', $_appName){{ $_suffix }}">
    <meta name="twitter:description" content="@yield('meta_description', $_defaultDesc)">
    <meta name="twitter:image"       content="@yield('og_image', $_ogImageDefault)">
    <meta name="twitter:image:alt"   content="@yield('og_image_alt', 'Dr. Kevin Thompson, Ph.D. — Agile hardware development consultant')">
    @if($_twitterHandle)
    <meta name="twitter:site"    content="{{ '@' . $_twitterHandle }}">
    <meta name="twitter:creator" content="{{ '@' . $_twitterHandle }}">
    @endif

    {{-- JSON-LD Structured Data (sitewide canonical entities — pages reference via @id) --}}
    @php
        $_base = url('/');
        $_portraitUrl = asset('img/frontend/Dr.%20Kevin%20Thompson.webp');
        $_person = [
            '@type'            => 'Person',
            '@id'              => $_base . '/#person',
            'name'             => 'Kevin Thompson',
            // The forms people actually type into search ("dr kevin thompson",
            // "kevin thompson phd") — schema only, nothing visible changes.
            'alternateName'    => ['Dr. Kevin Thompson', 'Kevin Thompson, Ph.D.', 'Kevin Thompson PhD', 'Dr. Kevin Thompson, Ph.D.'],
            'givenName'        => 'Kevin',
            'familyName'       => 'Thompson',
            'honorificPrefix'  => 'Dr.',
            'honorificSuffix'  => 'Ph.D.',
            'jobTitle'         => $_schemaJobTitle,
            'description'      => 'Agile hardware development consultant, trainer, and author. Helps R&D and hardware teams adopt Scrum and scale Agile.',
            'url'              => url('/about-kevin-thompson'),
            'image'            => [
                '@type'  => 'ImageObject',
                'url'    => $_portraitUrl,
                'width'  => 320,
                'height' => 400,
                'caption'=> 'Dr. Kevin Thompson, Ph.D. — Agile hardware consultant',
            ],
            'worksFor'         => ['@id' => $_base . '/#organization'],
            'knowsAbout'       => [
                'Agile hardware development',
                'Scrum',
                'Kanban',
                'Agile transformation',
                'Agile portfolio management',
                'Embedded systems development',
            ],
        ];
        if (count($_sameAs)) {
            $_person['sameAs'] = $_sameAs;
        }

        $_organization = [
            '@type'         => 'Organization',
            '@id'           => $_base . '/#organization',
            'name'          => $_schemaOrgName,
            'url'           => $_base,
            'founder'       => ['@id' => $_base . '/#person'],
            'knowsAbout'    => [
                'Agile hardware development',
                'Scrum',
                'Kanban',
                'Agile transformation',
                'Embedded systems development',
            ],
            'areaServed'    => 'Worldwide',
        ];
        if ($_ogImage) {
            $_organization['logo'] = [
                '@type' => 'ImageObject',
                'url'   => $_ogImage,
            ];
        }
        if (count($_sameAs)) {
            $_organization['sameAs'] = $_sameAs;
        }

        $_website = [
            '@type'           => 'WebSite',
            '@id'             => $_base . '/#website',
            'url'             => $_base,
            'name'            => $_appName,
            'alternateName'   => ['Dr. Kevin Thompson, Ph.D.', 'Kevin Thompson Ph.D. — Agile Hardware Development Consulting'],
            'inLanguage'      => 'en-US',
            'publisher'       => ['@id' => $_base . '/#organization'],
            'potentialAction' => [
                '@type'       => 'SearchAction',
                'target'      => [
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => url('/agile-insights-blog') . '?search={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];

        $_jsonLd = [
            '@context' => 'https://schema.org',
            '@graph'   => [$_person, $_organization, $_website],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($_jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}</script>

    @stack('schema')

    {{-- Global site tag (gtag.js) — loaded once for any gtag-based IDs handled
         outside GTM: GA4 (only when GTM is absent, since GTM loads GA4 itself)
         and the Google Ads conversion tag. Consent Mode defaults (set above)
         keep ad/analytics storage denied until the visitor accepts. --}}
    @php
        $_gtagIds = array_values(array_filter([
            (! $_gtmId && $_ga4Id) ? $_ga4Id : null,
            $_adsId ?: null,
        ]));
    @endphp
    @if(!empty($_gtagIds))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $_gtagIds[0] }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        @foreach($_gtagIds as $_gid)
        gtag('config', '{{ $_gid }}');
        @endforeach
    </script>
    @endif
    <link rel="apple-touch-icon" sizes="180x180" href="{{ $_faviconUrl ?? '/apple-touch-icon.png' }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ $_faviconUrl ?? '/favicon-32x32.png' }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ $_faviconUrl ?? '/favicon-16x16.png' }}">
    <link rel="manifest" href="/site.webmanifest">
    <link rel="shortcut icon" href="{{ $_faviconUrl ?? '/favicon.ico' }}">
    <meta name="theme-color" content="{{ $_c['slate'] }}">

    {{-- Cormorant Garamond — the site's display serif (referenced throughout the CSS).
         Preconnect + font-display:swap so it loads fast without blocking render. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="/css/frontend/main.css?v={{ @filemtime(public_path('css/frontend/main.css')) }}">

    {{-- Dynamic color override — keeps main.css static, just replaces the tokens --}}
    <style>
        :root {
            --slate:       {{ $_c['slate'] }};
            --slate2:      {{ $_c['slate2'] }};
            --slate3:      {{ $_c['slate3'] }};
            --copper:      {{ $_c['copper'] }};
            --copper2:     {{ $_c['copper2'] }};
            --copper3:     {{ $_c['copper3'] }};
            --copper4:     {{ $_c['copper4'] }};
            --copper-dark: {{ $_c['copperDark'] }};
        }
        /* main.css hardcodes the pinned nav color as rgba() — override it here */
        #nav.pinned { background: {{ $_c['slate'] }}f7 !important; }
        /* Accessibility: skip-to-content link, visible only on keyboard focus */
        .skip-link {
            position: absolute; left: -9999px; top: 0; z-index: 1000;
            background: var(--slate); color: #fff; padding: 0.75rem 1.25rem;
            font-family: -apple-system, sans-serif; font-size: 0.85rem; font-weight: 600; border-radius: 0 0 8px 0;
        }
        .skip-link:focus { left: 0; }
    </style>

    @stack('styles')
</head>
<body>

    <a href="#main" class="skip-link">Skip to content</a>

    @include('layouts.partials.frontend.header', ['appName' => $_appName, 'appIconUrl' => $_appIconUrl])

    <main id="main">
        @yield('content')
    </main>

    @include('layouts.partials.frontend.footer', ['appName' => $_appName])

    @include('layouts.partials.frontend.cookie-consent')

    <script>
        /* sticky nav  */
        const nav = document.getElementById('nav');
        window.addEventListener('scroll', () => {
            nav.classList.toggle('pinned', window.scrollY > 55);
        }, { passive: true });

        /* mobile drawer */
        function toggleDrawer() {
            const b = document.getElementById('burger');
            const d = document.getElementById('drawer');
            b.classList.toggle('x');
            d.classList.toggle('show');
            document.body.style.overflow = d.classList.contains('show') ? 'hidden' : '';
        }
        function closeDrawer() {
            document.getElementById('burger').classList.remove('x');
            document.getElementById('drawer').classList.remove('show');
            document.body.style.overflow = '';
        }

        /* Resources dropdown — hover is CSS-driven; this adds click / keyboard support */
        document.querySelectorAll('[data-nav-dropdown]').forEach((dd) => {
            const toggle = dd.querySelector('.nav-dd-toggle');
            if (!toggle) return;
            toggle.addEventListener('click', (e) => {
                e.stopPropagation();
                const open = dd.classList.toggle('open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            document.addEventListener('click', (e) => {
                if (!dd.contains(e.target)) {
                    dd.classList.remove('open');
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
            dd.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    dd.classList.remove('open');
                    toggle.setAttribute('aria-expanded', 'false');
                    toggle.focus();
                }
            });
        });

        /* ─────────────────────────────────────────
           GLOBAL SCROLL REVEAL ANIMATION
           Works on any page with class="reveal"
        ───────────────────────────────────────── */
        const revealObs = new IntersectionObserver((entries) => {
          entries.forEach(e => {
            if (e.isIntersecting) {
              e.target.classList.add('in');
              revealObs.unobserve(e.target);
            }
          });
        }, { threshold: 0.1, rootMargin: '0px 0px -48px 0px' });

        // Elements taller than the viewport can never reach the 10% threshold
        // (only a sliver fits on screen at once), so they would stay hidden
        // forever. Reveal those as soon as any part of them is visible.
        const tallObs = new IntersectionObserver((entries) => {
          entries.forEach(e => {
            if (e.isIntersecting) {
              e.target.classList.add('in');
              tallObs.unobserve(e.target);
            }
          });
        }, { threshold: 0 });

        document.querySelectorAll('.reveal').forEach(el => {
          (el.offsetHeight > window.innerHeight * 0.8 ? tallObs : revealObs).observe(el);
        });
    </script>
    
    @stack('scripts')
<x-alert />
</body>
</html>