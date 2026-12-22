<?php

namespace App\Support;

use App\Models\AgileHardwarePageContent;

/**
 * Kevin's approved text for the Agile Hardware Development page, shipped with
 * the code (database/content/agile-hardware-development.html) so a deploy
 * fills the page by itself — nobody has to remember to import the Word file.
 *
 * It only ever fills an EMPTY page: text already saved in the admin is never
 * overwritten. The file keeps Kevin's "[Hyperlink …]" notes; they are turned
 * into links here against the server's own Resource Library, so the links are
 * right on whichever server this runs. The page is left unpublished or
 * published exactly as it was — going live stays a deliberate click.
 */
class AgileHardwareDefaultContent
{
    public static function path(): string
    {
        return database_path('content/agile-hardware-development.html');
    }

    /** @return bool true when the text was filled in, false when the page already had text (or the file is missing) */
    public static function install(): bool
    {
        $page = AgileHardwarePageContent::current();

        if (trim(strip_tags((string) $page->body, '<img>')) !== '' || ! is_file(self::path())) {
            return false;
        }

        $html = WordHtmlCleaner::clean(file_get_contents(self::path()));
        $html = HyperlinkNoteLinker::apply($html);

        if (trim(strip_tags((string) $html, '<img>')) === '') {
            return false;
        }

        $page->body = $html;
        $page->save();

        return true;
    }
}
