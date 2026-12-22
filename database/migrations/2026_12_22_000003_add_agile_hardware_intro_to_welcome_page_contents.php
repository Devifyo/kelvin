<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Home page section "Agile Hardware Development: An Adapted Approach", shown
 * just before the client logos (Admin → Welcome Page → Agile Hardware).
 *
 * The text columns stay NULL until Kevin edits them: an empty field falls
 * back to his approved wording in WelcomePageContent, the same way the other
 * home sections fall back to their defaults.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('welcome_page_contents', function (Blueprint $table) {
            $table->boolean('ahd_enabled')->default(true);
            $table->string('ahd_kicker')->nullable();
            $table->string('ahd_title')->nullable();
            $table->string('ahd_title_em')->nullable();
            $table->text('ahd_body')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('welcome_page_contents', function (Blueprint $table) {
            $table->dropColumn(['ahd_enabled', 'ahd_kicker', 'ahd_title', 'ahd_title_em', 'ahd_body']);
        });
    }
};
