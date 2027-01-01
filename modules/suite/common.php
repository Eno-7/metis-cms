<?php

declare(strict_types=1);

function suiteConfig(): array
{
    global $options;

    static $raw = null,$data = [];
    $value = $options['suite.settings'] ?? '{}';
    if ($raw !== $value) {
        $raw = $value;
        $data = json_decode($value, true) ?: [];
    }

    return $data;
}
function suiteRoot(): string
{
    return dirname(__DIR__, 2);
}
function suitePrivate(): array
{
    $path = suiteRoot().'/config/site-secrets.php';

    return is_file($path) ? require $path : [];
}
function suiteFile(string $path, string $data): bool
{
    $dir = dirname($path);
    if (! is_dir($dir) && ! @mkdir($dir, 0700, true) && ! is_dir($dir)) {
        return false;
    }
    $tmp = @tempnam($dir, 'mt-');
    if (! $tmp) {
        return false;
    }
    if (@chmod($tmp, 0600) && file_put_contents($tmp, $data) === strlen($data) && @rename($tmp, $path)) {
        return true;
    }
    @unlink($tmp);

    return false;
}
function suiteMail(string $to, string $subject, string $body): bool
{
    $c = suiteConfig()['mail'] ?? [];
    if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    if (empty($c['enabled'])) {
        return function_exists('mail') && @mail($to, '=?UTF-8?B?'.base64_encode($subject).'?=', $body, 'Content-Type: text/plain; charset=UTF-8');
    }
    if (! function_exists('curl_init')) {
        return false;
    }
    $from = $c['from'];
    $scheme = $c['port'] == 465 ? 'smtps' : 'smtp';
    $ch = curl_init($scheme.'://'.$c['host'].':'.$c['port']);
    $text = "From: <$from>\r\nTo: <$to>\r\nDate: ".gmdate('r')."\r\nSubject: =?UTF-8?B?".base64_encode($subject)."?=\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($body));
    $stream = fopen('php://memory', 'w+');
    fwrite($stream, $text);
    rewind($stream);
    try {
        curl_setopt_array($ch, [CURLOPT_MAIL_FROM => '<'.$from.'>', CURLOPT_MAIL_RCPT => ['<'.$to.'>'], CURLOPT_INFILE => $stream, CURLOPT_INFILESIZE => strlen($text), CURLOPT_UPLOAD => true, CURLOPT_USERNAME => $c['user'], CURLOPT_PASSWORD => suitePrivate()['mail'] ?? '', CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15, CURLOPT_USE_SSL => CURLUSESSL_ALL, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_RETURNTRANSFER => true]);

        return curl_exec($ch) !== false && curl_getinfo($ch, CURLINFO_RESPONSE_CODE) === 250;
    } catch (Throwable) {
        return false;
    } finally {
        fclose($stream);
    }
}
function suiteGuard(string $action = 'contact'): string
{
    $c = suiteConfig();
    $html = '<label hidden aria-hidden="true">Website<input name="mt_trap" tabindex="-1" autocomplete="off"></label>';
    if (! empty($c['privacy']['ack'])) {
        $html .= '<label><input type="checkbox" required name="mt_ack" value="1"> <a target="_blank" rel="noopener" href="'.e($c['privacy']['policy']).'">Aydınlatma metnini</a> okudum.</label>';
    }
    if (! empty($c['spam']['enabled'])) {
        $html .= '<div class="cf-turnstile" data-action="'.$action.'" data-sitekey="'.e($c['spam']['key']).'"></div>';
    }

    return $html;
}
function suiteCheck(string $action = 'contact'): string
{
    $c = suiteConfig();
    if (! empty($_POST['mt_trap'])) {
        return 'Gönderim reddedildi.';
    }
    if (! empty($c['privacy']['ack']) && ($_POST['mt_ack'] ?? '') !== '1') {
        return 'Lütfen aydınlatma metnini okuyup kutuyu işaretleyin.';
    }
    if (empty($c['spam']['enabled'])) {
        return '';
    }
    $token = $_POST['cf-turnstile-response'] ?? '';
    $error = 'Doğrulama başarısız. Sayfayı yenileyip tekrar deneyin.';
    if (! is_string($token) || ! $token || strlen($token) > 2048 || ! function_exists('curl_init')) {
        return $error;
    }
    $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    curl_setopt_array($ch, [CURLOPT_POSTFIELDS => http_build_query(['secret' => suitePrivate()['spam'] ?? '', 'response' => $token]), CURLOPT_TIMEOUT => 8, CURLOPT_RETURNTRANSFER => true]);
    $reply = json_decode((string) curl_exec($ch), true);
    $host = parse_url('https://'.$_SERVER['HTTP_HOST'], PHP_URL_HOST);

    return $host && ($reply['success'] ?? false) === true && ($reply['action'] ?? '') === $action && strcasecmp($reply['hostname'] ?? '', $host) === 0 ? '' : $error;
}
function suiteConsent(string $nonce): string
{
    $c = suiteConfig()['privacy'] ?? [];
    if (empty($c['enabled'])) {
        return '';
    }

    return '<script nonce="'.e($nonce).'" src="/assets/site-consent.js?v=170" data-policy="'.e($c['policy']).'" data-notice="'.e($c['notice']).'"></script>';
}
function suiteAnalyticsAllowed(): bool
{
    return empty(suiteConfig()['privacy']['enabled']) || ($_COOKIE['metis_consent'] ?? '') === 'analytics';
}
require_once __DIR__.'/media.php';
require_once __DIR__.'/public.php';
