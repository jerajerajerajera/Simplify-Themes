<?php

// Loads Simplify Themes inside a real Pelican panel and goes through what it does.
// Run from the panel folder after `php artisan p:plugin:install simplify-themes`. The Livewire steps need the
// panel's development packages (PHPUnit), as in CI; on a production panel those steps fail on a missing PHPUnit.
// php plugins/simplify-themes/tests/panel/smoke.php
use App\Models\Role;
use App\Models\User;
use App\Services\Users\UserCreationService;
use Filament\Facades\Filament;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\Concerns\InteractsWithAuthentication;
use Illuminate\Foundation\Testing\Concerns\InteractsWithSession;
use Illuminate\Foundation\Testing\Concerns\MakesHttpRequests;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Simplify\Themes\Filament\Admin\Pages\Themes;
use Simplify\Themes\Filament\App\Pages\MyTheme;
use Simplify\Themes\Support\Files;
use Simplify\Themes\Support\Fonts;
use Simplify\Themes\Support\StatusPage;
use Simplify\Themes\Support\Store;
use Simplify\Themes\Support\Theme;
use Simplify\Themes\ThemesAddon;

define('LARAVEL_START', microtime(true));
require getcwd().'/vendor/autoload.php';

// Each step gets a fresh application, like a real request.
function boot(): Application
{
    $app = require getcwd().'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    // Laravel's console handler would print an uncaught error and still exit 0, which CI reads as a pass.
    set_exception_handler(function (Throwable $e): void {
        echo 'FAIL setup: '.get_class($e).': '.substr($e->getMessage(), 0, 400).' ('.basename($e->getFile()).':'.$e->getLine().")\n";
        exit(1);
    });
    Store::flush();

    return $app;
}

$failed = false;
function step(string $what, callable $run): void
{
    global $failed;
    try {
        $run(boot());
        echo "PASS $what\n";
    } catch (Throwable $e) {
        $failed = true;
        echo "FAIL $what: ".get_class($e).': '.substr($e->getMessage(), 0, 400).' ('.basename($e->getFile()).':'.$e->getLine().")\n";
    }
}
function visit(?User $user, string $url): TestResponse
{
    $client = new class(app())
    {
        use InteractsWithAuthentication, InteractsWithSession, MakesHttpRequests;

        public function __construct(public $app) {}
    };

    return $user ? $client->actingAs($user)->get($url) : $client->get($url);
}
function must(bool $ok, string $why): void
{
    if (! $ok) {
        throw new RuntimeException($why);
    }
}
function admin(): void
{
    Filament::setCurrentPanel(Filament::getPanel('admin'));
}

boot();
// Pelican has no root_admin column: root admin is a role.
// Made the way Pelican makes people, not with a factory: a real panel has no Faker.
function person(string $name): User
{
    return User::where('email', "$name@example.com")->first()
        ?? app(UserCreationService::class)->handle(['email' => "$name@example.com", 'username' => $name, 'password' => Str::random(32)]);
}
$admin = person('smoke-themes');
$admin->syncRoles(Role::getRootAdmin());
$member = person('smoke-themes-member');
$simplify = class_exists('Simplify\Core\SimplifyPlugin');

