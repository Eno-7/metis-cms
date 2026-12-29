<?php

declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__.'/version.php';
require __DIR__.'/release.php';
if ($argc !== 6) {
    exit("php core/build-release.php <önceki sürüm> <normal|security> <notlar> <anahtar dosyası> <çıktı dizini>\n");
}
[, $previous,$kind,$notes,$key,$output] = $argv;
if (! preg_match('/^\d+\.\d+\.\d+$/D', $previous) || ! version_compare($previous, METIS_VERSION, '<') || ! is_dir($output)) {
    throw new RuntimeException('Önceki sürüm veya dizin hatalı.');
}
$output = realpath($output).'/metis-'.METIS_VERSION;
$secret = file_get_contents($key);
if (! hash_equals(MetisRelease::KEY, bin2hex(sodium_crypto_sign_publickey_from_secretkey($secret)))) {
    throw new RuntimeException('Anahtar eşleşmedi.');
}
chdir(dirname(__DIR__));
exec('git ls-files', $paths, $status);
if ($status || ! in_array('core/release.php', $paths, true)) {
    throw new RuntimeException('Önce kaynak dosyalarını Git dizinine ekleyin.');
}
$zip = new ZipArchive;
if ($zip->open($output.'.zip', ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
    throw new RuntimeException('Çıktı dosyası zaten var veya yazılamıyor.');
}
$hashes = [];
foreach ($paths as $path) {
    if (in_array($path, ['core/build-release.php', 'CHANGELOG.md', '.gitignore', 'README.md'], true) || str_starts_with($path, '.idea/') || str_starts_with($path, 'tests/')) {
        continue;
    }
    if (! preg_match('~^(?:\.htaccess|(?:core|index)\.php|(?:admin|modules|core)/.+|public/(?:assets/.+|index.php|\.htaccess)|themes/\.htaccess|themes/(?:default|mediamor)/.+|config/(?:\.htaccess|(?:bootstrap|mysql|login|setup|screen)\.php)|content/(?:themes/)?\.htaccess|database/(?:\.htaccess|install\.php|pages\.php|schema\.sql))$~D', $path) || preg_match('~(?:^|/)(?:portal|community|releases|\.env)(?:/|$)|\.(?:key|pem|log|prev)$~i', $path) || ! is_file($path) || is_link($path)) {
        throw new RuntimeException('Paket dışı dosya '.$path);
    }
    $bytes = file_get_contents($path);
    if (! $zip->addFromString($path, $bytes)) {
        throw new RuntimeException($path);
    }
    if (! str_starts_with($path, 'content/') && ! str_starts_with($path, 'themes/default/')) {
        $hashes[$path] = hash('sha256', $bytes);
    }
}
$zip->addFromString('core/managed.json', json_encode($hashes, JSON_THROW_ON_ERROR));
if (! $zip->close()) {
    throw new RuntimeException('Arşiv hatası');
}
$payload = json_encode(['product' => 'metis-cms', 'version' => METIS_VERSION, 'from' => $previous, 'kind' => $kind, 'php' => '8.3.0', 'notes' => $notes, 'sha256' => hash_file('sha256', $output.'.zip'), 'size' => filesize($output.'.zip')], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
$signed = ['payload' => $payload, 'signature' => bin2hex(sodium_crypto_sign_detached($payload, $secret))];
sodium_memzero($secret);
MetisRelease::verify($signed);
if ($zip->open($output.'-release.zip', ZipArchive::CREATE | ZipArchive::EXCL) !== true || ! $zip->addFromString('manifest.json', json_encode($signed, JSON_THROW_ON_ERROR)) || ! $zip->addFile($output.'.zip', 'core.zip') || ! $zip->close()) {
    throw new RuntimeException('Yayın paketi yazılamadı.');
}
echo $output."-release.zip\n";
