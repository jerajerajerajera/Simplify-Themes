<?php

declare(strict_types=1);

namespace Simplify\Themes\Support;

/**
 * Turns a clean theme (Theme::clean) into the one small style block a page carries. It only redefines Simplify's
 * tokens (--ps-*, tokens.css of the core) and Filament's font variables, so every screen of the core and of every
 * add-on follows by itself. The selectors are a little stronger than the core's own, so the theme wins over the core's
 * light, dark and theme-plugin values in any load order; OLED (Customize Simplify) keeps its black background.
 */
final class Css
{
    private const SPACE = [4, 8, 12, 16, 20, 24];

    private const DENSITY = ['compact' => .85, 'normal' => 1.0, 'roomy' => 1.1];

    // A piece of Simplify inside the page (the console's title row, a popup's layer) often has no dark class of its
    // own. It takes the page's palette: the light one only in a light page, the dark one anywhere in a dark page.
    // The pieces are named because the core gives them colours of their own when a theme is active (TH-B27).
    private const LIGHT = ':root:root:root:not(.dark), :root:root:not(.dark) :is(.ps, .ps-ui):not(.dark)';

    private const DARK = ':root:root:root.dark, :root:root.dark :is(.ps, .ps-ui), :root:root :is(.ps, .ps-ui).dark';

    /**
     * @param  array<string, mixed>  $t  a clean theme
     * @param  callable(string): string  $bundledUrl  address of a bundled font file
     * @param  array<int, array{name: string, url: string, format: string}>  $uploaded  uploaded fonts by id
     * @param  array<int, string>  $images  addresses of uploaded backgrounds by id
     * @param  bool  $core  Simplify is installed: without it corners per part and the button settings stay off, like the
     *                      other shapes (they would reach Pelican's own buttons and fields)
     * @param  bool  $tokens  the core has the tokens per part (Addon::API 13): its own classes follow those, so only
     *                        Filament's classes get a corner written on them
     * @param  bool  $cardParts  the core gives every part of a server card its own class (Addon::API 16): only then
     *                           can a theme's own card layout be written
     */
    public static function build(array $t, callable $bundledUrl, array $uploaded, array $images, bool $core = true, bool $tokens = false, bool $cardParts = false): string
    {
        $names = array_map(fn (array $f) => $f['name'], $uploaded);
        $css = self::faces($t, $bundledUrl, $uploaded);

        $shared = [
            '--ps-radius-sm' => round($t['radius'] * .5).'px',
            '--ps-radius' => round($t['radius'] * .72).'px',
            '--ps-radius-lg' => $t['radius'].'px',
            '--ps-radius-xl' => round($t['radius'] * 1.3).'px',
        ];
        // "inter" is the panel's own font: for text Inter, for code the panel's own monospace. Nothing to set.
        if ($t['mono'] !== 'inter') {
            $shared['--ps-mono'] = $shared['--mono-font-family'] = Fonts::stack($t['mono'], $names, 'mono');
        }
        foreach (self::SPACE as $i => $px) {
            $shared['--ps-space-'.($i + 1)] = round($px * self::DENSITY[$t['density']]).'px';
        }
        if ($t['font'] !== 'inter') {
            $shared['--ps-font'] = $shared['--font-family'] = Fonts::stack($t['font'], $names);
        }
        // Every text size of the core follows one number (add-on API 17); 100% is the core's own and sets nothing.
        if ($core && $t['text_scale'] !== 100) {
            $shared['--ps-text-scale'] = (string) round($t['text_scale'] / 100, 2);
        }
        if ($t['shadow'] === 'none') {
            $shared += ['--ps-shadow-sm' => 'none', '--ps-shadow' => 'none', '--ps-shadow-lg' => 'none'];
        }

        $css .= self::rule(':root:root:root, :root:root :is(.ps, .ps-ui)', $shared);
        $css .= self::rule(self::LIGHT, self::palette($t, 'light'));
        $css .= self::rule(self::DARK, self::palette($t, 'dark'));
        // A page without the dashboard (the Create server popup, an add-on without the core) has no accent of
        // Simplify's own: the core leaves it empty there, and an add-on's fallback puts white text on Filament's
        // primary, which is too light to read on a light accent. Such a page gets the theme's accent of its mode and
        // the text colour that reads on it (TH-B28). The dashboard keeps its own accents per server and group.
        foreach (['light' => ':not(.dark)', 'dark' => '.dark'] as $mode => $is) {
            $css .= self::rule(':root:root:root:root'.$is.':not(:has(.ps))', ['--ps-accent' => $t[$mode]['accent'], '--ps-on-accent' => Colour::on($t[$mode]['accent'])]);
        }
        // OLED keeps its pure black background and darker cards, as in the core.
        $css .= self::rule(':root:root:root.ps-oled.dark, :root.ps-oled:root.dark :is(.ps, .ps-ui), :root.ps-oled:root :is(.ps, .ps-ui).dark', ['--ps-bg' => '#000', '--ps-field' => '#0a0a0c']);

        // Headings in the panel's own font need saying too when the text has another one: they inherit the text's (TH-B39).
        if ($t['head'] !== 'inter' || $t['font'] !== 'inter') {
            $css .= ':is(h1, h2, h3, .fi-header-heading, .fi-section-header-heading, .fi-modal-heading){font-family:'.Fonts::stack($t['head'], $names).'}';
            // The admin menu's group headings, the health bar under it and the phone's bottom bar carry the heading
            // font too; the core sets a font on these elements themselves, so the selector is one step stronger.
            $css .= ':root :is(.ps-host-group-head, .ps-host-health-bar, .ps-tabbar .ps-tab){font-family:'.Fonts::stack($t['head'], $names).'}';
        }

        // An offline server's label: Standard leaves it as the core draws it (Jeroen 14-12: not red by default). Red or
        // a colour of the theme's own fills the label on every server card (picture cards: cards()); an own colour also
        // reaches the core's other Offline labels through --ps-offline.
        if ($t['card_offline_label'] === 'own' && $t['card_offline_label_colour'] !== null) {
            $css .= self::rule(':root:root:root, :root:root :is(.ps, .ps-ui)', ['--ps-offline' => $t['card_offline_label_colour']]);
        }
        if ($t['card_offline_label'] !== 'glass') {
            $fill = self::offlineFill($t);
            $css .= ':root:root .ps-server-card .ps-badge.ps-status.offline{background:'.$fill.' !important;border-color:transparent !important;color:'.Colour::on($fill).' !important}'
                .':root:root .ps-server-card .ps-badge.ps-status.offline > i{background:currentColor}';
        }

        // The theme's own card layout needs the core's class on every part of a card.
        $layout = $cardParts && $t['card_layout'] === 'own';

        return $css.($core ? self::parts($t, $tokens).self::buttons($t) : '').self::background($t, $images).self::card($t).self::halo($t).self::cards($t, $images, $layout).($layout ? self::layout($t) : '').Effects::css($t);
    }

