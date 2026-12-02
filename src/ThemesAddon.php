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

    /** "My theme" in Simplify's account menu, while people may pick (Simplify 1.5.5+, add-on API 4). */
    public function accountPages(User $user): array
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
