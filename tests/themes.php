<?php

// The checks of a theme that need no panel: every value that reaches a style is checked, the style block only sets
// tokens, and a font upload is recognised by its bytes. Run: php tests/themes.php
declare(strict_types=1);

foreach (['Colour', 'Fonts', 'Presets', 'Theme', 'Gradient', 'Css', 'Effects', 'Files', 'Head'] as $class) {
    require __DIR__."/../src/Support/$class.php";
}

use Simplify\Themes\Support\Colour;
use Simplify\Themes\Support\Css;
use Simplify\Themes\Support\Effects;
use Simplify\Themes\Support\Files;
use Simplify\Themes\Support\Fonts;
use Simplify\Themes\Support\Gradient;
use Simplify\Themes\Support\Head;
use Simplify\Themes\Support\Presets;
use Simplify\Themes\Support\Theme;

$failures = [];
function check(bool $ok, string $what): void
{
    global $failures;
    echo ($ok ? 'PASS ' : 'FAIL ').$what."\n";
    if (! $ok) {
        $failures[] = $what;
    }
}

$fonts = Theme::fontKeys([7 => 'Harbour Sans']);
$clean = fn (array $in) => Theme::clean($in, $fonts, [3]);

// Colours
check(abs(Colour::contrast('#000000', '#ffffff') - 21) < .01, 'black on white is 21:1');
check(Colour::mix('#000000', '#ffffff', .5) === '#808080', 'mixing black and white gives grey');
check(Colour::on('#2563eb') === '#ffffff' && Colour::on('#fde047') === '#111118', 'button text picks the readable colour');
// TH-B11: the panel's grey scale keeps the picked grey's hue but stays a grey, not an accent.
$greys = Colour::greys('#64748b');
check(count($greys) === 11 && preg_match('/^oklch\(0\.705 0\.0[0-4]\d 25\d\./', $greys[400]) === 1, 'a slate grey gives a slate grey scale');
check((float) explode(' ', Colour::greys('#2563eb')[400])[1] <= Colour::GREY_CHROMA, 'a bright colour as grey still gives a grey scale');

// Clean: nothing but checked values survives
$evil = Presets::SIMPLIFY;
$evil['light']['accent'] = 'red;}body{display:none';
$evil['dark']['bg'] = '#ZZZZZZ';
$evil['radius'] = 999;
$evil['dim'] = -5;
$evil['bg'] = 'url(javascript:x)';
$evil['font'] = '"><script>';
$evil['head'] = 'u7';
$evil['mono'] = 'u8';
$evil['image'] = 9;
$c = $clean($evil);
check($c['light']['accent'] === Presets::SIMPLIFY['light']['accent'], 'a colour that is not #rrggbb falls back');
check($c['dark']['bg'] === Presets::SIMPLIFY['dark']['bg'], 'a broken hex falls back');
check($c['radius'] === 22 && $c['dim'] === 0, 'numbers are kept inside their range');
check($c['bg'] === 'plain', 'a background that is not a known choice falls back');
check($c['font'] === 'inter' && $c['head'] === 'u7' && $c['mono'] === 'inter', 'only known fonts, uploaded ones by id');
check($c['image'] === null, 'a picture that does not exist is dropped');
check($clean(['bg' => 'image', 'image' => 3])['bg'] === 'image' && $clean(['bg' => 'image'])['bg'] === 'plain', 'a picture background needs a picture');
check($clean([]) === $clean(Presets::SIMPLIFY), "an empty theme is Simplify's own look");
check(array_keys($clean([])) === array_keys($clean($c)), 'a clean theme always has the same keys');
foreach (Presets::ready() as $name => $theme) {
    check($clean($theme) == $theme, "ready-made theme $name is clean as it is");
}
foreach (Presets::builtIn() as $key => [$name, $theme]) {
    check($clean($theme) == $theme && Theme::name($name) === $name, "built-in theme $name is clean as it is");
}
// Slate (key belzebub58) follows the beta tester's overview: dark slate, pictures filling the server cards, a red accent.
// TH-B25: it was called Belzebub58, a person's name; a built-in theme has an ordinary name, the key stays.
check(Presets::builtIn()['belzebub58'][0] === 'Slate', 'the built-in theme of key belzebub58 is called Slate (TH-B25)');
$belzebub = Presets::builtIn()['belzebub58'][1];
check($belzebub['cards'] === 'picture' && $belzebub['dark']['bg'] === '#21252b' && Colour::contrast($belzebub['dark']['ink'], $belzebub['dark']['surface']) >= 7, 'Slate is dark slate with picture cards and readable text');
check(Theme::name('  Ocean   night ') === 'Ocean night' && Theme::name('') === null && Theme::name(str_repeat('a', 41)) === null, 'names are trimmed and limited');

