<?php

// Themes uses only Simplify's public add-on API (Simplify's ADDONS.md, "Versions and guarantees"), so a new core never
// breaks it (its CSS may still follow the core's look, as a theme does): no other class of Simplify\Core is named in src/ or resources/.
declare(strict_types=1);

$public = ['Addons\Addon', 'Addons\Button', 'Filament\Admin\Pages\Settings', 'Support\PanelSettings', 'Subdomains\Subdomains',
    'Server\Looks', 'Embed\Services\EmbedServers', 'Health\HostHealth', 'Themes\ThemeHooks'];
$failures = [];
foreach (['src', 'resources'] as $dir) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../'.$dir, FilesystemIterator::SKIP_DOTS)) as $file) {
        preg_match_all('/Simplify\\\\{1,2}Core\\\\{1,2}([A-Za-z\\\\]+)/', (string) file_get_contents((string) $file), $found);
        foreach ($found[1] as $class) {
            $class = str_replace('\\\\', '\\', $class);
            if (! in_array($class, $public, true)) {
                $failures[] = basename((string) $file).' uses Simplify\Core\\'.$class.', which is not public API';
            }
        }
    }
}
if ($failures) {
    echo "FAIL core API:\n  ".implode("\n  ", array_unique($failures))."\n";
    exit(1);
}
echo "PASS Themes uses only Simplify's public add-on API\n";
