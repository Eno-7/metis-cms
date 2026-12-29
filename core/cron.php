<?php

declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__.'/version.php';
require dirname(__DIR__).'/config/mysql.php';
require dirname(__DIR__).'/modules/store/client.php';
if (($argv[1] ?? '') === '--recover') {
    CoreUpdater::recover();
    exit("Dosyalar geri yüklendi.\n");
}
$db = mysqlConnection(require dirname(__DIR__).'/config/database.php');
$policy = $db->query("SELECT value FROM options WHERE `key`='update.policy'")->fetchColumn();
if (! in_array($policy, ['all', 'security'], true)) {
    exit("Manuel kontrol etkin.\n");
}
$update = MetisStore::load('updates');
if (! isset($update['signed']) || ($policy === 'security' && $update['meta']['kind'] !== 'security')) {
    exit("Uygun sürüm yok.\n");
}
MetisStore::upgrade($db, $update['signed']);
echo 'Güncellendi: '.$update['version'].PHP_EOL;