// Css
$url = fn (string $file) => '/simplify-themes/font/'.$file;
$css = Css::build($clean(Presets::ready()['Ocean night']), $url, [], []);
check(! str_contains($css, '<') && ! str_contains($css, 'javascript'), 'the style block holds no markup');
check(str_contains($css, '--ps-surface:#ffffff') && str_contains($css, '--ps-bg:#071820'), 'the style block sets the core tokens for light and dark');
check(str_contains($css, '/simplify-themes/font/outfit.woff2') && str_contains($css, 'space-grotesk.woff2'), 'only the fonts in use are loaded, from the panel itself');
check(! str_contains($css, 'fonts.googleapis') && ! preg_match('#url\("https?://#', $css), 'no font or picture comes from another site');
check(substr_count($css, '{') === substr_count($css, '}'), 'braces are balanced');
$plain = Css::build($clean([]), $url, [], []);
check(! str_contains($plain, '@font-face') && ! str_contains($plain, 'background:'), "Simplify's own look adds no fonts and no background");
$pic = Css::build($clean(['bg' => 'image', 'image' => 3, 'blur' => 8, 'dim' => 30]), $url, [], [3 => '/simplify-themes/file/'.str_repeat('a', 32).'.webp']);
// TH-B16: text straight on a loud gradient or a picture gets a soft edge in the background's colour; on a calm one nothing.
$loud = Presets::ready()['Ocean night'];
$loud['bg_dark'] = 'gradient';
$loud['grad']['dark']['stops'] = [['c' => '#0b1020', 'p' => 0], ['c' => '#fde047', 'p' => 50], ['c' => '#f97316', 'p' => 100]];
$loud['grad']['dark']['mids'] = [50, 50, 50];
$loudCss = Css::build($clean($loud), $url, [], []);
check(str_contains($loudCss, 'html.dark :is(.ps-admin-side') && str_contains($loudCss, 'text-shadow:0 0 2px '.$loud['dark']['bg']), 'text on a loud dark gradient gets an edge in the dark background colour');
check(! str_contains($loudCss, 'html:not(.dark) :is(.ps-admin-side'), 'a calm light gradient gets no edge');
// The menu card's own "text-shadow:none" (TH-B29) is no edge; an edge is a shadow in the background's colour.
check(! str_contains($css, 'text-shadow:0 0') && ! str_contains($plain, 'text-shadow'), 'Ocean night and a plain background get no edge');
check(str_contains($pic, 'html:not(.dark) :is(.ps-admin-side'), 'text over a picture with little fade gets an edge');
check(str_contains($pic, 'html:root:not(.dark)::before') && str_contains($pic, 'html:root.dark::before') && str_contains($pic, 'blur(8px)'), 'a picture background is drawn behind everything, blurred');
// TH-B6/B7: over a gradient or a picture the Admin page's box is a card, title band included; a plain one stays as the core draws it.
check(str_contains($css, '.fi-main-ctn{background:var(--ps-surface) !important') && str_contains($pic, '.fi-main .fi-header{background:var(--ps-surface) !important'), 'over a gradient or picture the admin page is one card with its title band');
check(! str_contains($plain, '--ps-console-card') && str_contains(Css::build($clean(['console' => 'follow']), $url, [], []), '--ps-console-card:#ffffff'), 'the console card and its command line get one colour');
check(! str_contains($plain, 'fi-main-ctn'), 'over a plain background the admin page stays as Simplify draws it');
// TH-B41: on a phone the page style leaves the sides of a page bare; over a gradient or picture it is a card with room, a server's page too.
foreach (['gradient' => $css, 'picture' => $pic] as $over => $sheet) {
    check(preg_match('/@media \(max-width:600px\)\{html\.ps-page[^{]*\.fi-main-ctn>\.fi-main\{padding-inline:12px !important\}/', $sheet) === 1, 'over a '.$over.' a page keeps room inside its card on a phone');
    check(preg_match('/\.ps-server-top:not\(\.is-console\)\) \.fi-main \.fi-page\{[^}]*padding:4px 12px 12px;background:var\(--ps-surface\)/', $sheet) === 1, 'over a '.$over.' a server\'s page is a card on a phone');
}
// TH-B29: beside that card the Admin menu is a card of the same kind on a computer, glass included; never over a plain background.
$menuCard = 'html.ps-shell-menu.dark:not(.ps-frame) .ps-admin-side>.ps-host-side{background:var(--ps-surface);border:1px solid var(--ps-line);border-radius:var(--ps-radius-card,var(--ps-radius-lg))';
$glassy = Css::build($clean(['bg' => 'gradient', 'bg_dark' => 'gradient', 'glass' => 30]), $url, [], []);
check(str_contains($css, '@media (min-width:761px){'.$menuCard.'}') && str_contains($glassy, $menuCard.';backdrop-filter:blur(14px)}'), 'over a gradient or picture the admin menu is a card like the page, with the glass blur');
check(str_contains($css, '.ps-admin-crumb.ps-admin-crumb{margin-inline-start:10px}') && str_contains($css, ':not(.ps-frame) .ps-admin-side .ps-host-side{text-shadow:none}'), 'the breadcrumb sits inside the card and the menu text needs no edge');
check(! str_contains($plain, 'ps-host-side') && ! str_contains($plain, 'ps-admin-crumb'), 'over a plain background the admin menu and breadcrumb stay as Simplify draws them');
// TH-B27: the light palette never reaches a piece inside a dark page (the console's title row has no dark class of its own).
$forest = Css::build($clean(['console' => 'follow']), $url, [], []);
check(preg_match('/(^|[},])\s*:root:root :is\(\.ps, \.ps-ui\):not\(\.dark\)/', $forest) !== 1 && str_contains($forest, ':root:root:not(.dark) :is(.ps, .ps-ui):not(.dark)') && str_contains($forest, ':root:root.dark :is(.ps, .ps-ui),'), 'a piece without its own dark class gets the page\'s palette, light or dark');
// TH-B28: a page without the dashboard (the Create server popup) gets the theme's accent and text that reads on it.
$popup = Css::build($clean(['light' => ['accent' => '#3f7d3a'], 'dark' => ['accent' => '#8fcf7a']]), $url, [], []);
check(str_contains($popup, ':root:root:root:root.dark:not(:has(.ps)){--ps-accent:#8fcf7a;--ps-on-accent:#111118;}') && str_contains($popup, ':root:root:root:root:not(.dark):not(:has(.ps)){--ps-accent:#3f7d3a;--ps-on-accent:#ffffff;}'), 'a page without the dashboard gets the accent and readable text on it');
check(Colour::contrast('#111118', '#8fcf7a') >= 4.5 && Colour::contrast('#ffffff', '#8fcf7a') < 3, 'on Forest\'s light green accent dark text reads, white does not');
// Light and dark each have their own background; a theme from before keeps one for both.
$img = '/simplify-themes/file/'.str_repeat('b', 32).'.webp';
$split = Css::build($clean(['bg' => 'gradient', 'bg_dark' => 'image', 'image' => 3]), $url, [], [3 => $img]);
check(str_contains($split, ':root:root:root:not(.dark){background:linear-gradient(') && ! str_contains($split, ':root:root:root.dark{background:')
    && str_contains($split, 'html:root.dark::before') && ! str_contains($split, 'html:root:not(.dark)::before'), 'light and dark each wear their own background');
