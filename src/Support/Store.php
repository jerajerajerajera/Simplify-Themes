<?php

declare(strict_types=1);

namespace Simplify\Themes\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The themes, the panel's choice and each person's own choice. Read once per request; every theme comes out through
 * Theme::clean, so what reaches a page is always checked.
 */
final class Store
{
    public const THEMES = 'simplify_themes';

    public const SETTINGS = 'simplify_theme_settings';

    public const CHOICES = 'simplify_theme_users';

    /** @var list<array{id: int, name: string, data: array<string, mixed>, builtin: ?string, draft: bool}>|null */
    private static ?array $themes = null;

    /** @var array{default: ?int, admins: ?int, pick: bool, status: bool}|null */
    private static ?array $settings = null;

    /** @return list<array{id: int, name: string, data: array<string, mixed>, builtin: ?string, draft: bool}> */
    public static function themes(): array
    {
        if (self::$themes !== null) {
            return self::$themes;
        }
        $fonts = Theme::fontKeys(self::uploadedFonts());
        $images = array_column(Files::all('image'), 'id');
        // A built-in theme always looks as this version draws it, also before an admin opens Themes after an update.
        $built = Presets::builtIn();

        return self::$themes = DB::table(self::THEMES)->orderBy('id')->get()->map(fn ($row) => [
            'id' => (int) $row->id,
            // A built-in theme also has the name this version gives it (Belzebub58 is Slate), before Themes opens.
            'name' => isset($row->builtin, $built[$row->builtin]) ? $built[$row->builtin][0] : (string) $row->name,
            'data' => Theme::clean(isset($row->builtin, $built[$row->builtin]) ? $built[$row->builtin][1] : (array) json_decode((string) $row->data, true), $fonts, $images),
            'builtin' => isset($row->builtin) ? (string) $row->builtin : null,
            // A theme the New theme wizard has not finished: only the Themes page shows it.
            'draft' => (bool) ($row->draft ?? false),
        ])->all();
    }

    /** @return array{id: int, name: string, data: array<string, mixed>, builtin: ?string, draft: bool}|null */
    public static function find(?int $id): ?array
    {
        foreach ($id === null ? [] : self::themes() as $theme) {
            if ($theme['id'] === $id) {
                return $theme;
            }
        }

        return null;
    }

    /** Saves a theme (a new one without $id) and gives its id. @param array<string, mixed> $data */
    public static function save(?int $id, string $name, array $data): int
    {
        $clean = Theme::clean($data, Theme::fontKeys(self::uploadedFonts()), array_column(Files::all('image'), 'id'));
        $row = ['name' => $name, 'data' => json_encode($clean, JSON_THROW_ON_ERROR), 'updated_at' => now()];
        // Not the number of changed rows: MariaDB gives 0 when the row already holds exactly this.
        if ($id !== null && DB::table(self::THEMES)->where('id', $id)->exists()) {
            DB::table(self::THEMES)->where('id', $id)->update($row);
            self::flush();

            return $id;
        }
        $id = (int) DB::table(self::THEMES)->insertGetId($row + ['created_at' => now()]);
        self::flush();

        return $id;
    }

    /** A draft is a theme the New theme wizard has not finished; finishing or skipping the wizard makes it a theme. */
    public static function markDraft(int $id, bool $draft): void
    {
        DB::table(self::THEMES)->where('id', $id)->whereNull('builtin')->update(['draft' => $draft]);
        self::flush();
    }

    /** Deletes a theme of this panel; a built-in theme stays. Whoever used it goes back to the theme for everyone. */
    public static function delete(int $id): void
    {
        if (DB::table(self::THEMES)->where('id', $id)->whereNull('builtin')->delete() === 0) {
            return;
        }
        DB::table(self::CHOICES)->where('theme_id', $id)->delete();
        if (self::settings()['default'] === $id) {
            self::saveSettings(null, self::settings()['pick']);
        }
        if (self::settings()['admins'] === $id) {
            self::saveAdmins(null);
        }
        self::flush();
    }

    /**
     * default: the theme for everyone (null is Simplify's own look). admins: the theme for admins (null follows the
     * theme for everyone, 0 is Simplify's own look).
     *
     * @return array{default: ?int, admins: ?int, pick: bool, status: bool}
     */
    public static function settings(): array
    {
        if (self::$settings === null) {
            $row = DB::table(self::SETTINGS)->where('id', 1)->first();
            self::$settings = [
                'default' => $row?->default_theme_id !== null ? (int) $row->default_theme_id : null,
                'admins' => isset($row->admin_theme_id) ? (int) $row->admin_theme_id : null,
                'pick' => (bool) ($row->let_people_pick ?? false),
                'status' => (bool) ($row->status_page ?? false),
            ];
        }

        return self::$settings;
    }

