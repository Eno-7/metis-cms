<?php

declare(strict_types=1);
ini_set('display_errors', '0');
if (is_file(__DIR__.'/.updates/maintenance')) {
    http_response_code(503);
    header('Retry-After: 60');
    exit('Metis CMS bakımda. Lütfen biraz sonra tekrar deneyin.');
}
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: SAMEORIGIN');
$https = ! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
if (! $https && ! $local) {
    http_response_code(403);
    exit('Lütfen siteyi HTTPS ile açın.');
}
session_name('mor'.substr(hash('sha256', __DIR__), 0, 12));
if (! session_start(['use_only_cookies' => true, 'use_strict_mode' => true, 'cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'cookie_secure' => $https])) {
    http_response_code(503);
    exit('Oturum açılamadı. PHP oturum dizininin yazma iznini kontrol edin.');
}
$_SESSION['token'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (! is_string($_POST['token'] ?? null) || ! hash_equals($_SESSION['token'], $_POST['token']))) {
    http_response_code(403);
    exit('Geçersiz oturum. Sayfayı yenileyin.');
}
require __DIR__.'/mysql.php';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (! is_file(__DIR__.'/database.php')) {
    if (! $local && ! is_file(__DIR__.'/setup.hash')) {
        http_response_code(403);
        exit('Hosting kurulum paketini kullanın.');
    }
    if ($path !== '/install') {
        header('Location: /install');
        exit;
    }
    require __DIR__.'/setup.php';
}
if ($path === '/install') {
    http_response_code(403);
    exit('Kurulum tamamlandı ve kilitlendi.');
}
try {
    $db = mysqlConnection(require __DIR__.'/database.php');
} catch (Throwable $exception) {
    http_response_code(503);
    exit('Veritabanına bağlanılamadı. Kurulum kilitli.');
}
if (is_file(__DIR__.'/setup.hash') && ! is_link(__DIR__.'/setup.hash') && ! @unlink(__DIR__.'/setup.hash')) {
    error_log('Metis CMS: Kurulum anahtarı kaldırılamadı. config dizini izinlerini kontrol edin.');
}
if ($path === '/index.php' && in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true) && ! $_GET) {
    header('Location: /', true, 301);
    exit;
}
if ($path === '/admin' || $path === '/admin/') {
    header('Location: /?page=dashboard');
    exit;
}
if ($path === '/' && ! isset($_GET['page']) && ! isset($_GET['slug']) && ! isset($_GET['media']) && ! isset($_GET['bundle'])) {
    $_GET['preview'] = 1;
}
require_once $root.'/modules/security/access.php';
if (isset($_SESSION['admin']) || isset($_GET['page']) || isset($_POST['login'])) {
    teamSchema($db);
}
$identity = isset($_SESSION['admin']) ? teamRestore($db) : false;
$isAdmin = (bool) $identity;
if (! $isAdmin) {
    unset($_SESSION['admin'],$_SESSION['authStamp'],$_SESSION['sessionKey']);
}
if ($isAdmin && ! teamAllowed('themes') && (isset($_POST['draftFile']) || isset($_GET['design']) || str_starts_with($path, '/onizleme/'))) {
    teamDeny($db, 'themes');
}
if ($isAdmin && isset($_POST['logout'])) {
    $db->prepare('DELETE FROM team_sessions WHERE sid=?')->execute([teamSid()]);
    teamLog($db, 'Oturum kapatıldı');
}
if (isset($_POST['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: /admin', true, 303);
    exit;
}
if (! $isAdmin && (isset($_GET['page']) || isset($_POST['draftFile']) || $path === '/index.php')) {
    require __DIR__.'/login.php';
}