check($clean(['bg' => 'gradient'])['bg_dark'] === 'gradient' && $clean(['bg' => 'gradient', 'bg_dark' => 'plain'])['bg_dark'] === 'plain', 'a theme without a dark background keeps its one background for both');
check($clean(['bg' => 'plain', 'bg_dark' => 'image'])['bg_dark'] === 'plain', 'a dark picture background without a picture falls back to plain');
$half = Css::build($clean(['bg' => 'plain', 'bg_dark' => 'gradient']), $url, [], []);
check(str_contains($half, 'html.ps-shell.dark:not(.ps-frame) .fi-layout>.fi-main-ctn{') && ! str_contains($half, 'html.ps-shell:not(.dark)'), 'the admin card follows each mode\'s own background');
check(str_contains($pic, 'rgb(244 244 245 / 0.30)') && str_contains($pic, 'pointer-events:none;background:linear-gradient(rgb(0 0 0 / 0.30)'), 'Fade is a light veil in light mode and a dark one in dark mode');
$up = Css::build($clean(['font' => 'u7']), $url, [7 => ['name' => 'Harbour Sans', 'url' => '/simplify-themes/file/x.woff2', 'format' => 'woff2']], []);
check(str_contains($up, 'font-family:"Themes Harbour Sans"') && str_contains($up, '"Themes Harbour Sans", ui-sans-serif'), 'an uploaded font gets its own family name');

// Fonts by their bytes
$woff2 = file_get_contents(__DIR__.'/../resources/fonts/outfit.woff2');
check(Files::fontType($woff2) === 'woff2', 'a real WOFF2 font is recognised');
check(Files::fontType(substr($woff2, 0, -10)) === null, 'a cut-off WOFF2 is refused');
check(Files::fontType('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>                ') === null, 'an SVG named .ttf is refused');
check(Files::fontType('OTTO'.str_repeat("\0", 60)) === null, 'OpenType CFF (OTF) is refused');
// A minimal TrueType table directory: cmap, head, name, each inside the file.
$ttf = pack('NnnnnN', 0x00010000, 3, 0, 0, 0, 0);
$ttf = substr($ttf, 0, 12);
$offset = 12 + 16 * 3;
foreach (['cmap', 'head', 'name'] as $i => $tag) {
    $ttf .= $tag.pack('NNN', 0, $offset + 4 * $i, 4);
}
$ttf .= str_repeat("\0", 12);
check(Files::fontType($ttf) === 'ttf', 'a TrueType font with cmap, head and name is recognised');
check(Files::fontType(substr($ttf, 0, 12).'cmap'.pack('NNN', 0, 9999, 4).substr($ttf, 28)) === null, 'a table outside the file is refused');
check(preg_match('/^'.Files::PATTERN.'$/', str_repeat('a', 32).'.webp') === 1 && preg_match('/^'.Files::PATTERN.'$/', '../.env') === 0, 'only stored names reach the disk');

// TH-B12: "In use" means shown. A picture kept in a theme whose background is now a gradient is not in use.
$kept = $clean(['bg' => 'gradient', 'bg_dark' => 'plain', 'image' => 3, 'image_dark' => 3] + Presets::SIMPLIFY);
check(! Files::usedBy($kept, 3, 'image'), 'a picture behind no mode is not in use');
check(Files::usedBy(['bg' => 'image'] + $kept, 3, 'image') && Files::usedBy(['bg_dark' => 'image'] + $kept, 3, 'image'), 'a picture behind light or dark is in use');
check(Files::usedBy(['bg_dark' => 'image', 'image_dark' => null] + $kept, 3, 'image'), 'dark without its own picture uses the light one');
check(Files::usedBy(['head' => Fonts::uploadedKey(7)] + $kept, 7, 'font') && ! Files::usedBy($kept, 7, 'font'), 'an uploaded font is in use in any slot, and only then');
check(preg_match('/^'.Fonts::FILE_PATTERN.'$/', 'outfit.woff2') === 1 && preg_match('/^'.Fonts::FILE_PATTERN.'$/', '../LICENSES.txt') === 0, 'only bundled font files are served');
foreach (Fonts::BUNDLED as $key => [, , , $files]) {
    foreach ($files as [$file]) {
        check(is_file(__DIR__.'/../resources/fonts/'.$file), "font $key ships its file $file");
    }
}

// Gradients: 2 to 6 checked colours, numbers in range, and a seamless repeat
$g = $clean(['bg' => 'gradient', 'grad' => ['dark' => ['type' => 'conic', 'angle' => 720, 'cx' => 150, 'repeat' => true, 'size' => 20, 'wrap' => 1,
    'stops' => [['c' => '#FF0000', 'p' => 0], ['c' => 'red;}', 'p' => 50], ['c' => '#0000ff', 'p' => 80]], 'mids' => [30, 50, 99]]]]);
