<?php

use App\Support\AgileHardwareDefaultContent;
use Illuminate\Database\Migrations\Migration;

/**
 * Fills the Agile Hardware Development page with Kevin's approved text when
 * the page is still empty (production on first deploy). Never overwrites
 * saved text, and does not publish the page.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Tests start from an empty page and call AgileHardwareDefaultContent::install() themselves.
        if (app()->runningUnitTests()) {
            return;
        }

        AgileHardwareDefaultContent::install();
    }

    public function down(): void
    {
        // Content is left in place: removing it could delete text edited since.
    }
};