step('the Themes page renders for a root admin and adds the ready-made and built-in themes once', function () use ($admin, $simplify) {
    $url = Themes::getUrl(panel: 'admin');
    $response = visit($admin, $url);
    must($response->getStatusCode() === 200, 'HTTP '.$response->getStatusCode().' at '.$url);
    $html = $response->getContent();
    // P-7: with Simplify the page never scrolls as a whole; P-38: nothing saves by itself.
    must(str_contains($html, 's-fit') && str_contains($html, 'data-simplify-unsaved="data"'), 'the editor is not s-fit or has no unsaved guard');
    // TH-B4: the fonts and pictures are no argument of x-data, so an upload does not start the editor again.
    must((bool) preg_match('/x-data="simplifyThemes\((true|false)\)"/', $html), 'the editor\'s x-data holds more than the core flag');
    // Easy · Advanced · Developer: Easy's page and the theme's own CSS are in the editor; the switch comes with an open theme.
    must(substr_count($html, 'data-level="') === 0 && str_contains($html, 'class="st-easy"') && str_contains($html, 'st-made-show'), 'the editor has no Easy page or Developer CSS, or shows the level switch without an open theme');
    // Server cards › Card layout: every part of a card has its settings (with Simplify only).
    must(! $simplify || (str_contains($html, 'data-cl-start="neon"') && substr_count($html, 'data-cl-props=') === count(Theme::CARD_PARTS)), 'the card layout editor does not show every part');
    must(DB::table(Store::THEMES)->count() === 5, 'the ready-made and built-in themes were not added: '.DB::table(Store::THEMES)->count());
    visit($admin, $url);
    must(DB::table(Store::THEMES)->count() === 5, 'the themes were added twice');
    must(DB::table(Store::THEMES)->where('builtin', 'belzebub58')->value('name') === 'Slate', 'Slate (key belzebub58) is not built in under its ordinary name (TH-B25)');
    // The overview: a card per theme, Simplify's own look among them, no editor bar asking to make one the default.
    must(substr_count($html, 'data-theme-card=') === 6 && str_contains($html, 'data-theme-card="Simplify"') && ! str_contains($html, 'Not in use'), 'the overview does not show every theme as a card');
    // Nothing from another site: the fonts come from the panel itself.
    must(! str_contains($html, 'fonts.googleapis.com') && ! str_contains($html, 'fonts.bunny.net/css?family=Outfit'), 'the editor loads fonts from another site');
});

step('the Themes page is closed to other users', function () use ($member) {
    must(visit($member, Themes::getUrl(panel: 'admin'))->getStatusCode() !== 200, 'a member can open the Themes page');
    must(! Themes::canAccess(), 'canAccess() is true without a user');
});

step('a change saves only with Save, checked value by value', function () use ($admin) {
    admin();
    $id = collect(Store::themes())->firstWhere('builtin', null)['id'];
    $page = Livewire::actingAs($admin)->test(Themes::class)->call('edit', $id);
    must($page->get('editing') === true && $page->get('themeId') === $id, 'a card does not open its theme');
    $page->set('data.theme.light.accent', '#ff0000')->set('data.theme.dark.bg', 'red;}body{display:none')->set('data.theme.radius', 99)
        ->set('data.theme.radius_btn', 99)->set('data.theme.radius_card', 'x;}')->set('data.theme.btn_style', 'outline')->set('data.theme.btn_colour', 'red');
    Store::flush();
    must(Store::find($id)['data']['light']['accent'] !== '#ff0000', 'the change was stored before Save');
    $page->call('save')->assertHasNoErrors();
    Store::flush();
    $theme = Store::find($id)['data'];
    must($theme['light']['accent'] === '#ff0000', 'Save did not store the accent');
    must($theme['dark']['bg'] === '#101012' && $theme['radius'] === 22, 'an unchecked value was stored: '.json_encode([$theme['dark']['bg'], $theme['radius']]));
    // Corners per part and the button: kept inside their range, anything else links the part or follows the accent.
    must($theme['radius_btn'] === 23 && $theme['radius_card'] === null && $theme['btn_style'] === 'outline' && $theme['btn_colour'] === null, 'a part or button value was stored unchecked: '.json_encode([$theme['radius_btn'], $theme['radius_card'], $theme['btn_style'], $theme['btn_colour']]));
    $page->set('data.theme.radius_btn', null)->set('data.theme.btn_style', 'solid')->call('save')->assertHasNoErrors();
    $page->set('data.name', '')->call('save')->assertHasErrors(['data.name']);
});

