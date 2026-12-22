<?php

namespace Tests\Feature;

use App\Livewire\Admin\AgileHardwarePage;
use App\Models\AgileHardwarePageContent;
use App\Models\PageHeader;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use ZipArchive;

/**
 * Admin → Agile Hardware Development (Phase 3): header, page text,
 * Word import with heading clean-up, published switch.
 */
class AgileHardwareAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate(config('roles.admin'));

        return tap(User::factory()->create())->assignRole(config('roles.admin'));
    }

    private function page(): AgileHardwarePageContent
    {
        return AgileHardwarePageContent::current();
    }

    // ── Access ───────────────────────────────────────────────────────────

    public function test_admin_screen_is_admin_only(): void
    {
        $this->get(route('admin.agile-hardware-page'))->assertRedirect();
        $this->actingAs(User::factory()->create())->get(route('admin.agile-hardware-page'))->assertForbidden();
    }

    public function test_admin_screen_renders_with_sidebar_link_and_import_button(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.agile-hardware-page'))
            ->assertOk()
            ->assertSee('Agile Hardware Page')
            ->assertSee('Import from Word')
            ->assertSee('Draft — hidden from visitors')
            ->assertSee('normalize_headings', false)
            ->assertSee("block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3; Heading 4=h4'", false);
    }

    public function test_it_loads_the_current_header_and_text(): void
    {
        $this->page()->update(['body' => '<h2>Existing</h2><p>Text</p>']);

        Livewire::actingAs($this->admin())->test(AgileHardwarePage::class)
            ->assertSet('hero_title', 'Agile Hardware')
            ->assertSet('hero_title_em', 'Development')
            ->assertSet('hero_kicker', 'My Consulting Approach')
            ->assertSet('body', '<h2>Existing</h2><p>Text</p>')
            ->assertSet('is_published', false);
    }

    // ── Saving ───────────────────────────────────────────────────────────

    public function test_title_is_required(): void
    {
        Livewire::actingAs($this->admin())->test(AgileHardwarePage::class)
            ->set('hero_title', '')
            ->call('save')
            ->assertHasErrors(['hero_title' => 'required']);

        $this->assertSame('Agile Hardware', PageHeader::for('agile-hardware')->title_regular);
    }

    public function test_save_stores_header_and_cleaned_text_with_headings_in_order(): void
    {
        Livewire::actingAs($this->admin())->test(AgileHardwarePage::class)
            ->set('hero_kicker', 'Scrum for Hardware')
            ->set('hero_title', 'Agile Hardware')
            ->set('hero_title_em', 'Development')
            ->set('hero_subtitle', 'A short subtitle')
            ->set('body', '<h1>Agile Hardware Development</h1><p class="MsoNormal" style="mso-line-height-rule:exactly">Intro</p><h1>Section</h1><h2>Sub</h2>')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('ahp-saved')
            ->assertDispatched('notify')
            ->assertSet('body', '<p>Intro</p><h2>Section</h2><h3>Sub</h3>');

        $header = PageHeader::where('page_key', 'agile-hardware')->first();
        $this->assertSame('Scrum for Hardware', $header->kicker);
        $this->assertSame('A short subtitle', $header->subtitle);
        $this->assertSame('<p>Intro</p><h2>Section</h2><h3>Sub</h3>', $this->page()->body);
    }

    public function test_saved_text_shows_on_the_public_page(): void
    {
        $this->page()->update(['is_published' => true, 'body' => '<p>Old</p>']);

        Livewire::actingAs($this->admin())->test(AgileHardwarePage::class)
            ->set('hero_title', 'Agile')
            ->set('hero_title_em', 'Hardware')
            ->set('body', '<p>New text from admin.</p><h2>Section One</h2><p>More.</p>')
            ->call('save');

        auth()->logout();
        $html = $this->get('/agile-hardware-development')->assertOk()->getContent();
        $this->assertStringContainsString('New text from admin.', $html);
        $this->assertStringContainsString('<h1 class="page-title">Agile <em>Hardware</em></h1>', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_published_page_cannot_be_saved_with_empty_text(): void
    {
        $this->page()->update(['is_published' => true, 'body' => '<p>Live text</p>']);

        Livewire::actingAs($this->admin())->test(AgileHardwarePage::class)
            ->set('body', '<p>&nbsp;</p>')
            ->call('save')
            ->assertHasErrors('body');

        $this->assertSame('<p>Live text</p>', $this->page()->body);
    }

    public function test_draft_can_be_saved_with_empty_text(): void
    {
        Livewire::actingAs($this->admin())->test(AgileHardwarePage::class)
            ->set('body', '<p></p>')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($this->page()->body);
    }

    public function test_reset_header_restores_defaults_without_saving(): void
    {
        Livewire::actingAs($this->admin())->test(AgileHardwarePage::class)
            ->set('hero_title', 'Changed')
            ->set('hero_kicker', '')
            ->call('resetHeader')
            ->assertSet('hero_title', 'Agile Hardware')
            ->assertSet('hero_kicker', 'My Consulting Approach');

        $this->assertNotSame('Changed', PageHeader::for('agile-hardware')->title_regular);
    }

    // ── Publishing ───────────────────────────────────────────────────────

    public function test_cannot_publish_without_saved_text(): void
    {
        Livewire::actingAs($this->admin())->test(AgileHardwarePage::class)
            ->call('setPublished', true)
            ->assertDispatched('notify', type: 'error')
            ->assertSet('is_published', false);

        $this->assertFalse($this->page()->is_published);
    }

    public function test_publish_and_unpublish_control_the_page_and_menu(): void
    {
        $this->page()->update(['body' => '<p>Ready.</p>']);
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(AgileHardwarePage::class)
            ->call('setPublished', true)
            ->assertSet('is_published', true)
            ->assertSee('Live');

        auth()->logout();
        $this->get('/agile-hardware-development')->assertOk();
        $this->get('/')->assertSee(route('agile-hardware'), false);

        Livewire::actingAs($admin)->test(AgileHardwarePage::class)
            ->call('setPublished', false)
            ->assertSet('is_published', false);

        auth()->logout();
        $this->get('/agile-hardware-development')->assertNotFound();
        $this->get('/')->assertDontSee(route('agile-hardware'), false);
    }

    // ── Import from Word with heading clean-up ───────────────────────────

    private function docx(): string
    {
        $W = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"';
        $p = fn (string $text, ?string $style = null) => '<w:p>' . ($style ? '<w:pPr><w:pStyle w:val="' . $style . '"/></w:pPr>' : '')
            . '<w:r><w:t xml:space="preserve">' . $text . '</w:t></w:r></w:p>';

        $body = $p('Agile Hardware Development', 'Heading1')
            . $p('Applying Agile Principles and Scrum', 'Heading2')
            . $p('Hardware development presents challenges.')
            . $p('Why Hardware Is Different', 'Heading2')
            . $p('Long Lead Times', 'Heading3')
            . $p('Components take time.');

        $style = fn (string $id, string $name) => '<w:style w:type="paragraph" w:styleId="' . $id . '"><w:name w:val="' . $name . '"/></w:style>';

        $path = tempnam(sys_get_temp_dir(), 'ahd') . '.docx';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('word/document.xml', "<?xml version=\"1.0\"?><w:document {$W}><w:body>{$body}<w:sectPr/></w:body></w:document>");
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"/>');
        $zip->addFromString('word/styles.xml', "<?xml version=\"1.0\"?><w:styles {$W}>"
            . $style('Normal', 'Normal') . $style('Heading1', 'heading 1') . $style('Heading2', 'heading 2') . $style('Heading3', 'heading 3') . '</w:styles>');
        $zip->close();

        return $path;
    }

    public function test_import_without_options_keeps_the_usual_shifted_headings(): void
    {
        Storage::fake('public');
        $file = new UploadedFile($this->docx(), 'page.docx', null, null, true);

        $html = $this->actingAs($this->admin())
            ->postJson(route('admin.word-import'), ['file' => $file])
            ->assertOk()
            ->json('html');

        $this->assertStringContainsString('<h2>Agile Hardware Development</h2>', $html);
        $this->assertStringContainsString('<h4>Long Lead Times</h4>', $html);
    }

    public function test_import_for_this_page_drops_title_and_subtitle_and_starts_at_h2(): void
    {
        Storage::fake('public');
        $file = new UploadedFile($this->docx(), 'page.docx', null, null, true);

        $html = $this->actingAs($this->admin())
            ->postJson(route('admin.word-import'), [
                'file'               => $file,
                'normalize_headings' => 1,
                'repeats'            => ['Agile Hardware Development', 'Applying Agile Principles and Scrum'],
            ])
            ->assertOk()
            ->json('html');

        $this->assertStringNotContainsString('Agile Hardware Development', $html);
        $this->assertStringNotContainsString('Applying Agile Principles', $html);
        $this->assertStringContainsString('<h2>Why Hardware Is Different</h2>', $html);
        $this->assertStringContainsString('<h3>Long Lead Times</h3>', $html);
        $this->assertStringNotContainsString('<h1', $html);
        $this->assertStringContainsString('Hardware development presents challenges.', $html);
    }
}
