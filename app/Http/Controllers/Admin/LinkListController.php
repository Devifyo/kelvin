<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AgileHardwarePageContent;
use App\Models\Paper;
use App\Models\Post;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/**
 * The "Link list" in the admin editors' link dialog (TinyMCE link_list):
 * the site's own pages, so a link is picked rather than typed.
 *
 * Every address is a site-root path (/agile-consulting-services), never a
 * full URL — content written on staging keeps working on production, and no
 * domain is ever stored in page text. Only pages visitors can open are
 * listed (active resources, published posts).
 */
class LinkListController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $path = fn (string $route, array $params = []) => route($route, $params, false);

        $pages = [
            ['title' => 'Home', 'value' => $path('home')],
            ['title' => 'About', 'value' => $path('about')],
            ['title' => 'Agile Hardware Development' . (AgileHardwarePageContent::isPublished() ? '' : ' (not published yet)'), 'value' => $path('agile-hardware')],
            ['title' => 'Client List', 'value' => $path('clients')],
            ['title' => 'Consulting & Training', 'value' => $path('services.training')],
            ['title' => 'Resource Library', 'value' => $path('papers')],
            ['title' => 'Podcasts & Webinars', 'value' => $path('podcasts-webinars')],
            ['title' => 'Blog', 'value' => $path('blog')],
            ['title' => 'FAQ', 'value' => $path('faq')],
            ['title' => 'Contact (schedule a consultation)', 'value' => $path('contact')],
        ];

        // Resource Library: the page about each resource, and its full-text
        // web version when it has one.
        $resources = [];
        foreach (Paper::active()->orderBy('title')->get() as $paper) {
            $title = Str::limit($paper->title, 70);
            $resources[] = ['title' => $title, 'value' => $path('papers.show', ['slug' => $paper->slug])];

            if ($paper->has_html_version) {
                $resources[] = ['title' => $title . ' — full text', 'value' => $path('papers.read', ['slug' => $paper->slug])];
            }
        }

        $posts = Post::published()->orderByDesc('published_at')->get(['title', 'slug'])
            ->map(fn ($post) => ['title' => Str::limit($post->title, 70), 'value' => $path('blog.show', ['slug' => $post->slug])])
            ->all();

        $classes = Service::active()->training()->orderBy('title')->get(['title', 'slug'])
            ->filter(fn ($class) => filled($class->slug))
            ->map(fn ($class) => ['title' => Str::limit($class->title, 70), 'value' => $path('training', ['slug' => $class->slug])])
            ->values()->all();

        // TinyMCE cannot show an empty sub-menu, so empty groups are left out.
        $groups = array_filter([
            'Site pages'       => $pages,
            'Resource Library' => $resources,
            'Blog posts'       => $posts,
            'Training classes' => $classes,
        ]);

        return response()->json(array_map(
            fn ($title, $menu) => ['title' => $title, 'menu' => $menu],
            array_keys($groups),
            $groups
        ));
    }
}