step('saving a theme that is the same already makes no second one (TH-B30)', function () {
    $theme = collect(Store::themes())->firstWhere('builtin', null);
    $before = DB::table(Store::THEMES)->count();
    // MariaDB answers "0 rows" when nothing changes, as in the same second; on SQLite a trigger that skips the update
    // does the same.
    $sqlite = DB::getDriverName() === 'sqlite';
    Carbon::setTestNow(now());
    Store::save($theme['id'], $theme['name'], $theme['data']);
    $sqlite && DB::unprepared('CREATE TRIGGER smoke_same BEFORE UPDATE ON '.Store::THEMES.' BEGIN SELECT RAISE(IGNORE); END');
    try {
        $id = Store::save($theme['id'], $theme['name'], $theme['data']);
    } finally {
        $sqlite && DB::unprepared('DROP TRIGGER smoke_same');
        Carbon::setTestNow();
    }
    must($id === $theme['id'] && DB::table(Store::THEMES)->count() === $before, 'the theme was added a second time');
});
step('Easy › Pick a look changes the open theme only after Save; Developer reads the CSS the options make', function () use ($admin) {
    admin();
    $id = collect(Store::themes())->firstWhere('builtin', null)['id'];
    $before = Store::find($id);
    $slate = collect(Store::themes())->firstWhere('builtin', 'belzebub58');
    $page = Livewire::actingAs($admin)->test(Themes::class)->call('edit', $id);
    must(substr_count($page->html(), 'data-level="') === 3, 'an open theme has no switch with three levels');
    // Pelican forbids every frame; Simplify allows the panel's own, so the live example comes with Simplify.
    $simplify = class_exists('Simplify\Core\SimplifyPlugin');
    must(str_contains($page->html(), 'data-live-page="overview"') === $simplify && str_contains($page->html(), 'st-live-needs') === ! $simplify, 'Developer has no live example of the panel with Simplify, or shows one without it');
    // TH-B31: the server only answers with the look; the browser puts it in the theme, so "Changes made" sees it.
    must($page->instance()->look($slate['id'])['dark']['bg'] === $slate['data']['dark']['bg'] && $page->get('data.theme') === $before['data'], 'a look was not given, or the server changed the open theme itself');
    Store::flush();
    must(Store::find($id)['data'] === $before['data'], 'a look was stored before Save');
    $css = $page->instance()->optionCss(['css' => '.own{color:red}', 'text_scale' => 110] + $slate['data']);
    must(str_contains($css, '--ps-') && ! str_contains($css, '.own{') && ! str_contains($css, '<'), 'the CSS the options make is missing, or holds the theme\'s own CSS');
    $locked = Livewire::actingAs($admin)->test(Themes::class)->call('edit', $slate['id']);
    must($locked->instance()->look(0) === null, 'a built-in theme took another look');
});

step('switching themes with unsaved changes asks to save first', function () use ($admin) {
    admin();
    $before = collect(Store::themes())->firstWhere('builtin', null)['id'];
    $page = Livewire::actingAs($admin)->test(Themes::class)->call('edit', $before);
    $other = collect(Store::themes())->firstWhere('id', '!=', $before)['id'];
    $page->set('data.theme.light.accent', '#00ff00')->call('edit', $other);
    must($page->get('themeId') === $before && $page->get('data.theme.light.accent') === '#00ff00', 'the changes were dropped without asking');
    $page->call('back');
    must($page->get('editing') === true, 'All themes dropped the changes without asking');
    $count = DB::table(Store::THEMES)->count();
    $page->call('duplicate', $other);
    must(DB::table(Store::THEMES)->count() === $count, 'Duplicate ran over unsaved changes');
});

