<?php

require $root.'/database/install.php';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
if (! preg_match('/^[a-z0-9.-]+(:[0-9]+)?$/iD', $host)) {
    exit('Geçersiz alan adı.');
}
$siteUrl = ($https ? 'https://' : 'http://').$host.'/';
$fields = ['host' => 'localhost', 'port' => '3306', 'database' => '', 'user' => '', 'email' => ''];
foreach ($fields as $field => $value) {
    $fields[$field] = trim((string) (filter_input(INPUT_POST, $field) ?? $value));
}
$missing = [];
foreach (['pdo_mysql', 'mbstring', 'dom', 'fileinfo', 'zip', 'sodium'] as $extension) {
    if (! extension_loaded($extension)) {
        $missing[] = $extension;
    }
}
if (! is_writable($root.'/config')) {
    $missing[] = 'config yazma izni';
}
if (! is_writable($root.'/content/themes')) {
    $missing[] = 'content/themes yazma izni';
}
if (PHP_VERSION_ID < 80300) {
    $missing[] = 'PHP 8.3+';
}
$zipWarning = ! class_exists(ZipArchive::class) || ! method_exists(ZipArchive::class, 'isEncryptionMethodSupported')
    || ! ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256)
    || ! ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256, false);
$requireKey = is_file($root.'/config/setup.hash');
if ($_POST && ! $missing) {
    foreach (['setupKey', 'password', 'adminPassword', 'confirm'] as $key) {
        if (isset($_POST[$key]) && ! is_string($_POST[$key])) {
            http_response_code(400);
            exit('Kurulum formu geçersiz.');
        }
    }
    try {
        if ($requireKey && ! hash_equals(trim(file_get_contents($root.'/config/setup.hash')), hash('sha256', trim($_POST['setupKey'] ?? '')))) {
            throw new InvalidArgumentException('Kurulum anahtarı geçersiz.');
        }
        if (! preg_match('/^[a-z0-9.:-]+$/iD', $fields['host']) || ! preg_match('/^[a-z0-9_$-]+$/iD', $fields['database']) || ! filter_var($fields['port'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]) || $fields['user'] === '') {
            throw new InvalidArgumentException('Sunucu, port, veritabanı ve kullanıcı bilgilerini kontrol edin.');
        }
        $password = $_POST['adminPassword'] ?? '';
        if (! filter_var($fields['email'], FILTER_VALIDATE_EMAIL) || strlen($fields['email']) > 190 || mb_strlen($password) < 12 || strlen($password) > 72 || $password !== ($_POST['confirm'] ?? '')) {
            throw new InvalidArgumentException('Geçerli e-posta ve aynı yönetici parolasını iki kez girin. Parola en az 12 karakter, en fazla 72 bayt olmalı.');
        }
        $settings = array_diff_key($fields, ['email' => true]) + ['password' => $_POST['password'] ?? ''];
        installSite($settings, $fields['email'], $password, $siteUrl);
        if ($requireKey && ! @unlink($root.'/config/setup.hash')) {
            error_log('Metis CMS: Kurulum anahtarı silinemedi.');
        }
        require_once $root.'/modules/security/access.php';
        $db = mysqlConnection($settings);
        teamSchema($db);
        $firstAdmin = $db->query('SELECT id,email,password_hash FROM administrators ORDER BY id LIMIT 1')->fetch();
        teamSession($db, $firstAdmin);
        header('Location: /?page=dashboard&installed=1', true, 303);
        exit;
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        $error = match ((int) ($exception->errorInfo[1] ?? 0)) {
            1045,1044 => 'MySQL erişimi reddetti. Kullanıcı, parola ve veritabanı yetkilerini kontrol edin.',
            1049 => 'Veritabanı bulunamadı. Hosting panelinde oluşturduğunuz tam adı girin.',
            2002,2003,2005 => 'MySQL sunucusuna ulaşılamadı. Sunucu ve portu kontrol edin.',
            default => 'MySQL kurulumu tamamlanamadı. Tablo oluşturma izinlerini ve sunucu ayarlarını kontrol edin.'
        };
    } catch (Throwable $exception) {
        $error = 'Kurulum tamamlanamadı. config yazma iznini ve kurulum dosyalarını kontrol edin.';
    }
}
$setup = true;
require __DIR__.'/screen.php';
exit;
