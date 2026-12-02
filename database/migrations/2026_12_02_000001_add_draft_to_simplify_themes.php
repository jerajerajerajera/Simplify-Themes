<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A theme the New theme wizard has not finished yet: listed as a draft, used by nobody.
        if (Schema::hasTable('simplify_themes') && ! Schema::hasColumn('simplify_themes', 'draft')) {
            Schema::table('simplify_themes', function (Blueprint $table) {
                $table->boolean('draft')->default(false);
            });
        }
    }

    public function down(): void
    {
        // Uninstalling keeps the themes.
    }
};
