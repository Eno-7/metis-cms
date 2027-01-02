<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

require dirname(__DIR__).'/core/version.php';
require dirname(__DIR__).'/modules/store/client.php';

function icon(string $name): string
{
    return '';
}

function e(string $text): string
{
    return htmlspecialchars($text);
}

function tokenField(): string
{
    return '';
}

function storeCard(int $price): string
{
    $page = 'store';
    $tab = 'plugins';
    $storeTabs = [$tab => 'Mağaza'];
    $storeError = null;
    $checked = $storeStale = false;
    $registry = ['demo' => ['version' => '1.0.0', 'active' => true]];
    $storeItems = ['demo' => ['id' => 'demo', 'name' => 'Demo', 'version' => '1.0.0', 'summary' => 'Test', 'distribution' => 'signed', 'price_kurus' => $price]];
    ob_start();
    require dirname(__DIR__).'/modules/store/view.php';

    return ob_get_clean();
}

$paid = storeCard(10000);
if (str_contains($paid, 'Kurulu') || str_contains($paid, 'Yönet') || str_contains($paid, 'name="install"')) {
    throw new RuntimeException('Doğrulanmayan lisans yönetim izni verdi.');
}
$free = storeCard(0);
if (! str_contains($free, 'Kurulu') || ! str_contains($free, 'Yönet')) {
    throw new RuntimeException('Ücretsiz eklenti engellendi.');
}
echo "OK store license guard\n";