    /**
     * What each part is on a page: Simplify's own classes and Filament's, so a part looks the same on the overview,
     * a server page and Pelican's admin pages. Menu rows inside a pop-up keep the core's small corner.
     */
    private const PART = [
        'card' => ['.ps-card,.ps-server-card,.ps-panel', '.fi-section,.fi-ta-ctn'],
        'btn' => ['.ps-btn', '.fi-btn,.fi-icon-btn'],
        'field' => ['.ps-input,.ps-field :is(input:not([type="checkbox"],[type="radio"],[type="color"]),select,textarea)', '.fi-input-wrp,.fi-select-input'],
        'badge' => ['.ps-badge,.ps-chip', '.fi-badge'],
        'popup' => ['.ps-dropdown,.ps-incoming', '.fi-dropdown-panel,.fi-modal-window'],
    ];

    /** Button heights (normal, small) on a screen with a mouse; touch screens keep the core's 44px targets. */
    private const BTN_SIZE = ['compact' => [32, 26], 'large' => [44, 34]];

    /**
     * Corners per part (Shapes). Only a part with corners of its own gets anything here; a linked part keeps following
     * the core's tokens, as before. Each part gets the core's token for it (--ps-radius-card, -btn, -field, -badge,
     * -popup: a core that has them) and the same value on the part's classes (a core that does not, and Filament).
     * On a core with the tokens its own classes are left alone: sizes that differ within a part, such as a sheet on a
     * phone, scale with the token there, and a fixed corner on the class would flatten them.
     */
    private static function parts(array $t, bool $hasTokens = false): string
    {
        $css = '';
        $tokens = [];
        foreach (Theme::PARTS as $part => $_) {
            if ($t['radius_'.$part] === null) {
                continue;
            }
            $px = self::px($t['radius_'.$part]);
            $tokens['--ps-radius-'.$part] = $px;
            [$own, $filament] = self::PART[$part];
            $css .= ':root :is('.($hasTokens ? $filament : $own.','.$filament).'){border-radius:'.$px.'}';
            if ($part === 'btn' && ! $hasTokens) {
                // Small buttons a step tighter, as in the core; a pill stays a pill.
                $small = $t['radius_btn'] >= Theme::ROUND ? $px : round($t['radius_btn'] * .7).'px';
                $tokens['--ps-radius-btn-sm'] = $small;
                $css .= ':root .ps-btn.is-sm{border-radius:'.$small.'}';
            }
            if ($part === 'field' && $t['radius_field'] > 18) {
                // A text box of several lines never becomes a pill.
                $css .= ':root :is(textarea.ps-input,.ps-field textarea,.fi-input-wrp:has(textarea)){border-radius:18px}';
            }
            if ($part === 'popup' && ! $hasTokens) {
                // Simplify's own pop-up: on a phone it is a sheet from the bottom, which keeps the core's shape.
                $css .= '@media (min-width:601px){:root .ps-modal{border-radius:'.$px.'}}';
            }
        }

        return $tokens === [] ? $css : self::rule(':root:root:root, :root:root :is(.ps, .ps-ui)', $tokens).$css;
    }

