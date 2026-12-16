<?php

declare(strict_types=1);

namespace Simplify\Themes\Support;

use App\Models\Server;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Support\HtmlString;
use ReflectionClass;
use ReflectionMethod;
use Throwable;

/**
 * Puts the active theme on a page: Filament's colours (Pelican's own pages, with and without the core) and one style
 * block with the tokens, fonts and background. Nothing at all with Simplify's own look.
 */
final class Head
{
    /** The pages a block of the core's list of names can be on (Developer). */
    public const PAGES = ['everywhere', 'overview', 'server', 'admin'];

    /** Filament's palettes from the theme, so Pelican's pages follow too. Runs while Filament serves a page. */
    public static function colours(): void
    {
        $theme = Store::active(user());
        if ($theme === null) {
            return;
        }
        $light = $theme['data']['light'];
        try {
            // Filament's own scale from one colour is as bright as an accent: helper text and table rows turned blue
            // (TH-B11). A Filament with oklch() palettes gets the theme's grey scale instead.
            $gray = Color::hex($theme['data']['gray']);
            if (is_string($gray[500] ?? null) && str_starts_with($gray[500], 'oklch(')) {
                $gray = Colour::greys($theme['data']['gray']);
            }
            FilamentColor::register([
                'primary' => Color::hex($light['accent']),
                'gray' => $gray,
                'success' => Color::hex($light['ok']),
                'warning' => Color::hex($light['warn']),
                'danger' => Color::hex($light['danger']),
            ]);
        } catch (Throwable) {
            // A Filament without these helpers keeps its own colours; the style block below still applies.
        }
    }

    public static function style(): HtmlString
    {
        $theme = Store::active(user());
        if ($theme === null) {
            return new HtmlString('');
        }

        return new HtmlString('<style id="simplify-themes">'.self::css($theme['data']).'</style>'.self::own($theme['data']));
    }

    /**
     * The theme's own CSS (CSS tab), after its other styles so it wins. Never on the login pages, which keep their own
     * look, and not with ?nocss in the address, for when it breaks a page. Theme::css took every "<" out already.
     *
     * @param  array<string, mixed>  $data  a clean theme
     */
    public static function own(array $data): string
    {
        $css = Theme::css($data['css'] ?? null);
        try {
            $request = request();
            if ($css === null || $request->query->has('nocss') || self::isLogin((string) $request->route()?->getName())) {
                return '';
            }
        } catch (Throwable) {
            return '';
        }

        return '<style id="simplify-themes-css">'.$css.'</style>';
    }

    /** Filament's sign-in, registration and password pages (filament.<panel>.auth.*). */
    public static function isLogin(string $route): bool
    {
        return preg_match('/^filament\.[^.]+\.auth\./', $route) === 1;
    }

    /** The moving background at the end of the page, when the theme has one. */
    public static function effect(): HtmlString
    {
        $theme = Store::active(user());

        return new HtmlString($theme === null ? '' : Effects::tag($theme['data'], Effects::scriptUrl()));
    }

    /** The core has the tokens per part (--ps-radius-card and the others): add-on API 13. */
    private static function partTokens(): bool
    {
        return self::coreApi() >= 13;
    }

    /** The core gives every part of a server card its own class (ps-card-part-*): add-on API 16. */
    public static function cardParts(): bool
    {
        return self::coreApi() >= 16;
    }

    /** Every text size of the core follows --ps-text-scale: add-on API 17. */
    public static function textScale(): bool
    {
        return self::coreApi() >= 17;
    }

    /**
     * The core's list of stable class names and variables, with those of the add-ons (add-on API 17), for Developer:
     * per page the blocks with their parts, states and variables. Only text is taken over; without the list an empty one.
     *
     * @return array{tokens: list<array<string, string>>, blocks: list<array<string, mixed>>}
     */
    public static function hooks(): array
    {
        $class = 'Simplify\\Core\\Themes\\ThemeHooks';
        $out = ['tokens' => [], 'blocks' => []];
        if (! class_exists($class) || ! method_exists($class, 'all')) {
            return $out;
        }
        try {
            // Read at run time: the shape belongs to the core that is installed, and nothing of it is taken on trust.
            $all = (new ReflectionMethod($class, 'all'))->invoke(null);
        } catch (Throwable) {
            return $out;
        }
        if (! is_array($all)) {
            return $out;
        }
        $rows = function (mixed $list, array $keys): array {
            $kept = [];
            foreach (is_array($list) ? $list : [] as $row) {
                $one = [];
                foreach ($keys as $key) {
                    $one[$key] = is_array($row) && is_scalar($row[$key] ?? null) ? mb_substr((string) $row[$key], 0, 200) : '';
                }
                if ($one[$keys[0]] !== '') {
                    $kept[] = $one;
                }
            }

            return $kept;
        };
        $out['tokens'] = $rows($all['tokens'] ?? null, ['name', 'does', 'kind']);
        foreach (is_array($all['blocks'] ?? null) ? $all['blocks'] : [] as $block) {
            $one = $rows([$block], ['class', 'id', 'name', 'page', 'does', 'owner', 'note'])[0] ?? null;
            if ($one === null) {
                continue;
            }
            $one['page'] = in_array($one['page'], self::PAGES, true) ? $one['page'] : 'everywhere';
            $out['blocks'][] = $one + ['parts' => $rows($block['parts'] ?? null, ['class', 'does']), 'states' => $rows($block['states'] ?? null, ['selector', 'does']), 'vars' => $rows($block['vars'] ?? null, ['name', 'does', 'kind'])];
        }

        return $out;
    }

    /**
     * The pages Developer's live example can show: the overview, a server's page when there is a server, and the admin
     * pages. Each is the panel's own page, opened in a frame on the same site.
     *
     * @return array<string, string>
     */
    public static function livePages(): array
    {
        $pages = ['overview' => url('/'), 'server' => '', 'admin' => ''];
        foreach (['server', 'admin'] as $page) {
            try {
                $server = $page === 'server' ? Server::query()->orderBy('id')->first() : null;
                if ($page === 'admin' || $server !== null) {
                    $pages[$page] = (string) filament()->getPanel($page)->getUrl($server);
                }
            } catch (Throwable) {
                // A panel without that page: the example keeps the pages it has.
            }
        }

        return array_filter($pages, fn (string $url) => $url !== '');
    }

    /** The add-on API of the core that is installed; 0 without Simplify. */
    private static function coreApi(): int
    {
        $addon = 'Simplify\\Core\\Addons\\Addon';
        if (! class_exists($addon)) {
            return 0;
        }
        // Read at run time: the number belongs to the core that is installed, not to the one this was written against.
        $api = (new ReflectionClass($addon))->getConstant('API');

        return is_int($api) ? $api : 0;
    }

    /** @param array<string, mixed> $data a clean theme; $status: the core's public status page instead of the panel */
    public static function css(array $data, bool $status = false): string
    {
        $uploaded = [];
        $images = [];
        foreach (Files::all() as $file) {
            if ($file['kind'] === 'font') {
                $uploaded[$file['id']] = ['name' => $file['name'], 'url' => Files::url($file['file']), 'format' => str_ends_with($file['file'], '.ttf') ? 'truetype' : 'woff2'];
            } else {
                $images[$file['id']] = Files::url($file['file']);
            }
        }

        $font = fn (string $file) => url('/simplify-themes/font/'.$file);

        return $status ? Css::status($data, $font, $uploaded, $images) : Css::build($data, $font, $uploaded, $images, class_exists('Simplify\Core\Addons\Addon'), self::partTokens(), self::cardParts());
    }
}
