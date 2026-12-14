<?php

declare(strict_types=1);

namespace Simplify\Themes\Support;

/**
 * What a theme holds, and the one place that checks it. Every value that reaches a style passes clean(): a colour is
 * #rrggbb, a number lies in its range, a choice is one of a fixed list. Anything else falls back to Simplify's own
 * look. The one exception is the root administrator's own CSS (css), which may only be CSS: every "<" is taken out,
 * so it can never leave its <style> element (Jeroen 14-12, tester Markus).
 */
final class Theme
{
    /** The colour roles, each with a light and a dark value; they map onto Simplify's --ps-* tokens. */
    public const ROLES = ['accent', 'bg', 'surface', 'raised', 'ink', 'muted', 'line', 'ok', 'warn', 'danger'];

    public const CHOICES = [
        // The background of light and of dark mode, each its own.
        'bg' => ['plain', 'gradient', 'image'],
        'bg_dark' => ['plain', 'gradient', 'image'],
        'fit' => ['fill', 'fit', 'tile'],
        'density' => ['compact', 'normal', 'roomy'],
        'shadow' => ['none', 'soft', 'strong'],
        'lines' => ['subtle', 'normal', 'strong'],
        'console' => ['black', 'follow'],
        // Server cards on Simplify's overview: as the core draws them, or each server's picture filling its card.
        'cards' => ['standard', 'picture'],
        // Server cards tab: the server's name on a grid card, and how an offline server's picture card looks.
        'card_title' => ['left', 'centre', 'logo', 'hidden'],
        'card_offline' => ['grey', 'dark', 'picture', 'drawing', 'coloured'],
        // The colour of an offline server's label: the theme's colour for errors (red), or one of its own.
        'card_offline_label' => ['red', 'own', 'glass'],
        // The overview's starting layout; each person can still change it under Customize (Simplify's own choices).
        'layout_full' => ['off', 'on'],
        'layout_columns' => ['auto', '2', '3', '4', '5', '6'],
        'layout_card' => ['narrow', 'normal', 'wide'],
        // The game or egg badge in the corner of each card (Simplify's Customize › Show on each card › Game).
        'layout_game' => ['on', 'off'],
        'effect' => ['none', 'stars', 'snow', 'fireflies', 'rain', 'aurora', 'bubbles'],
        // Buttons (Shapes): how the main button is filled, and how tall every button is.
        'btn_style' => ['solid', 'soft', 'outline'],
        'btn_size' => ['compact', 'normal', 'large'],
    ];

    /**
     * The parts that can have corners of their own (Shapes › Corners per part), each with the highest value of its
     * slider. A part without a value of its own follows Corners (radius), exactly as before parts existed. ROUND, one
     * step past the largest corner, is a full pill; cards and pop-ups have no such step.
     */
    public const PARTS = ['card' => 22, 'btn' => self::ROUND, 'field' => self::ROUND, 'badge' => self::ROUND, 'popup' => 22];

    public const ROUND = 23;

    /** min, max */
    public const RANGES = [
        'dim' => [0, 80], 'blur' => [0, 20], 'glass' => [0, 50], 'radius' => [0, 22],
        // The moving background (Effects): percentages, and the direction in degrees (0 up, 90 right, 180 down).
        'fx_amount' => [20, 250], 'fx_speed' => [10, 250], 'fx_size' => [50, 250], 'fx_strength' => [10, 100], 'fx_glow' => [0, 100], 'fx_dir' => [0, 359],
    ];

    public const FONT_SLOTS = ['font', 'head', 'mono'];

    /** The keys that hold the id of an uploaded picture: the backgrounds, and the picture of an offline server's card. */
    public const UPLOADS = ['image', 'image_dark', 'card_offline_image'];

    public const NAME_MAX = 40;

    /** The longest own CSS of a theme, in bytes (50 KB). */
    public const CSS_MAX = 51200;

