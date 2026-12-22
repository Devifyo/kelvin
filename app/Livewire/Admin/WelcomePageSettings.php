<?php

namespace App\Livewire\Admin;

use App\Models\WelcomePageContent;
use App\Services\FrontendContentService;
use App\Services\ImageOptimizer;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class WelcomePageSettings extends Component
{
    use WithFileUploads;

    public $contentId;

    public $tab = 'hero';

    // Hero Section
    public $hero_kicker;

    public $hero_h1_em;

    public $hero_h1_strong;

    public $hero_p1;

    public $hero_p2;

    public $hero_cta_primary_text;

    public $hero_cta_primary_link;

    public $hero_cta_secondary_text;

    public $hero_cta_secondary_link;

    // Pain List Section
    public $pain_title;

    public $pain_list = [];

    public $pain_list_string = ''; // for textarea editing

    public $pain_footer;

    // Principal Section
    public $principal_kicker;

    public $principal_h2_name;

    public $principal_h2_em;

    public $principal_p1;

    public $principal_p2;

    public $principal_p3;

    public $principal_portrait_image;        // stored path on the public disk

    public $principal_portrait_upload;       // temp uploaded file

    public $principal_portrait_enabled = true;

    // Book info
    public $principal_book_image;

    public $principal_book_title;

    public $principal_book_desc;

    public $principal_book_url;

    // SEO Settings
    public $seo_title;

    public $seo_description;

    public $seo_keywords;

    // Trusted By / Client Showcase Section
    public $trusted_enabled = true;

    public $trusted_kicker;

    public $trusted_title;

    public $trusted_title_em;

    public $trusted_count_label;

    public $trusted_cta_text;

    // "Agile Hardware Development: An Adapted Approach" section (before the client logos)
    public $ahd_enabled = true;

    public $ahd_kicker;

    public $ahd_title;

    public $ahd_title_em;

    public $ahd_body;

    // FAQ Section
    public $faq_enabled = true;

    public $faq_kicker;

    public $faq_title;

    public $faq_title_em;

    public $faq_items = [];

    // ── "What We Offer" / Services section ────────────────────────────────
    public $offer_kicker;

    public $offer_title;

    public $offer_title_em;

    public $offer_body;

    public function mount()
    {
        $content = WelcomePageContent::first();
        if ($content) {
            $this->contentId = $content->id;
            $this->hero_kicker = $content->hero_kicker;
            $this->hero_h1_em = $content->hero_h1_em;
            $this->hero_h1_strong = $content->hero_h1_strong;
            $this->hero_p1 = $content->hero_p1;
            $this->hero_p2 = $content->hero_p2;
            $this->hero_cta_primary_text = $content->hero_cta_primary_text;
            $this->hero_cta_primary_link = $content->hero_cta_primary_link;
            $this->hero_cta_secondary_text = $content->hero_cta_secondary_text;
            $this->hero_cta_secondary_link = $content->hero_cta_secondary_link;

            $this->pain_title = $content->pain_title;
            $this->pain_list = $content->pain_list ?: [];
            $this->pain_list_string = implode("\n", $this->pain_list);
            $this->pain_footer = $content->pain_footer;

            $this->principal_kicker = $content->principal_kicker;
            $this->principal_h2_name = $content->principal_h2_name;
            $this->principal_h2_em = $content->principal_h2_em;
            $this->principal_p1 = $content->principal_p1;
            $this->principal_p2 = $content->principal_p2;
            $this->principal_p3 = $content->principal_p3;
            $this->principal_portrait_image = $content->principal_portrait_image;
            $this->principal_portrait_enabled = (bool) ($content->principal_portrait_enabled ?? true);

            $this->principal_book_image = $content->principal_book_image;
            $this->principal_book_title = $content->principal_book_title;
            $this->principal_book_desc = $content->principal_book_desc;
            $this->principal_book_url = $content->principal_book_url;

            $this->seo_title = $content->seo_title;
            $this->seo_description = $content->seo_description;
            $this->seo_keywords = $content->seo_keywords;

            $this->trusted_enabled = (bool) $content->trusted_enabled;
            $this->trusted_kicker = $content->trusted_kicker;
            $this->trusted_title = $content->trusted_title;
            $this->trusted_title_em = $content->trusted_title_em;
            $this->trusted_count_label = $content->trusted_count_label;
            $this->trusted_cta_text = $content->trusted_cta_text;

            $this->faq_enabled = (bool) ($content->faq_enabled ?? true);
            $this->faq_kicker = $content->faq_kicker;
            $this->faq_title = $content->faq_title;
            $this->faq_title_em = $content->faq_title_em;
            // Attach a stable transient _id to each item for reliable drag-and-drop
            // keying. It is stripped again on save (only q/a are persisted).
            $this->faq_items = collect($content->faq_items ?: [])
                ->map(fn ($i) => ['_id' => uniqid('faq_', true), 'q' => $i['q'] ?? '', 'a' => $i['a'] ?? ''])
                ->all();

            $this->offer_kicker = $content->offer_kicker;
            $this->offer_title = $content->offer_title;
            $this->offer_title_em = $content->offer_title_em;
            $this->offer_body = $content->offer_body;

            $this->ahd_enabled = (bool) ($content->ahd_enabled ?? true);
            $this->ahd_kicker = $content->ahd_kicker;
            $this->ahd_title = $content->ahd_title;
            $this->ahd_title_em = $content->ahd_title_em;
            $this->ahd_body = $content->ahd_body;
        }

        // Nothing saved yet: show Kevin's approved wording so there is text to edit.
        if (blank($this->ahd_title) && blank($this->ahd_title_em)) {
            $this->ahd_title = WelcomePageContent::AHD_TITLE;
            $this->ahd_title_em = WelcomePageContent::AHD_TITLE_EM;
        }
        $this->ahd_body = WelcomePageContent::ahdCleanBody($this->ahd_body) ?? WelcomePageContent::ahdDefaultBody();
    }

    public function addFaqItem()
    {
        $this->faq_items[] = ['_id' => uniqid('faq_', true), 'q' => '', 'a' => ''];
    }

    public function removeFaqItem($index)
    {
        unset($this->faq_items[$index]);
        $this->faq_items = array_values($this->faq_items);
    }

    /**
     * Reorder FAQ items to match the order of _id values from the drag-and-drop UI.
     *
     * @param  array<int, string>  $ids
     */
    public function reorderFaqItems($ids)
    {
        $byId = collect($this->faq_items)->keyBy('_id');

        $this->faq_items = collect($ids)
            ->map(fn ($id) => $byId->get($id))
            ->filter()
            ->values()
            ->all();
    }

    public function save()
    {
        $this->validate([
            'hero_kicker' => 'nullable|string|max:255',
            'hero_h1_em' => 'nullable|string|max:255',
            'hero_h1_strong' => 'nullable|string|max:255',
            'hero_p1' => 'nullable|string',
            'hero_p2' => 'nullable|string',
            'hero_cta_primary_text' => 'nullable|string|max:255',
            'hero_cta_primary_link' => 'nullable|string|max:255',
            'hero_cta_secondary_text' => 'nullable|string|max:255',
            'hero_cta_secondary_link' => 'nullable|string|max:255',
            'pain_title' => 'nullable|string|max:255',
            'pain_footer' => 'nullable|string|max:255',
            'principal_kicker' => 'nullable|string|max:255',
            'principal_h2_name' => 'nullable|string|max:255',
            'principal_h2_em' => 'nullable|string|max:255',
            'principal_p1' => 'nullable|string',
            'principal_p2' => 'nullable|string',
            'principal_p3' => 'nullable|string',
            'principal_book_image' => 'nullable|string|max:1024',
            'principal_book_title' => 'nullable|string|max:255',
            'principal_book_desc' => 'nullable|string',
            'principal_book_url' => 'nullable|string|max:1024',
            'principal_portrait_upload' => 'nullable|image|max:2048',
            'principal_portrait_enabled' => 'boolean',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string',
            'seo_keywords' => 'nullable|string|max:255',
            'trusted_enabled' => 'boolean',
            'trusted_kicker' => 'nullable|string|max:255',
            'trusted_title' => 'nullable|string|max:255',
            'trusted_title_em' => 'nullable|string|max:255',
            'trusted_count_label' => 'nullable|string|max:255',
            'trusted_cta_text' => 'nullable|string|max:255',
            'faq_enabled' => 'boolean',
            'faq_kicker' => 'nullable|string|max:255',
            'faq_title' => 'nullable|string|max:255',
            'faq_title_em' => 'nullable|string|max:255',
            'faq_items' => 'array',
            'faq_items.*.q' => 'nullable|string|max:300',
            'faq_items.*.a' => 'nullable|string|max:2000',
            'offer_kicker' => 'nullable|string|max:255',
            'offer_title' => 'nullable|string|max:255',
            'offer_title_em' => 'nullable|string|max:255',
            'offer_body' => 'nullable|string|max:2000',
            'ahd_enabled' => 'boolean',
            'ahd_kicker' => 'nullable|string|max:255',
            'ahd_title' => 'nullable|string|max:255',
            'ahd_title_em' => 'nullable|string|max:255',
            'ahd_body' => 'nullable|string|max:10000',
        ]);

        $painListArray = array_filter(array_map('trim', explode("\n", $this->pain_list_string)));

        // Handle a newly uploaded principal portrait: store, optimise, replace the old one.
        if ($this->principal_portrait_upload) {
            if ($this->principal_portrait_image) {
                Storage::disk('public')->delete($this->principal_portrait_image);
            }
            $path = $this->principal_portrait_upload->store('welcome', 'public');
            ImageOptimizer::optimize($path, 800); // portraits can be a touch larger than logos
            $this->principal_portrait_image = $path;
            $this->principal_portrait_upload = null;
        }

        $data = [
            'hero_kicker' => $this->hero_kicker,
            'hero_h1_em' => $this->hero_h1_em,
            'hero_h1_strong' => $this->hero_h1_strong,
            'hero_p1' => $this->hero_p1,
            'hero_p2' => $this->hero_p2,
            'hero_cta_primary_text' => $this->hero_cta_primary_text,
            'hero_cta_primary_link' => $this->hero_cta_primary_link,
            'hero_cta_secondary_text' => $this->hero_cta_secondary_text,
            'hero_cta_secondary_link' => $this->hero_cta_secondary_link,
            'pain_title' => $this->pain_title,
            'pain_list' => array_values($painListArray),
            'pain_footer' => $this->pain_footer,
            'principal_kicker' => $this->principal_kicker,
            'principal_h2_name' => $this->principal_h2_name,
            'principal_h2_em' => $this->principal_h2_em,
            'principal_p1' => $this->principal_p1,
            'principal_p2' => $this->principal_p2,
            'principal_p3' => $this->principal_p3,
            'principal_book_image' => $this->principal_book_image,
            'principal_book_title' => $this->principal_book_title,
            'principal_book_desc' => $this->principal_book_desc,
            'principal_book_url' => $this->principal_book_url,
            'principal_portrait_image' => $this->principal_portrait_image,
            'principal_portrait_enabled' => $this->principal_portrait_enabled,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'seo_keywords' => $this->seo_keywords,
            'trusted_enabled' => $this->trusted_enabled,
            'trusted_kicker' => $this->trusted_kicker,
            'trusted_title' => $this->trusted_title,
            'trusted_title_em' => $this->trusted_title_em,
            'trusted_count_label' => $this->trusted_count_label,
            'trusted_cta_text' => $this->trusted_cta_text,
            'faq_enabled' => $this->faq_enabled,
            'faq_kicker' => $this->faq_kicker,
            'faq_title' => $this->faq_title,
            'faq_title_em' => $this->faq_title_em,
            'faq_items' => collect($this->faq_items)
                ->map(fn ($i) => ['q' => trim($i['q'] ?? ''), 'a' => trim($i['a'] ?? '')])
                ->filter(fn ($i) => $i['q'] !== '' && $i['a'] !== '')
                ->values()
                ->all(),
            'offer_kicker' => $this->offer_kicker,
            'offer_title' => $this->offer_title,
            'offer_title_em' => $this->offer_title_em,
            'offer_body' => $this->offer_body,
            'ahd_enabled' => (bool) $this->ahd_enabled,
            'ahd_kicker' => $this->ahd_kicker,
            'ahd_title' => $this->ahd_title,
            'ahd_title_em' => $this->ahd_title_em,
            // Only paragraphs, lists, bold/italic and links; an emptied text goes back to the original wording.
            'ahd_body' => WelcomePageContent::ahdCleanBody($this->ahd_body),
        ];

        if ($this->contentId) {
            WelcomePageContent::where('id', $this->contentId)->update($data);
        } else {
            $content = WelcomePageContent::create($data);
            $this->contentId = $content->id;
        }

        session()->flash('success', 'Welcome page settings updated successfully.');
    }

    public function removePortrait()
    {
        if ($this->principal_portrait_image) {
            Storage::disk('public')->delete($this->principal_portrait_image);
        }
        $this->principal_portrait_image = null;
        $this->principal_portrait_upload = null;

        if ($this->contentId) {
            WelcomePageContent::where('id', $this->contentId)->update(['principal_portrait_image' => null]);
        }

        session()->flash('success', 'Portrait reset to the default photo.');
    }

    public function setTab($tabName)
    {
        $this->tab = $tabName;
    }

    public function render()
    {
        // Load services + featured clients to feed the live preview pane
        $contentService = app(FrontendContentService::class);
        $consultingServices = $contentService->getConsultingServices();
        $trainingClasses = $contentService->getTrainingClasses();

        return view('livewire.admin.welcome-page-settings', [
            'consultingServices' => $consultingServices,
            'trainingClasses' => $trainingClasses,
            'featuredClients' => $contentService->getFeaturedClients(),
            'clientsCount' => $contentService->getActiveClientsCount(),
        ])->title('Welcome Page Settings');
    }
}
