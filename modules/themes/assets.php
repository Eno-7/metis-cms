<?php

declare(strict_types=1);

function themeAssetPath(string $path): bool
{
    return (bool) preg_match('~^(?:[a-zA-Z0-9_-][a-zA-Z0-9_.-]*/)*[a-zA-Z0-9_-][a-zA-Z0-9_.-]*\.(?:css|js|webp|png|jpg|jpeg|gif|svg|avif|ico|woff2?|ttf|otf)$~D', $path);
}

/** @return array{string,array<string,string>} */
function themeScripts(string $footer): array
{
    $scripts = [];
    $html = preg_replace_callback('~<script\s+src\s*=\s*(["\'])\{\{assets\}\}([^"\']+)\1\s*(defer)?\s*>\s*</script\s*>~i', static function (array $match) use (&$scripts): string {
        $path = $match[2];
        if (! themeAssetPath($path) || ! str_ends_with($path, '.js')) {
            return $match[0];
        }
        $scripts[$path] = isset($match[3]) ? ' defer' : '';

        return '';
    }, $footer);

    return [$html, $scripts];
}

/** @return array{string,list<string>} */
function themeStyles(string $header): array
{
    $styles = [];
    $html = preg_replace_callback('~<link\s+(?:rel=["\']stylesheet["\']\s+href=["\']\{\{assets\}\}([^"\']+)["\']|href=["\']\{\{assets\}\}([^"\']+)["\']\s+rel=["\']stylesheet["\'])\s*/?>~i', static function (array $match) use (&$styles): string {
        $path = $match[1] ?: $match[2];
        if (! themeAssetPath($path) || ! str_ends_with($path, '.css')) {
            return $match[0];
        }
        $styles[$path] = true;

        return '';
    }, $header);

    return [$html, array_keys($styles)];
}