$dark = $g['grad']['dark'];
check($dark['type'] === 'conic' && $dark['angle'] === 359 && $dark['cx'] === 100 && $dark['wrap'] === 5 && count($dark['stops']) === 2 && $dark['stops'][0]['c'] === '#ff0000', 'gradient values are checked and kept in range');
check(Gradient::css($dark) === 'repeating-conic-gradient(from 359deg at 100% 30%, #ff0000 0%, 4.8%, #0000ff 16%, 16.2%, #ff0000 20%)', 'a repeating gradient blends its last colour back into its first');
check($clean(['grad' => ['light' => ['stops' => [['c' => '#ffffff', 'p' => 0]]]]])['grad']['light'] === Gradient::fromPalette(Presets::SIMPLIFY['light']), 'a gradient needs two colours, or it is the theme\'s own');
check(count($clean(['grad' => ['light' => ['stops' => array_fill(0, 9, ['c' => '#123456', 'p' => 10])]]])['grad']['light']['stops']) === Gradient::MAX, 'at most six colours');
$gCss = Css::build($g, fn ($f) => '/f/'.$f, [], []);
check(str_contains($gCss, ':root:root:root.dark{background:repeating-conic-gradient(') && ! str_contains($gCss, 'red;}'), 'the panel wears the checked gradient');
check(str_contains(Css::build($clean(['bg' => 'gradient']), fn ($f) => '/f/'.$f, [], []), 'linear-gradient(160deg, #f4f4f5 0%, 50%, '), 'a theme without its own gradient keeps the old one');

// The moving background: only known effects, numbers in range, a colour or the theme's own; no code reaches the page
$fx = $clean(['effect' => 'stars', 'fx_amount' => 9999, 'fx_speed' => -5, 'fx_dir' => 400, 'fx_glow' => '30', 'fx_colour' => 'red"><script>']);
check($fx['effect'] === 'stars' && $fx['fx_amount'] === 250 && $fx['fx_speed'] === 10 && $fx['fx_dir'] === 359 && $fx['fx_glow'] === 30, 'effect settings are kept inside their range');
check($fx['fx_colour'] === null && $clean(['fx_colour' => '#ABCDEF'])['fx_colour'] === '#abcdef', 'an effect colour is #rrggbb or follows the theme');
check($clean(['effect' => 'alert(1)'])['effect'] === 'none', 'an unknown effect is no effect');
check(Effects::tag($clean([]), '/x.js') === '' && Effects::css($clean([])) === '', 'without an effect the page gets nothing');
$tag = Effects::tag($fx, '/simplify-themes/effects.js?v=1');
preg_match('/data-fx="([^"]*)"/', $tag, $m);
$read = json_decode(html_entity_decode($m[1] ?? '', ENT_QUOTES), true);
check(substr_count($tag, '<script') === 1 && str_contains($tag, 'src="/simplify-themes/effects.js?v=1"') && ! preg_match('/<script[^>]*>[^<]/', $tag), 'the page gets one script from the panel and no inline code');
check(($read['type'] ?? null) === 'stars' && ($read['light']['col'] ?? null) === Presets::SIMPLIFY['light']['accent'] && ($read['dark']['col'] ?? null) === '#ffffff', 'the canvas reads clean settings with colours for light and dark');
check(Effects::colours($clean(['effect' => 'snow', 'fx_colour' => '#ff0000']), 'dark')['col'] === '#ff0000', 'an own colour wins over the theme');
$types = Theme::CHOICES['effect'];
$own = array_keys(Effects::OWN);
sort($types);
sort($own);
check(array_keys(Effects::START) === Theme::CHOICES['effect'] && $own === $types, 'every effect has a start direction and colours');
$fxCss = Css::build($fx, fn ($f) => '/f/'.$f, [], []);
check(str_contains($fxCss, '#simplify-themes-fx{position:fixed') && substr_count($fxCss, '{') === substr_count($fxCss, '}'), 'an effect adds the canvas layer to the style block');
check(str_contains($fxCss, 'height:100lvh') && ! str_contains($fxCss, 'inset:0'), 'the canvas is as tall as the screen without the browser bar, so that bar sliding while scrolling does not resize it (TH-B24)');
$js = (string) file_get_contents(__DIR__.'/../'.Effects::SCRIPT);
foreach (Theme::CHOICES['effect'] as $type) {
    check($type === 'none' || str_contains($js, "\n        $type: {"), "the script draws $type");
}
check(str_contains($js, 'prefers-reduced-motion') && str_contains($js, 'visibilitychange') && ! str_contains($js, 'ev'.'al(') && ! preg_match('#https?://#', $js), 'the script respects less motion, pauses when hidden and loads nothing else');

// The admin menu's group headings, its health bar and the phone's bottom bar follow the heading font (Jeroen 28-11).
$heads = Css::build($clean(['head' => 'outfit']), $url, [], []);
check(str_contains($heads, ':root :is(.ps-host-group-head, .ps-host-health-bar, .ps-tabbar .ps-tab){font-family:"Simplify Outfit"'), 'menu group headings, health bar and bottom bar wear the heading font');
// Inter for headings beside another font for the text (TH-B39): by the name Filament loads it as, and not said when both are Inter.
$inter = Css::build($clean(['font' => 'outfit', 'head' => 'inter']), $url, [], []);
check(str_contains($inter, '.fi-modal-heading){font-family:"Inter Variable", ui-sans-serif') && str_contains($inter, '.ps-tabbar .ps-tab){font-family:"Inter Variable"'), 'headings in Inter stay in Inter when the text has another font (TH-B39)');
check(! str_contains(Css::build($clean(['font' => 'inter', 'head' => 'inter']), $url, [], []), 'font-family:"Inter'), 'a theme all in Inter leaves the panel its own font');

