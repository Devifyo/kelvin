<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WelcomePageContent extends Model
{
    protected $table = 'welcome_page_contents';

    protected $guarded = [];

    protected $casts = [
        'pain_list' => 'array',
        'section_order' => 'array',
        'trusted_enabled' => 'boolean',
        'principal_portrait_enabled' => 'boolean',
        'faq_enabled' => 'boolean',
        'faq_items' => 'array',
        'ahd_enabled' => 'boolean',
    ];

    /* ── "Agile Hardware Development: An Adapted Approach" home section ── */

    public const AHD_TITLE = 'Agile Hardware Development:';

    public const AHD_TITLE_EM = 'An Adapted Approach';

    /** Tags the section text may contain. No headings: the section has its own H2. */
    public const AHD_ALLOWED_TAGS = '<p><br><a><strong><b><em><i><u><ul><ol><li>';

    /** Kevin's approved wording, with its two links as site-root paths. */
    public static function ahdDefaultBody(): string
    {
        $library = route('papers', [], false);
        $page    = route('agile-hardware', [], false);

        return '<p>Agile principles and the Scrum framework can be applied effectively to hardware development, but their implementation must be adapted to the characteristics of the work. Simply applying software-oriented Agile practices to hardware development, without modification, is unlikely to produce the desired results.</p>'
            . '<p>I have developed and applied practical techniques for Agile hardware development, based on extensive research in the field and numerous client experiences. My research and publications are documented in the <a href="' . $library . '">Resource Library</a>. <a href="' . $page . '">My consulting approach</a> combines customized services with established Agile practices that I have adapted to the needs of hardware-development organizations.</p>';
    }

    /**
     * The section as the home page shows it, or null when it is switched off.
     *
     * @return array{kicker: string, title: string, title_em: string, body: string}|null
     */
    public static function agileIntro(?self $content): ?array
    {
        return self::agileIntroFrom(
            $content?->ahd_enabled ?? true,
            $content?->ahd_kicker,
            $content?->ahd_title,
            $content?->ahd_title_em,
            $content?->ahd_body,
        );
    }

    /** Same, from loose values — the admin's live preview passes what is being typed. */
    public static function agileIntroFrom(bool $enabled, ?string $kicker, ?string $title, ?string $titleEm, ?string $body): ?array
    {
        if (! $enabled) {
            return null;
        }

        $body = self::ahdCleanBody($body) ?? self::ahdDefaultBody();

        // Never link to a page visitors cannot open: while the Agile Hardware
        // Development page is unpublished its link is shown as plain words.
        if (! AgileHardwarePageContent::isPublished()) {
            $path = preg_quote(route('agile-hardware', [], false), '#');
            $body = preg_replace('#<a\b[^>]*\bhref="[^"]*' . $path . '/?(?:[?\#][^"]*)?"[^>]*>(.*?)</a>#is', '$1', $body);
        }

        // A heading with nothing in the regular part and nothing in the italic part would be an empty H2.
        $title   = trim((string) $title);
        $titleEm = trim((string) $titleEm);
        if ($title === '' && $titleEm === '') {
            [$title, $titleEm] = [self::AHD_TITLE, self::AHD_TITLE_EM];
        }

        return [
            'kicker'   => trim((string) $kicker),
            'title'    => $title,
            'title_em' => $titleEm,
            'body'     => $body,
        ];
    }

    /** Section text reduced to the allowed tags; null when nothing readable is left. */
    public static function ahdCleanBody(?string $html): ?string
    {
        $html = trim(strip_tags((string) $html, self::AHD_ALLOWED_TAGS));
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace('/[\s\x{00A0}]+/u', '', $text) === '' ? null : $html;
    }
}
