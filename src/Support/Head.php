<?php

declare(strict_types=1);

namespace Simplify\Themes\Support;

use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Support\HtmlString;
use ReflectionClass;
use Throwable;

/**
 * Puts the active theme on a page: Filament's colours (Pelican's own pages, with and without the core) and one style
 * block with the tokens, fonts and background. Nothing at all with Simplify's own look.
 */
final class Head
{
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
