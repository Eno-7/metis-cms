<?php

declare(strict_types=1);
$scopes = ['media' => 'Medya', 'comments' => 'Yorumlar', 'slider' => 'Slider', 'forms' => 'Form mesajları', 'translations' => 'Çeviriler'];
foreach ($types as $code => $name) {
    $scopes['content:'.$code] = $name;
}
$teamId = (int) ($_GET['id'] ?? 0);
$teamQuery = 'SELECT a.id,a.email,t.role_name,t.enabled,t.grants_json,t.factor IS NOT NULL AS secured FROM administrators a JOIN team_access t ON a.id=t.uid';
$member = ['email' => '', 'role_name' => 'author', 'enabled' => 1, 'grants_json' => null];
if ($teamId) {
    $member = $db->query($teamQuery.' WHERE a.id='.$teamId)->fetch();
    if (! $member) {
        http_response_code(404);
        exit('Hesap bulunamadı.');
    }
}
if ($_POST) {
    try {
        teamRequire($teamId !== (int) $identity['id'], 'Kendi hesabınız için Hesabım ve Güvenlik menülerini kullanın.');
        teamRequire(password_verify((string) ($_POST['current'] ?? ''), $identity['password_hash']), 'Yönetici parolası yanlış.');
        $email = trim((string) ($_POST['address'] ?? ''));
        $role = $_POST['role'] ?? '';
        $pass = (string) ($_POST['newpass'] ?? '');
        $activeUser = (int) isset($_POST['enabled']);
        teamRequire(isset(TEAM_ROLES[$role]) && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 190, 'Rol ve e-postayı kontrol edin.');
        teamRequire(($teamId && $pass === '') || (mb_strlen($pass) >= 12 && strlen($pass) <= 72 && ! str_contains($pass, "\0")), 'Parola en az 12 karakter ve en çok 72 bayt olmalı.');
        $grants = [];
        if ($role !== 'admin' && isset($_POST['custom'])) {
            foreach ($scopes as $code => $name) {
                $ops = array_values(array_intersect(array_keys(TEAM_OPS), array_keys($_POST['permissions'][$code] ?? [])));
                $grants[$code] = in_array('read', $ops, true) ? $ops : [];
            }
        }
        $db->beginTransaction();
        $admins = $db->query("SELECT uid FROM team_access WHERE role_name='admin' AND enabled=1 FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
        teamRequire(in_array($identity['id'], $admins), 'Yönetici erişimi sona erdi.');
        if ($teamId) {
            $db->prepare('UPDATE administrators SET email=?,password_hash=COALESCE(?,password_hash),failures=0,locked_until=NULL WHERE id=?')->execute([$email, $pass === '' ? null : password_hash($pass, PASSWORD_DEFAULT), $teamId]);
            $db->prepare('DELETE FROM team_sessions WHERE uid=?')->execute([$teamId]);
        } else {
            $db->prepare('INSERT INTO administrators(email,password_hash) VALUES(?,?)')->execute([$email, password_hash($pass, PASSWORD_DEFAULT)]);
            $teamId = (int) $db->lastInsertId();
        }
        $db->prepare('INSERT INTO team_access(uid,role_name,enabled,grants_json) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE role_name=?,enabled=?,grants_json=?')->execute([$teamId, $role, $activeUser, json_encode($grants), $role, $activeUser, json_encode($grants)]);
        teamLog($db, 'Hesap #'.$teamId.' · '.TEAM_ROLES[$role].($activeUser ? ' etkin' : ' pasif'));
        $db->commit();
        redirectTo('page=users&saved=1');
    } catch (Throwable $ex) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $error = $ex instanceof DomainException ? $ex->getMessage() : 'Hesap kaydedilemedi. E-posta kullanımda olabilir.';
    }
}
$members = $db->query($teamQuery.' ORDER BY a.id')->fetchAll();
