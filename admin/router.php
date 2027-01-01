<?php

declare(strict_types=1);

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
teamGuard($db, $page);
$current = $modules[$page];
if ($page === 'dashboard' && ! teamAllowed('users')) {
    $view = $root.'/modules/security/home.php';
    require "$root/themes/$theme/layout.php";

    return;
}
$controller = "$root/modules/$page/controller.php";
if (is_file($controller)) {
    require $controller;
}
$view = "$root/themes/$theme/$page.php";
if (! is_file($view)) {
    $view = "$root/modules/$page/view.php";
}
require "$root/themes/$theme/layout.php";
