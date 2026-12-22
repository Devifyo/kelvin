<?php

namespace Tests\Feature;

use App\Livewire\Admin\AgileHardwarePage;
use App\Models\AgileHardwarePageContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Pictures and diagrams in the admin editors (Phase 4): SVG upload with
 * sanitizing, and captions / alignment / size surviving save and rendering
 * on the public page.
 */
class EditorImageUploadTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private const SVG = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 100" width="200" height="100" onload="alert(1)">'
        . '<script>alert("x")</script>'
        . '<rect width="200" height="100" fill="#1a2332"/>'
        . '<a href="javascript:alert(2)"><circle cx="50" cy="50" r="20" fill="#b5722a" onclick="evil()"/></a>'
        . '<image href="https://evil.example/track.png" width="1" height="1"/>'
        . '<foreignObject><iframe src="https://evil.example"></iframe></foreignObject>'
        . '<text x="100" y="55" fill="#edb97a">Sprint</text>'
        . '</svg>';

    private function admin(): User
    {
        Role::findOrCreate(config('roles.admin'));

        return tap(User::factory()->create())->assignRole(config('roles.admin'));
    }

    private function upload(string $name, string $content)
    {
        return $this->postJson(route('admin.tinymce.upload'), [
            'file' => UploadedFile::fake()->createWithContent($name, $content),
        ]);
    }

    // ── Upload ───────────────────────────────────────────────────────────

    public function test_upload_is_admin_only(): void
    {
        Storage::fake('public');

        $this->upload('x.png', base64_decode(self::PNG))->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->upload('x.png', base64_decode(self::PNG))->assertForbidden();

        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_bitmap_pictures_are_stored(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $location = $this->upload('diagram.png', base64_decode(self::PNG))->assertOk()->json('location');

        $this->assertStringStartsWith('/storage/blog/content-images/', $location);
        $this->assertStringEndsWith('.png', $location);
    }

    public function test_a_picture_is_stored_under_the_extension_its_content_calls_for(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        // A real PNG uploaded with a misleading name.
        $location = $this->upload('photo.jpg', base64_decode(self::PNG))->assertOk()->json('location');

        $this->assertStringEndsWith('.png', $location);
    }

    public function test_svg_is_stored_sanitized(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $location = $this->upload('cycle.svg', self::SVG)->assertOk()->json('location');
        $this->assertMatchesRegularExpression('#^/storage/blog/content-images/[A-Za-z0-9]{40}\.svg$#', $location);

        $stored = Storage::disk('public')->get(str_replace('/storage/', '', $location));

        // The drawing survives…
        $this->assertStringStartsWith('<svg', $stored);
        $this->assertStringContainsString('<rect', $stored);
        $this->assertStringContainsString('<circle', $stored);
        $this->assertStringContainsString('Sprint', $stored);
        $this->assertStringContainsString('viewBox="0 0 200 100"', $stored);

        // …and nothing that can run or phone home does.
        foreach (['<script', 'onload', 'onclick', 'javascript:', 'evil.example', 'foreignObject', 'iframe', 'alert('] as $bad) {
            $this->assertStringNotContainsStringIgnoringCase($bad, $stored, "Sanitized SVG still contains {$bad}");
        }
    }

    public function test_files_that_are_not_really_svg_are_refused(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        foreach ([
            '<?php echo 1;',
            '<html><body><script>alert(1)</script></body></html>',
            'not xml at all',
            '',
        ] as $content) {
            $this->upload('drawing.svg', $content)->assertStatus(422);
        }

        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_svg_disguised_as_a_bitmap_and_other_types_are_refused(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        $this->upload('drawing.png', self::SVG)->assertStatus(422);
        $this->upload('shell.php', '<?php echo 1;')->assertStatus(422);
        $this->upload('notes.txt', 'hello')->assertStatus(422);

        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    // ── Editors load the picture tools ───────────────────────────────────

    public function test_admin_editors_load_the_picture_script(): void
    {
        $this->actingAs($this->admin());

        foreach (['admin.agile-hardware-page', 'admin.papers.index', 'admin.blog.index'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('js/admin/editor-images.js', false);
        }

        // Each long-form editor uses the shared picture options and toolbar.
        foreach ([
            'livewire/admin/agile-hardware-page.blade.php',
            'livewire/admin/partials/papers/papers-modal.blade.php',
            'livewire/admin/blog-posts.blade.php',
        ] as $view) {
            $source = file_get_contents(resource_path('views/' . $view));
            $this->assertStringContainsString('KevinEditor.images(', $source, $view);
            $this->assertStringContainsString('KevinEditor.setup(editor)', $source, $view);
        }
    }

    // ── Captions, alignment and size survive save and render publicly ────

    public function test_figure_caption_alignment_and_size_survive_save_and_render(): void
    {
        $figure = '<figure class="image"><img class="img-left" src="/storage/blog/content-images/cycle.svg" alt="Plan, build, test, learn" width="320" height="160">'
            . '<figcaption>Figure 1: The hardware sprint cycle</figcaption></figure>';
        $plain = '<p><img class="img-full" src="/storage/blog/content-images/wide.png" alt="Release plan"></p>';

        AgileHardwarePageContent::current()->update(['is_published' => true, 'body' => '<p>Old</p>']);

        Livewire::actingAs($this->admin())->test(AgileHardwarePage::class)
            ->set('body', '<p>Intro text.</p>' . $figure . '<h2>Section</h2>' . $plain)
            ->call('save')
            ->assertHasNoErrors();

        $saved = AgileHardwarePageContent::current()->body;
        $this->assertStringContainsString($figure, $saved);
        $this->assertStringContainsString($plain, $saved);

        auth()->logout();
        $html = $this->get('/agile-hardware-development')->assertOk()->getContent();

        $this->assertStringContainsString($figure, $html);
        $this->assertStringContainsString('class="img-full"', $html);
        $this->assertStringContainsString('alt="Release plan"', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_public_stylesheet_has_the_picture_classes(): void
    {
        $css = file_get_contents(public_path('css/frontend/blog-view.css'));

        foreach (['img.img-left', 'img.img-right', 'img.img-full', 'figure.image figcaption'] as $selector) {
            $this->assertStringContainsString($selector, $css);
        }

        // The editor shows the same thing the public page does.
        $editorCss = file_get_contents(public_path('css/admin/editor-content.css'));
        foreach (['img.img-left', 'img.img-right', 'img.img-full', 'figure.image figcaption'] as $selector) {
            $this->assertStringContainsString($selector, $editorCss);
        }
    }
}