    /**
     * A clean theme from anything: a stored row, a form, an imported file.
     *
     * @param  array<string, mixed>  $in
     * @param  list<string>  $fonts  font keys that may be used (bundled and uploaded)
     * @param  list<int>  $images  uploaded background ids that may be used
     * @return array<string, mixed>
     */
    public static function clean(array $in, array $fonts, array $images): array
    {
        $base = Presets::SIMPLIFY;
        $out = [];
        foreach (['light', 'dark'] as $mode) {
            foreach (self::ROLES as $role) {
                $value = is_string($in[$mode][$role] ?? null) ? strtolower(trim($in[$mode][$role])) : null;
                $out[$mode][$role] = Colour::valid($value) ? $value : $base[$mode][$role];
            }
        }
        // The gradient of each mode; a theme without one gets its background into a little of its accent.
        foreach (['light', 'dark'] as $mode) {
            $out['grad'][$mode] = Gradient::clean($in['grad'][$mode] ?? null, Gradient::fromPalette($out[$mode]));
        }
        $gray = is_string($in['gray'] ?? null) ? strtolower(trim($in['gray'])) : null;
        $out['gray'] = Colour::valid($gray) ? $gray : $base['gray'];
        foreach (self::CHOICES as $key => $allowed) {
            $out[$key] = in_array($in[$key] ?? null, $allowed, true) ? $in[$key] : $base[$key];
        }
        foreach (self::RANGES as $key => [$min, $max]) {
            $out[$key] = is_numeric($in[$key] ?? null) ? max($min, min($max, (int) $in[$key])) : $base[$key];
        }
        // The effect's own colour, or null: then it follows the theme (Effects::colours).
        $fx = is_string($in['fx_colour'] ?? null) ? strtolower(trim($in['fx_colour'])) : null;
        $out['fx_colour'] = Colour::valid($fx) ? $fx : null;
        // Corners of one part, or null: then the part follows Corners (linked).
        foreach (self::PARTS as $part => $max) {
            $value = $in['radius_'.$part] ?? null;
            $out['radius_'.$part] = is_numeric($value) ? max(0, min($max, (int) $value)) : null;
        }
        // The main button's own colour per mode, or null: then it follows the accent.
        foreach (['btn_colour', 'btn_colour_dark'] as $key) {
            $value = is_string($in[$key] ?? null) ? strtolower(trim($in[$key])) : null;
            $out[$key] = Colour::valid($value) ? $value : null;
        }
        foreach (self::FONT_SLOTS as $slot) {
            $out[$slot] = in_array($in[$slot] ?? null, $fonts, true) ? $in[$slot] : $base[$slot];
        }
        foreach (self::UPLOADS as $key) {
            $id = is_numeric($in[$key] ?? null) ? (int) $in[$key] : null;
            $out[$key] = $id !== null && in_array($id, $images, true) ? $id : null;
        }
        // A theme from before dark had its own background keeps the one background for both.
        if (! in_array($in['bg_dark'] ?? null, self::CHOICES['bg_dark'], true)) {
            $out['bg_dark'] = $out['bg'];
        }
        // A theme saved before the Offline label could be set keeps its label as it was: on glass on a picture card
        // (Jeroen 14-12: existing themes never change by themselves). New themes start red (Presets).
        if (! array_key_exists('card_offline_label', $in)) {
            $out['card_offline_label'] = 'glass';
        }
        $label = is_string($in['card_offline_label_colour'] ?? null) ? strtolower(trim($in['card_offline_label_colour'])) : null;
        $out['card_offline_label_colour'] = Colour::valid($label) ? $label : null;
        if ($out['card_offline_label'] === 'own' && $out['card_offline_label_colour'] === null) {
            $out['card_offline_label'] = 'red';
        }
        $out['css'] = self::css($in['css'] ?? null);
        if ($out['card_offline'] === 'picture' && $out['card_offline_image'] === null) {
            $out['card_offline'] = 'grey';
        }
        if ($out['bg'] === 'image' && $out['image'] === null) {
            $out['bg'] = 'plain';
        }
        if ($out['bg_dark'] === 'image' && ($out['image_dark'] ?? $out['image']) === null) {
            $out['bg_dark'] = 'plain';
        }

        return $out;
    }

    /**
     * The theme's own CSS as it may go into a <style> element: no "<" and no NUL, trimmed, at most CSS_MAX bytes; null
     * when nothing is left.
     */
    public static function css(mixed $css): ?string
    {
        if (! is_string($css)) {
            return null;
        }
        $css = trim(mb_strcut(str_replace(['<', "\0"], '', $css), 0, self::CSS_MAX, 'UTF-8'));

        return $css === '' ? null : $css;
    }

    /**
     * The corners of one part in pixels (ROUND for a pill): its own value, or what it gets from Corners while linked.
     * The linked values are the core's own steps (tokens.css): cards and pop-ups the full corner, buttons and fields
     * the middle one, badges and chips a pill.
     *
     * @param  array<string, mixed>  $theme  a clean theme
     */
    public static function corner(array $theme, string $part): int
    {
        return $theme['radius_'.$part] ?? match ($part) {
            'btn', 'field' => (int) round($theme['radius'] * .72),
            'badge' => self::ROUND,
            default => (int) $theme['radius'],
        };
    }

    /** The main button's colour in one mode: its own, or the accent. @param array<string, mixed> $theme */
    public static function button(array $theme, string $mode): string
    {
        return $theme[$mode === 'dark' ? 'btn_colour_dark' : 'btn_colour'] ?? $theme[$mode]['accent'];
    }

    /** A theme name: trimmed, at most NAME_MAX characters, never empty. */
    public static function name(mixed $name): ?string
    {
        $name = is_string($name) ? trim(preg_replace('/\s+/u', ' ', $name) ?? '') : '';

        return $name === '' || mb_strlen($name) > self::NAME_MAX ? null : $name;
    }

    /** Every font key a theme may use, given the uploaded fonts (id => name). @param array<int, string> $uploaded @return list<string> */
    public static function fontKeys(array $uploaded): array
    {
        return [...array_keys(Fonts::BUNDLED), ...array_map(Fonts::uploadedKey(...), array_keys($uploaded))];
    }

    /**
     * Readability of the main pairs in one mode, against WCAG AA (4.5:1). A warning never blocks Save.
     *
     * @param  array<string, mixed>  $theme
     * @return array<string, float>
     */
    public static function contrast(array $theme, string $mode): array
    {
        $p = $theme[$mode];

        return [
            'text' => Colour::contrast($p['ink'], $p['surface']),
            'muted' => Colour::contrast($p['muted'], $p['surface']),
            'button' => Colour::contrast(Colour::on(self::button($theme, $mode)), self::button($theme, $mode)),
        ];
    }
}
