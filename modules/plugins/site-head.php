<?php

declare(strict_types=1);

function metisSiteHead(PluginRuntime $extensions, string $nonce, bool $isAdmin, string $policy): string
{
    $tag = '';
    try {
        if (! isset($_POST['draftFile']) && ! isset($_GET['design']) && http_response_code() < 400) {
            $tag = $extensions->hook('site.analytics', ['admin' => $isAdmin, 'nonce' => $nonce])['html'] ?? '';
        }
    } catch (Throwable) {
        $tag = '';
    }
    if (is_string($tag) && $tag !== '') {
        if (! str_contains($policy, 'script-src')) {
            $policy .= "; script-src 'nonce-$nonce'";
        }
        $policy .= "; connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://*.googletagmanager.com";
    } else {
        $tag = '';
    }
    header('Content-Security-Policy: '.$policy);

    return $tag;
}
