<?php

$action = $_POST['action'] ?? '';
$id = $_POST['account'] ?? '';
if (! is_string($id) || ($id !== '' && ! isset($accounts[$id]))) {
    throw new InvalidArgumentException('Hesap bulunamadı.');
}
if ($action === 'save') {
    $platform = trim($_POST['platform'] ?? '');
    $label = trim($_POST['label'] ?? '');
    $url = trim($_POST['url'] ?? '');
    if ($platform === '' || mb_strlen($platform) > 60 || mb_strlen($label) > 100) {
        throw new InvalidArgumentException('Platform ve hesap adını kontrol edin.');
    }
    if (! filter_var($url, FILTER_VALIDATE_URL) || strtolower(parse_url($url, PHP_URL_SCHEME) ?? '') !== 'https' || parse_url($url, PHP_URL_USER) !== null || strlen($url) > 2048) {
        throw new InvalidArgumentException('https:// ile başlayan geçerli bir profil bağlantısı girin.');
    }
    foreach ($accounts as $key => $existing) {
        if ($key !== $id && rtrim($existing['url'], '/') === rtrim($url, '/')) {
            throw new InvalidArgumentException('Bu bağlantı zaten kayıtlı.');
        }
    }
    $id = $id !== '' ? $id : bin2hex(random_bytes(10));
    $accounts[$id] = ['platform' => $platform, 'label' => $label, 'url' => $url, 'active' => isset($_POST['active'])];
} elseif ($id !== '' && $action === 'toggle') {
    $accounts[$id]['active'] = ! $accounts[$id]['active'];
} elseif ($id !== '' && $action === 'delete') {
    unset($accounts[$id]);
} else {
    throw new InvalidArgumentException('Geçersiz işlem.');
}
$site['socialAccounts'] = $accounts;
foreach (array_keys($networks) as $network) {
    unset($site[$network]);
}
saveOption($db, 'site', json_encode($site, JSON_THROW_ON_ERROR));
