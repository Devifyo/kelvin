<?php

namespace Tests\Feature;

use App\Models\AgileHardwarePageContent;
use App\Models\Category;
use App\Models\Paper;
use App\Support\AgileHardwareDefaultContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The page text shipped with the code fills an empty page on deploy, with
 * working links, and never overwrites text saved in the admin.
 */
class AgileHardwareDefaultContentTest extends TestCase
{
    use RefreshDatabase;

    private function makePaper(string $title, ?string $html): void
    {
        $category = Category::firstOrCreate(['slug' => 'white-papers'], ['name' => 'White Papers', 'type' => 'paper']);

        Paper::create(['title' => $title, 'category_id' => $category->id, 'description' => '<p>Summary.</p>',
            'file_path' => 'papers/x.pdf', 'is_active' => true, 'html_content' => $html]);
    }

    public function test_an_empty_page_is_filled_with_linked_text_and_stays_unpublished(): void
    {
        $text = '<h2>Why</h2><p>Hardware teams face long lead times.</p>';
        $this->makePaper('Agile Processes for Hardware Development', $text);
        $this->makePaper('Eleven Lessons Learned about Agile Hardware Development', $text);
        $this->makePaper('Common Pathologies in Hardware Product Development: And What to Do About Them', null);

        $this->assertNull(AgileHardwarePageContent::current()->body);
        $this->assertTrue(AgileHardwareDefaultContent::install());

        $page = AgileHardwarePageContent::current();
        $this->assertFalse((bool) $page->is_published);
        $this->assertStringNotContainsString('[Hyperlink', $page->body);
        $this->assertSame(7, substr_count($page->body, '<a '));
        $this->assertDoesNotMatchRegularExpression('#https?://#', $page->body);
        $this->assertStringContainsString('href="/agile-hardware-papers-and-presentations/agile-processes-for-hardware-development/read"', $page->body);
        // No full text for this one on this server → its summary page, not a dead /read link.
        $this->assertStringContainsString('href="/agile-hardware-papers-and-presentations/common-pathologies-in-hardware-product-development-and-what-to-do-about-them"', $page->body);
        $this->assertStringContainsString('<a class="content-button" href="/contact-us">Schedule a Consultation</a>', $page->body);

        // Once published, the public page renders it with a single H1 and no leftover notes.
        $page->update(['is_published' => true]);
        $html = $this->get(route('agile-hardware'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringNotContainsString('[Hyperlink', $html);
        $this->assertStringNotContainsString('<h1', $page->body);
    }

    public function test_saved_text_is_never_overwritten(): void
    {
        AgileHardwarePageContent::current()->update(['body' => '<p>Text Kevin saved himself.</p>']);

        $this->assertFalse(AgileHardwareDefaultContent::install());
        $this->assertSame('<p>Text Kevin saved himself.</p>', AgileHardwarePageContent::current()->body);
    }

    public function test_without_the_publications_the_notes_stay_out_of_the_public_page(): void
    {
        $this->assertTrue(AgileHardwareDefaultContent::install());

        $page = AgileHardwarePageContent::current();
        $this->assertSame(3, substr_count($page->body, '[Hyperlink'));   // the 3 publication notes wait for their papers
        $this->assertSame(4, substr_count($page->body, '<a '));

        $page->update(['is_published' => true]);
        $html = $this->get(route('agile-hardware'))->assertOk()->getContent();
        $this->assertStringNotContainsString('[Hyperlink', $html);
        $this->assertStringContainsString('<strong>Agile Processes for Hardware Development</strong>', $html);

        // When the publication is added later, its link appears without anyone re-saving the page.
        $this->makePaper('Agile Processes for Hardware Development', '<h2>Why</h2><p>Long lead times.</p>');
        $this->assertStringContainsString(
            'href="/agile-hardware-papers-and-presentations/agile-processes-for-hardware-development/read"',
            $this->get(route('agile-hardware'))->assertOk()->getContent()
        );
    }
}
