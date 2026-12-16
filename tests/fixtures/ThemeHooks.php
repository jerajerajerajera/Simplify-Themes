<?php

declare(strict_types=1);

namespace Simplify\Core\Themes;

// A stand-in for the core's list of stable names (tests/themes.php), with rows Themes has to leave out or trim.
class ThemeHooks
{
    public static function all(): array
    {
        return [
            'tokens' => [['name' => '--ps-accent', 'does' => 'Accent', 'kind' => 'colour'], ['does' => 'no name']],
            'blocks' => [
                ['id' => 'btn', 'name' => 'Button', 'page' => 'moon', 'class' => '.ps-btn', 'does' => ['x'], 'parts' => [['class' => '.ps-btn-icon', 'does' => 'Icon', 'extra' => '<b>']], 'states' => 'none', 'since' => 17, 'owner' => 'simplify'],
                ['name' => 'no class'],
            ],
        ];
    }
}
