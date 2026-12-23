<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The New theme wizard is gone, and with it drafts: one that was left halfway is a theme like any other. The
        // column stays, so an older version still runs on this database.
        if (Schema::hasTable('simplify_themes') && Schema::hasColumn('simplify_themes', 'draft')) {
            DB::table('simplify_themes')->where('draft', true)->update(['draft' => false]);
        }
    }

    public function down(): void
    {
        // Uninstalling keeps the themes.
    }
};
