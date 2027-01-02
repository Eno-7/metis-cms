<?php

declare(strict_types=1);

function installSite(array $settings, string $email, string $password, string $siteUrl): string
{
    $destination = dirname(__DIR__).'/config/database.php';
    $lock = fopen(dirname($destination).'/.setup.lock', 'c');
    if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB) || file_exists($destination)) {
        throw new InvalidArgumentException('Kurulum tamamlanmış veya başka bir kurulum devam ediyor.');
    }
    $db = mysqlConnection($settings);
    if ($db->query('SHOW TABLES')->fetchColumn() !== false) {
        throw new InvalidArgumentException('Bu veritabanında tablolar var. Boş bir veritabanı seçin.');
    }
    $temporary = tempnam(dirname($destination), 'setup-');
    if (! $temporary || dirname($temporary) !== dirname($destination)) {
        throw new RuntimeException;
    }
    $created = [];
    try {
        if (! chmod($temporary, 0600)) {
            throw new RuntimeException('Bağlantı dosyası korunamadı.');
        }
        $config = "<?php\nreturn ".var_export($settings, true).";\n";
        if (file_put_contents($temporary, $config) !== strlen($config)) {
            throw new RuntimeException;
        }
        foreach (explode(';', file_get_contents(__DIR__.'/schema.sql')) as $sql) {
            if (! trim($sql)) {
                continue;
            }
            if (! preg_match('/^CREATE TABLE ([a-z_]+) /', trim($sql), $match)) {
                throw new RuntimeException;
            }
            $db->exec($sql);
            $created[] = $match[1];
        }
        $db->beginTransaction();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $db->prepare('INSERT INTO options VALUES(?,?)')->execute(['theme', '-2']);
        $db->prepare('INSERT INTO administrators(email,password_hash) VALUES(?,?)')->execute([$email, $hash]);
        require_once __DIR__.'/pages.php';
        seedPages($db);
        $seo = ['name' => 'Metis', 'title' => 'Metis | Tasarım ve Yazılım', 'description' => 'Markalar için kurumsal kimlik, web tasarımı ve özel yazılım hizmetleri.', 'url' => $siteUrl];
        $db->prepare('REPLACE INTO options VALUES(?,?)')->execute(['seo', json_encode($seo, JSON_THROW_ON_ERROR)]);
        $db->commit();
        if (! rename($temporary, $destination)) {
            throw new RuntimeException;
        }

        return hash('sha256', $hash);
    } catch (Throwable $failure) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        foreach (array_reverse($created) as $table) {
            $db->exec("DROP TABLE `$table`");
        }
        throw $failure;
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
        fclose($lock);
    }
}
