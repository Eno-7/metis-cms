<?php

declare(strict_types=1);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (! is_string($_POST['token'] ?? null) || ! hash_equals($_SESSION['token'], $_POST['token'])) {
        http_response_code(403);
        exit('Geçersiz oturum.');
    }
    foreach (['name' => 100, 'title' => 180, 'description' => 500, 'url' => 2048] as $key => $limit) {
        $value = $_POST[$key] ?? '';
        if (! is_string($value) || ! mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > $limit) {
            $error = 'Geçersiz alan uzunluğu.';
            break;
        }
        $seo[$key] = trim($value);
    }
    if ($seo['name'] === '' || ! filter_var($seo['url'], FILTER_VALIDATE_URL) || ! in_array(parse_url($seo['url'], PHP_URL_SCHEME), ['https', 'http'], true) || array_diff(array_keys(parse_url($seo['url'])), ['scheme', 'host', 'port', 'path']) || ! in_array(parse_url($seo['url'], PHP_URL_PATH), [null, '/'], true)) {
        $error = 'Site adını ve alan adını https://ornek.com/ biçiminde girin.';
    }
    if (! isset($error)) {
        saveOption($db, 'seo', json_encode($seo, JSON_THROW_ON_ERROR));
        redirectTo('page=seo&saved=1');
    }
}
