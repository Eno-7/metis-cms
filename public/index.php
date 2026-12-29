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
require "$root/core/version.php";
require "$root/config/bootstrap.php";
require "$root/core.php";
if (! $isAdmin) {
    require "$root/config/login.php";
}
require "$root/admin/router.php";
