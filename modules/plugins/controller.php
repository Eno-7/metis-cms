<?php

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
    redirectTo('page=plugins');
}
