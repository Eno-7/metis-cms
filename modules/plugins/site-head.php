<?php

declare(strict_types=1);

function metisSiteHead(PluginRuntime $extensions, string $nonce, bool $isAdmin, string $policy): string
{
    $tag = '';
    try {
        if ((! function_exists('suiteAnalyticsAllowed') || suiteAnalyticsAllowed()) && ! isset($_POST['draftFile']) && ! isset($_GET['design']) && http_response_code() < 400) {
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
    if (function_exists('suiteConsent')) {
        $config = suiteConfig();
        $consent = suiteConsent($nonce);
        $challenge = 'https://challenges.cloudflare.com';
        if ($consent !== '' || ! empty($config['spam']['enabled'])) {
            if (! str_contains($policy, 'script-src')) {
                $policy .= "; script-src 'nonce-$nonce'";
            }
            if (! empty($config['spam']['enabled'])) {
                foreach (['script-src', 'frame-src', 'connect-src'] as $directive) {
                    $policy = str_contains($policy, $directive) ? str_replace($directive.' ', $directive.' '.$challenge.' ', $policy) : $policy.'; '.$directive." 'self' ".$challenge;
                }
                $tag .= '<script defer nonce="'.e($nonce).'" src="'.$challenge.'/turnstile/v0/api.js"></script>';
            }
            if ($consent !== '') {
                $policy = str_replace("style-src 'unsafe-inline'", "style-src 'self' 'unsafe-inline'", $policy);
                $tag = '<link rel="stylesheet" href="/assets/site-consent.css">'.$consent.$tag;
            }
        }
        if (! empty($config['media']['cdn']) && ! str_contains($policy, 'img-src')) {
            $policy .= "; img-src 'self' ".$config['media']['cdn'];
        }
    }
    header('Content-Security-Policy: '.$policy);

    return $tag;
}
