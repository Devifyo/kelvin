<?php

namespace App\Support;

/**
 * Puts the headings of a page body in order under the page's own H1.
 *
 *  1. Drops opening headings that only repeat the page header — a Word file
 *     usually starts with the page title (and often the subtitle), which the
 *     page already shows in its hero.
 *  2. Shifts every heading by the same amount so the highest one becomes H2.
 *     Relative levels are kept: Word "Heading 1 / 2 / 3", or the importer's
 *     shifted "H2 / H3 / H4", both end up as H2 / H3 / H4 — never H1.
 */
class HeadingNormalizer
{
    /**
     * @param  string[]  $repeats  texts (title, subtitle…) whose heading copies at the top are removed
     */
    public static function normalize(?string $html, array $repeats = []): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $html = self::dropRepeatedOpening($html, $repeats);

        return self::shiftToH2($html);
    }

    private static function dropRepeatedOpening(string $html, array $repeats): string
    {
        $wanted = array_filter(array_map([self::class, 'plain'], $repeats), fn ($t) => $t !== '');
        if (! $wanted) {
            return $html;
        }

        // An opening heading, or the cover-title paragraph "Import from Word" writes.
        while (preg_match('#^\s*<(h[1-6]|p)\b([^>]*)>(.*?)</\1>\s*#is', $html, $m)
            && ($m[1] !== 'p' || str_contains($m[2], 'doc-cover-'))
            && in_array(self::plain($m[3]), $wanted, true)) {
            $html = substr($html, strlen($m[0]));
        }

        return $html;
    }

    private static function shiftToH2(string $html): string
    {
        if (! preg_match_all('#<h([1-6])\b#i', $html, $m)) {
            return $html;
        }

        $shift = 2 - min(array_map('intval', $m[1]));
        if ($shift === 0) {
            return $html;
        }

        return preg_replace_callback('#<(/?)h([1-6])\b#i', function ($t) use ($shift) {
            $level = max(2, min(6, (int) $t[2] + $shift));

            return '<' . $t[1] . 'h' . $level;
        }, $html);
    }

    /** Lower-case text without tags, entities or extra spaces, for comparison. */
    private static function plain(?string $text): string
    {
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);

        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $text)));
    }
}
