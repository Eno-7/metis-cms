<?php

$tab = is_string($_GET['tab'] ?? null) && isset($tabs[$_GET['tab']]) ? $_GET['tab'] : 'brand';
$assets = $db->query('SELECT id,name FROM media ORDER BY id DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
if (! $_POST) {
    return;
}
try {
    $db->beginTransaction();
    if ($tab === 'contact') {
        require __DIR__.'/save-contact.php';
    } elseif ($tab === 'social') {
        require __DIR__.'/save-social.php';
    } elseif ($tab === 'languages') {
        $code = strtolower(trim($_POST['code'] ?? ''));
        $label = trim($_POST['label'] ?? '');
        if (isset($_POST['default']) && isset($languages[$_POST['default']])) {
            $defaultLang = $_POST['default'];
        } elseif (preg_match('/^[a-z]{2,3}(-[a-z0-9]{2,8})*$/D', $code) && $label !== '' && mb_strlen($label) <= 60) {
            $original = $_POST['original'] ?? '';
            if ($original !== '' && ($original !== $code || ! isset($languages[$code]))) {
                throw new InvalidArgumentException('Düzenlenen dilin kodu değiştirilemez.');
            }
            if ($original === '' && isset($languages[$code])) {
                throw new InvalidArgumentException('Bu dil kodu zaten kayıtlı. Adını değiştirmek için Düzenle seçeneğini kullanın.');
            }
            $languages[$code] = $label;
        } else {
            throw new InvalidArgumentException('Dil adını ve tr, en veya pt-BR gibi bir kod girin.');
        }
        saveOption($db, 'languages', json_encode($languages));
        saveOption($db, 'defaultLang', $defaultLang);
    } else {
        foreach ($tabs[$tab][2] as $key => $label) {
            $value = trim($_POST[$key] ?? '');
            if ($key === 'embed' && preg_match('~src=["\x27]([^"\x27]+)~i', $value, $match)) {
                $value = html_entity_decode($match[1], ENT_QUOTES);
            }
            if ($value !== '' && (
                mb_strlen($value) > 4096 ||
                (in_array($key, ['email', 'support']) && ! filter_var($value, FILTER_VALIDATE_EMAIL)) ||
                (($key === 'directions') && (! filter_var($value, FILTER_VALIDATE_URL) || ! str_starts_with($value, 'https://'))) ||
                ($key === 'embed' && ! preg_match('~^https://www\.google\.com/maps/embed[?/][^\s"<>]+$~D', $value)) ||
                ($key === 'whatsapp' && ! preg_match('/^[0-9+() -]{7,25}$/D', $value))
            )) {
                throw new InvalidArgumentException($label.' alanını kontrol edin.');
            }
            $site[$key] = $value;
        }
        if ($tab === 'brand') {
            foreach ($images as $key => $label) {
                $id = (int) ($_POST[$key] ?? 0);
                $upload = $_FILES[$key] ?? null;
                if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
                    $info = $upload['error'] === 0 && $upload['size'] <= 5242880 ? @getimagesize($upload['tmp_name']) : false;
                    if (! $info || ! in_array($info['mime'], ['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'image/vnd.microsoft.icon', 'image/x-icon'])) {
                        throw new InvalidArgumentException($label.' için geçerli bir görsel seçin (en fazla 5 MB).');
                    }
                    $db->prepare('INSERT INTO media(name,mime,data) VALUES(?,?,?)')->execute([$upload['name'], $info['mime'], file_get_contents($upload['tmp_name'])]);
                    $id = (int) $db->lastInsertId();
                } elseif ($id && ! isset($assets[$id])) {
                    throw new InvalidArgumentException('Görsel bulunamadı.');
                }
                $site[$key] = $id;
            }
        }
        saveOption($db, 'site', json_encode($site, JSON_THROW_ON_ERROR));
    }
    $db->commit();
    redirectTo('page=general&tab='.$tab.'&saved=1');
} catch (InvalidArgumentException $exception) {
    $db->rollBack();
    $error = $exception->getMessage();
}
