<?php

namespace App\Http\Controllers;

use App\Models\AboutPageContent;
use App\Models\PrivacyPageContent;
use App\Models\TermsPageContent;
use App\Models\WelcomePageContent;
use App\Services\FrontendContentService;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function __construct(
        protected FrontendContentService $contentService
    ) {}

    public function home()
    {
        return view('landing-pages.welcome', $this->homepageData());
    }

    public function home1()
    {
        return view('landing-pages.home1', $this->previewData());
    }

    public function home2()
    {
        return view('landing-pages.home2', $this->previewData());
    }

    private function previewData(): array
    {
        $copy = config('home1');
        $clients = collect($copy['clients'])->map(fn ($client) => (object) $client);

        return [
            'welcomeContent' => (object) $copy,
            'featuredClients' => $clients,
            'clientLabel' => $copy['trusted_count_label'],
        ];
    }

    private function homepageData(): array
    {
        return [
            'consultingServices' => $this->contentService->getConsultingServices(),
            'trainingClasses' => $this->contentService->getTrainingClasses(),
            'welcomeContent' => WelcomePageContent::first(),
            'featuredClients' => $this->contentService->getFeaturedClients(),
            'clientsCount' => $this->contentService->getActiveClientsCount(),
        ];
    }

    public function clients(Request $request)
    {
        // The page filters instantly client-side; this server-side filter is a
        // no-JS / shareable-link fallback so ?search= still returns matches.
        $search = trim((string) $request->input('search', ''));
        $clients = $this->contentService->getActiveClients();

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $clients = $clients
                ->filter(fn ($client) => str_contains(mb_strtolower($client->name), $needle))
                ->values();
        }

        return view('landing-pages.clients', compact('clients', 'search'));
    }

    public function about()
    {
        $aboutContent = AboutPageContent::first();

        return view('landing-pages.about', compact('aboutContent'));
    }

    public function faq()
    {
        return view('landing-pages.faq');
    }

    public function services()
    {
        return view('landing-pages.services', [
            'consultingServices' => $this->contentService->getConsultingServices(),
            'trainingClasses' => $this->contentService->getTrainingClasses(),
        ]);
    }

    public function training(?string $slug = null)
    {
        if ($slug) {
            $service = $this->contentService->getTrainingClassBySlug($slug);

            return view('landing-pages.training-show', compact('service'));
        }

        $trainingClasses = $this->contentService->getTrainingClasses();

        return view('landing-pages.training', compact('trainingClasses'));
    }

    public function papers(Request $request)
    {
        $data = $this->contentService->getPapersData($request->query('category'));

        return view('landing-pages.papers', $data);
    }

    public function showPaper(string $slug)
    {
        $paper   = $this->contentService->getPaperBySlug($slug);
        $related = $this->contentService->getRelatedPapers($paper);

        return view('landing-pages.paper-show', compact('paper', 'related'));
    }

    /** Full-text HTML version of a document resource. 404 unless one has been written. */
    public function readPaper(string $slug)
    {
        $paper = $this->contentService->getPaperBySlug($slug); // 404s hidden / unknown resources
        abort_unless($paper->has_html_version, 404);

        $related = $this->contentService->getRelatedPapers($paper);

        return view('landing-pages.paper-read', compact('paper', 'related'));
    }

    public function blog(Request $request)
    {
        $search = $request->input('search');
        $posts = $this->contentService->getBlogPosts($search);

        return view('landing-pages.blog', compact('posts', 'search'));
    }

    public function showBlog(string $slug)
    {
        $post = $this->contentService->getPostBySlug($slug);

        return view('landing-pages.blog-show', compact('post'));
    }

    public function podcastsWebinars(Request $request)
    {
        $currentFilter = $request->query('type', 'all');
        $mediaItems = $this->contentService->getPodcastsWebinars($currentFilter);

        return view('landing-pages.podcasts-webinars', compact('mediaItems', 'currentFilter'));
    }

    public function privacy()
    {
        $privacyContent = PrivacyPageContent::first();

        return view('landing-pages.privacy', compact('privacyContent'));
    }

    public function terms()
    {
        $termsContent = TermsPageContent::first();

        return view('landing-pages.terms', compact('termsContent'));
    }
}
