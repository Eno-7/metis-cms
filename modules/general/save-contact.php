<?php

$id = $_POST['account'] ?? '';
$action = $_POST['action'] ?? '';
if (! is_string($id) || ($id !== '' && ! isset($contacts[$id]))) {
    throw new InvalidArgumentException('Kayıt bulunamadı.');
}
if ($action === 'save') {
    $type = filter_input(INPUT_POST, 'platform') ?: '';
    $label = trim(filter_input(INPUT_POST, 'label') ?? '');
    $value = trim(filter_input(INPUT_POST, 'url') ?? '');
    if (! isset($contactTypes[$type]) || ! $label || ! $value || mb_strlen($label) > 100 || mb_strlen($value) > 2048 ||
        (in_array($type, ['email', 'support']) && ! filter_var($value, FILTER_VALIDATE_EMAIL)) ||
        (in_array($type, ['mobile', 'phone', 'fax', 'whatsapp']) && ! preg_match('/^(?=.*[0-9])[0-9+() .-]{3,32}$/D', $value))) {
        throw new InvalidArgumentException('Başlık ve değeri seçilen türe göre kontrol edin.');
    }
    $contacts[$id ?: bin2hex(random_bytes(10))] = compact('type', 'label', 'value') + ['active' => isset($_POST['active'])];
} elseif ($id && $action === 'toggle') {
    $contacts[$id]['active'] = ! $contacts[$id]['active'];
} elseif ($id && $action === 'delete') {
    unset($contacts[$id]);
} else {
    throw new InvalidArgumentException('Geçersiz işlem.');
}
foreach (array_keys($tabs['contact'][2]) as $key) {
    unset($site[$key]);
}
$site['contacts'] = $contacts;
saveOption($db, 'site', json_encode($site, JSON_THROW_ON_ERROR));
