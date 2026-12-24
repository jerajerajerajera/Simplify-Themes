<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Until now headings set to Inter took the font of the text (TH-B39). A theme saved like that keeps its look: its
        // headings get the text's font by name. Only once, also when the add-on is installed again: from here on Inter
        // for headings is a real choice. The column says that it is done.
        if (! Schema::hasTable('simplify_themes') || ! Schema::hasTable('simplify_theme_settings') || Schema::hasColumn('simplify_theme_settings', 'heading_fonts_kept')) {
            return;
        }
        foreach (DB::table('simplify_themes')->get(['id', 'data']) as $theme) {
            $data = json_decode((string) $theme->data, true);
            $font = is_array($data) ? ($data['font'] ?? 'inter') : 'inter';
            if ($font !== 'inter' && ($data['head'] ?? 'inter') === 'inter') {
                DB::table('simplify_themes')->where('id', $theme->id)->update(['data' => json_encode(['head' => $font] + $data, JSON_THROW_ON_ERROR)]);
            }
        }
        Schema::table('simplify_theme_settings', fn (Blueprint $table) => $table->boolean('heading_fonts_kept')->default(true));
    }

    public function down(): void
    {
        // Uninstalling keeps the themes.
    }
};
