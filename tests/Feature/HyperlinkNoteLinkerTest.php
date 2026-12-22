<?php

namespace Tests\Feature;

use App\Livewire\Admin\AgileHardwarePage;
use App\Models\AgileHardwarePageContent;
use App\Models\Category;
use App\Models\Paper;
use App\Models\User;
use App\Support\HyperlinkNoteLinker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * "[Hyperlink to …]" notes from Kevin's Word documents become real links on
 * import and on save, so the links survive a fresh import on any server.
 */
class HyperlinkNoteLinkerTest extends TestCase
{
    use RefreshDatabase;

    private function makePaper(string $title, ?string $html = null, bool $active = true): Paper
    {
        $category = Category::firstOrCreate(['slug' => 'white-papers'], ['name' => 'White Papers', 'type' => 'paper']);

        return Paper::create([
            'title' => $title, 'category_id' => $category->id, 'description' => '<p>Summary.</p>',
            'file_path' => 'papers/x.pdf', 'is_active' => $active, 'html_content' => $html,
        ]);
    }

    public function test_page_notes_become_links_and_the_consultation_note_a_button(): void
    {
        $html = HyperlinkNoteLinker::apply(
            '<p><strong>Explore Consulting and Training Services [Hyperlink to “Consulting &amp; Training Services” page]</strong></p>'
            . '<p><strong>Explore Papers, Case Studies, and Presentations [Hyperlink to “Resource Library”]</strong></p>'
            . '<p><strong>Schedule a Consultation [Hyperlink button for scheduling a consultation]</strong></p>'
        );

        $this->assertSame(
            '<p><strong><a href="/agile-consulting-services">Explore Consulting and Training Services</a></strong></p>'
            . '<p><strong><a href="/agile-hardware-papers-and-presentations">Explore Papers, Case Studies, and Presentations</a></strong></p>'
            . '<p><a class="content-button" href="/contact-us">Schedule a Consultation</a></p>',
            $html
        );
    }

    public function test_a_publication_note_links_to_the_full_text_or_else_the_summary_page(): void
    {
        $this->makePaper('Common Pathologies in Hardware Product Development: And What to Do About Them', '<h2>Why</h2><p>Long lead times.</p>');
        $this->makePaper('Eleven Lessons Learned About Agile Hardware Development');

        $html = HyperlinkNoteLinker::apply(
            '<p><strong>Common Pathologies in Hardware Product Development: And What to Do About Them [Hyperlink to its “Resource Library” page]</strong></p>'
            . '<p>Eleven Lessons Learned about Agile Hardware Development [Hyperlink to its "Resource Library" page]</p>'
        );

        $this->assertStringContainsString('href="/agile-hardware-papers-and-presentations/common-pathologies-in-hardware-product-development-and-what-to-do-about-them/read"', $html);
        $this->assertStringContainsString('<p><a href="/agile-hardware-papers-and-presentations/eleven-lessons-learned-about-agile-hardware-development">Eleven Lessons Learned about Agile Hardware Development</a></p>', $html);
        $this->assertStringNotContainsString('[Hyperlink', $html);
    }

    public function test_notes_that_cannot_be_resolved_are_left_untouched(): void
    {
        $this->makePaper('Agile Processes for Hardware Development', null, false);       // hidden
        $this->makePaper('Plantronics Case Study');
        $this->makePaper('Plantronics Case Study: Part Two');                             // ambiguous with "Plantronics"

        $notes = '<p><strong>Agile Processes for Hardware Development [Hyperlink to its “Resource Library” page]</strong></p>'
            . '<p>Plantronics [Hyperlink to its “Resource Library” page]</p>'
            . '<p>Something Else [Hyperlink to the pricing page]</p>'
            . '<p>Ordinary text with no note.</p>';

        $this->assertSame($notes, HyperlinkNoteLinker::apply($notes));
        $this->assertNull(HyperlinkNoteLinker::apply(null));
    }

    public function test_saving_the_page_text_links_the_notes_and_an_existing_link_is_not_changed(): void
    {
        Role::findOrCreate(config('roles.admin'));
        $this->actingAs(tap(User::factory()->create())->assignRole(config('roles.admin')));

        Livewire::test(AgileHardwarePage::class)
            ->set('body', '<h2>Consulting</h2>'
                . '<p><strong>Learn More About Consulting and Training [Hyperlink to “Consulting &amp; Training Services” page]</strong></p>'
                . '<p><a href="/clients">Client List</a></p>')
            ->call('save')
            ->assertHasNoErrors();

        $body = AgileHardwarePageContent::current()->body;
        $this->assertStringContainsString('<a href="/agile-consulting-services">Learn More About Consulting and Training</a>', $body);
        $this->assertStringContainsString('<a href="/clients">Client List</a>', $body);
        $this->assertStringNotContainsString('[Hyperlink', $body);
    }
}