// Picture server cards: only on the overview's card grid, only for cards with a picture, and nothing by default.
check(! str_contains(Css::build($clean([]), $url, [], []), 'ps-card-background') && $clean(['cards' => 'art'])['cards'] === 'standard', 'cards stay standard unless Picture is picked');
$cardsCss = Css::build($clean(['cards' => 'picture']), $url, [], []);
check(str_contains($cardsCss, ':has(> .ps-card-background[src]:not([src=""])) > .ps-card-background[src]:not([src=""]){display:block !important')
    && str_contains($cardsCss, ':has(.ps-status.offline) > .ps-card-background{filter:grayscale(') && str_contains($cardsCss, 'backdrop-filter:blur(10px)'), 'Picture fills grid cards with their picture, greys an offline one and frosts the badges');
// Server cards tab: the title, the offline look and the overview's starting layout.
$off = fn (array $in, array $img = []) => Css::build($clean(['cards' => 'picture'] + $in), $url, [], $img);
check(! str_contains($cardsCss, 'clip-path:inset(50%)') && ! str_contains($cardsCss, 'text-align:center'), 'the title stays left by default');
check(str_contains(Css::build($clean(['card_title' => 'centre']), $url, [], []), '.ps-card-title{text-align:center}'), 'a centred title also works on standard cards');
check(str_contains($off(['card_title' => 'hidden']), '.ps-card-title-row h3{position:absolute !important;width:max-content'), 'a hidden title stays for screen readers only, in a box its name fits (TH-B38)');
check(str_contains($off(['card_title' => 'logo']), '.ps-card-title:has(.ps-card-logo[src]:not([src=""])) .ps-card-title-row h3'), 'a logo only replaces the name where the server has one');
check(str_contains($off(['card_offline' => 'dark']), '> .ps-card-background{filter:brightness(.45)') && ! str_contains($off(['card_offline' => 'dark']), 'grayscale('), 'Dark picture darkens an offline card');
$drawn = $off(['card_offline' => 'drawing']);
check(str_contains($drawn, ':not(:has(.ps-status.offline))') && ! str_contains($drawn, 'grayscale('), 'Offline drawing leaves an offline card as the core draws it');
$img = '/simplify-themes/file/'.str_repeat('b', 32).'.webp';
$own = $off(['card_offline' => 'picture', 'card_offline_image' => 3], [3 => $img]);
check(str_contains($own, ':has(.ps-status.offline){background:url("'.$img.'") center/cover') && str_contains($own, ', :has(.ps-status.offline))'), 'Own picture shows on every offline card, also one without a banner');
check($clean(['cards' => 'picture', 'card_offline' => 'picture'])['card_offline'] === 'grey' && $clean(['card_offline_image' => 99])['card_offline_image'] === null, 'Own picture without an uploaded picture falls back to grey');
check(Files::usedBy($clean(['cards' => 'picture', 'card_offline' => 'picture', 'card_offline_image' => 3]), 3, 'image') && ! Files::usedBy($clean(['cards' => 'picture', 'card_offline_image' => 3]), 3, 'image'), 'an offline card picture counts as in use only while it shows');
// Coloured picture and the Offline label (tester Markus, 14-12).
$coloured = $off(['card_offline' => 'coloured', 'card_offline_label' => 'red']);
check($clean(['card_offline' => 'coloured'])['card_offline'] === 'coloured' && ! str_contains($coloured, ':has(.ps-status.offline) > .ps-card-background{filter'), 'Coloured picture keeps an offline card in full colour');
check(str_contains($coloured, '.ps-badge.ps-status.offline{background:#be3348 !important') && str_contains($coloured, 'color:#ffffff}'), 'on a picture card the Offline label is filled red (the theme\'s strong colour for errors) with white text');
$ownLabel = $clean(['card_offline_label' => 'own', 'card_offline_label_colour' => '#FDE047']);
check($ownLabel['card_offline_label'] === 'own' && $ownLabel['card_offline_label_colour'] === '#fde047', 'an own label colour is kept, in lower case');
check($clean(['card_offline_label' => 'own'])['card_offline_label'] === 'glass' && $clean(['card_offline_label' => 'blue'])['card_offline_label'] === 'glass' && $clean(['card_offline_label_colour' => 'red;}'])['card_offline_label_colour'] === null, 'Own colour without a real colour, or another word, falls back to Standard');
// Jeroen 14-12: the Offline label is not red by default; Standard is the look from before, for every theme.
$old = $off(['card_offline' => 'grey']);
$std = Css::build($clean([]), $url, [], []);
check($clean(['cards' => 'picture'])['card_offline_label'] === 'glass' && Presets::SIMPLIFY['card_offline_label'] === 'glass' && Presets::builtIn()['belzebub58'][1]['card_offline_label'] === 'glass', 'every theme, new ones and Slate included, starts with the Offline label as it was (Standard)');
check(! str_contains($old, '.ps-status.offline{') && ! str_contains($std, '.ps-status.offline{') && ! str_contains($old.$std, '--ps-offline'), 'Standard adds nothing: picture cards keep it on glass, standard cards as the core draws it');
$red = Css::build($clean(['card_offline_label' => 'red']), $url, [], []);
check(str_contains($red, ':root:root .ps-server-card .ps-badge.ps-status.offline{background:#be3348 !important'), 'Red fills the label on standard cards too');
$ownCss = $off(['card_offline_label' => 'own', 'card_offline_label_colour' => '#fde047']);
check(str_contains($ownCss, '--ps-offline:#fde047') && str_contains($ownCss, '.ps-badge.ps-status.offline{background:#fde047 !important') && str_contains($ownCss, 'color:#111118}'), 'an own colour reaches every Offline label (--ps-offline) and the picture card, with readable text');
check(! str_contains($cardsCss, '--ps-offline'), 'red needs no token: the core uses its colour for errors');
// The theme's own CSS: only CSS, never a "<", at most 50 KB (Jeroen 14-12).
check($clean(['css' => '  .ps-server-card > a { color: red; }  '])['css'] === '.ps-server-card > a { color: red; }', 'own CSS stays as written, trimmed, child combinators too');
check(! str_contains((string) $clean(['css' => 'a{}</style><script>alert(1)</script>'])['css'], '<') && ! str_contains((string) Theme::css("a{}<\0/STYLE>"), '<'), 'every "<" is taken out, so own CSS can never close its <style> element');
check($clean([])['css'] === null && $clean(['css' => '   '])['css'] === null && $clean(['css' => ['a']])['css'] === null, 'no own CSS is null');
check(strlen((string) Theme::css(str_repeat('é', 40000))) <= Theme::CSS_MAX && mb_check_encoding((string) Theme::css(str_repeat('é', 40000)), 'UTF-8'), 'own CSS is cut at 50 KB without breaking a character');
check(! str_contains(Css::build($clean(['css' => '.x{color:red}']), $url, [], []), '.x{color:red}'), 'own CSS is not part of the checked style block (Head adds it after, in its own element)');
check(Head::isLogin('filament.app.auth.login') && Head::isLogin('filament.admin.auth.password-reset.request') && ! Head::isLogin('filament.app.pages.dashboard') && ! Head::isLogin(''), 'own CSS stays off the login and password pages');
$head = file_get_contents(__DIR__.'/../src/Support/Head.php');
check(strpos($head, "'</style>'.self::own(") !== false && str_contains($head, "has('nocss')"), 'own CSS comes after the theme\'s style block, and ?nocss leaves it out');
$b = $clean(Presets::BUILT_IN['belzebub58'][1]);
check($b['card_title'] === 'hidden' && $b['layout_full'] === 'on' && $b['layout_columns'] === '4' && $b['layout_card'] === 'wide' && $b['card_offline'] === 'grey', 'Slate hides the title and starts full width with 4 wide columns');
check($clean(['layout_columns' => '9', 'layout_card' => 'huge'])['layout_columns'] === 'auto' && $clean([])['layout_card'] === 'normal', 'an unknown layout falls back to the overview as it is');
check($clean([])['layout_game'] === 'on' && $clean(['layout_game' => 'maybe'])['layout_game'] === 'on' && $clean(['layout_game' => 'off'])['layout_game'] === 'off', 'the game badge shows unless a theme switches it off');
check($b['layout_game'] === 'off', 'Slate hides the game badge, as its maker does');
check(str_contains($cardsCss, '.ps-card-icons{visibility:hidden}') && str_contains($cardsCss, '.ps-card-bottom > span:first-child{position:absolute;top:12px;inset-inline-start:12px'), 'Picture puts the player count top left, in place of the icon');

