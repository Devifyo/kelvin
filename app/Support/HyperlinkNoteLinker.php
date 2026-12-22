<?php

namespace App\Support;

use App\Models\Paper;

/**
 * Turns the "[Hyperlink to …]" notes Kevin leaves in his Word documents into
 * real links, so a fresh Word import does not need the links re-made by hand:
 *
 *   <p><strong>Schedule a Consultation [Hyperlink button for scheduling a consultation]</strong></p>
 *   → <p><a class="content-button" href="/contact-us">Schedule a Consultation</a></p>
 *
 * A note is a paragraph of the form "Link text [Hyperlink …]". Where the note
 * points is read from its wording (and, for a publication, from the link text
 * matching a Resource Library title). A note that cannot be resolved is left
 * exactly as it was, so nothing is linked to the wrong place — the public
 * page hides leftover notes, and the admin can link them with the Link list.
 *
 * Addresses are site-root paths, never full URLs (no domain in page text).
 */
class HyperlinkNoteLinker
{
    private const NOTE = '#<p>\s*(<strong>)?\s*([^<\[\]]+?)\s*\[Hyperlink([^\]<]*)\]\s*(?:</strong>)?\s*</p>#u';

    public static function apply(?string $html): ?string
    {
        if ($html === null || ! str_contains($html, '[Hyperlink')) {
            return $html;
        }

        return preg_replace_callback(self::NOTE, function (array $m) {
            [$whole, $strong, $label, $note] = $m;

            $target = self::resolve(self::plain($label), self::plain($note));
            if ($target === null) {
                return $whole;
            }

            [$href, $button] = $target;
            $href = e($href);

            return $button
                ? '<p><a class="content-button" href="' . $href . '">' . $label . '</a></p>'
                : '<p>' . ($strong ? '<strong>' : '') . '<a href="' . $href . '">' . $label . '</a>' . ($strong ? '</strong>' : '') . '</p>';
        }, $html) ?? $html;
    }

    /** @return array{0: string, 1: bool}|null [address, is a button] */
    private static function resolve(string $label, string $note): ?array
    {
        $path = fn (string $route, array $params = []) => route($route, $params, false);
        $note = mb_strtolower($note);

        if (str_contains($note, 'schedul') || str_contains($note, 'contact')) {
            return [$path('contact'), str_contains($note, 'button')];
        }

        if (str_contains($note, 'consulting')) {
            return [$path('services.training'), str_contains($note, 'button')];
        }

        if (str_contains($note, 'resource library')) {
            // 'to its "Resource Library" page' = one publication, named by the link text.
            if (preg_match('/\bits\b/', $note)) {
                $paper = self::paperTitled($label);

                return match (true) {
                    $paper === null          => null,
                    $paper->has_html_version => [$path('papers.read', ['slug' => $paper->slug]), false],
                    default                  => [$path('papers.show', ['slug' => $paper->slug]), false],
                };
            }

            return [$path('papers'), false];
        }

        return null;
    }

    /** The one active resource whose title is the link text, or starts with it (subtitles differ). */
    private static function paperTitled(string $label): ?Paper
    {
        $key = self::key($label);
        if ($key === '') {
            return null;
        }

        $papers = Paper::active()->get();

        $exact = $papers->filter(fn (Paper $p) => self::key($p->title) === $key);
        if ($exact->count() === 1) {
            return $exact->first();
        }

        $close = $papers->filter(function (Paper $p) use ($key) {
            $title = self::key($p->title);

            return str_starts_with($title, $key) || str_starts_with($key, $title);
        });

        return $close->count() === 1 ? $close->first() : null;
    }

    private static function plain(string $html): string
    {
        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /** Letters and digits only, lower case — so punctuation and "&"/"and" differences don't matter. */
    private static function key(string $text): string
    {
        $text = str_replace('&', ' and ', mb_strtolower($text));

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text));
    }
}
