<?php

// The update path: an older Simplify Themes with every setting filled in, then this version on top. Run from the panel
// folder; `fill` runs on the older version and writes what is stored, `check` runs after the update and compares.
// php …/tests/panel/upgrade.php fill state.json   (older version installed)
// php …/tests/panel/upgrade.php check state.json  (this version installed and migrated)
use App\Models\Role;
use App\Models\User;
use App\Services\Users\UserCreationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Simplify\Themes\Support\Files;
use Simplify\Themes\Support\Fonts;
use Simplify\Themes\Support\Store;

require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
[, $mode, $file] = $argv + [null, null, null];

const TABLES = ['simplify_themes', 'simplify_theme_settings', 'simplify_theme_users', 'simplify_theme_files'];
const NEW_COLUMNS = ['simplify_themes' => ['builtin', 'draft'], 'simplify_theme_settings' => ['admin_theme_id', 'heading_fonts_kept']];

function person(string $name): User
{
    return User::where('email', "$name@example.com")->first()
        ?? app(UserCreationService::class)->handle(['email' => "$name@example.com", 'username' => $name, 'password' => Str::random(32)]);
}

/** Every stored row, without the columns this version adds. @return array<string, list<array<string, mixed>>> */
function stored(): array
{
    $out = [];
    foreach (TABLES as $table) {
        $out[$table] = DB::table($table)->orderBy(Schema::hasColumn($table, 'id') ? 'id' : 'user_id')->get()
            ->map(fn ($row) => array_diff_key((array) $row, array_flip(NEW_COLUMNS[$table] ?? [])))->all();
    }

    return $out;
}

if ($mode === 'fill') {
    $admin = person('upgrade-admin');
    $admin->syncRoles(Role::getRootAdmin());
    $member = person('upgrade-member');
    Store::addReadyMade();
    $font = Files::storeFont(UploadedFile::fake()->createWithContent('harbour.woff2', (string) file_get_contents(__DIR__.'/../../resources/fonts/outfit.woff2')), 'Harbour Sans');
    $image = imagecreatetruecolor(320, 180);
    imagefill($image, 0, 0, imagecolorallocate($image, 20, 90, 120));
    ob_start();
    imagepng($image);
    $picture = Files::storeImage(UploadedFile::fake()->createWithContent('harbour.png', (string) ob_get_clean()));
    $own = Store::save(null, 'Harbour', ['font' => Fonts::uploadedKey($font), 'bg' => 'image', 'image' => $picture, 'radius' => 6] + Store::themes()[0]['data']);
    // Its headings were in the text's font: Inter for headings said nothing before TH-B39.
    Store::save(null, 'Quay', ['font' => 'outfit', 'head' => 'inter'] + Store::themes()[0]['data']);
    Store::saveSettings($own, true, true);
    Store::saveChoice((int) $member->id, (int) Store::themes()[1]['id']);
    Store::saveChoice((int) $admin->id, 0);
    File::put($file, json_encode(stored(), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    echo 'Filled: '.count(Store::themes())." themes, a default, Let people pick, Status page, two picks, a font and a picture\n";
    exit(0);
}

$before = json_decode((string) file_get_contents($file), true);
$failures = [];
$must = function (bool $ok, string $what) use (&$failures): void {
    echo ($ok ? 'PASS ' : 'FAIL ').$what."\n";
    $ok || $failures[] = $what;
};
$must(Schema::hasColumn('simplify_themes', 'builtin') && Schema::hasColumn('simplify_theme_settings', 'admin_theme_id'), 'the update adds builtin and admin_theme_id');
$must(Schema::hasColumn('simplify_themes', 'draft') && DB::table('simplify_themes')->where('draft', true)->doesntExist(), 'the update adds draft, and no old theme is a draft');
$fonts = fn (string $name) => array_intersect_key((array) json_decode((string) DB::table('simplify_themes')->where('name', $name)->value('data'), true), ['font' => 1, 'head' => 1]);
$must($fonts('Quay') == ['font' => 'outfit', 'head' => 'outfit'], 'a theme whose headings followed the text keeps that look (TH-B39)');
// Installing again leaves Inter for headings alone: from now on that is a choice.
$quay = DB::table('simplify_themes')->where('name', 'Quay');
$old = collect($before['simplify_themes'])->firstWhere('name', 'Quay')['data'];
$quay->update(['data' => $old]);
(require __DIR__.'/../../database/migrations/2026_12_24_000001_keep_heading_font_of_simplify_themes.php')->up();
$must($fonts('Quay')['head'] === 'inter', 'the update does that once only');
$must(json_decode(json_encode(stored()), true) == $before, 'every other theme, setting, pick and file is still there as it was');
$must(DB::table('simplify_themes')->whereNotNull('builtin')->doesntExist() && DB::table('simplify_theme_settings')->whereNotNull('admin_theme_id')->doesntExist(), 'old themes are not built in and admins follow everyone');
$settings = Store::settings();
$member = person('upgrade-member');
$must($settings['default'] !== null && $settings['admins'] === null && $settings['pick'] && $settings['status'], 'the default, Let people pick and Status page are kept');
$must(Store::activeId($member) === Store::choice((int) $member->id) && Store::activeId(person('upgrade-admin')) === 0, 'each person still sees their own pick');
$count = DB::table('simplify_themes')->count();
Store::addBuiltIn();
Store::addBuiltIn();
$must(DB::table('simplify_themes')->count() === $count + 1, 'Slate is added once, next to the old themes');
echo $failures === [] ? "All steps passed\n" : "Some steps failed\n";
exit($failures === [] ? 0 : 1);