    /** Pixels of a corner value; ROUND is a full pill. */
    private static function px(int $value): string
    {
        return $value >= Theme::ROUND ? '999px' : $value.'px';
    }

    /**
     * Buttons (Shapes): the size of every button, and the fill and colour of the main one (Save, Create server,
     * Start). Solid in the accent at normal size is the core's own button: nothing is written then.
     */
    private static function buttons(array $t): string
    {
        $css = '';
        if (isset(self::BTN_SIZE[$t['btn_size']])) {
            [$h, $sm] = self::BTN_SIZE[$t['btn_size']];
            $css .= '@media (pointer:fine){'.self::rule(':root:root:root, :root:root :is(.ps, .ps-ui)', ['--ps-btn-h' => $h.'px', '--ps-btn-h-sm' => $sm.'px'])
                .':root .ps-btn{min-height:'.$h.'px}:root .ps-btn.is-sm{min-height:'.$sm.'px}'
                .':root .ps-btn.is-icon{width:'.$h.'px}:root .ps-btn.is-icon.is-sm{width:'.$sm.'px}}';
        }
        foreach (['light' => ':not(.dark)', 'dark' => '.dark'] as $mode => $is) {
            $own = $t[$mode === 'dark' ? 'btn_colour_dark' : 'btn_colour'];
            if ($own === null && $t['btn_style'] === 'solid') {
                continue;
            }
            // Its own colour, or the colour the page gives it: Simplify's accent of that page, Filament's primary.
            // Simplify's button has a border to colour; Filament's has none, so its outline is drawn inside it.
            $buttons = [
                '.ps-btn.is-primary' => [$own ?? 'var(--ps-accent)', 'border-color:%s !important'],
                '.fi-btn.fi-color-primary:not(.fi-outlined)' => [$own ?? $t[$mode]['accent'], 'box-shadow:inset 0 0 0 1px %s !important'],
            ];
            foreach ($buttons as $button => [$colour, $edge]) {
                $css .= 'html'.$is.' '.$button.'{'.match ($t['btn_style']) {
                    'soft' => 'background:color-mix(in srgb,'.$colour.' 16%,var(--ps-surface,transparent)) !important;'.sprintf($edge, 'transparent').';color:'.$colour.' !important',
                    'outline' => 'background:transparent !important;'.sprintf($edge, $colour).';color:'.$colour.' !important',
                    default => 'background:'.$colour.' !important;'.sprintf($edge, $colour).';color:'.Colour::on((string) $own).' !important',
                }.'}';
            }
        }

        return $css;
    }

    /**
     * Simplify's admin pages lie straight on the page's background, under a title band in that background's colour.
     * Over a gradient or a picture that text is hard to read and the band is a block of another colour, so the box
     * the page scrolls in (one card, P-8) gets the cards' colour, and its title band with it.
     */
    private static function card(array $t): string
    {
        $css = '';
        foreach (['light' => ':not(.dark)', 'dark' => '.dark'] as $mode => $is) {
            if (self::bg($t, $mode) === 'plain') {
                continue;
            }
            $blur = $t['glass'] > 0 ? ';backdrop-filter:blur(14px)' : '';
            $css .= 'html.ps-shell'.$is.':not(.ps-frame) .fi-layout>.fi-main-ctn{background:var(--ps-surface) !important;border:1px solid var(--ps-line);border-radius:var(--ps-radius-card,var(--ps-radius-lg))}'
                .'html.ps-shell-menu'.$is.':not(.ps-frame) .fi-layout>.fi-main-ctn::before,html.ps-shell-menu'.$is.':not(.ps-frame) .fi-main .fi-header{background:var(--ps-surface) !important'.$blur.'}'
                .'html'.$is.'{--st-band:var(--ps-surface)}';
            // On a computer the Admin menu beside that card is a card of the same kind, glass included: without one
            // it floated over the picture and seemed to start higher than the page beside it (TH-B29). Its text lies
            // on the card then, so it needs no edge in the background's colour. The breadcrumb, which hung over the
            // page's left edge to line up with tables, moves inside the card's own room.
            $menu = 'html.ps-shell-menu'.$is.':not(.ps-frame) .ps-admin-side';
            $css .= '@media (min-width:761px){'
                .$menu.'>.ps-host-side{background:var(--ps-surface);border:1px solid var(--ps-line);border-radius:var(--ps-radius-card,var(--ps-radius-lg))'.$blur.'}'
                .$menu.' .ps-host-side-scroll{padding:8px}'
                .$menu.','.$menu.' .ps-host-side{text-shadow:none}'
                .$menu.' :is(svg,img){filter:none}'
                .'html.ps-shell-menu'.$is.':not(.ps-frame) .ps-admin-crumb.ps-admin-crumb{margin-inline-start:10px}'
                .'}';
            // On a phone Simplify's one page style (V73) has no cards, so its pages keep no room at their sides. Here the
            // page is a card, to be read over the picture: it gets that room back, and its breadcrumb with it. A
            // server's page, which had a card of its own before, gets one as well (TH-B41). Not the console: that is
            // a box already. No blur here: it would hold the page's own menus and windows inside the card.
            $page = 'html.ps-page'.$is.':not(.ps-frame)';
            $css .= '@media (max-width:600px){'
                .$page.'.ps-shell .fi-layout>.fi-main-ctn>.fi-main{padding-inline:12px !important}'
                .$page.'.ps-shell-menu .ps-admin-side>.ps-admin-crumb.ps-admin-crumb{margin-inline-start:13px}'
                .$page.' body:has(.ps-server-top:not(.is-console)) .fi-main .fi-page{box-sizing:border-box;padding:4px 12px 12px;background:var(--ps-surface);border:1px solid var(--ps-line);border-radius:var(--ps-radius-card,var(--ps-radius-lg))}'
                .'}';
        }

        return $css;
    }

