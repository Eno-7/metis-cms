<?php

declare(strict_types=1);

function metisAvailableUpdates(array $checkCache, bool $checkingPlugins, array $registry, array $groups, string $root): array
{
    $available = [];
    $updateCount = 0;
    if (empty($checkCache['offline'])) {
        foreach ($checkCache['items'] ?? [] as $package) {
            if ($checkingPlugins) {
                if (($package['distribution'] ?? '') !== 'signed') {
                    continue;
                }
                $packageId = $package['id'];
                $available[$packageId] = $package;
                if (isset($registry[$packageId]) && version_compare($package['version'], $registry[$packageId]['version'], '>')) {
                    $updateCount++;
                }
            } else {
                $available[themeKey($package)] = $package;
            }
        }
        if (! $checkingPlugins) {
            foreach ($groups as $groupKey => $copies) {
                $firstId = array_key_first($copies);
                $installedTheme = $copies[$firstId];
                if (isset($available[$groupKey]) && uploadedTheme($installedTheme, $firstId, $root.'/content/themes') && ($installedTheme['slug'] ?? '') === $available[$groupKey]['slug'] && version_compare($available[$groupKey]['version'], themeVersion($installedTheme), '>')) {
                    $updateCount++;
                }
            }
        }
    }

    return [$available, $updateCount];
}