// TH-S1: the status page wears the default theme. It has no dark class, so both modes go by the visitor's device;
// the list (embed.js) reads --simplify-embed-*.
$ocean = $clean(Presets::ready()['Ocean night']);
$status = Css::status($ocean, $url, [], []);
$darkAt = strpos($status, '@media (prefers-color-scheme:dark){');
check($darkAt !== false && str_contains(substr($status, $darkAt), '--simplify-embed-bg:'.$ocean['dark']['bg'])
    && str_contains(substr($status, 0, $darkAt), '--simplify-embed-bg:'.$ocean['light']['bg']), 'the status page gets the list tokens for light and, by the device, for dark');
check(str_contains($status, '--simplify-embed-card:') && str_contains($status, '--simplify-embed-accent:'.$ocean['light']['accent']) && str_contains($status, '--simplify-embed-radius:'.$ocean['radius'].'px'), 'cards, accent and corners reach the list');
check(! str_contains($status, '.dark') && ! str_contains($status, '--ps-') && ! str_contains($status, '<'), 'the status page block uses no panel classes, no panel tokens and no markup');
check(! preg_match('#url\("https?://#', $status) && str_contains($status, '/simplify-themes/font/'), 'status page fonts come from the panel itself');
$statusGrad = Css::status($clean(['bg' => 'gradient', 'bg_dark' => 'image', 'image' => 3]), $url, [], [3 => $img]);
check(preg_match('/@media not all and \(prefers-color-scheme:dark\)\{[^@]*:root:root\{background:linear-gradient\(/', $statusGrad) === 1
    && preg_match('/@media \(prefers-color-scheme:dark\)\{[^@]*:root:root::before\{[^}]*url\("'.preg_quote($img, '/').'"\)/', $statusGrad) === 1, 'the status page gets the gradient in light and the picture in dark');
check(str_contains(Effects::tag($fx, '/e.js', true), '&quot;media&quot;:true') && ! str_contains(Effects::tag($fx, '/e.js'), 'media'), 'on the status page the effect follows the device, in the panel the dark class');

