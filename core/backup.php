<?php

declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}
$root = dirname(__DIR__);
require __DIR__.'/version.php';
require $root.'/config/mysql.php';
require $root.'/modules/security/access.php';
require $root.'/modules/backups/archive.php';
$db = mysqlConnection(require $root.'/config/database.php');
teamSchema($db);
vaultAutomatic($db);
