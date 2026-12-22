<?php

namespace Tests\Feature;

use App\Models\AgileHardwarePageContent;
use App\Models\PageHeader;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Agile Hardware Development page (/agile-hardware-development), Phase 2:
 * the public page, its menu links and the published switch.
 */
class AgileHardwarePageTest extends TestCase
{
    use RefreshDatabase;

    private const BODY = '<p>Hardware development presents challenges that traditional software-oriented Agile practices were not designed to address.</p>'
        . '<h1>Why Hardware Development Requires a Different Approach</h1>'
        . '<p>Hardware development is not software development with longer lead times.</p>'
        . '<h3>Long Lead Times and Physical Dependencies</h3>'
        . '<p>Components and prototypes can require substantial lead times.</p>'
        . '<h2>Adapting Scrum for Hardware Development</h2>'
        . '<ul><li>Cross-functional Scrum Teams</li><li>A Product Backlog</li></ul>'
        . '<h2>Adapting Scrum for Hardware Development</h2>'
        . '<p>A repeated heading must still get a unique anchor.</p>';

    private function page(array $attributes = []): AgileHardwarePageContent
    {
        $page = AgileHardwarePageContent::current();
        $page->fill(array_merge(['body' => self::BODY, 'is_published' => true], $attributes))->save();

        return $page;
    }

    private function admin(): User
    {
        Role::findOrCreate(config('roles.admin'));

        return tap(User::factory()->create())->assignRole(config('roles.admin'));
    }

    // ── Published switch ─────────────────────────────────────────────────

    public function test_migration_creates_one_unpublished_row(): void
    {
        $this->assertSame(1, AgileHardwarePageContent::count());
        $this->assertFalse(AgileHardwarePageContent::current()->is_published);
        $this->assertFalse(AgileHardwarePageContent::isPublished());
    }

    public function test_unpublished_page_is_404_for_visitors_and_hidden_from_menu(): void
    {
        $this->page(['is_published' => false]);

        $this->get('/agile-hardware-development')->assertNotFound();

        $this->get('/')->assertOk()->assertDontSee(route('agile-hardware'), false);
        $this->get(route('clients'))->assertOk()->assertDontSee(route('agile-hardware'), false);
    }

    public function test_unpublished_page_is_404_for_non_admin_users(): void
    {
        $this->page(['is_published' => false]);

        $this->actingAs(User::factory()->create())
            ->get('/agile-hardware-development')
            ->assertNotFound();
    }

