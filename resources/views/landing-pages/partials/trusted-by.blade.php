{{--
    Reusable "Trusted By" homepage section.
    Expects:
      $featuredClients : Collection of active + featured App\Models\Client (sorted)
      $clientsCount    : int  total active clients
      $welcomeContent  : App\Models\WelcomePageContent (optional) — CMS text + on/off toggle
    Renders nothing when the section is disabled in the CMS or there are no featured clients.
--}}
@php
    $featuredClients = $featuredClients ?? collect();
    $tc = $welcomeContent ?? null;

    // CMS-managed copy with sensible defaults.
    $trustedEnabled    = $tc?->trusted_enabled ?? true;
    $trustedKicker     = $tc?->trusted_kicker     ?: 'Our Clients';
    $trustedTitle      = $tc?->trusted_title      ?: 'Trusted By';
    $trustedTitleEm    = $tc?->trusted_title_em   ?: 'Industry Leaders';
    $trustedCountLabel = $tc?->trusted_count_label ?: 'Clients Served';
    $trustedCtaText    = $tc?->trusted_cta_text   ?: 'View All Clients';
@endphp

@if($trustedEnabled && $featuredClients->isNotEmpty())
<section id="trusted-by" class="trusted-by" aria-labelledby="trusted-by-title">
    <div class="trusted-wrap">
        <div class="trusted-heading">
            <p class="kicker">
                @if(($clientsCount ?? 0) > 0)
                    {{ $clientsCount }} {{ $trustedCountLabel }}
                @else
                    {{ $trustedKicker }}
                @endif
            </p>
            <h2 id="trusted-by-title" class="section-h">{{ $trustedTitle }} <em>{{ $trustedTitleEm }}</em></h2>
        </div>
        <ul class="trusted-grid" aria-label="{{ $trustedKicker }}">
            @foreach($featuredClients as $client)
                @php
                    // Only substitute bundled seed artwork. Keep CMS uploads intact.
                    $logo = $client->logo_url;
                    if (preg_match('~^clients/seed/([A-Za-z]+)\.jpg$~', $client->logo ?? '', $match)) {
                        $vector = '/img/frontend/clients/'.$match[1].'.svg';
                        if (is_file(public_path($vector))) {
                            $logo = $vector;
                        }
                    }
                @endphp
                <li class="trusted-logo">
                    @if($client->website_url)
                        <a href="{{ $client->website_url }}" target="_blank" rel="noopener nofollow" title="{{ $client->name }}">
                    @endif
                    @if($logo)
                        <img src="{{ $logo }}" alt="{{ $client->name }}" loading="lazy" width="144" height="60">
                    @else
                        <span>{{ $client->name }}</span>
                    @endif
                    @if($client->website_url)
                        </a>
                    @endif
                </li>
            @endforeach
        </ul>
        @isset($clientLabel)
            <span class="client-label">{{ $clientLabel }}</span>
        @endisset
        <a class="trusted-link" href="{{ route('clients') }}">
            {{ $trustedCtaText }}
            <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M3 12h17m-7-7 7 7-7 7"/>
            </svg>
        </a>
    </div>
</section>
@endif
