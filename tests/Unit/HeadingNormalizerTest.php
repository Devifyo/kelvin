<?php

namespace Tests\Unit;

use App\Support\HeadingNormalizer;
use PHPUnit\Framework\TestCase;

class HeadingNormalizerTest extends TestCase
{
    public function test_imported_levels_are_shifted_so_the_highest_is_h2(): void
    {
        // Word Heading 2 / 3 come out of the importer as h3 / h4.
        $html = '<p>Intro</p><h3>Section</h3><p>a</p><h4>Sub</h4><p>b</p>';

        $this->assertSame('<p>Intro</p><h2>Section</h2><p>a</p><h3>Sub</h3><p>b</p>', HeadingNormalizer::normalize($html));
    }

    public function test_h1_is_never_kept(): void
    {
        $this->assertSame('<h2>A</h2><h3>B</h3>', HeadingNormalizer::normalize('<h1>A</h1><h2>B</h2>'));
    }

    public function test_already_correct_html_is_unchanged(): void
    {
        $html = '<h2 id="x">A</h2><p>t</p><h3 class="c">B</h3>';

        $this->assertSame($html, HeadingNormalizer::normalize($html));
    }

    public function test_opening_headings_that_repeat_the_title_and_subtitle_are_dropped(): void
    {
        $html = '<h2>Agile Hardware Development</h2>'
            . '<h3>Applying Agile Principles and Scrum to the Realities of Hardware Engineering</h3>'
            . '<p>Hardware development presents challenges.</p><h3>Why Hardware Is Different</h3><h4>Lead times</h4>';

        $this->assertSame(
            '<p>Hardware development presents challenges.</p><h2>Why Hardware Is Different</h2><h3>Lead times</h3>',
            HeadingNormalizer::normalize($html, ['Agile Hardware Development', 'Applying Agile Principles and Scrum to the Realities of Hardware Engineering'])
        );
    }

    public function test_title_match_ignores_case_spacing_entities_and_tags(): void
    {
        $html = '<h2>  agile&nbsp;hardware <em>DEVELOPMENT</em> </h2><p>Body</p>';

        $this->assertSame('<p>Body</p>', HeadingNormalizer::normalize($html, ['Agile Hardware Development']));
    }

    public function test_the_word_cover_title_paragraph_is_dropped_too(): void
    {
        $html = '<p class="doc-cover-title">Agile Hardware Development</p><p>Body</p>';

        $this->assertSame('<p>Body</p>', HeadingNormalizer::normalize($html, ['Agile Hardware Development']));
    }

    public function test_only_the_opening_is_checked_for_repeats(): void
    {
        $html = '<p>Intro</p><h2>Agile Hardware Development</h2>';

        $this->assertSame($html, HeadingNormalizer::normalize($html, ['Agile Hardware Development']));
    }

    public function test_ordinary_paragraphs_matching_the_title_are_kept(): void
    {
        $html = '<p>Agile Hardware Development</p><p>Body</p>';

        $this->assertSame($html, HeadingNormalizer::normalize($html, ['Agile Hardware Development']));
    }

    public function test_deep_levels_are_capped_at_h6(): void
    {
        $this->assertSame('<h2>a</h2><h6>b</h6>', HeadingNormalizer::normalize('<h1>a</h1><h6>b</h6>'));
    }

    public function test_empty_input(): void
    {
        $this->assertSame('', HeadingNormalizer::normalize(null));
        $this->assertSame('', HeadingNormalizer::normalize('   '));
    }
}
