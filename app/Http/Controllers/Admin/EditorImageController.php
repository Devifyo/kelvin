<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use enshrined\svgSanitize\Sanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Picture upload for the admin rich-text editors (inserted, pasted, or
 * dropped into TinyMCE): PNG, JPG, GIF, WebP and SVG.
 *
 * SVG is XML that can carry script, so an SVG is never stored as uploaded:
 * it is rebuilt by a sanitizer that keeps only drawing elements and
 * attributes (no <script>, no on* handlers, no javascript: links, no
 * references to other sites). A file that is not a valid SVG is refused.
 */
class EditorImageController extends Controller
{
    public const IMAGE_DIR = WordImportController::IMAGE_DIR;

    private const MAX_KB = 20480;      // 20 MB, bitmap pictures
    private const MAX_SVG_KB = 5120;   // 5 MB, SVG drawings

    public function __invoke(Request $request): JsonResponse
    {
        $request->validate(['file' => 'required|file|max:' . self::MAX_KB]);

        $file = $request->file('file');

        if (strtolower($file->getClientOriginalExtension()) === 'svg') {
            return $this->storeSvg($request);
        }

        $request->validate([
            'file' => 'mimes:jpg,jpeg,png,gif,webp',
        ], [
            'file.mimes' => 'Pictures must be PNG, JPG, GIF, WebP or SVG files.',
        ]);

        // The bytes must really be one of those pictures — not just a file
        // whose name or reported type says so.
        $info = @getimagesize($file->getRealPath());
        $ext  = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;

        if ($ext === null) {
            return response()->json([
                'message' => 'This file is not a valid picture.',
                'errors'  => ['file' => ['This file is not a valid PNG, JPG, GIF or WebP picture.']],
            ], 422);
        }

        // Stored under the extension its content calls for.
        $path = $file->storeAs(self::IMAGE_DIR, Str::random(40) . '.' . $ext, 'public');

        return response()->json(['location' => Storage::url($path)]);
    }

    private function storeSvg(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'max:' . self::MAX_SVG_KB,
        ], [
            'file.max' => 'SVG files up to 5 MB can be uploaded.',
        ]);

        $clean = self::sanitizeSvg((string) file_get_contents($request->file('file')->getRealPath()));

        if ($clean === null) {
            return response()->json([
                'message' => 'This file is not a valid SVG drawing.',
                'errors'  => ['file' => ['This file is not a valid SVG drawing. Export it again as SVG, or save it as PNG.']],
            ], 422);
        }

        $path = self::IMAGE_DIR . '/' . Str::random(40) . '.svg';
        Storage::disk('public')->put($path, $clean);

        return response()->json(['location' => Storage::url($path)]);
    }

    /** The SVG with anything that is not drawing removed, or null if it is not an SVG. */
    public static function sanitizeSvg(string $svg): ?string
    {
        $sanitizer = new Sanitizer;
        $sanitizer->removeRemoteReferences(true);
        $sanitizer->removeXMLTag(true);
        $sanitizer->minify(true);

        $clean = $sanitizer->sanitize($svg);

        // The root element must be <svg>, and something must be left of it.
        if (! is_string($clean) || ! preg_match('#^\s*<svg\b#i', $clean)) {
            return null;
        }

        return $clean;
    }
}