// Corners per part and buttons (Shapes)
$linked = $clean(['radius' => 10]);
check($linked['radius_btn'] === null && $linked['btn_style'] === 'solid' && $linked['btn_colour'] === null, 'a theme from before parts has every part linked and the core\'s own button');
check(Theme::corner($linked, 'card') === 10 && Theme::corner($linked, 'btn') === 7 && Theme::corner($linked, 'badge') === Theme::ROUND, 'a linked part follows Corners by the core\'s own steps');
check(Css::build($linked, $url, [], []) === Css::build($clean(['radius' => 10, 'radius_btn' => null, 'btn_size' => 'normal']), $url, [], []) && ! str_contains($plain, '--ps-radius-btn') && ! str_contains($plain, '.ps-btn'), 'linked parts and the standard button write nothing: an existing theme looks as it did');
$own = $clean(['radius' => 10, 'radius_btn' => 99, 'radius_card' => 99, 'radius_field' => 4, 'radius_popup' => -3, 'radius_badge' => 'x;}']);
check($own['radius_btn'] === Theme::ROUND && $own['radius_card'] === 22 && $own['radius_popup'] === 0 && $own['radius_badge'] === null, 'a part\'s corners stay inside its slider; anything else links it again');
$ownCss = Css::build($own, $url, [], []);
check(str_contains($ownCss, '--ps-radius-btn:999px') && str_contains($ownCss, '--ps-radius-card:22px') && str_contains($ownCss, '--ps-radius-field:4px') && ! str_contains($ownCss, '--ps-radius-badge'), 'only unlinked parts get a token, Round as a pill');
check(str_contains($ownCss, ':root :is(.ps-btn,.fi-btn,.fi-icon-btn){border-radius:999px}') && str_contains($ownCss, '--ps-radius-lg:10px'), 'an unlinked part is set on its own classes; Corners still drives the rest');
check(str_contains($ownCss, '@media (min-width:601px){:root .ps-modal{border-radius:0px}}'), 'the phone sheet keeps the core\'s shape');
$tokenCss = Css::build($own, $url, [], [], true, true);
check(str_contains($tokenCss, '--ps-radius-btn:999px') && str_contains($tokenCss, ':root :is(.fi-btn,.fi-icon-btn){border-radius:999px}') && ! str_contains($tokenCss, '.ps-btn,') && ! str_contains($tokenCss, '.ps-modal') && ! str_contains($tokenCss, '.ps-btn.is-sm'), 'on a core with the tokens per part only Filament\'s classes get a corner: the core\'s own sizes keep scaling');
check(str_contains(Css::build($clean(['radius_field' => 23]), $url, [], []), 'textarea)){border-radius:18px}') && ! str_contains($ownCss, 'textarea)){border-radius:18px}'), 'a text box of several lines never becomes a pill');
$btn = $clean(['btn_style' => 'outline', 'btn_size' => 'large', 'btn_colour' => '#FDE047', 'btn_colour_dark' => 'red']);
check($btn['btn_colour'] === '#fde047' && $btn['btn_colour_dark'] === null && $clean(['btn_style' => 'x', 'btn_size' => 'huge'])['btn_style'] === 'solid', 'button choices and colours are checked like every other value');
$btnCss = Css::build($btn, $url, [], []);
check(str_contains($btnCss, '@media (pointer:fine){') && str_contains($btnCss, '--ps-btn-h:44px') && str_contains($btnCss, ':root .ps-btn{min-height:44px}'), 'button size only where there is a mouse: touch keeps 44px targets');
check(str_contains($btnCss, 'html:not(.dark) .ps-btn.is-primary{background:transparent !important;border-color:#fde047 !important;color:#fde047 !important}') && str_contains($btnCss, 'html.dark .ps-btn.is-primary{background:transparent !important;border-color:var(--ps-accent) !important;color:var(--ps-accent) !important}'), 'an outline button in its own colour in light, in the accent in dark');
$solid = Css::build($clean(['btn_colour' => '#fde047']), $url, [], []);
check(str_contains($solid, 'html:not(.dark) .ps-btn.is-primary{background:#fde047 !important;border-color:#fde047 !important;color:#111118 !important}') && ! str_contains($solid, 'html.dark .ps-btn.is-primary'), 'a solid button in its own colour gets readable text; dark keeps the accent');
$bare = Css::build($own + [], $url, [], [], false);
check(! str_contains($bare, '.fi-btn') && ! str_contains(Css::build($btn, $url, [], [], false), 'is-primary') && str_contains($bare, '--ps-radius-lg:10px'), 'without Simplify parts and buttons write nothing: Pelican keeps its own buttons and fields');
check(Theme::contrast($clean(['btn_colour' => '#ffffff']), 'light')['button'] > 15 && abs(Theme::contrast($clean([]), 'light')['button'] - Colour::contrast('#ffffff', '#2563eb')) < .01, 'readability checks the button in its own colour');

// Backgrounds up to 10 MB (tester, rc.1), or less when PHP on the panel takes less.
check(Files::imageMegabytes('100M', '100M') === 10, 'with room in PHP a background may be 10 MB');
check(Files::imageMegabytes('2M', '8M') === 2, 'PHP\'s 2 MB upload limit is the size shown');
check(Files::imageMegabytes('64M', '8M') === 8, 'a smaller post_max_size counts too');
check(Files::imageMegabytes('0', '0') === 10, 'no limit in PHP: 10 MB');

// Card layout: every part of a server card has its own place, look and moment (Server cards › Card layout).
$parts = Theme::cardParts(['status' => ['on' => true, 'ax' => 'c', 'ay' => 'm', 'x' => 3.26, 'y' => -80, 'when' => 'offline', 'look' => 'neon', 'size' => 900, 'wd' => 'wide'],
    'cpu' => ['on' => false, 'ax' => 'x', 'look' => 'neon'], 'evil' => ['on' => true], 'title' => 'no']);
