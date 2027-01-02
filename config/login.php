<?php

$setup = false;
require_once __DIR__.'/../modules/security/access.php';
teamSchema($db);
if (isset($_POST['login'])) {
    if (! is_string($_POST['email'] ?? '') || ! is_string($_POST['adminPassword'] ?? '') || ! is_string($_POST['otp'] ?? '')) {
        http_response_code(400);
        exit('Giriş formu geçersiz.');
    }
    $lookup = $db->prepare('SELECT a.*,t.enabled,t.factor,t.recovery,a.locked_until>UTC_TIMESTAMP() AS blocked FROM administrators a JOIN team_access t ON a.id=t.uid WHERE a.email=?');
    $lookup->execute([trim($_POST['email'] ?? '')]);
    $admin = $lookup->fetch();
    if ($admin && $admin['enabled'] && ! $admin['blocked'] && password_verify((string) ($_POST['adminPassword'] ?? ''), $admin['password_hash']) && strcasecmp(trim($_POST['email'] ?? ''), $admin['email']) === 0 && teamVerify($db, $admin, trim((string) ($_POST['otp'] ?? '')))) {
        $db->prepare('UPDATE administrators SET failures=0,locked_until=NULL WHERE id=?')->execute([$admin['id']]);
        teamSession($db, $admin);
        if ($admin['factor'] && strlen(trim((string) $_POST['otp'])) === 24) {
            $_SESSION['recovered'] = true;
            header('Location: /?page=security', true, 303);
            exit;
        }
        header('Location: /?page=dashboard', true, 303);
        exit;
    }
    if ($admin && ! $admin['blocked']) {
        $db->prepare('UPDATE administrators SET locked_until=IF(failures>=4,UTC_TIMESTAMP()+INTERVAL 2 MINUTE,NULL),failures=MOD(failures+1,5) WHERE id=?')->execute([$admin['id']]);
    }
    teamLog($db, 'Başarısız giriş', is_string($_POST['email'] ?? null) ? mb_scrub($_POST['email']) : '');
    $error = 'Giriş yapılamadı. Beş hatalı denemeden sonra iki dakika bekleyin.';
}
require __DIR__.'/screen.php';
exit;