    /**
     * The Offline label's fill: an own colour, or red (the theme's strong colour for errors, light mode's).
     *
     * @param  array<string, mixed>  $t
     */
    private static function offlineFill(array $t): string
    {
        return $t['card_offline_label'] === 'own' && $t['card_offline_label_colour'] !== null ? $t['card_offline_label_colour'] : $t['light']['danger'];
    }

    /**
     * The overview's server cards (Server cards tab, with Simplify), only on the card grid, not the list or compact view.
     * Title: the server's name left (as the core draws it), centred, the server's logo in its place, or hidden for a
     * banner that shows the game's title (still read out by screen readers). Picture: the background picture a server
     * has in Simplify fills its card, sharp; the core's own position and zoom for it stay. Text gets a shadow, badges
     * and CPU/RAM sit on frosted glass, and the player count moves to the top left, where the icon was. An offline
     * server keeps its picture greyed or darkened, shows one picture of the theme's own, or is drawn as the core draws
     * it. Cards without a picture stay as the core draws them.
     *
     * @param  array<string, mixed>  $t
     * @param  array<int, string>  $images
     */
    private static function cards(array $t, array $images, bool $own = false): string
    {
        $grid = '.ps-server-grid:not(.is-list):not(.is-compact)';
        // Hidden to the eye only, and as wide as its text: in a box of 1px Simplify's card kept making the name smaller
        // to fit, with a new layout of the whole page for every step (TH-B38).
        $hide = '{position:absolute !important;width:max-content;max-width:none;clip-path:inset(50%);white-space:nowrap}';
        $logo = '.ps-card-logo[src]:not([src=""])';
        // With a layout of its own the Title part says where the name is and whether the logo shows (layout()).
        $css = match ($own ? 'left' : $t['card_title']) {
            'centre' => $grid.' .ps-card-title{text-align:center}'.$grid.' .ps-card-title-row{justify-content:center}',
            'hidden' => $grid.' .ps-card-title-row h3'.$hide,
            'logo' => $grid.' '.$logo.'{display:block !important;max-width:80%;max-height:64px;margin:0 auto;object-fit:contain}'
                .$grid.' .ps-card-title:has('.$logo.') .ps-card-title-row h3'.$hide,
            default => '',
        };
        if ($t['cards'] !== 'picture') {
            return $css;
        }
        $pic = '.ps-card-background[src]:not([src=""])';
        // Darken edges and Glass behind labels (Server cards): 50 and 42 are the look picture cards always had.
        // 0.45 is written .45, as everywhere in this style block.
        $alpha = fn (float $value): string => ltrim((string) round(min(1, $value), 2), '0') ?: '0';
        $shade = fn (float $part): string => $alpha($t['card_shade'] / 100 * $part);
        $glass = $alpha($t['card_glass'] / 100);
        $off = ':has(.ps-status.offline)';
        $picture = $t['card_offline'] === 'picture' && isset($images[$t['card_offline_image']]) ? $images[$t['card_offline_image']] : null;
        $card = match (true) {
            // An offline server shows the theme's own picture, with or without a banner of its own.
            $picture !== null => $grid.' .ps-server-card:is(:has(> '.$pic.'), '.$off.')',
            // An offline server is drawn as the core draws it.
            $t['card_offline'] === 'drawing' => $grid.' .ps-server-card:has(> '.$pic.'):not('.$off.')',
            default => $grid.' .ps-server-card:has(> '.$pic.')',
        };

        // Red is the theme's strong colour for errors (light mode's: dark mode's is a soft pink for text on dark).
        $fill = self::offlineFill($t);
        $offline = match (true) {
            $picture !== null => $card.$off.'{background:url("'.addcslashes($picture, '"\\').'") center/cover no-repeat}'.$card.$off.' > .ps-card-background{display:none !important}',
            $t['card_offline'] === 'dark' => $card.$off.' > .ps-card-background{filter:brightness(.45) !important}',
            $t['card_offline'] === 'grey' => $card.$off.' > .ps-card-background{filter:grayscale(.7) brightness(.6) !important}',
            default => '',
        };

        return $css.$card.' > '.$pic.'{display:block !important;inset:0 !important;width:100% !important;height:100% !important;object-fit:cover;object-position:center;opacity:1 !important;filter:none !important;-webkit-mask-image:none !important;mask-image:none !important}'
            .$offline
            .$card.' .ps-offline-artwork{display:none !important}'
            .$card.' .ps-server-open{color:#fff;text-shadow:0 1px 3px rgb(0 0 0 / .75);box-shadow:inset 0 110px 70px -50px rgb(0 0 0 / '.$shade(.9).'),inset 0 -130px 80px -50px rgb(0 0 0 / '.$shade(1.1).')}'
            .$card.' :is(.ps-card-title-row h3, .ps-card-bottom, .ps-card-usage-label, .ps-card-usage-label strong){color:#fff}'
            .$card.' :is(.ps-card-mini-metric, .ps-badge'.($own ? ', .ps-card-part-players' : '').'){background:rgb(0 0 0 / '.$glass.') !important;border-color:rgb(255 255 255 / .16) !important;color:#fff;-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px)}'
            // The Offline label stays where it is, filled with its colour so it stands out on a picture in full colour.
            .($t['card_offline_label'] === 'glass' || ($own && $t['card_parts']['status']['look'] !== 'pill') ? '' : $card.' .ps-badge.ps-status.offline{background:'.$fill.' !important;border-color:transparent !important;color:'.Colour::on($fill).'}'
                .$card.' .ps-badge.ps-status.offline > i{background:currentColor}')
            .$card.' .ps-card-graph{color:rgb(255 255 255 / .75)}'
            // With a layout of its own the icon and the player count are where the theme puts them (layout()).
            .($own ? '' : $card.' .ps-card-icons{visibility:hidden}'
            .$card.' .ps-card-bottom > span:first-child{position:absolute;top:12px;inset-inline-start:12px;z-index:2;padding:2px 9px;border:1px solid rgb(255 255 255 / .16);border-radius:99px;background:rgb(0 0 0 / '.$glass.');color:#fff;font-size:12px;font-weight:700;line-height:1.5;-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px)}');
    }

