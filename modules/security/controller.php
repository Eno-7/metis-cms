<?php

declare(strict_types=1);
$uid = (int) $identity['id'];
$secure = $db->query('SELECT factor IS NOT NULL FROM team_access WHERE uid='.$uid)->fetchColumn();
$recoveryCode = $_SESSION['recoveryOnce'] ?? null;
unset($_SESSION['recoveryOnce']);
if ($_POST) {
    try {
        $action = $_POST['operation'] ?? '';
        if ($action === 'revoke') {
            $db->prepare('DELETE FROM team_sessions WHERE uid=? AND sid=? AND sid<>?')->execute([$uid, $_POST['sid'] ?? '', teamSid()]);
            teamLog($db, 'Diğer oturum sonlandırıldı');
        } else {
            teamRequire(password_verify((string) ($_POST['current'] ?? ''), $identity['password_hash']), 'Parolanızı kontrol edin.');
            if ($action === 'enable' && ! $secure) {
                $raw = $_SESSION['enroll'] ?? '';
                teamRequire(strlen($raw) === 20, 'Sayfayı yenileyin.');
                $tick = teamTick($raw, (string) ($_POST['code'] ?? ''));
                teamRequire($tick >= 0, 'Doğrulama kodunu ve cihaz saatini kontrol edin.');
                $rescue = bin2hex(random_bytes(12));
                $db->prepare('UPDATE team_access SET factor=?,last_tick=?,recovery=? WHERE uid=?')->execute([teamSecret($raw), $tick, password_hash($rescue, PASSWORD_DEFAULT), $uid]);
                $_SESSION['recoveryOnce'] = $rescue;
                unset($_SESSION['enroll']);
                teamLog($db, 'İki aşamalı doğrulama açıldı');
            } elseif ($action === 'disable' && $secure) {
                $info = $db->query('SELECT uid AS id,factor,recovery FROM team_access WHERE uid='.$uid)->fetch();
                teamRequire(teamVerify($db, $info, (string) ($_POST['code'] ?? '')) || (! $info['recovery'] && ! empty($_SESSION['recovered'])), 'Doğrulama kodunu kontrol edin.');
                $db->exec('UPDATE team_access SET factor=NULL,recovery=NULL,last_tick=-1 WHERE uid='.$uid);
                unset($_SESSION['recovered']);
                teamLog($db, 'İki aşamalı doğrulama kapatıldı');
            } else {
                throw new DomainException('Geçersiz işlem.');
            }
            $db->prepare('DELETE FROM team_sessions WHERE uid=? AND sid<>?')->execute([$uid, teamSid()]);
        }
        redirectTo('page=security&saved=1');
    } catch (DomainException $ex) {
        $error = $ex->getMessage();
    }
}
if (! $secure) {
    $_SESSION['enroll'] ??= random_bytes(20);
}
$sessions = $db->query('SELECT * FROM team_sessions WHERE uid='.$uid.' AND seen>UNIX_TIMESTAMP()-7200 ORDER BY seen DESC')->fetchAll();
$events = teamAllowed('users') ? $db->query('SELECT * FROM team_audit ORDER BY id DESC LIMIT 100')->fetchAll() : [];