    public static function saveAdmins(?int $id): void
    {
        DB::table(self::SETTINGS)->updateOrInsert(['id' => 1], ['admin_theme_id' => $id, 'updated_at' => now()]);
        self::flush();
    }

    /** $default null is Simplify's own look. $status null keeps whether the status page wears the default theme. */
    public static function saveSettings(?int $default, bool $pick, ?bool $status = null): void
    {
        $row = ['default_theme_id' => $default, 'let_people_pick' => $pick, 'updated_at' => now()];
        if ($status !== null) {
            $row['status_page'] = $status;
        }
        DB::table(self::SETTINGS)->updateOrInsert(['id' => 1], $row);
        self::flush();
    }

    /** The theme a person picked: an id, 0 for Simplify's own look, null for the panel's choice. */
    public static function choice(int $userId): ?int
    {
        $value = DB::table(self::CHOICES)->where('user_id', $userId)->value('theme_id');

        return $value === null ? null : (int) $value;
    }

    public static function saveChoice(int $userId, ?int $themeId): void
    {
        if ($themeId === null) {
            DB::table(self::CHOICES)->where('user_id', $userId)->delete();

            return;
        }
        DB::table(self::CHOICES)->updateOrInsert(['user_id' => $userId], ['theme_id' => $themeId, 'updated_at' => now()]);
    }

    /**
     * The theme this person sees: their own pick (while people may pick, and always for a root admin, who picks on the
     * Themes page), then the theme for admins (for admins), then the theme for everyone. Null is Simplify's own look, so
     * nothing is added to the page. Never fails: a missing table (a panel that is still installing) is no theme.
     *
     * @return array{id: int, name: string, data: array<string, mixed>, builtin: ?string, draft: bool}|null
     */
    public static function active(?User $user): ?array
    {
        try {
            $id = self::activeId($user);

            return $id === 0 ? null : self::find($id);
        } catch (Throwable) {
            return null;
        }
    }

    /** The id of the theme this person sees, 0 for Simplify's own look; a theme that is gone counts as the next one. */
    public static function activeId(?User $user): int
    {
        $settings = self::settings();
        $steps = [];
        if ($user !== null) {
            if ($settings['pick'] || $user->isRootAdmin()) {
                $steps[] = self::choice((int) $user->id);
            }
            if (method_exists($user, 'isAdmin') ? $user->isAdmin() : $user->isRootAdmin()) {
                $steps[] = $settings['admins'];
            }
        }
        foreach ($steps as $id) {
            if ($id === 0 || ($id !== null && self::usable($id))) {
                return $id;
            }
        }

        return $settings['default'] !== null && self::usable($settings['default']) ? $settings['default'] : 0;
    }

    /** A theme people can see: it exists and is not a draft. */
    public static function usable(int $id): bool
    {
        $theme = self::find($id);

        return $theme !== null && ! $theme['draft'];
    }

    /** The ready-made themes, once: on the first visit of the Themes page of a new panel. */
    public static function addReadyMade(): void
    {
        if (DB::table(self::THEMES)->exists()) {
            return;
        }
        foreach (Presets::ready() as $name => $data) {
            self::save(null, $name, $data);
        }
    }

    /** The built-in themes: added when missing, and kept as the add-on ships them. */
    public static function addBuiltIn(): void
    {
        $fonts = Theme::fontKeys(self::uploadedFonts());
        foreach (Presets::builtIn() as $key => [$name, $data]) {
            $row = ['name' => $name, 'data' => json_encode(Theme::clean($data, $fonts, []), JSON_THROW_ON_ERROR), 'updated_at' => now()];
            if (DB::table(self::THEMES)->where('builtin', $key)->update($row) === 0 && ! DB::table(self::THEMES)->where('builtin', $key)->exists()) {
                DB::table(self::THEMES)->insert($row + ['builtin' => $key, 'created_at' => now()]);
            }
        }
        self::flush();
    }

    /** @return array<int, string> id => name of the uploaded fonts */
    public static function uploadedFonts(): array
    {
        return array_column(Files::all('font'), 'name', 'id');
    }

    public static function flush(): void
    {
        self::$themes = null;
        self::$settings = null;
    }
}
