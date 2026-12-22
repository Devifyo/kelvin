<?php

namespace App\Models;

use App\Support\DocxToHtml;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Content of the Agile Hardware Development page (single row).
 *
 * The hero (kicker / H1 / subtitle) is stored in PageHeader under
 * self::HEADER_KEY; this model holds the body, SEO fields and the
 * published switch.
 */
class AgileHardwarePageContent extends Model
{
    public const HEADER_KEY = 'agile-hardware';

    private const PUBLISHED_CACHE_KEY = 'agile_hardware_page.published';

    protected $table = 'agile_hardware_page_contents';

    protected $guarded = [];

    protected $casts = [
        'is_published' => 'boolean',
    ];

    /** Rendered body + table of contents, computed once per instance. */
    private ?array $rendered = null;

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::PUBLISHED_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::PUBLISHED_CACHE_KEY));
    }

    /** The page row. Never null: an unsaved, unpublished instance if the row is missing. */
    public static function current(): self
    {
        return static::query()->first() ?? new static(['is_published' => false]);
    }

    /**
     * Whether the page is live. Cached, because the site menu asks on every
     * request. False (never an exception) if the table does not exist yet,
     * e.g. between deploying the code and running the migration.
     */
    public static function isPublished(): bool
    {
        return Cache::remember(self::PUBLISHED_CACHE_KEY, 3600, function () {
            try {
                return (bool) static::query()->value('is_published');
            } catch (\Throwable) {
                return false;
            }
        });
    }

    /**
     * Body HTML ready for the public page: Word import notes removed, any
     * <h1> demoted to <h2> (the hero title is the page's only H1), and every
     * <h2> given an id so the "On this page" list can link to it.
     */
    public function getBodyHtmlAttribute(): string
    {
        return $this->render()['html'];
    }

    /** @return array<int, array{id: string, text: string}> the page's H2 sections */
    public function getTocAttribute(): array
    {
        return $this->render()['toc'];
    }

    private function render(): array
    {
        if ($this->rendered !== null) {
            return $this->rendered;
        }

        $html = DocxToHtml::withoutImportNotes((string) $this->body);

        // A "[Hyperlink …]" note still in the text (its publication was not in the
        // Resource Library when the text was saved): link it now if it can be, and
        // never show the note itself to visitors.
        if (str_contains($html, '[Hyperlink')) {
            $html = \App\Support\HyperlinkNoteLinker::apply($html);
            $html = preg_replace('/\s*\[Hyperlink[^\]<]*\]/u', '', $html);
        }
        $html = preg_replace('#<(/?)h1(\s[^>]*)?>#i', '<$1h2$2>', $html);

        $toc  = [];
        $used = [];
        $html = preg_replace_callback('#<h2(\s[^>]*)?>(.*?)</h2>#is', function ($m) use (&$toc, &$used) {
            $attrs = $m[1] ?? '';
            $text  = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5)));

            if ($text === '') {
                return $m[0];
            }

            if (preg_match('/\bid\s*=\s*["\']([^"\']+)["\']/i', $attrs, $idMatch)) {
                $id = $idMatch[1];
            } else {
                $base = Str::slug($text) ?: 'section';
                $id   = $base;
                for ($i = 2; isset($used[$id]); $i++) {
                    $id = "{$base}-{$i}";
                }
                $attrs .= ' id="' . e($id) . '"';
            }

            $used[$id] = true;
            $toc[]     = ['id' => $id, 'text' => $text];

            return "<h2{$attrs}>{$m[2]}</h2>";
        }, $html);

        return $this->rendered = ['html' => $html, 'toc' => $toc];
    }

    /** Plain-text word count of the body (for read time). */
    public function getWordCountAttribute(): int
    {
        return str_word_count(strip_tags((string) $this->body));
    }

    public function getReadMinutesAttribute(): int
    {
        return max(1, (int) ceil($this->word_count / 230));
    }
}
