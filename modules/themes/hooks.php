<?php

declare(strict_types=1);

function themeHooks(string $directory): array
{
    $path = $directory.'/functions.php';
    if (! is_file($path) || is_link($path)) {
        return [];
    }
    ob_start();
    try {
        $hooks = require $path;

        return is_array($hooks) ? $hooks : [];
    } catch (Throwable $error) {
        error_log('Tema functions.php yüklenemedi: '.$error->getMessage());

        return [];
    } finally {
        ob_end_clean();
    }
}

function themeHook(array $hooks, string $key, array $arguments, mixed $fallback = null): mixed
{
    if (! ($hooks[$key] ?? null) instanceof Closure) {
        return $fallback;
    }
    ob_start();
    try {
        return $hooks[$key](...$arguments);
    } catch (Throwable $error) {
        error_log('Tema işlevi başarısız: '.$key.' '.$error->getMessage());

        return $fallback;
    } finally {
        ob_end_clean();
    }
}
