<?php

declare(strict_types=1);

namespace Simplify\Themes;

use App\Models\User;
use Simplify\Core\Addons\Addon;
use Simplify\Core\Addons\Button;
use Simplify\Themes\Filament\Admin\Pages\Themes;
use Simplify\Themes\Filament\App\Pages\MyTheme;
use Simplify\Themes\Support\StatusPage;
use Simplify\Themes\Support\Store;
use Simplify\Themes\Support\Theme;

/**
 * How Themes shows up inside Simplify. Only loaded when Simplify asks for its add-ons, so Themes also works without
 * Simplify.
 */
final class ThemesAddon extends Addon
{
    public function id(): string
    {
        return SimplifyThemesPlugin::ID;
    }

    public function name(): string
    {
        return 'Themes';
    }

    public function description(): string
    {
        return __('simplify-themes::themes.description');
    }

    public function icon(): string
    {
        return 'tabler-palette';
    }

    public function settingsUrl(): ?string
    {
        return Themes::canAccess() ? Themes::getUrl(panel: 'admin') : null;
    }

    /**
     * Themes is a page of its own under Plugins in Simplify's admin menu (add-on API 20). The group is for API 19,
     * where it stood under Look.
     *
     * @return list<array{group: string, key: string, label: string, url: string}>
     */
    public function adminPages(): array
    {
        return Themes::canAccess() ? [['group' => 'look', 'key' => 'themes', 'label' => 'Themes', 'url' => Themes::getUrl(panel: 'admin')]] : [];
    }

    /** "My theme" under Customize › Theme, with the rest of how the panel looks for you (add-on API 19). */
    public function lookPages(User $user): array
    {
        return self::myTheme();
    }

    /** "My theme" in the account menu itself on a Simplify before lookPages (1.5.5+, add-on API 4 to 18). */
    public function accountPages(User $user): array
    {
        return self::coreApi() >= 19 ? [] : self::myTheme();
    }

    /** The add-on API of the installed Simplify, read at run time; 0 without one. */
    private static function coreApi(): int
    {
        return defined(Addon::class.'::API') ? (int) constant(Addon::class.'::API') : 0;
    }

    /** @return list<Button> */
    private static function myTheme(): array
    {
        return MyTheme::canAccess()
            ? [new Button(__('simplify-themes::themes.my_theme'), MyTheme::getUrl(panel: 'app'), 'tabler-palette')]
            : [];
    }

    /** The default theme on the public status page, while "Status page" is on (Simplify add-on API 11). */
    public function statusPageHead(): string
    {
        return StatusPage::head();
    }

    public function statusPageBody(): string
    {
        return StatusPage::body();
    }

    /**
     * The overview's starting layout from the theme this person sees (Server cards tab); a choice of their own under
     * Customize stays first. Nothing while they see Simplify's own look.
     *
     * @return array{fullWidth?: bool, columns?: string, cardWidth?: string, showGame?: bool}
     */
    public function overviewDefaults(?User $user): array
    {
        $theme = Store::active($user)['data'] ?? null;

        return $theme === null ? [] : [
            'fullWidth' => $theme['layout_full'] === 'on',
            'columns' => $theme['layout_columns'],
            'cardWidth' => $theme['layout_card'],
            // A theme saved before this choice existed shows the badge, as Simplify does.
            'showGame' => ($theme['layout_game'] ?? 'on') !== 'off',
        ];
    }

    /**
     * The colour of the panel's emails while Simplify's Settings › Emails says "Default theme" (Simplify add-on API
     * 15): the main button of the theme everyone sees, in light mode, as emails are light. Nothing with Simplify's
     * own look.
     */
    public function mailAccent(): ?string
    {
        $theme = Store::active(null)['data'] ?? null;
        $colour = $theme === null ? null : Theme::button($theme, 'light');

        return is_string($colour) && preg_match('/^#[0-9a-fA-F]{6}$/', $colour) === 1 ? strtolower($colour) : null;
    }
}
