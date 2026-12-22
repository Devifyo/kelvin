<?php

namespace Tests\Feature;

use App\Livewire\Admin\AgileHardwarePage;
use App\Models\AgileHardwarePageContent;
use App\Models\Category;
use App\Models\Paper;
use App\Models\Post;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Links in the admin editors (Phase 5): the "Link list" of the site's own
 * pages, and links / button links surviving save and rendering publicly.
 */
class EditorLinkListTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate(config('roles.admin'));

        return tap(User::factory()->create())->assignRole(config('roles.admin'));
    }

    /** @return array<string, array<string, string>> group title => [item title => address] */
    private function linkList(): array
    {
        $response = $this->actingAs($this->admin())->getJson(route('admin.link-list'))->assertOk();

        return collect($response->json())
            ->mapWithKeys(fn ($group) => [$group['title'] => collect($group['menu'])->pluck('value', 'title')->all()])
            ->all();
    }

    private function makePaper(array $overrides = []): Paper
    {
        $category = Category::firstOrCreate(['slug' => 'white-papers'], ['name' => 'White Papers', 'type' => 'paper']);

        return Paper::create(array_merge([
            'title'       => 'Agile Processes for Hardware Development',
            'category_id' => $category->id,
            'description' => '<p>Summary.</p>',
            'file_path'   => 'papers/agile-hardware.pdf',
            'is_active'   => true,
        ], $overrides));
    }

    public function test_link_list_is_for_admins_only(): void
    {
        $this->get(route('admin.link-list'))->assertRedirect();

        $this->actingAs(User::factory()->create())->get(route('admin.link-list'))->assertForbidden();
    }

    public function test_site_pages_are_listed_as_site_root_paths(): void
    {
        $pages = $this->linkList()['Site pages'];

        $this->assertSame('/', $pages['Home']);
        $this->assertSame('/agile-consulting-services', $pages['Consulting & Training']);
        $this->assertSame('/agile-hardware-papers-and-presentations', $pages['Resource Library']);
        $this->assertSame('/contact-us', $pages['Contact (schedule a consultation)']);
        $this->assertSame('/agile-hardware-development', $pages['Agile Hardware Development (not published yet)']);

        AgileHardwarePageContent::current()->update(['is_published' => true]);
        $this->assertArrayHasKey('Agile Hardware Development', $this->linkList()['Site pages']);
    }

    public function test_no_address_carries_a_domain_and_every_one_opens(): void
    {
        AgileHardwarePageContent::current()->update(['is_published' => true, 'body' => '<h2>Topic</h2><p>Text.</p>']);
        $this->makePaper(['html_content' => '<h2>Why</h2><p>Hardware teams face long lead times.</p>']);
        Post::create(['user_id' => $this->admin()->id, 'title' => 'A published post', 'slug' => 'a-published-post', 'content' => '<p>Post.</p>', 'status' => 'published', 'published_at' => now()->subDay()]);
        Service::create(['title' => 'Advanced Product Owner', 'slug' => 'advanced-product-owner', 'type' => 'training', 'is_active' => true, 'short_description' => 'Course.', 'content' => 'Content.']);

        $list = $this->linkList();
        $this->assertSame(['Site pages', 'Resource Library', 'Blog posts', 'Training classes'], array_keys($list));

        auth()->logout();
        foreach ($list as $group => $items) {
            foreach ($items as $title => $address) {
                $this->assertStringStartsWith('/', $address, "$group > $title");
                $this->assertStringNotContainsString('//', $address, "$group > $title must not carry a domain");
                $this->get($address)->assertOk();
            }
        }
    }

    public function test_resources_list_the_summary_page_and_the_full_text_only_when_it_exists(): void
    {
        $this->makePaper(['html_content' => '<h2>Why</h2><p>Hardware teams face long lead times.</p>']);
        $this->makePaper(['title' => 'Bird Technologies Case Study']);
        $this->makePaper(['title' => 'Hidden Draft Paper', 'is_active' => false]);

        $resources = $this->linkList()['Resource Library'];

        $this->assertSame([
            'Agile Processes for Hardware Development'             => '/agile-hardware-papers-and-presentations/agile-processes-for-hardware-development',
            'Agile Processes for Hardware Development — full text' => '/agile-hardware-papers-and-presentations/agile-processes-for-hardware-development/read',
            'Bird Technologies Case Study'                         => '/agile-hardware-papers-and-presentations/bird-technologies-case-study',
        ], $resources);
    }

    public function test_unpublished_posts_and_inactive_classes_are_left_out_and_empty_groups_dropped(): void
    {
        $author = $this->admin();
        Post::create(['user_id' => $author->id, 'title' => 'Draft post', 'slug' => 'draft-post', 'content' => '<p>x</p>', 'status' => 'draft']);
        Post::create(['user_id' => $author->id, 'title' => 'Scheduled post', 'slug' => 'scheduled-post', 'content' => '<p>x</p>', 'status' => 'published', 'published_at' => now()->addWeek()]);
        Service::create(['title' => 'Retired Class', 'slug' => 'retired-class', 'type' => 'training', 'is_active' => false, 'short_description' => 'x', 'content' => 'x']);
        Service::create(['title' => 'Consulting Offer', 'slug' => 'consulting-offer', 'type' => 'consulting', 'is_active' => true, 'short_description' => 'x', 'content' => 'x']);

        $this->assertSame(['Site pages'], array_keys($this->linkList()));
    }

    public function test_links_and_button_links_survive_saving_and_show_on_the_public_page(): void
    {
        $this->actingAs($this->admin());
        AgileHardwarePageContent::current()->update(['is_published' => true, 'body' => '<p>Old.</p>']);

        Livewire::test(AgileHardwarePage::class)
            ->set('body', '<h2>Consulting</h2>'
                . '<p><strong><a href="/agile-consulting-services">Explore Consulting and Training Services</a></strong></p>'
                . '<p><a class="content-button" href="/contact-us">Schedule a Consultation</a></p>')
            ->call('save')
            ->assertHasNoErrors();

        auth()->logout();
        $html = $this->get(route('agile-hardware'))->assertOk()->getContent();

        $this->assertStringContainsString('<a href="/agile-consulting-services">Explore Consulting and Training Services</a>', $html);
        $this->assertStringContainsString('<a class="content-button" href="/contact-us">Schedule a Consultation</a>', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
    }
}