    /** A part's width on the card: as wide as it needs, or half or the whole card inside the edge. */
    private const CARD_WIDTH = ['half' => '43%', 'full' => '90%'];

    /**
     * The theme's own card layout (Server cards › Own layout), on the card grid of a core that gives every part its
     * class (ps-card-part-*, Addon::API 16). The boxes around the parts dissolve and every part gets one rule: where
     * it is, kept from a corner, an edge or the middle in percent of the card, so it holds on every card width; how
     * wide and how large it is; and its look. A part that is off is hidden, the name only from sight (screen readers
     * still read it). Sizes use zoom, so a part grows whole, with its padding and icon.
     *
     * @param  array<string, mixed>  $t
     */
    private static function layout(array $t): string
    {
        $card = '.ps-server-grid:not(.is-list):not(.is-compact) .ps-server-card';
        $hide = 'position:absolute !important;width:max-content;max-width:none;clip-path:inset(50%);white-space:nowrap';
        $logo = '.ps-card-logo[src]:not([src=""])';
        $css = $card.' :is(.ps-card-head,.ps-card-icons,.ps-card-title,.ps-card-usage,.ps-card-badges,.ps-card-bottom){display:contents}';
        // A status in its own colour, as the core gives it. An offline server only gets another colour where the theme
        // picked one for the Offline label: its strong red for errors (light mode's: dark mode's is a soft pink for
        // text on dark), or a colour of its own.
        $offline = match (true) {
            $t['card_offline_label'] === 'own' && $t['card_offline_label_colour'] !== null => $t['card_offline_label_colour'],
            $t['card_offline_label'] === 'red' => $t['light']['danger'],
            default => null,
        };
        $status = $card.' '.str_repeat('.ps-card-part-status', 5);
        $tone = $status.'{--st-tone:var(--ps-tone)}'.($offline === null ? '' : $status.'.offline{--st-tone:'.$offline.'}');
        foreach ($t['card_parts'] as $name => $p) {
            // Five times the class: stronger than the core's and the picture card's own rules for the part.
            $class = str_repeat('.ps-card-part-'.$name, 5);
            $part = $card.' '.$class;
            if (! $p['on']) {
                $css .= $part.'{'.($name === 'title' ? $hide : 'display:none !important').'}';

                continue;
            }
            $place = self::place($p);
            $css .= $part.'{'.$place.'}';
            if ($p['ax'] === 'c') {
                // Right to left the distance counts from the right, so the part moves back the other way.
                $css .= '[dir="rtl"] '.$part.'{translate:50% '.($p['ay'] === 'm' ? '-50%' : '0').'}';
            }
            if ($p['when'] !== 'always') {
                $css .= $card.($p['when'] === 'running' ? '[data-status="offline"]' : ':not([data-status="offline"])').' '.$class.'{display:none !important}';
            }
            $css .= match ($name.':'.$p['look']) {
                // The server's own logo in the name's place, where it has one; the name stays for screen readers.
                'title:logo' => $card.' '.$logo.'{display:block !important;max-width:80%;max-height:64px;object-fit:contain;'.$place.'}'
                    .($p['ax'] === 'c' ? '[dir="rtl"] '.$card.' '.$logo.'{translate:50% '.($p['ay'] === 'm' ? '-50%' : '0').'}' : '')
                    .$card.':has('.$logo.') '.$part.' h3{'.$hide.'}',
                'status:neon' => $tone.$part.'{border:2px solid var(--st-tone) !important;border-radius:8px;background:color-mix(in srgb,var(--st-tone) 22%,rgb(0 0 0 / .45)) !important;color:#fff !important;font-weight:800;letter-spacing:.22em;text-transform:uppercase;text-shadow:0 0 6px var(--st-tone),0 0 14px var(--st-tone);box-shadow:0 0 10px var(--st-tone),inset 0 0 10px color-mix(in srgb,var(--st-tone) 60%,transparent);-webkit-backdrop-filter:none;backdrop-filter:none}'
                    .$part.' > i{display:none}',
                'status:text' => $tone.$part.'{padding:0;border-color:transparent !important;background:none !important;color:var(--st-tone) !important;font-weight:800;-webkit-backdrop-filter:none;backdrop-filter:none}',
                'status:dot' => $tone.$part.'{padding:0;border-color:transparent !important;background:none !important;-webkit-backdrop-filter:none;backdrop-filter:none}'
                    .$part.' > span{'.$hide.'}'.$part.' > i{width:10px;height:10px;background:var(--st-tone)}',
                'game:text' => $part.'{padding:0;border-color:transparent !important;background:none !important;-webkit-backdrop-filter:none;backdrop-filter:none}',
                'players:pill' => $part.'{padding:2px 9px;border:1px solid var(--ps-line);border-radius:99px;background:var(--ps-raised);font-size:12px;font-weight:700;line-height:1.5}',
                'cpu:text', 'ram:text' => $part.'{padding:0;border-color:transparent !important;background:none !important;-webkit-backdrop-filter:none;backdrop-filter:none}'.$part.' .ps-card-graph{display:none}',
                'dot:' => $part.'{display:block}',
                // An add-on's badge and the birthday cake share the place; the cake sits under the badge.
                'badge:' => $part.'.ps-season-cake{margin-block-start:26px}',
                default => '',
            };
        }

        return $css;
    }