step('Use for waits for Save (TH-B26); own pick, then admins, then everyone', function () use ($admin, $member) {
    admin();
    $own = collect(Store::themes())->where('builtin', null)->pluck('id')->values();
    [$a, $b] = [$own[0], $own[1]];
    $page = Livewire::actingAs($admin)->test(Themes::class)->call('edit', $a);
    $before = Store::settings()['default'];
    $page->set('data.use.everyone', true);
    Store::flush();
    // Stable check 13-12: Use for › Everyone applied at once under "Only the preview changes until you save".
    must(Store::settings()['default'] === $before && $page->get('data.use.everyone') === true, 'Use for › Everyone was stored without Save');
    $page->call('save');
    Store::flush();
    must(Store::settings()['default'] === $a, 'Use for › Everyone and Save did not set the theme for everyone');
    $page->set('data.use.admins', true)->call('save');
    Store::flush();
    must(Store::settings()['admins'] === $a, 'Use for › Admins did not set the theme for admins');
    $page->set('data.use.admins', false)->call('save');
    Store::flush();
    must(Store::settings()['admins'] === null, 'Use for › Admins does not turn off');
    Store::saveAdmins($b);
    must(Store::activeId($admin) === $b && Store::activeId($member) === $a, 'admins and everyone do not see their own theme');
    $page->call('back')->call('edit', 0)->set('data.use.me', true)->call('save');
    Store::flush();
    must(Store::activeId($admin) === 0 && Store::active($admin) === null, 'the own pick does not come first');
    // The cards say who uses what; the theme this admin sees is outlined.
    $cards = collect($page->instance()->cards())->keyBy('id');
    must($cards[$a]['used'] === ['everyone'] && $cards[$b]['used'] === ['admins'] && $cards[0]['used'] === ['you'] && $cards[0]['mine'], 'the cards do not show who uses each theme: '.json_encode($cards->map(fn ($c) => $c['used'])));
    // A theme in use, or a built-in one, cannot be deleted.
    $page->call('back')->callAction('deleteTheme', arguments: ['id' => $b]);
    Store::flush();
    must(Store::find($b) !== null, 'a theme in use by admins was deleted');
    $belzebub = collect(Store::themes())->firstWhere('builtin', 'belzebub58');
    $page->callAction('deleteTheme', arguments: ['id' => $belzebub['id']]);
    Store::flush();
    must(Store::find($belzebub['id']) !== null, 'a built-in theme was deleted');
    // A built-in theme opens, is not changed by Save, and can be copied.
    $page->call('edit', $belzebub['id'])->set('data.theme.light.accent', '#00ff00')->call('save');
    Store::flush();
    must(Store::find($belzebub['id'])['data']['light']['accent'] !== '#00ff00', 'Save changed a built-in theme');
    $count = DB::table(Store::THEMES)->count();
    $page->call('back')->call('duplicate', $belzebub['id']);
    must(DB::table(Store::THEMES)->count() === $count + 1 && $page->instance()->editable(), 'a built-in theme could not be copied');
    $copy = $page->get('themeId');
    $page->call('back')->callAction('deleteTheme', arguments: ['id' => $copy]);
    Store::flush();
    must(Store::find($copy) === null, 'an unused theme could not be deleted');
    Store::saveChoice((int) $admin->id, null);
    Store::saveAdmins(null);
    Store::saveSettings(null, false);
});

