<?php

declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function icon(string $name): string
{
    return '<i aria-hidden="true" style="--icon:url(/assets/i/'.rawurlencode($name).'.svg)"></i>';
}

$root = dirname(__DIR__);
$theme = getenv('PANEL_THEME') ?: 'mediamor';
if (! preg_match('/^[a-z0-9_-]+$/D', $theme) || ! is_file("$root/themes/$theme/layout.php")) {
    $theme = 'mediamor';
}
require "$root/config/bootstrap.php";
require "$root/core.php";
if (! $isAdmin) {
    require "$root/config/login.php";
}
$modules = [];
foreach (glob("$root/modules/*/module.php") as $file) {
    $key = basename(dirname($file));
    $definition = require $file;
    if ($definition['enabled'] ?? true) {
        $modules[$key] = $definition;
    }
}
uasort($modules, fn (array $a, array $b): int => ($a['order'] ?? 100) <=> ($b['order'] ?? 100));
$page = $_GET['page'] ?? 'dashboard';
if (! is_string($page) || ! isset($modules[$page])) {
    http_response_code(404);
    exit('Modül bulunamadı.');
}
$current = $modules[$page];
$controller = "$root/modules/$page/controller.php";
if (is_file($controller)) {
    require $controller;
}
$view = "$root/themes/$theme/$page.php";
if (! is_file($view)) {
    $view = "$root/modules/$page/view.php";
}
require "$root/themes/$theme/layout.php";