    /** Where a part is, how wide and how large: the one rule of a part in a card layout. @param array<string, mixed> $p */
    private static function place(array $p): string
    {
        $x = self::percent($p['ax'] === 'c' ? 50 + $p['x'] : $p['x']);
        $y = self::percent($p['ay'] === 'm' ? 50 + $p['y'] : $p['y']);
        // The quick actions (Start, Stop) take room at the bottom of a card: a part kept from the bottom stays above.
        $css = 'position:absolute;z-index:2;margin:0;'
            .($p['ax'] === 'r' ? 'inset-inline:auto '.$x : 'inset-inline:'.$x.' auto').';'
            .($p['ay'] === 'b' ? 'top:auto;bottom:calc('.$y.' + var(--ps-power-room, 0px))' : 'top:'.$y.';bottom:auto').';'
            .'translate:'.($p['ax'] === 'c' ? '-50%' : '0').' '.($p['ay'] === 'm' ? '-50%' : '0').';'
            .(isset(self::CARD_WIDTH[$p['wd']]) ? 'box-sizing:border-box;width:'.self::CARD_WIDTH[$p['wd']].';' : '').'max-width:90%'
            .($p['ax'] === 'l' ? '' : ';text-align:'.($p['ax'] === 'c' ? 'center' : 'end'));

        return $p['size'] === 100 ? $css : $css.';zoom:'.round($p['size'] / 100, 2);
    }

