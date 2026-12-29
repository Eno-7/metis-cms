<?php

$setup = false;
if (isset($_POST['login'])) {
    $lookup = $db->prepare('SELECT *,locked_until>UTC_TIMESTAMP() AS blocked FROM administrators WHERE email=?');
    $lookup->execute([trim($_POST['email'] ?? '')]);
    $admin = $lookup->fetch();
    if ($admin && ! $admin['blocked'] && password_verify((string) ($_POST['adminPassword'] ?? ''), $admin['password_hash']) && strcasecmp(trim($_POST['email'] ?? ''), $admin['email']) === 0) {
        $db->prepare('UPDATE administrators SET failures=0,locked_until=NULL WHERE id=?')->execute([$admin['id']]);
        session_regenerate_id(true);
        $_SESSION = ['authStamp' => hash('sha256', $admin['password_hash']), 'admin' => $admin['email'], 'seen' => time()];
        header('Location: /?page=dashboard', true, 303);
        exit;
    }
    if ($admin && ! $admin['blocked']) {
        $db->prepare('UPDATE administrators SET locked_until=IF(failures>=4,UTC_TIMESTAMP()+INTERVAL 2 MINUTE,NULL),failures=MOD(failures+1,5) WHERE id=?')->execute([$admin['id']]);
    }
    $error = 'Giriş yapılamadı. Beş hatalı denemeden sonra iki dakika bekleyin.';
}
require __DIR__.'/screen.php';
exit;
