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
if (($argv[1] ?? '') === '--plugins') {
    require dirname(__DIR__).'/modules/plugins/runtime.php';
    $registry = json_decode($db->query("SELECT value FROM options WHERE `key`='plugins.registry'")->fetchColumn() ?: '{}', true, 32, JSON_THROW_ON_ERROR);
    require_once dirname(__DIR__).'/modules/security/access.php';
    $options = $db->query('SELECT `key`,value FROM options')->fetchAll(PDO::FETCH_KEY_PAIR);
    $registry = array_diff_key($registry, MetisStore::blockedPlugins($db, true));
    $plugins = new PluginRuntime($db, new PluginPackages($db, dirname(__DIR__).'/content/plugins'), $registry);
    $plugins->hook('cron', time());
    exit;
}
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