    /** A half-step percentage without a needless ".0". */
    private static function percent(float|int $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 1, '.', ''), '0'), '.').'%';
    }

    /** Text that lies straight on the page's background: the menu, the logo, the filter and the footer. */
    private const ON_BACKGROUND = '.ps-admin-side,.ps-host-side,.ps-heading,.ps-filter-button,.fi-footer,[data-ps-footer],.fi-sidebar-nav';

    /**
     * Over a gradient with a colour the text does not stand out on (WCAG AA, 4.5:1), or over a picture, the text that
     * lies straight on the background gets a soft edge in the mode's own background colour (TH-B16).
     */
    private static function halo(array $t): string
    {
        $css = '';
        foreach (['light' => ':not(.dark)', 'dark' => '.dark'] as $mode => $is) {
            $kind = self::bg($t, $mode);
            $ink = $t[$mode]['ink'];
            $weak = match ($kind) {
                'gradient' => min(array_map(fn (array $stop) => Colour::contrast($ink, $stop['c']), $t['grad'][$mode]['stops'])) < 4.5,
                'image' => $t['dim'] < 60,
                default => false,
            };
            if (! $weak) {
                continue;
            }
            $bg = $t[$mode]['bg'];
            $css .= 'html'.$is.' :is('.self::ON_BACKGROUND.'){text-shadow:0 0 2px '.$bg.',0 0 6px '.$bg.',0 0 14px '.$bg.'}'
                .'html'.$is.' :is('.self::ON_BACKGROUND.') :is(svg,img){filter:drop-shadow(0 0 3px '.$bg.')}';
        }

        return $css;
    }

    /** The background kind of one mode: plain, gradient or image. @param array<string, mixed> $t */
    private static function bg(array $t, string $mode): string
    {
        return $mode === 'dark' ? $t['bg_dark'] : $t['bg'];
    }

    /** @return array<string, string> */
    private static function palette(array $t, string $mode): array
    {
        $p = $t[$mode];
        $dark = $mode === 'dark';
        $line = match ($t['lines']) {
            'subtle' => Colour::mix($p['line'], $p['surface'], .45),
            'strong' => Colour::mix($p['line'], $p['ink'], .18),
            default => $p['line'],
        };
        $surface = $t['glass'] > 0 && self::bg($t, $mode) !== 'plain'
            ? 'color-mix(in srgb, '.$p['surface'].' '.(100 - $t['glass']).'%, transparent)'
            : $p['surface'];
        $out = [
            '--ps-bg' => $p['bg'],
            '--ps-surface' => $surface,
            '--ps-raised' => $p['raised'],
            '--ps-field' => Colour::mix($p['surface'], $p['bg'], $dark ? .5 : .4),
            '--ps-ink' => $p['ink'],
            '--ps-muted' => $p['muted'],
            '--ps-line' => $line,
            '--ps-line-strong' => Colour::mix($line, $p['ink'], .15),
            '--ps-contrast-bg' => $dark ? Colour::mix($p['raised'], $p['ink'], .05) : $p['ink'],
            '--ps-contrast-ink' => $dark ? $p['ink'] : Colour::mix($p['surface'], $p['bg'], .3),
            '--ps-ok' => $p['ok'],
            '--ps-warn' => $p['warn'],
            '--ps-danger' => $p['danger'],
        ];
        if ($t['shadow'] === 'strong') {
            $a = $dark ? [.45, .6, .7] : [.12, .18, .28];
            $out += ['--ps-shadow-sm' => "0 1px 3px rgb(0 0 0 / {$a[0]})", '--ps-shadow' => "0 8px 24px rgb(0 0 0 / {$a[1]})", '--ps-shadow-lg' => "0 18px 44px rgb(0 0 0 / {$a[2]})"];
        }
        // Following the theme, the console's card (--ps-console-card, newer Simplify) and its command line share one colour;
        // "black" leaves Simplify's own dark console as it is.
        if ($t['console'] === 'follow') {
            $out += ['--ps-console-card' => $p['surface'], '--ps-console-bg' => $p['surface'], '--ps-console-raised' => $p['raised'], '--ps-console-line' => $p['line'], '--ps-console-ink' => $p['ink'], '--ps-console-muted' => $p['muted']];
        }

        return $out;
    }

    /** The page behind everything, per mode: a gradient or a picture. A plain background needs nothing: --ps-bg and Filament's grey already paint it. */
    private static function background(array $t, array $images): string
    {
        $css = '';
        foreach (['light' => ':not(.dark)', 'dark' => '.dark'] as $mode => $is) {
            $css .= self::paint($t, $images, $mode, ':root:root:root'.$is, 'html:root'.$is);
        }

        return $css === '' ? '' : $css.'html:root body{background:transparent !important}';
    }

    /** The gradient (on $root) or the picture (on $picture::before) of one mode; nothing for a plain background. */
    private static function paint(array $t, array $images, string $mode, string $root, string $picture): string
    {
        $kind = self::bg($t, $mode);
        if ($kind === 'gradient') {
            return $root.'{background:'.Gradient::css($t['grad'][$mode]).' fixed !important}';
        }
        $id = $mode === 'dark' && $t['image_dark'] !== null && isset($images[$t['image_dark']]) ? $t['image_dark'] : $t['image'];
        if ($kind !== 'image' || $id === null || ! isset($images[$id])) {
            return '';
        }
        $size = ['fill' => 'center / cover no-repeat', 'fit' => 'center / contain no-repeat', 'tile' => 'top left / auto repeat'][$t['fit']];
        // Fade lays the mode's own background colour over the picture: light in light mode, so text outside the cards
        // (filters, footer) stays readable on a bright panel; dark in dark mode.
        $rgb = implode(' ', Colour::rgb($mode === 'dark' ? '#000000' : $t['light']['bg']));
        $fade = sprintf('linear-gradient(rgb(%s / %.2f), rgb(%s / %.2f))', $rgb, $t['dim'] / 100, $rgb, $t['dim'] / 100);

        return $picture.'::before{content:"";position:fixed;inset:'.(-2 * $t['blur']).'px;z-index:-1;pointer-events:none;background:'
            .$fade.', url("'.addcslashes($images[$id], '"\\').'") '.$size.($t['blur'] > 0 ? ';filter:blur('.$t['blur'].'px)' : '').'}';
    }

    /**
     * The public status page of the core (TH-S1): its list reads --simplify-embed-* (embed.js, add-on API 11) and the
     * page itself is plain HTML without Filament or a dark class, so light and dark follow the visitor's device.
     * Title, logo, intro and the admin's own CSS stay; only colours, background, fonts and the effect change.
     *
     * @param  array<string, mixed>  $t  a clean theme
     * @param  callable(string): string  $bundledUrl
     * @param  array<int, array{name: string, url: string, format: string}>  $uploaded
     * @param  array<int, string>  $images
     */
    public static function status(array $t, callable $bundledUrl, array $uploaded, array $images): string
    {
        $names = array_map(fn (array $f) => $f['name'], $uploaded);
        $css = self::faces($t, $bundledUrl, $uploaded);
        $font = $t['font'] === 'inter' ? null : Fonts::stack($t['font'], $names);
        // This page does not load Inter: a title in Inter takes the text's font (TH-B39 is about the panel).
        $head = $t['head'] === 'inter' ? $font : Fonts::stack($t['head'], $names);
        if ($font !== null) {
            $css .= ':root:root body{font-family:'.$font.' !important}';
        }
        if ($head !== null) {
            $css .= ':root:root h1{font-family:'.$head.' !important}';
        }
        foreach (['light' => '@media not all and (prefers-color-scheme:dark)', 'dark' => '@media (prefers-color-scheme:dark)'] as $mode => $media) {
            $p = $t[$mode];
            $palette = self::palette($t, $mode);
            $tokens = [
                '--simplify-embed-bg' => $p['bg'], '--simplify-embed-card' => $palette['--ps-surface'], '--simplify-embed-ink' => $p['ink'],
                '--simplify-embed-muted' => $p['muted'], '--simplify-embed-line' => $palette['--ps-line'], '--simplify-embed-soft' => $p['raised'],
                '--simplify-embed-ok' => $p['ok'], '--simplify-embed-warn' => $p['warn'], '--simplify-embed-bad' => $p['danger'],
                '--simplify-embed-accent' => $p['accent'], '--simplify-embed-radius' => min(22, Theme::corner($t, 'card')).'px',
            ] + ($font === null ? [] : ['--simplify-embed-font' => $font]);
            $paint = self::paint($t, $images, $mode, ':root:root', ':root:root');
            $css .= $media.'{'.self::rule(':root:root', $tokens)
                .':root:root{background:'.$p['bg'].' !important}'.$paint
                .':root:root body,:root:root h1{color:'.$p['ink'].' !important}:root:root .page-intro{color:'.$p['muted'].' !important}}';
        }

        return $css.Effects::css($t);
    }

    /** @param  array<int, array{name: string, url: string, format: string}>  $uploaded */
    private static function faces(array $t, callable $bundledUrl, array $uploaded): string
    {
        $css = '';
        foreach (array_unique([$t['font'], $t['head'], $t['mono']]) as $key) {
            if (($id = Fonts::uploadedId($key)) !== null) {
                if (isset($uploaded[$id])) {
                    $f = $uploaded[$id];
                    $css .= '@font-face{font-family:"'.Fonts::uploadedFamily($f['name']).'";src:url("'.addcslashes($f['url'], '"\\').'") format("'.$f['format'].'");font-weight:100 900;font-display:swap}';
                }

                continue;
            }
            [, $family, , $files] = Fonts::BUNDLED[$key] ?? Fonts::BUNDLED['inter'];
            foreach ($files as [$file, $weight]) {
                $css .= '@font-face{font-family:"'.$family.'";src:url("'.addcslashes($bundledUrl($file), '"\\').'") format("woff2");font-weight:'.$weight.';font-display:swap}';
            }
        }

        return $css;
    }

    /** @param  array<string, string>  $vars */
    private static function rule(string $selector, array $vars): string
    {
        $body = '';
        foreach ($vars as $name => $value) {
            $body .= $name.':'.$value.';';
        }

        return $selector.'{'.$body.'}';
    }
}
