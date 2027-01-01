<?php

declare(strict_types=1);
require_once __DIR__.'/archive.php';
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
        redirectTo('page=backups&saved=1');
    }
} catch (Throwable $ex) {
    $error = $ex instanceof DomainException ? $ex->getMessage() : 'İşlem tamamlanamadı. Klasör izinlerini, disk alanını ve ZIP desteğini kontrol edin.';
}
$archives = array_reverse(glob(vaultDir().'/*.zip') ?: []);
