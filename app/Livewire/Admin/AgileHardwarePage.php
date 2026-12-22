<?php

namespace App\Livewire\Admin;

use App\Models\AgileHardwarePageContent;
use App\Models\PageHeader;
use App\Support\HeadingNormalizer;
use App\Support\WordHtmlCleaner;
use Livewire\Attributes\Layout;
use App\Services\ImageOptimizer;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Admin → Agile Hardware Development: the one place the
 * /agile-hardware-development page is edited.
 *
 *   • Page Header — kicker + H1 + subtitle, stored in PageHeader
 *     'agile-hardware' (hidden from the shared Page Headers screen).
 *   • Page Text   — the body, imported from Word or pasted; Word clutter is
 *     cleaned and headings are put in order (highest = H2) on save.
 *   • SEO         — title and description for Google, and the picture
 *     shown when the page is shared; each falls back to a sensible default.
 *   • Published   — switched on/off immediately; until published the page
 *     404s for visitors and the menu link is hidden.
 */
#[Layout('layouts.admin', ['title' => 'Agile Hardware Development'])]
class AgileHardwarePage extends Component
{
    use WithFileUploads;

    private const HEADER_KEY = AgileHardwarePageContent::HEADER_KEY;

    // Page header (PageHeader 'agile-hardware')
    public $hero_kicker;

    public $hero_title;

    public $hero_title_em;

    public $hero_subtitle;

    // Page text
    public $body;

    // SEO
    public $meta_title;

    public $meta_description;

    public $og_image;      // stored path on the public disk

    public $og_upload;     // newly chosen file, stored on save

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
        $this->meta_title = $page->meta_title;
        $this->meta_description = $page->meta_description;
        $this->og_image = $page->og_image;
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
            'meta_title'       => 'nullable|string|max:120',
            'meta_description' => 'nullable|string|max:320',
            'og_upload'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ];
    }

    protected function messages(): array
    {
        return [
            'hero_title.required' => 'The page title is required — every page needs an H1.',
            'og_upload.image'     => 'The share image must be a JPG, PNG or WebP picture.',
            'og_upload.mimes'     => 'The share image must be a JPG, PNG or WebP picture.',
            'og_upload.max'       => 'The share image is too large — the limit is 4 MB.',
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

        // A newly chosen share image replaces the old file.
        if ($this->og_upload) {
            $old  = $this->og_image;
            $path = $this->og_upload->store('agile-hardware', 'public');
            ImageOptimizer::optimize($path, 1200, 85);
            if ($old && $old !== $path) {
                Storage::disk('public')->delete($old);
            }
            $this->og_image  = $path;
            $this->og_upload = null;
        }

        $page->body = $body;
        $page->meta_title = $this->blankToNull($this->meta_title);
        $page->meta_description = $this->blankToNull($this->meta_description);
        $page->og_image = $this->og_image;
        $page->save();

        $this->meta_title = $page->meta_title;
        $this->meta_description = $page->meta_description;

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

    /**
     * Check a chosen share image straight away. A file that is not a picture
     * is dropped (keeping the message), so it can neither be previewed nor saved.
     */
    public function updatedOgUpload(): void
    {
        try {
            $this->validateOnly('og_upload');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->og_upload = null;

            throw $e;
        }
    }

    /** Remove the share image now; the page goes back to the site's default picture. */
    public function removeShareImage(): void
    {
        $this->og_upload = null;
        $this->resetValidation('og_upload');

        if (! $this->og_image) {
            return;
        }

        Storage::disk('public')->delete($this->og_image);
        $this->og_image = null;

        $page = AgileHardwarePageContent::current();
        $page->og_image = null;
        $page->save();
        $this->syncStatus($page);

        $this->dispatch('notify', message: 'Share image removed — the site default picture is used.', type: 'success');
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

    /** Single-line, trimmed text; null when nothing is left (the default then applies). */
    private function blankToNull(?string $value): ?string
    {
        $value = trim(preg_replace('/\s+/u', ' ', (string) $value));

        return $value === '' ? null : $value;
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
