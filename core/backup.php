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
if (($argv[1] ?? '') === '--update-password') {
    $id = $argv[2] ?? '';
    if (! preg_match('/^\d+\.\d+\.\d+-[a-f0-9]{10}$/D', $id)
        || ! is_file($root.'/config/.updates/'.$id.'/database.zip') || ! is_file($root.'/config/.team-key')) {
        exit("Geçerli bir güncelleme yedeği seçin.\n");
    }
    exit(vaultPassword('update/'.$id)."\n");
}
$db = mysqlConnection(require $root.'/config/database.php');
teamSchema($db);
vaultAutomatic($db);
