<?php

namespace Tests\Feature;

use App\Livewire\Admin\WelcomePageSettings;
use App\Models\AgileHardwarePageContent;
use App\Models\Client;
use App\Models\User;
use App\Models\WelcomePageContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Home page section "Agile Hardware Development: An Adapted Approach"
 * (Phase 6): shown before the client logos, editable and switchable in
 * Admin → Welcome Page, and never costing the home page its single H1.
 */
class HomeAgileHardwareIntroTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate(config('roles.admin'));

        return tap(User::factory()->create())->assignRole(config('roles.admin'));
    }

    private function publishPage(): void
    {
        AgileHardwarePageContent::current()->update(['is_published' => true, 'body' => '<h2>Topic</h2><p>Text.</p>']);
    }

    private function home(): string
    {
        return $this->get(route('home'))->assertOk()->getContent();
    }

    /** The section's own HTML, or '' when it is not on the page. */
    private function section(string $html): string
    {
        return preg_match('#<section id="agile-hardware-intro".*?</section>#s', $html, $m) ? $m[0] : '';
    }

    public function test_section_shows_by_default_with_kevins_wording_and_both_links(): void
    {
        $this->publishPage();

        $html    = $this->home();
        $section = $this->section($html);

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<h2 id="agile-hardware-intro-title" class="ah-intro-title">Agile Hardware Development: <em>An Adapted Approach</em></h2>', $section);
        $this->assertStringContainsString('Agile principles and the Scrum framework can be applied effectively to hardware development', $section);
        $this->assertStringContainsString('<a href="/agile-hardware-papers-and-presentations">Resource Library</a>', $section);
        $this->assertStringContainsString('<a href="/agile-hardware-development">My consulting approach</a>', $section);
        $this->assertStringNotContainsString('class="kicker"', $section);
        $this->assertDoesNotMatchRegularExpression('#href="https?://#', $section);
    }

    public function test_section_sits_just_before_the_client_logos(): void
    {
        Client::create(['name' => 'Acme Hardware', 'logo' => 'clients/acme.png', 'status' => 'active', 'is_featured' => true]);

        $html = $this->home();

        $intro   = strpos($html, 'id="agile-hardware-intro"');
        $clients = strpos($html, 'id="trusted-by"');

        $this->assertNotFalse($intro);
        $this->assertNotFalse($clients);
        $this->assertLessThan($clients, $intro);
        $this->assertStringNotContainsString('<section', substr($html, $intro + 10, $clients - $intro - 30));
    }

    public function test_link_to_the_new_page_is_plain_words_while_that_page_is_unpublished(): void
    {
        $section = $this->section($this->home());

        $this->assertStringNotContainsString('/agile-hardware-development', $section);
        $this->assertStringContainsString('My consulting approach combines customized services', $section);
        $this->assertStringContainsString('<a href="/agile-hardware-papers-and-presentations">Resource Library</a>', $section);
    }

    public function test_admin_can_edit_the_section_and_headings_in_the_text_are_dropped(): void
    {
        $this->publishPage();
        $this->actingAs($this->admin());

        Livewire::test(WelcomePageSettings::class)
            ->assertSet('ahd_title', 'Agile Hardware Development:')
            ->assertSet('ahd_title_em', 'An Adapted Approach')
            ->set('ahd_kicker', 'Our Method')
            ->set('ahd_title', 'Agile for Hardware:')
            ->set('ahd_title_em', 'Adapted')
            ->set('ahd_body', '<h1>Second main heading</h1><p>New intro with a <a href="/clients">client link</a>.</p><script>alert(1)</script>')
            ->call('save')
            ->assertHasNoErrors();

        auth()->logout();
        $html    = $this->home();
        $section = $this->section($html);

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<div class="kicker">Our Method</div>', $section);
        $this->assertStringContainsString('Agile for Hardware: <em>Adapted</em></h2>', $section);
        $this->assertStringContainsString('<p>New intro with a <a href="/clients">client link</a>.</p>', $section);
        $this->assertStringNotContainsString('<script', $section);
        $this->assertSame(1, substr_count($section, '<h2'));
    }

    public function test_admin_can_switch_the_section_off_and_on(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(WelcomePageSettings::class)->set('ahd_enabled', false)->call('save')->assertHasNoErrors();
        $this->assertFalse(WelcomePageContent::first()->ahd_enabled);
        $this->assertSame('', $this->section($this->home()));
        $this->assertSame(1, substr_count($this->home(), '<h1'));

        Livewire::test(WelcomePageSettings::class)->assertSet('ahd_enabled', false)->set('ahd_enabled', true)->call('save');
        $this->assertNotSame('', $this->section($this->home()));
    }

    public function test_emptied_text_and_heading_fall_back_to_the_original_wording(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(WelcomePageSettings::class)
            ->set('ahd_title', '')->set('ahd_title_em', '')->set('ahd_body', '<p>&nbsp;</p>')
            ->call('save')->assertHasNoErrors();

        $this->assertNull(WelcomePageContent::first()->ahd_body);

        $section = $this->section($this->home());
        $this->assertStringContainsString('Agile Hardware Development: <em>An Adapted Approach</em></h2>', $section);
        $this->assertStringContainsString('Agile principles and the Scrum framework', $section);
    }

    public function test_saving_another_tab_does_not_disturb_the_section(): void
    {
        $this->publishPage();
        $this->actingAs($this->admin());

        Livewire::test(WelcomePageSettings::class)->set('hero_kicker', 'Changed kicker')->call('save')->assertHasNoErrors();

        $section = $this->section($this->home());
        $this->assertStringContainsString('<a href="/agile-hardware-development">My consulting approach</a>', $section);
        $this->assertStringContainsString('An Adapted Approach', $section);
    }
}
