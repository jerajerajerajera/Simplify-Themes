<?php

// Theme look check (release thread, one-off): run from the panel folder.
//   php themes.php make          adds an own theme "Mine" with many options set (as an admin would on rc.3)
//   php themes.php use <name>     makes <name> (none, slate, mine) the panel's default theme
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Simplify\Themes\Support\Presets;
use Simplify\Themes\Support\Store;

define('LARAVEL_START', microtime(true));
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$cmd = $argv[1] ?? '';
if ($cmd === 'make') {
    Store::addBuiltIn();
    $mine = array_replace(Presets::SIMPLIFY, [
        'light' => ['accent' => '#0f766e', 'bg' => '#eef6f5', 'surface' => '#ffffff', 'raised' => '#e2efed', 'ink' => '#10302c', 'muted' => '#4f6f6a', 'line' => '#cfe3df', 'ok' => '#15803d', 'warn' => '#a16207', 'danger' => '#be3348'],
        'dark' => ['accent' => '#2dd4bf', 'bg' => '#061a18', 'surface' => '#0c2724', 'raised' => '#143430', 'ink' => '#e2f4f1', 'muted' => '#8fb5af', 'line' => '#1e4540', 'ok' => '#86cf9d', 'warn' => '#f3be78', 'danger' => '#f3a6ae'],
        'gray' => '#64748b', 'bg' => 'gradient', 'bg_dark' => 'gradient', 'font' => 'outfit', 'head' => 'grotesk', 'radius' => 6,
        'density' => 'compact', 'shadow' => 'strong', 'lines' => 'strong', 'console' => 'follow', 'cards' => 'picture', 'glass' => 20,
        'card_offline' => 'dark', 'card_title' => 'left', 'btn_style' => 'outline', 'layout_columns' => '3', 'layout_card' => 'normal',
    ]);
    $id = Store::save(null, 'Mine', $mine);
    fprintf(STDERR, "themes: Mine is %d\n", $id);
    // Inter headings over another text font (TH-B39's migration) and own CSS on the classes theme-hooks.json promises.
    $css = array_replace(Presets::SIMPLIFY, ['light' => $mine['light'], 'dark' => $mine['dark'], 'gray' => '#64748b', 'font' => 'nunito', 'head' => 'inter',
        'css' => ".ps-btn.is-primary, .s-btn-primary { background: #b91c1c; color: #fff; }\n.ps-side-menu-link { font-style: italic; }\n.ps-card { border-width: 2px; border-color: #d97706; }\n.s-card { border: 2px solid #7c3aed; }\n.ps-server-info { box-shadow: 0 0 0 2px #2563eb; }\n.ps-admin-crumb { text-transform: uppercase; }\n:root { --ps-radius-card: 0px; }"]);
    fprintf(STDERR, "themes: Css is %d\n", Store::save(null, 'Css', $css));
    foreach (DB::table('simplify_themes')->get(['id', 'name', 'builtin']) as $row) {
        fprintf(STDERR, "themes: %d %s %s\n", $row->id, $row->name, $row->builtin ?? '');
    }
    exit(0);
}
if ($cmd === 'use') {
    $name = $argv[2] ?? 'none';
    $id = match ($name) {
        'none' => null,
        'slate' => (int) DB::table('simplify_themes')->where('builtin', 'belzebub58')->value('id'),
        'css' => (int) DB::table('simplify_themes')->where('name', 'Css')->value('id'),
        'mine' => (int) DB::table('simplify_themes')->where('name', 'Mine')->value('id'),
    };
    Store::saveSettings($id ?: null, false);
    DB::table('simplify_theme_users')->delete();
    fprintf(STDERR, "themes: default is %s (%s)\n", $name, var_export($id, true));
    exit(0);
}
fwrite(STDERR, "usage: php themes.php make | use <none|slate|mine>\n");
exit(1);
