<?php

namespace App\Livewire\Admin;

use App\Models\AgileHardwarePageContent;
use App\Models\PageHeader;
use App\Support\HeadingNormalizer;
use App\Support\WordHtmlCleaner;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Admin → Agile Hardware Development: the one place the
 * /agile-hardware-development page is edited.
 *
 *   • Page Header — kicker + H1 + subtitle, stored in PageHeader
 *     'agile-hardware' (hidden from the shared Page Headers screen).
 *   • Page Text   — the body, imported from Word or pasted; Word clutter is
 *     cleaned and headings are put in order (highest = H2) on save.
 *   • Published   — switched on/off immediately; until published the page
 *     404s for visitors and the menu link is hidden.
 */
#[Layout('layouts.admin', ['title' => 'Agile Hardware Development'])]
class AgileHardwarePage extends Component
{
    private const HEADER_KEY = AgileHardwarePageContent::HEADER_KEY;

    // Page header (PageHeader 'agile-hardware')
    public $hero_kicker;

    public $hero_title;

    public $hero_title_em;

    public $hero_subtitle;

    // Page text
    public $body;

    // State shown in the status bar (saved values, not form input)
    public bool $is_published = false;

    public ?string $updated_at = null;

    public function mount(): void
    {
        $header = PageHeader::for(self::HEADER_KEY);
        $this->hero_kicker   = $header->kicker;
        $this->hero_title    = $header->title_regular;
        $this->hero_title_em = $header->title_em;
        $this->hero_subtitle = $header->subtitle;

        $page = AgileHardwarePageContent::current();
        $this->body = $page->body;
        $this->syncStatus($page);
    }

    protected function rules(): array
    {
        return [
            'hero_kicker'   => 'nullable|string|max:120',
            'hero_title'    => 'required|string|max:120',
            'hero_title_em' => 'nullable|string|max:120',
            'hero_subtitle' => 'nullable|string|max:500',
            'body'          => 'nullable|string|max:2000000',
        ];
    }

    protected function messages(): array
    {
        return [
            'hero_title.required' => 'The page title is required — every page needs an H1.',
        ];
    }

    public function save(): void
    {
        $this->validate();

        $page = AgileHardwarePageContent::current();

        $body = $this->cleanBody($this->body);
        if ($page->is_published && ! $this->hasText($body)) {
            $this->addError('body', 'The page is published, so its text cannot be empty. Unpublish it first, or add the text back.');

            return;
        }

        PageHeader::updateOrCreate(['page_key' => self::HEADER_KEY], [
            'kicker'        => $this->hero_kicker,
            'title_regular' => $this->hero_title,
            'title_em'      => $this->hero_title_em,
            'subtitle'      => $this->hero_subtitle,
        ]);

        $page->body = $body;
        $page->save();

        // Show the cleaned text in the editor, and clear "unsaved changes".
        $this->body = $body;
        $this->syncStatus($page);
        $this->dispatch('ahp-saved', body: (string) $body);
        $this->dispatch('notify', message: 'Agile Hardware Development page saved.', type: 'success');
    }

    /** Publish / unpublish immediately (uses the saved text). */
    public function setPublished(bool $publish): void
    {
        $page = AgileHardwarePageContent::current();

        if ($publish && ! $this->hasText($page->body)) {
            $this->dispatch('notify', message: 'Add the page text and click Save before publishing.', type: 'error');

            return;
        }

        $page->is_published = $publish;
        $page->save();
        $this->syncStatus($page);

        $this->dispatch('notify', message: $publish
            ? 'Published — the page is live and in the site menu.'
            : 'Unpublished — the page is hidden from visitors and the menu.', type: 'success');
    }

    /** Restore the header to its original wording (does not touch the page text). */
    public function resetHeader(): void
    {
        $defaults = PageHeader::PAGES[self::HEADER_KEY]['defaults'];
        $this->hero_kicker   = $defaults['kicker'];
        $this->hero_title    = $defaults['title_regular'];
        $this->hero_title_em = $defaults['title_em'];
        $this->hero_subtitle = $defaults['subtitle'];
        $this->resetValidation();
    }

    /** The full page title as shown in the H1, e.g. "Agile Hardware Development". */
    public function pageTitle(): string
    {
        return trim($this->hero_title . ' ' . $this->hero_title_em);
    }

    private function cleanBody(?string $html): ?string
    {
        $html = WordHtmlCleaner::clean($html);
        $html = HeadingNormalizer::normalize($html, [$this->pageTitle(), (string) $this->hero_subtitle]);
        $html = \App\Support\HyperlinkNoteLinker::apply($html);

        return $this->hasText($html) ? $html : null;
    }

    private function hasText(?string $html): bool
    {
        $text = html_entity_decode(strip_tags((string) $html, '<img>'), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace('/[\s\x{00A0}]+/u', '', $text) !== '';
    }

    private function syncStatus(AgileHardwarePageContent $page): void
    {
        $this->is_published = (bool) $page->is_published;
        $this->updated_at   = $page->updated_at?->format('M j, Y \a\t g:i a');
    }

    public function render()
    {
        return view('livewire.admin.agile-hardware-page');
    }
}
