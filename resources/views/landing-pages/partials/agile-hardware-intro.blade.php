{{--
    Home page section "Agile Hardware Development: An Adapted Approach",
    placed just before the client logos.
    Expects:
      $intro : array|null from App\Models\WelcomePageContent::agileIntro() — null = switched off
    Text and links are in the server-rendered HTML (no JS needed to read them).
--}}
@if(!empty($intro))
<section id="agile-hardware-intro" class="ah-intro" aria-labelledby="agile-hardware-intro-title">
    <style>
        .ah-intro {
            background: var(--slate);
            padding: 6rem 4.5rem;
            position: relative;
            overflow: hidden;
        }
        .ah-intro::before {
            content: ''; position: absolute; left: 0; right: 0; top: 0; height: 3px;
            background: linear-gradient(90deg, transparent, var(--copper), transparent);
        }
        .ah-intro-wrap { max-width: 860px; margin: 0 auto; text-align: center; }
        .ah-intro .kicker {
            display: inline-flex; align-items: center; justify-content: center; gap: .75rem;
            font-family: -apple-system, sans-serif; font-size: .72rem; font-weight: 700;
            letter-spacing: .2em; text-transform: uppercase; color: var(--copper3); margin-bottom: 1.25rem;
        }
        .ah-intro .kicker::before, .ah-intro .kicker::after {
            content: ''; width: 30px; height: 1px; background: var(--copper2);
        }
        .ah-intro-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: clamp(2.1rem, 4vw, 3.1rem);
            font-weight: 600; color: var(--ivory); line-height: 1.12; margin: 0 0 1.5rem;
            text-wrap: balance;
        }
        .ah-intro-title em { font-style: italic; color: var(--copper3); }
        .ah-intro-rule { width: 56px; height: 2px; background: var(--copper); margin: 0 auto 2.25rem; }
        .ah-intro-body { text-align: left; }
        .ah-intro-body p, .ah-intro-body li {
            font-size: 1.08rem; line-height: 1.85; color: rgba(250, 247, 242, .86); margin: 0 0 1.35rem;
        }
        .ah-intro-body li { margin-bottom: .5rem; }
        .ah-intro-body ul, .ah-intro-body ol { margin: 0 0 1.35rem 1.4rem; }
        .ah-intro-body > :last-child { margin-bottom: 0; }
        .ah-intro-body strong, .ah-intro-body b { color: var(--ivory); }
        .ah-intro-body a {
            color: var(--copper3); font-weight: 600;
            text-decoration: underline; text-decoration-thickness: 1px; text-underline-offset: 4px;
            transition: color .25s;
        }
        .ah-intro-body a:hover, .ah-intro-body a:focus-visible { color: #fff; }
        @media (max-width: 900px) {
            .ah-intro { padding: 4rem 1.75rem; }
            .ah-intro-body p, .ah-intro-body li { font-size: 1.02rem; }
        }
    </style>

    <div class="ah-intro-wrap">
        @if($intro['kicker'] !== '')
            <div class="kicker">{{ $intro['kicker'] }}</div>
        @endif
        <h2 id="agile-hardware-intro-title" class="ah-intro-title">{{ $intro['title'] }}@if($intro['title_em'] !== '') <em>{{ $intro['title_em'] }}</em>@endif</h2>
        <div class="ah-intro-rule" aria-hidden="true"></div>
        <div class="ah-intro-body">{!! $intro['body'] !!}</div>
    </div>
</section>
@endif
