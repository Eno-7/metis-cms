<?php

declare(strict_types=1);

/** Register only named content types, never executable extensions. */
function themeContentTypes(array $design, array $catalog, array $custom, array $enabled): array
{
    $requested = $design['contentTypes'] ?? [];
    if (! is_array($requested) || count($requested) > 32) {
        throw new InvalidArgumentException('Geçersiz tema içerik türleri.');
    }
    foreach ($requested as $code => $label) {
        if (isset($catalog[$code]) && $label === true && ! isset($custom[$code])) {
            $enabled[] = $code;

            continue;
        }
        if (! is_string($code) || ! preg_match('/^custom_[a-z][a-z0-9_]{1,48}$/D', $code)
            || ! is_string($label) || ! preg_match('/^[\p{L}\p{N} .-]{2,40}$/uD', $label)
            || (isset($custom[$code]) && $custom[$code] !== $label)
            || (! isset($custom[$code]) && in_array($label, $catalog + $custom, true))) {
            throw new InvalidArgumentException('Tema içerik türü geçersiz veya çakışıyor.');
        }
        $custom[$code] = $label;
        $enabled[] = $code;
    }

    return [$custom, array_values(array_unique($enabled))];
}