check(array_keys($parts) === array_keys(Presets::CARD) && array_keys($parts) === array_keys(Theme::CARD_PARTS), 'a card layout always has every part and no other');
check($parts['status']['x'] === 3.5 && $parts['status']['y'] === -50.0 && $parts['status']['size'] === 250 && $parts['status']['wd'] === Presets::CARD['status']['wd'], 'places are kept in half percents, inside the card, with a known width and size');
check($parts['cpu']['on'] === false && $parts['cpu']['ax'] === Presets::CARD['cpu']['ax'] && $parts['cpu']['look'] === 'graph', 'an unknown side or look falls back to the standard one');
check($parts['title'] == Presets::CARD['title'] && Theme::cardParts('x') == Presets::CARD && Theme::cardParts(Theme::cardParts('x')) === Theme::cardParts('x'), 'a broken part or layout is the standard one');
check($clean([])['card_layout'] === 'standard' && $clean(['card_layout' => 'free'])['card_layout'] === 'standard' && $clean([])['card_parts'] == Presets::CARD, 'a theme starts with the standard card layout');
$own = $clean(['card_layout' => 'own', 'cards' => 'picture', 'card_parts' => ['status' => ['ax' => 'c', 'ay' => 'm', 'x' => 0, 'y' => 6, 'when' => 'offline', 'look' => 'neon', 'size' => 190], 'icon' => ['on' => false], 'title' => ['on' => false], 'players' => ['ay' => 'b', 'y' => 5.5]]]);
$layout = Css::build($own, $url, [], [], true, true, true);
$five = fn (string $part) => str_repeat('.ps-card-part-'.$part, 5);
check(substr_count($layout, '{') === substr_count($layout, '}') && ! str_contains($layout, '<'), 'a card layout is tidy CSS');
check(str_contains($layout, $five('status').'{position:absolute;z-index:2;margin:0;inset-inline:50% auto;top:56%;bottom:auto;translate:-50% -50%;max-width:90%;text-align:center;zoom:1.9}'), 'a part is one rule: its place in percent, its width and its size');
check(str_contains($layout, ':not([data-status="offline"]) '.$five('status').'{display:none !important}'), 'a part for offline servers only is hidden on a running one');
check(str_contains($layout, $five('icon').'{display:none !important}') && str_contains($layout, $five('title').'{position:absolute !important;width:max-content'), 'a hidden part is gone; a hidden title stays for screen readers');
check(str_contains($layout, 'bottom:calc(5.5% + var(--ps-power-room, 0px))'), 'a part kept from the bottom stays above the quick actions');
check(! str_contains($layout, '.ps-card-bottom > span:first-child'), 'with an own layout the player count is placed by its own class only');
check(! str_contains(Css::build($own, $url, [], [], true, true, false), 'ps-card-part-'), 'on a Simplify without the part classes the cards keep the standard layout');
check(! str_contains(Css::build($clean(['cards' => 'picture']), $url, [], [], true, true, true), 'ps-card-part-status'), 'the standard layout places nothing');
// Jeroen 14-12: the Offline label is never red by itself, only where the theme picked Red or a colour of its own.
$asIs = ['card_offline_label' => 'standard'] + $own;
check(! str_contains(Css::build($asIs, $url, [], [], true, true, true), '.offline{--st-tone:'), 'a neon label keeps the core\'s own offline colour unless the theme picked one');
check(str_contains(Css::build(['card_offline_label' => 'own', 'card_offline_label_colour' => '#ff00aa'] + $own, $url, [], [], true, true, true), '.offline{--st-tone:#ff00aa}') && str_contains(Css::build(['card_offline_label' => 'red'] + $own, $url, [], [], true, true, true), '.offline{--st-tone:'.$own['light']['danger'].'}'), 'Red or an own colour for the Offline label colours the neon label too');
$shade = fn (array $in) => Css::build($clean(['cards' => 'picture'] + $in), $url, [], [], true, true, true);
check($shade([]) === $shade(['card_shade' => 50, 'card_glass' => 42]) && $shade([]) !== $shade(['card_shade' => 0]) && $shade([]) !== $shade(['card_glass' => 0]), 'edge darkening and glass start at the look picture cards had');

// Easy › Text: one number for every text size (the core's --ps-text-scale); 100% sets nothing, so a theme saved before looks the same.
check($clean([])['text_scale'] === 100 && $clean(['text_scale' => 300])['text_scale'] === 125 && $clean(['text_scale' => 'big'])['text_scale'] === 100, 'text size stays between 85 and 125 percent');
check(! str_contains(Css::build($clean([]), $url, [], []), '--ps-text-scale') && str_contains(Css::build($clean(['text_scale' => 110]), $url, [], []), '--ps-text-scale:1.1;') && ! str_contains(Css::build($clean(['text_scale' => 110]), $url, [], [], false), '--ps-text-scale'), 'only another text size than the core\'s own is written, and only with Simplify');
// Developer: the core's list of stable names is taken over as text only; without the list it is empty.
check(Head::hooks() === ['tokens' => [], 'blocks' => []], 'without the core\'s list Developer has no names');
require __DIR__.'/fixtures/ThemeHooks.php';
$hooks = Head::hooks();
check($hooks['tokens'] === [['name' => '--ps-accent', 'does' => 'Accent', 'kind' => 'colour']] && count($hooks['blocks']) === 1, 'a name without a name or class is left out');
check($hooks['blocks'][0]['page'] === 'everywhere' && $hooks['blocks'][0]['does'] === '' && $hooks['blocks'][0]['parts'] === [['class' => '.ps-btn-icon', 'does' => 'Icon']] && $hooks['blocks'][0]['states'] === [] && $hooks['blocks'][0]['vars'] === [], 'a block keeps only its known text, on a known page');
// TH-B36: Developer shows the CSS as you type and lists names that stay; its help said "after Save" and "can change".
foreach (glob(dirname(__DIR__).'/lang/*/themes.php') ?: [] as $file) {
    $help = (include $file)['css_help'];
    check(! str_contains($help, 'Save') && ! str_contains($help, 'Simplify') && str_contains($help, '?nocss'), basename(dirname($file)).': the help of Developer does not contradict what it does (TH-B36)');
}

if ($failures) {
    echo count($failures)." checks failed\n";
    exit(1);
}
echo "All checks passed\n";