step('a card selects; New theme makes a draft that the wizard or Skip wizard turns into a theme', function () use ($admin, $member) {
    admin();
    $count = DB::table(Store::THEMES)->count();
    $first = collect(Store::themes())->firstWhere('builtin', null);
    $page = Livewire::actingAs($admin)->test(Themes::class);
    must($page->get('editing') === false && $page->get('themeId') === Store::activeId($admin), 'the home screen does not start on the theme this admin sees');
    $page->call('select', $first['id']);
    must($page->get('editing') === false && $page->get('themeId') === $first['id'] && $page->get('data.name') === $first['name'], 'a click on a card does not select its theme');
    must(array_column($page->instance()->inUseNow(), 'who') === ['everyone', 'admins', 'you'], 'In use now does not list everyone, admins and you');
    $page->callAction('newTheme');
    Store::flush();
    $id = $page->get('themeId');
    must(DB::table(Store::THEMES)->count() === $count + 1 && $page->get('wizard') === true && $page->get('editing') === false && Store::find($id)['draft'] === true, 'New theme did not make a draft and open the wizard');
    // A draft is used by nobody: Save leaves Use for out, and a draft that is set anyway reaches no one.
    $page->set('data.use.everyone', true)->call('save')->call('edit', $id);
    Store::flush();
    must(Store::settings()['default'] !== $id, 'a draft could be used for everyone');
    Store::saveSettings($id, true);
    must(Store::activeId($member) === 0 && ! Store::usable($id), 'a draft reached people');
    Store::saveSettings(null, false);
    $belzebub = collect(Store::themes())->firstWhere('builtin', 'belzebub58');
    $page->call('wizardFrom', $belzebub['id']);
    Store::flush();
    must(Store::find($id)['data']['cards'] === 'picture' && Store::find($id)['draft'] && $page->get('from') === $belzebub['id'] && $page->get('data.theme.cards') === 'picture', 'the draft did not take the template');
    // Leaving the wizard keeps the draft on the home screen; Open (Continue) picks it up again.
    $page->call('back');
    must($page->get('wizard') === false && collect($page->instance()->cards())->firstWhere('id', $id)['draft'] === true, 'leaving the wizard lost the draft');
    $page->call('duplicate', $id);
    must(DB::table(Store::THEMES)->count() === $count + 1, 'a draft could be duplicated');
    $page->call('edit', $id);
    must($page->get('wizard') === true && $page->get('editing') === false, 'Continue does not open the wizard again');
    $page->call('finishWizard', ' ', '#ff0000', '#ff8080', 'inter', 6)->assertHasErrors(['data.name']);
    must(Store::find($id)['draft'] === true, 'a wizard without a name made the theme');
    $page->call('finishWizard', 'Wizard made', 'red;}body{display:none', '#FF8080', 'no-such-font', 99)->assertHasNoErrors();
    Store::flush();
    $theme = Store::find($id);
    must($theme['name'] === 'Wizard made' && ! $theme['draft'] && $page->get('editing') === true && $page->get('wizard') === false, 'finishing the wizard did not make the theme and open it');
    must($theme['data']['light']['accent'] === $belzebub['data']['light']['accent'] && $theme['data']['dark']['accent'] === '#ff8080' && $theme['data']['font'] === $belzebub['data']['font'] && $theme['data']['radius'] === 22,
        'the wizard stored an unchecked value: '.json_encode([$theme['data']['light']['accent'], $theme['data']['dark']['accent'], $theme['data']['font'], $theme['data']['radius']]));
    // Skip wizard: the draft is a theme as it is.
    $page->call('back')->callAction('newTheme');
    $skipped = $page->get('themeId');
    $page->call('skipWizard');
    Store::flush();
    must($skipped !== $id && ! Store::find($skipped)['draft'] && $page->get('editing') === true && $page->get('themeId') === $skipped, 'Skip wizard did not make the theme and open it');
    // A draft can be thrown away.
    $page->call('back')->callAction('newTheme');
    $gone = $page->get('themeId');
    $page->call('back')->callAction('deleteTheme', arguments: ['id' => $gone]);
    Store::flush();
    must(Store::find($gone) === null && $page->get('editing') === false, 'a draft could not be deleted');
    Store::delete($id);
    Store::delete($skipped);
    must(DB::table(Store::THEMES)->count() === $count, 'the wizard left themes behind');
});

step('the default theme is on every page, login included; Simplify\'s look adds nothing', function () use ($admin) {
    admin();
    Store::saveSettings(null, false);
    must(! str_contains(visit(null, '/login')->getContent(), 'id="simplify-themes"'), "Simplify's own look adds a style block");
    $page = Livewire::actingAs($admin)->test(Themes::class)->call('edit', collect(Store::themes())->firstWhere('builtin', null)['id']);
    $page->set('data.use.everyone', true)->call('save');
    // TH-B34: this admin sees another look now, so the page comes back fresh, with the theme still open.
    $page->assertRedirect(Themes::getUrl(panel: 'admin'));
    Store::flush();
    must(Store::settings()['default'] === $page->get('themeId'), 'Make default did not set the default');
    // Livewire::actingAs signed the admin in: a guest sees the login page, a signed-in admin is sent on from it.
    app('auth')->forgetGuards();
    $response = visit(null, '/login');
    $login = $response->getContent();
    must(str_contains($login, '<style id="simplify-themes">') && str_contains($login, '--ps-surface:'), 'the login page has no theme (HTTP '.$response->getStatusCode().')');
    $app = visit($admin, Filament::getPanel('app')->getUrl());
    if ($app->isRedirect()) {
        $app = visit($admin, (string) $app->headers->get('Location'));
    }
    must(str_contains($app->getContent(), '<style id="simplify-themes">'), 'the app panel has no theme');
});

