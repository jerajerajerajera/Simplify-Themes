<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A theme that ships with the add-on (its key, such as "belzebub58"): people use and copy it, not change it.
        if (Schema::hasTable('simplify_themes') && ! Schema::hasColumn('simplify_themes', 'builtin')) {
            Schema::table('simplify_themes', function (Blueprint $table) {
                $table->string('builtin', 20)->nullable();
            });
        }
        // The theme admins see: null follows the theme for everyone, 0 is Simplify's own look.
        if (Schema::hasTable('simplify_theme_settings') && ! Schema::hasColumn('simplify_theme_settings', 'admin_theme_id')) {
            Schema::table('simplify_theme_settings', function (Blueprint $table) {
                $table->unsignedBigInteger('admin_theme_id')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Uninstalling keeps the settings, like every theme.
    }
};