    public function test_admin_can_preview_a_draft_and_it_is_noindex(): void
    {
        $this->page(['is_published' => false]);

        $this->actingAs($this->admin())
            ->get('/agile-hardware-development')
            ->assertOk()
            ->assertSee('Draft preview.')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_published_page_has_no_draft_banner_and_no_noindex(): void
    {
        $this->page();

        $this->get('/agile-hardware-development')
            ->assertOk()
            ->assertDontSee('Draft preview.')
            ->assertDontSee('name="robots"', false);
    }

    public function test_published_flag_cache_is_cleared_on_save(): void
    {
        $page = $this->page(['is_published' => false]);
        $this->assertFalse(AgileHardwarePageContent::isPublished());

        $page->update(['is_published' => true]);
        $this->assertTrue(AgileHardwarePageContent::isPublished());

        $page->update(['is_published' => false]);
        $this->assertFalse(AgileHardwarePageContent::isPublished());
    }

    // ── Page content and headings ────────────────────────────────────────

    public function test_page_has_exactly_one_h1_from_the_page_header(): void
    {
        $this->page();

        $html = $this->get('/agile-hardware-development')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('#<h1 class="page-title">Agile Hardware <em>Development</em></h1>#', $html);
        $this->assertStringContainsString('Applying Agile Principles and Scrum to the Realities of Hardware Engineering', $html);
    }

    public function test_h1_in_the_body_is_demoted_to_h2(): void
    {
        $this->page();

        $this->get('/agile-hardware-development')
            ->assertSee('<h2 id="why-hardware-development-requires-a-different-approach">Why Hardware Development Requires a Different Approach</h2>', false)
            ->assertSee('<h3>Long Lead Times and Physical Dependencies</h3>', false);
    }

    public function test_body_text_is_server_rendered(): void
    {
        $this->page();

        $this->get('/agile-hardware-development')
            ->assertSee('Hardware development is not software development with longer lead times.')
            ->assertSee('<li>Cross-functional Scrum Teams</li>', false);
    }

    public function test_on_this_page_list_links_to_every_section_with_unique_anchors(): void
    {
        $page = $this->page();

        $this->assertSame([
            ['id' => 'why-hardware-development-requires-a-different-approach', 'text' => 'Why Hardware Development Requires a Different Approach'],
            ['id' => 'adapting-scrum-for-hardware-development', 'text' => 'Adapting Scrum for Hardware Development'],
            ['id' => 'adapting-scrum-for-hardware-development-2', 'text' => 'Adapting Scrum for Hardware Development'],
        ], $page->toc);

        $html = $this->get('/agile-hardware-development')->getContent();
        $this->assertStringContainsString('href="#adapting-scrum-for-hardware-development-2"', $html);
        $this->assertStringContainsString('<h2 id="adapting-scrum-for-hardware-development-2">', $html);
    }

    public function test_existing_heading_ids_are_kept(): void
    {
        $page = $this->page(['body' => '<h2 id="custom">One</h2><p>a</p><h2>Two</h2><p>b</p>']);

        $this->assertSame('custom', $page->toc[0]['id']);
        $this->assertSame(1, substr_count($page->body_html, 'id="custom"'));
    }

    public function test_page_header_comes_from_the_database_when_edited(): void
    {
        $this->page();
        PageHeader::updateOrCreate(['page_key' => 'agile-hardware'], [
            'kicker' => 'Scrum for Hardware', 'title_regular' => 'Agile', 'title_em' => 'Hardware', 'subtitle' => 'Edited subtitle',
        ]);

        $this->get('/agile-hardware-development')
            ->assertSee('Scrum for Hardware')
            ->assertSee('<h1 class="page-title">Agile <em>Hardware</em></h1>', false)
            ->assertSee('Edited subtitle');
    }

    public function test_header_is_not_on_the_shared_page_headers_screen(): void
    {
        $this->assertArrayHasKey('agile-hardware', PageHeader::PAGES);
        $this->assertArrayNotHasKey('agile-hardware', PageHeader::adminPages());
    }

    // ── SEO basics (full SEO is Phase 7) ─────────────────────────────────

    public function test_head_has_title_description_and_canonical(): void
    {
        $this->page(['meta_title' => 'Custom SEO Title', 'meta_description' => 'Custom description.']);

        $this->get('/agile-hardware-development')
            ->assertSee('<title>Custom SEO Title', false)
            ->assertSee('<meta name="description" content="Custom description.">', false)
            ->assertSee('<link rel="canonical"    href="' . url('/agile-hardware-development') . '" />', false);
    }

    public function test_head_has_sensible_defaults_when_seo_fields_are_empty(): void
    {
        $this->page();

        $this->get('/agile-hardware-development')
            ->assertSee('<title>Agile Hardware Development: Applying Scrum to Hardware Engineering', false)
            ->assertSee('How Dr. Kevin Thompson adapts Agile principles', false);
    }

    // ── Menu links ───────────────────────────────────────────────────────

    public function test_menu_footer_and_drawer_link_sits_just_before_client_list(): void
    {
        $this->page();

        $html = $this->get('/')->assertOk()->getContent();
        $url  = preg_quote(route('agile-hardware'), '#');
        $clients = preg_quote(route('clients'), '#');

        // Desktop menu, mobile drawer and footer: the new link, then Client List.
        $this->assertSame(3, preg_match_all("#href=\"{$url}\"[^>]*>.*?</a>\s*(?:<div class=\"drawer-line\"></div>\s*)?<a href=\"{$clients}\"#s", $html));
        $this->assertStringContainsString('Agile Hardware<span class="nav-long"> Development</span>', $html);
    }

    public function test_menu_link_is_marked_active_on_the_page(): void
    {
        $this->page();

        $this->get('/agile-hardware-development')
            ->assertSee('href="' . route('agile-hardware') . '" class="active"', false);
    }

    public function test_menu_does_not_break_if_the_table_is_missing(): void
    {
        $this->page();
        \Illuminate\Support\Facades\Schema::drop('agile_hardware_page_contents');
        \Illuminate\Support\Facades\Cache::flush();

        $this->assertFalse(AgileHardwarePageContent::isPublished());
        $this->get('/')->assertOk()->assertDontSee(route('agile-hardware'), false);
    }
}
