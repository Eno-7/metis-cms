<?php

declare(strict_types=1);
require_once __DIR__.'/archive.php';
header('Cache-Control: private, no-store');
$revealedPassword = null;
$period = $options['backups.period'] ?? 'off';
$archives = [];
try {
    if ($_POST) {
        $lock = vaultLock();
        $operation = $_POST['operation'] ?? '';
        $backupName = (string) ($_POST['archive'] ?? '');
        if ($operation === 'schedule') {
            $period = $_POST['period'] ?? 'off';
            teamRequire(in_array($period, ['off', 'daily', 'weekly'], true), 'Dönem geçersiz.');
            saveOption($db, 'backups.period', $period);
        } elseif ($operation === 'create') {
            vaultCreate($db, 'manual');
        } elseif ($operation === 'password') {
            teamRequire($identity['role_name'] === 'admin' && is_string($_POST['current'] ?? null)
                && password_verify($_POST['current'], $identity['password_hash']), 'Yönetici doğrulaması gerekli.');
            $zip = new ZipArchive;
            teamRequire($zip->open(vaultVerified($backupName), ZipArchive::RDONLY) === true, 'Arşiv okunamadı.');
            $encrypted = ($zip->statName('manifest.json')['encryption_method'] ?? 0) === ZipArchive::EM_AES_256;
            $zip->close();
            teamRequire($encrypted, 'Bu eski arşiv şifresizdir.');
            teamLog($db, 'Yedek parolası görüntülendi · '.$backupName);
            $revealedPassword = vaultPassword($backupName);
        } elseif ($operation === 'download') {
            $path = vaultVerified($backupName);
            teamLog($db, 'Yedek indirildi · '.$backupName);
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="'.$backupName.'.zip"');
            header('Cache-Control: private, no-store');
            readfile($path);
            exit;
        } elseif ($operation === 'restore') {
            teamRequire(isset($_POST['confirm']) && password_verify((string) ($_POST['current'] ?? ''), $identity['password_hash']), 'Yönetici parolası ve onay gerekli.');
            vaultRestore($db, $backupName);
            suiteClear();
            $_SESSION = [];
            session_destroy();
            header('Location: /admin', true, 303);
            exit;
        } else {
            throw new DomainException('Geçersiz işlem.');
        }
        if ($revealedPassword === null) {
            redirectTo('page=backups&saved=1');
        }
    }
} catch (Throwable $ex) {
    $error = $ex instanceof DomainException ? $ex->getMessage() : 'İşlem tamamlanamadı. Klasör izinlerini, disk alanını ve ZIP desteğini kontrol edin.';
}
try {
    $archives = array_reverse(glob(vaultDir().'/*.zip') ?: []);
} catch (Throwable) {
    $error = 'Yedek dizini açılamadı. config klasörü izinlerini kontrol edin.';
}
