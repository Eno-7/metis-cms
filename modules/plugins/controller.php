<?php

$pluginError = null;
if (isset($_POST['operation'])) {
    try {
        $action = $_POST['operation'];
        $file = null;
        if ($action === 'install') {
            $upload = $_FILES['package'] ?? [];
            if (($upload['error'] ?? 1) !== UPLOAD_ERR_OK || ! is_uploaded_file($upload['tmp_name'])) {
                throw new RuntimeException('ZIP yüklenemedi. Sunucu yükleme sınırını kontrol edin.');
            }
            $file = $upload['tmp_name'];
        }
        $packages->change($action, $_POST['slug'] ?? '', $file);
        redirectTo('page=plugins&done=1');
    } catch (Throwable $exception) {
        $pluginError = get_class($exception) === RuntimeException::class ? $exception->getMessage() : 'İşlem tamamlanamadı. Sunucu kayıtlarını kontrol edin.';
        error_log($exception->getMessage());
    }

    return;
}
if (is_string($_GET['manage'] ?? null) && $extensions->hasAdmin($_GET['manage'])) {
    $managed = $_GET['manage'];
    $current['title'] = $registry[$managed]['name'];
    $pluginOutput = $extensions->admin($managed);

    return;
}
if (isset($_POST['checkUpdates'])) {
    return;
}
if ($_POST) {
    if (isset($_POST['toggle']) && isset($catalog[$_POST['toggle']])) {
        $key = $_POST['toggle'];
        $enabled = in_array($key, $enabled, true) ? array_diff($enabled, [$key]) : array_merge($enabled, [$key]);
    } elseif (isset($_POST['custom'])) {
        $label = trim($_POST['custom']);
        if (! preg_match('/^[\p{L}\p{N} .-]{2,40}$/uD', $label) || in_array($label, array_merge($catalog, $types), true)) {
            $error = 'Benzersiz bir ad girin. Harf, rakam, boşluk, nokta ve tire kullanılabilir.';

            return;
        }
        $key = 'custom_'.bin2hex(random_bytes(6));
        $custom[$key] = $label;
        saveOption($db, 'custom', json_encode($custom));
        $enabled[] = $key;
    }
    saveOption($db, 'enabled', json_encode(array_values($enabled)));
    redirectTo('page=plugins&tab=content');
}
