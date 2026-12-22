<?php

namespace Tests\Feature;

use App\Livewire\Admin\AgileHardwarePage;
use App\Models\AgileHardwarePageContent;
use App\Models\AppSetting;
use App\Models\User;
use App\Services\SeoGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * SEO for the Agile Hardware Development page (Phase 7): title, description
 * and share image from the admin SEO tab, canonical, structured data like the
 * blog pages, and the page's place in sitemap.xml and llms.txt.
 */
class AgileHardwareSeoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate(config('roles.admin'));

        return tap(User::factory()->create())->assignRole(config('roles.admin'));
    }

    private function publish(array $extra = []): AgileHardwarePageContent
    {
        $page = AgileHardwarePageContent::current();
        $page->update(array_merge(['is_published' => true, 'body' => '<h2>Why hardware differs</h2><p>Hardware teams face long lead times and physical prototypes.</p>'], $extra));

        return $page->fresh();
    }

    private function page(): string
    {
        return $this->get(route('agile-hardware'))->assertOk()->getContent();
    }

    /** @return array<int, array<string, mixed>> */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script[^>]*application/ld\+json[^>]*>(.*?)</script>#is', $html, $m);

        return array_map(function (string $json) {
            $data = json_decode($json, true);
            $this->assertIsArray($data, 'Invalid JSON-LD: ' . json_last_error_msg());

            return $data;
        }, $m[1]);
    }

    private function ofType(array $blocks, string $type): ?array
    {
        return collect($blocks)->first(fn ($b) => ($b['@type'] ?? null) === $type);
    }

    /** sitemap.xml and llms.txt generated into a throwaway folder (never the committed files). */
    private function generated(): array
    {
        $realPublic = public_path();
        $tmp = storage_path('framework/testing/seo-' . uniqid());
        File::ensureDirectoryExists($tmp);
        $this->app->usePublicPath($tmp);

        try {
            SeoGenerator::generateSitemap();
            SeoGenerator::generateLlms();

            return [File::get($tmp . '/sitemap.xml'), File::get($tmp . '/llms.txt')];
        } finally {
            $this->app->usePublicPath($realPublic);
            File::deleteDirectory($tmp);
        }
    }

    public function test_default_title_description_and_one_canonical(): void
    {
        $this->publish();
        $html = $this->page();

        $this->assertStringContainsString('<title>Agile Hardware Development | Kevin Thompson, Ph.D.</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="' . AgileHardwarePageContent::DEFAULT_SEO_DESCRIPTION . '">', $html);
        $this->assertLessThanOrEqual(60, mb_strlen('Agile Hardware Development | Kevin Thompson, Ph.D.'));
        $this->assertLessThanOrEqual(160, mb_strlen(AgileHardwarePageContent::DEFAULT_SEO_DESCRIPTION));

        $this->assertSame(1, preg_match_all('#<link rel="canonical"\s+href="([^"]+)"#', $html, $m));
        $this->assertSame(route('agile-hardware'), $m[1][0]);
        $this->assertSame(1, substr_count($html, '<title>'));
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('#property="og:type"\s+content="article"#', $html);
        $this->assertStringNotContainsString('name="robots" content="noindex', $html);
    }

    public function test_structured_data_matches_the_blog_pattern(): void
    {
        $page   = $this->publish();
        $blocks = $this->jsonLd($this->page());

        $article = $this->ofType($blocks, 'Article');
        $this->assertNotNull($article, 'No Article JSON-LD');
        $this->assertSame(['@id' => url('/') . '/#person'], $article['author']);
        $this->assertSame(['@id' => url('/') . '/#organization'], $article['publisher']);
        $this->assertSame(route('agile-hardware'), $article['mainEntityOfPage']);
        $this->assertSame(route('agile-hardware'), $article['url']);
        $this->assertSame('Agile Hardware Development: Applying Agile Principles and Scrum to the Realities of Hardware Engineering', $article['headline']);
        $this->assertLessThanOrEqual(110, mb_strlen($article['headline']));
        $this->assertSame($page->updated_at->toAtomString(), $article['dateModified']);
        $this->assertNotEmpty($article['datePublished']);
        $this->assertSame(AgileHardwarePageContent::DEFAULT_SEO_DESCRIPTION, $article['description']);
        $this->assertGreaterThan(0, $article['wordCount']);
        $this->assertArrayNotHasKey('image', $article);

        $crumbs = $this->ofType($blocks, 'BreadcrumbList');
        $this->assertNotNull($crumbs, 'No BreadcrumbList JSON-LD');
        $this->assertSame(['Home', 'Agile Hardware Development'], array_column($crumbs['itemListElement'], 'name'));
        $this->assertSame([url('/'), route('agile-hardware')], array_column($crumbs['itemListElement'], 'item'));

        // No inline Person / Organization forking the sitewide graph.
        $this->assertStringNotContainsString('"@type":"Person"', json_encode($article));
    }

    public function test_admin_seo_fields_and_share_image_reach_the_page(): void
    {
        Storage::fake('public');
        $this->publish();
        $this->actingAs($this->admin());

        Livewire::test(AgileHardwarePage::class)
            ->set('meta_title', "  Scrum for Hardware Teams:\nAn Adapted Approach  ")
            ->set('meta_description', 'A description written by Kevin for search results.')
            ->set('og_upload', UploadedFile::fake()->image('share.png', 1600, 840))
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('og_upload', null)
            ->assertSet('meta_title', 'Scrum for Hardware Teams: An Adapted Approach');

        $page = AgileHardwarePageContent::current();
        $this->assertNotNull($page->og_image);
        Storage::disk('public')->assertExists($page->og_image);

        auth()->logout();
        $html = $this->page();

        $this->assertStringContainsString('<title>Scrum for Hardware Teams: An Adapted Approach</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="A description written by Kevin for search results.">', $html);
        $this->assertMatchesRegularExpression('#property="og:image"\s+content="' . preg_quote($page->og_image_url, '#') . '"#', $html);
        $this->assertStringStartsWith(url('/'), $page->og_image_url);

        $article = $this->ofType($this->jsonLd($html), 'Article');
        $this->assertSame($page->og_image_url, $article['image']);
        $this->assertSame('A description written by Kevin for search results.', $article['description']);
    }

    public function test_share_image_can_be_replaced_and_removed_and_bad_files_are_refused(): void
    {
        Storage::fake('public');
        $this->publish();
        $this->actingAs($this->admin());

        Livewire::test(AgileHardwarePage::class)->set('og_upload', UploadedFile::fake()->image('first.png', 1200, 630))->call('save');
        $first = AgileHardwarePageContent::current()->og_image;

        $component = Livewire::test(AgileHardwarePage::class)
            ->set('og_upload', UploadedFile::fake()->create('notes.txt', 10, 'text/plain'))
            ->assertHasErrors('og_upload')
            ->assertSet('og_upload', null);
        $this->assertSame($first, AgileHardwarePageContent::current()->og_image);

        $component->set('og_upload', UploadedFile::fake()->image('second.png', 1200, 630))->call('save')->assertHasNoErrors();
        $second = AgileHardwarePageContent::current()->og_image;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $component->call('removeShareImage')->assertSet('og_image', null);
        $this->assertNull(AgileHardwarePageContent::current()->og_image);
        Storage::disk('public')->assertMissing($second);

        auth()->logout();
        $this->assertStringNotContainsString('/storage/agile-hardware/', $this->page());
    }

    public function test_emptied_seo_fields_fall_back_to_the_defaults(): void
    {
        $this->publish(['meta_title' => 'Custom', 'meta_description' => 'Custom description.']);
        $this->actingAs($this->admin());

        Livewire::test(AgileHardwarePage::class)->set('meta_title', '   ')->set('meta_description', '')->call('save')->assertHasNoErrors();

        $page = AgileHardwarePageContent::current();
        $this->assertNull($page->meta_title);
        $this->assertNull($page->meta_description);

        auth()->logout();
        $this->assertStringContainsString('<title>Agile Hardware Development | Kevin Thompson, Ph.D.</title>', $this->page());
    }

    public function test_draft_preview_is_noindex(): void
    {
        AgileHardwarePageContent::current()->update(['body' => '<p>Draft.</p>']);

        $this->get(route('agile-hardware'))->assertNotFound();

        $html = $this->actingAs($this->admin())->get(route('agile-hardware'))->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $html);
    }

    public function test_sitemap_and_llms_list_the_page_only_while_published(): void
    {
        [$sitemap, $llms] = $this->generated();
        $this->assertStringNotContainsString(route('agile-hardware'), $sitemap);
        $this->assertStringNotContainsString(route('agile-hardware'), $llms);

        $page = $this->publish(['meta_description' => 'Kevin\'s own description & summary.']);
        [$sitemap, $llms] = $this->generated();

        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadXML($sitemap), 'sitemap.xml is not valid XML');
        $this->assertSame(1, substr_count($sitemap, '<loc>' . route('agile-hardware') . '</loc>'));
        $this->assertMatchesRegularExpression(
            '#<loc>' . preg_quote(route('agile-hardware'), '#') . '</loc>\s*<lastmod>' . preg_quote($page->updated_at->toAtomString(), '#') . '</lastmod>\s*<changefreq>monthly</changefreq>\s*<priority>0\.8</priority>#',
            $sitemap
        );
        $this->assertStringContainsString('- [Agile Hardware Development](' . route('agile-hardware') . "): Kevin's own description & summary.", $llms);

        // Listed with the main pages, right after About.
        $this->assertLessThan(strpos($llms, '[Agile Consulting Services]'), strpos($llms, '[Agile Hardware Development]'));
        $this->assertGreaterThan(strpos($llms, '[About Kevin Thompson]'), strpos($llms, '[Agile Hardware Development]'));
    }

    public function test_a_copy_in_the_static_sitemap_list_is_not_duplicated_and_not_listed_when_unpublished(): void
    {
        AppSetting::updateOrCreate(['key' => 'seo_sitemap_static_pages'], ['value' => json_encode([
            ['url' => '/', 'changefreq' => 'weekly', 'priority' => '1.0', 'enabled' => true],
            ['url' => '/agile-hardware-development', 'changefreq' => 'daily', 'priority' => '0.5', 'enabled' => true],
        ])]);
        \Illuminate\Support\Facades\Cache::flush();

        [$sitemap] = $this->generated();
        $this->assertStringNotContainsString(route('agile-hardware'), $sitemap);

        $this->publish();
        [$sitemap] = $this->generated();
        $this->assertSame(1, substr_count($sitemap, route('agile-hardware') . '</loc>'));
    }
}
