<?php

declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__).'/modules/suite/common.php';
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
function verifySite(bool $ok, string $message): void
{
    if (! $ok) {
        throw new RuntimeException($message);
    }
    echo "OK $message\n";
}
$options = [];
verifySite(suiteAnalyticsAllowed(), 'default tracking policy');
$options['suite.settings'] = json_encode(['privacy' => ['enabled' => true, 'ack' => true, 'policy' => '/politika', 'notice' => '<demo>'], 'media' => ['cdn' => 'https://cdn.example.org', 'responsive' => true], 'seo' => ['/demo' => ['title' => '<Example>', 'type' => 'Service', 'noindex' => true]]]);
verifySite(! suiteAnalyticsAllowed() && str_contains(suiteConsent('test'), '&lt;demo&gt;'), 'consent before tracking');
$_COOKIE['metis_consent'] = 'analytics';
verifySite(suiteAnalyticsAllowed(), 'explicit analytics opt-in');
verifySite(suiteCheck() !== '', 'missing acknowledgement');
$_POST = ['mt_ack' => '1'];
verifySite(suiteCheck() === '', 'acknowledgement accepted');
$_POST['mt_trap'] = 'x';
verifySite(suiteCheck() !== '', 'honeypot');
$seo = ['name' => 'Example', 'url' => 'https://example.org/'];
$html = suiteSeo('<html><head><title>Old</title></head></html>', '/demo');
verifySite(str_contains($html, '&lt;Example&gt;') && str_contains($html, 'noindex') && str_contains($html, '"Service"') && ! str_contains($html, '<Example>'), 'SEO escaping and schema');
$html = suiteImages('<img src="?media=5"><img src="https://example.org/x">');
verifySite(str_contains($html, 'https://cdn.example.org/?media=5') && str_contains($html, 'srcset=') && str_contains($html, 'src="https://example.org/x"'), 'CDN media only');
if (function_exists('imagewebp')) {
    $im = imagecreatetruecolor(1000, 500);
    ob_start();
    imagepng($im);
    $raw = ob_get_clean();
    $info = getimagesizefromstring(suiteResize($raw, 360, 82));
    verifySite($info[0] === 360 && $info[1] === 180 && $info['mime'] === 'image/webp', 'WebP and aspect ratio');
}