step('a font is recognised by its bytes and served with its own type', function () {
    $bytes = file_get_contents(__DIR__.'/../../resources/fonts/outfit.woff2');
    $id = Files::storeFont(UploadedFile::fake()->createWithContent('harbour.woff2', $bytes), 'Harbour Sans');
    must((Files::all('font')[0]['name'] ?? null) === 'Harbour Sans', 'the font was not stored');
    $file = collect(Files::all('font'))->firstWhere('id', $id)['file'];
    $response = visit(null, '/simplify-themes/file/'.$file);
    must($response->getStatusCode() === 200 && $response->headers->get('Content-Type') === 'font/woff2' && $response->headers->get('X-Content-Type-Options') === 'nosniff', 'the font is not served right: '.$response->getStatusCode().' '.$response->headers->get('Content-Type'));
    foreach (['evil.ttf' => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'.str_repeat(' ', 64), 'cut.woff2' => substr($bytes, 0, 2000)] as $name => $content) {
        try {
            Files::storeFont(UploadedFile::fake()->createWithContent($name, $content), 'Evil');
            must(false, "$name was accepted");
        } catch (RuntimeException $e) {
            must($e->getMessage() === 'font_not_valid', "$name: ".$e->getMessage());
        }
    }
    must(count(Files::all('font')) === 1, 'a refused font left a row');
    must(visit(null, '/simplify-themes/file/../../.env')->getStatusCode() === 404 && visit(null, '/simplify-themes/font/LICENSES.txt')->getStatusCode() === 404, 'a path outside the stored files is served');
    must(visit(null, '/simplify-themes/font/outfit.woff2')->headers->get('Content-Type') === 'font/woff2', 'a bundled font is not served');
});

step('a picture is drawn again as WebP; anything else is refused', function () {
    $image = imagecreatetruecolor(3000, 1500);
    imagefill($image, 0, 0, imagecolorallocate($image, 20, 90, 120));
    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();
    // A PNG with something hidden after its end: drawing it again drops it.
    $id = Files::storeImage(UploadedFile::fake()->createWithContent('harbour.png', $png.'<?php echo 1; ?>'));
    $row = collect(Files::all('image'))->firstWhere('id', $id);
    must(str_ends_with($row['file'], '.webp'), 'the picture is not stored as WebP');
    $stored = Storage::disk('local')->get(Files::DIRECTORY.'/'.$row['file']);
    $size = getimagesizefromstring($stored);
    must($size[0] === 2560 && $size[1] === 1280 && ! str_contains($stored, '<?php'), 'the picture was not resized or still holds the hidden text');
    must(visit(null, '/simplify-themes/file/'.$row['file'])->headers->get('Content-Type') === 'image/webp', 'the picture is not served as WebP');
    try {
        Files::storeImage(UploadedFile::fake()->createWithContent('x.png', '<svg onload="alert(1)"/>'));
        must(false, 'an SVG named .png was accepted');
    } catch (RuntimeException $e) {
        must($e->getMessage() === 'image_not_valid', $e->getMessage());
    }
});

step('a file a theme uses cannot be removed; an unused one can', function () {
    $font = Files::all('font')[0];
    $theme = Store::themes()[0];
    Store::save($theme['id'], $theme['name'], ['font' => Fonts::uploadedKey($font['id'])] + $theme['data']);
    must(! Files::remove($font['id']), 'a font in use was removed');
    Store::save($theme['id'], $theme['name'], ['font' => 'inter'] + $theme['data']);
    must(Files::remove($font['id']) && Files::all('font') === [], 'an unused font was not removed');
});

step('export and import give the same theme back', function () use ($admin) {
    admin();
    $page = Livewire::actingAs($admin)->test(Themes::class);
    $theme = Store::themes()[0]['data'];
    $json = json_encode(['simplify-theme' => 1, 'name' => 'Imported', 'theme' => $theme]);
    $count = DB::table(Store::THEMES)->count();
    $page->callAction('import', data: ['file' => UploadedFile::fake()->createWithContent('theme.json', $json)]);
    Store::flush();
    $imported = collect(Store::themes())->firstWhere('name', 'Imported');
    must(DB::table(Store::THEMES)->count() === $count + 1 && $imported !== null, 'the import did not add a theme');
    $expect = $theme;
    $expect['image'] = $expect['image_dark'] = null;
    foreach (['bg', 'bg_dark'] as $key) {
        if ($expect[$key] === 'image') {
            $expect[$key] = 'plain';
        }
    }
    must($imported['data'] == $expect, 'the imported theme differs');
    // TH-B21: a file from another panel names that panel's uploads by number. None of them comes along, so the theme
    // here never points at whatever upload has the same number on this panel.
    $own = Files::all('image')[0]['id'] ?? null;
    must($own !== null, 'this panel has no uploaded picture to mix up with');
    $json = json_encode(['simplify-theme' => 1, 'name' => 'From elsewhere', 'theme' => [
        'bg' => 'image', 'image' => $own, 'bg_dark' => 'image', 'image_dark' => $own, 'cards' => 'picture', 'card_offline' => 'picture', 'card_offline_image' => $own,
    ] + $theme]);
    Livewire::actingAs($admin)->test(Themes::class)->callAction('import', data: ['file' => UploadedFile::fake()->createWithContent('elsewhere.json', $json)]);
    Store::flush();
    $elsewhere = collect(Store::themes())->firstWhere('name', 'From elsewhere')['data'] ?? [];
    $kept = array_filter(array_intersect_key($elsewhere, array_flip(Theme::UPLOADS)), fn ($id) => $id !== null);
    must($elsewhere !== [] && $kept === [], 'the imported theme points at this panel\'s own uploads: '.json_encode($kept));
    must($elsewhere['bg'] === 'plain' && $elsewhere['bg_dark'] === 'plain' && $elsewhere['card_offline'] === 'grey', 'the imported theme still asks for pictures it does not have: '.json_encode([$elsewhere['bg'], $elsewhere['bg_dark'], $elsewhere['card_offline']]));
});

step('people can pick a theme only while the admin lets them', function () use ($member) {
    Store::saveSettings(Store::settings()['default'], false);
    must(visit($member, MyTheme::getUrl(panel: 'app'))->getStatusCode() !== 200, 'My theme opens while people may not pick');
    Store::saveSettings(Store::settings()['default'], true);
    $mine = visit($member, MyTheme::getUrl(panel: 'app'));
    must($mine->getStatusCode() === 200, 'My theme does not open while people may pick');
    // TH-B5: "Panel default" shows the default theme's own colours, not the same swatch as Simplify.
    $default = Store::find(Store::settings()['default']);
    preg_match('/<label class="st-mine-row">\s*<input[^>]*value="default".*?<\/label>/s', $mine->getContent(), $row);
    must($default === null || str_contains($row[0] ?? '', $default['data']['light']['accent']), 'Panel default does not show the default theme\'s colours');
    Filament::setCurrentPanel(Filament::getPanel('app'));
    $pick = collect(Store::themes())->firstWhere('id', '!=', Store::settings()['default']);
    Livewire::actingAs($member)->test(MyTheme::class)->set('choice', (string) $pick['id'])->call('save');
    Store::flush();
    must(Store::active($member)['id'] === $pick['id'], 'the pick did not stick');
    Livewire::actingAs($member)->test(MyTheme::class)->set('choice', 'simplify')->call('save');
    must(Store::active($member) === null, "Simplify's look was not picked");
    Livewire::actingAs($member)->test(MyTheme::class)->set('choice', '999999')->call('save');
    Store::flush();
    must(Store::choice($member->id) === null, 'an unknown theme was stored as a pick');
    Store::saveSettings(Store::settings()['default'], false);
    must((Store::active($member)['id'] ?? null) === Store::settings()['default'], 'a pick still counts after the admin closed picking');
});

step('the add-on is tagged and offers My theme while people may pick', function () use ($member) {
    if (! class_exists('Simplify\Core\Addons\Addon')) {
        require __DIR__.'/stubs/Addon.php';
    }
    $tagged = array_map(fn ($a) => $a::class, iterator_to_array(app()->tagged('simplify.addons')));
    must(in_array(ThemesAddon::class, $tagged, true), 'the add-on is not tagged');
    $addon = app(ThemesAddon::class);
    auth()->setUser($member);
    must($addon->accountPages($member) === [], 'My theme is offered while people may not pick');
    Store::saveSettings(Store::settings()['default'], true);
    must(count($addon->accountPages($member)) === 1, 'My theme is not offered while people may pick');
    Store::saveSettings(Store::settings()['default'], false);
    // The overview's starting layout comes from the theme a person sees; Simplify's own look sets none.
    $before = Store::settings()['default'];
    Store::saveSettings(null, false);
    must($addon->overviewDefaults($member) === [], 'Simplify\'s own look sets an overview layout');
    Store::saveSettings((int) DB::table(Store::THEMES)->where('builtin', 'belzebub58')->value('id'), false);
    must($addon->overviewDefaults($member) === ['fullWidth' => true, 'columns' => '4', 'cardWidth' => 'wide', 'showGame' => false], 'Slate does not start the overview full width with 4 wide columns and without the game badge');
    // The colour of Simplify's emails ("Default theme" under Settings › Emails): the main button of the theme for everyone.
    must(strtolower(Theme::button(Store::active(null)['data'], 'light')) === $addon->mailAccent(), 'the emails do not get the main button colour of the theme for everyone');
    Store::saveSettings(null, false);
    must($addon->mailAccent() === null, 'Simplify\'s own look gives the emails a colour');
    Store::saveSettings($before, false);
});

step('the status page wears the default theme only while Status page is on', function () use ($admin) {
    $before = Store::settings()['default'];
    $default = $before ?? (int) DB::table(Store::THEMES)->value('id');
    Store::saveSettings($default, false);
    must(StatusPage::head() === '', 'the status page is themed while the switch is off');
    Store::saveSettings($default, false, true);
    $head = StatusPage::head();
    must(str_contains($head, '--simplify-embed-bg:') && str_contains($head, '@media (prefers-color-scheme:dark)'), 'the status page does not get the default theme');
    must(method_exists(ThemesAddon::class, 'statusPageHead') && app(ThemesAddon::class)->statusPageHead() === $head, 'the add-on does not hand the theme to the status page');
    $html = visit($admin, Themes::getUrl(panel: 'admin'))->getContent();
    must(str_contains($html, 'data.status') === StatusPage::supported(), 'the Status page switch shows on a core without the status page hook, or is missing with it');
    Store::saveSettings($before, false, false);
});

step('simplify-themes:reset brings back Simplify\'s look for everyone', function () {
    Artisan::call('simplify-themes:reset');
    Store::flush();
    must(Store::settings() === ['default' => null, 'admins' => null, 'pick' => false, 'status' => false] && DB::table(Store::THEMES)->count() > 0, 'reset did not work or lost themes');
});

if ($simplify) {
    step('with Simplify the page opens inside Simplify', function () use ($admin) {
        $html = visit($admin, Themes::getUrl(panel: 'admin'))->getContent();
        must(str_contains($html, 'st-core') && str_contains($html, 'ps-admin'), 'the page is not drawn in Simplify');
    });
}

echo $failed ? "Some steps failed\n" : "All steps passed\n";
exit($failed ? 1 : 0);
