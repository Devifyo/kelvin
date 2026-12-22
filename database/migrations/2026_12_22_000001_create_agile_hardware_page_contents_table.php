<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Agile Hardware Development page (/agile-hardware-development).
 *
 * A single-row table, like about/privacy/terms_page_contents. The hero
 * (kicker, H1, subtitle) is NOT stored here — it lives in page_headers under
 * the key 'agile-hardware', the same way the Contact page's hero does, so it
 * renders through <x-page-header> like every other main page.
 *
 * The page starts unpublished: the public URL 404s and the menu link stays
 * hidden until Kevin switches it on in Admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agile_hardware_page_contents', function (Blueprint $table) {
            $table->id();
            $table->longText('body')->nullable();           // full page text (HTML)
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keywords')->nullable();
            $table->string('og_image')->nullable();          // storage path of the share image
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        DB::table('agile_hardware_page_contents')->insert([
            'is_published' => false,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('agile_hardware_page_contents');
    }
};
