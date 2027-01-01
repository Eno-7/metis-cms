<?php

if ($_POST) {
    $password = $_POST['password'] ?? '';
    if (! password_verify($_POST['current'] ?? '', $identity['password_hash'])) {
        $error = 'Mevcut parolanız hatalı.';
    } elseif (mb_strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Yeni parola en az 12 karakter ve en fazla 72 bayt olmalı.';
    } elseif ($password !== ($_POST['confirm'] ?? '')) {
        $error = 'Yeni parolalar eşleşmiyor.';
    } elseif (password_verify($password, $identity['password_hash'])) {
        $error = 'Mevcut parolanızdan farklı bir parola seçin.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $change = $db->prepare('UPDATE administrators SET password_hash=?,failures=0,locked_until=NULL WHERE id=? AND password_hash=?');
        $change->execute([$hash, $identity['id'], $identity['password_hash']]);
        if ($change->rowCount() === 1) {
            $db->prepare('DELETE FROM team_sessions WHERE uid=?')->execute([$identity['id']]);
            $identity['password_hash'] = $hash;
            teamSession($db, $identity);
            redirectTo('page=account&saved=1');
        }
        $error = 'Hesap değişti. Tekrar giriş yapın.';
    }
}
