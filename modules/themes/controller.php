<?php

require_once __DIR__.'/lifecycle.php';
if (isset($_POST['removeTheme']) || isset($_FILES['zip']) || isset($_POST['theme']) || isset($_POST['source']) || isset($_POST['importContent'])) {
    try {
        $themeLock = themeWriteLock($root.'/content/themes');
        $designs = array_filter($designs, static fn ($id) => $id > 0, ARRAY_FILTER_USE_KEY) + directoryThemes($root);
        $active = (int) ($db->query("SELECT value FROM options WHERE `key`='theme'")->fetchColumn() ?: $active);
        if (isset($_POST['removeTheme'])) {
            $removeId = filter_var($_POST['removeTheme'], FILTER_VALIDATE_INT);
            if (! $removeId || ($_POST['confirmRemoval'] ?? '') !== 'yes') {
                throw new RuntimeException('Tema silme işlemini doğrulayın.');
            }
            removeInstalledTheme($db, $root.'/content/themes', $removeId, $designs, $active);
            redirectTo('page=themes&removed=1');
        }
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
        unset($_POST['source'], $_POST['theme'], $_POST['importContent'], $_FILES['zip']);
    }
}
$choices = $designs + ($active === 0 ? [0 => ['name' => 'Klasik']] : []);
$chosen = (int) ($_GET['design'] ?? $active);
if (! isset($choices[$chosen])) {
    $chosen = -2;
}
[$directory,$files] = siteFiles($chosen, $designs[$chosen] ?? null);
$path = $_GET['file'] ?? 'home.tpl';
if (! is_string($path) || ! isset($files[$path])) {
    $path = 'home.tpl';
}
$target = $directory.'/'.$path;
$editorUrl = 'page=themes&design='.$chosen.'&file='.rawurlencode($path);
if ((isset($_GET['demo']) || isset($_POST['importContent'])) && isset($designs[$chosen]['directory']) && (string) $chosen === ($_GET['design'] ?? '') && is_file($directory.'/content.json')) {
    require __DIR__.'/import-content.php';

    return;
}
if (isset($_POST['source'])) {
    try {
        $source = isset($_POST['restore']) && is_file($target.'.prev') ? file_get_contents($target.'.prev') : $_POST['source'];
        checkTemplate($path, $source, $chosen < 0);
        if (($_POST['revision'] ?? '') !== hash('sha256', $files[$path])) {
            throw new InvalidArgumentException('Dosya başka bir sekmede değişmiş. Kendi metninizi kopyalayıp sayfayı yenileyin.');
        }
        if (! is_dir(dirname($target)) && ! mkdir(dirname($target), 0755, true)) {
            throw new RuntimeException;
        }
        $tmp = tempnam(dirname($target), 'edit-');
        if (! $tmp || file_put_contents($tmp, $source) !== strlen($source) || file_put_contents($target.'.prev', $files[$path], LOCK_EX) === false || ! rename($tmp, $target)) {
            throw new RuntimeException;
        }
        redirectTo($editorUrl.'&saved=1');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (RuntimeException $exception) {
        $error = 'Dosya yazılamadı. Tema klasörünün izinlerini kontrol edin.';
    }
}

if (isset($_POST['theme'], $choices[$_POST['theme']])) {
    $chosen = (int) $_POST['theme'];
    $directory = $choices[$chosen]['directory'] ?? null;
    if ($directory && is_file($directory.'/functions.php') && ! password_verify((string) ($_POST['themePassword'] ?? ''), $identity['password_hash'])) {
        $error = 'PHP içeren temayı etkinleştirmek için mevcut yönetici parolanızı girin.';

        return;
    }
    try {
        $db->beginTransaction();
        if (! empty($choices[$chosen]['contentTypes'])) {
            require_once __DIR__.'/content-types.php';
            [$registered, $activated] = themeContentTypes($choices[$chosen], $catalog, $custom, $enabled);
            saveOption($db, 'custom', json_encode($registered, JSON_THROW_ON_ERROR));
            saveOption($db, 'enabled', json_encode($activated, JSON_THROW_ON_ERROR));
        }
        saveOption($db, 'theme', (string) $chosen);
        $db->commit();
        redirectTo('page=themes&activated=1');
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $error = 'Tema etkinleştirilemedi. Paket içeriğini kontrol edin.';
    }
}
if (isset($_FILES['zip'])) {
    $file = $_FILES['zip'];
    $zip = new ZipArchive;
    try {
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 16777216 || $zip->open($file['tmp_name']) !== true || $zip->numFiles > 1000) {
            throw new RuntimeException;
        }
        if ($zip->numFiles !== 3) {
            require_once __DIR__.'/upload.php';
            $uploaded = installTheme($zip, $root.'/content/themes', $designs);
            redirectTo('page=themes&uploaded='.$uploaded);
        }
        $entry = $zip->locateName('home.tpl') !== false ? 'home.tpl' : 'index.html';
        foreach (['theme.json', $entry, 'style.css'] as $part) {
            $info = $zip->statName($part);
            if (! $info || $info['size'] > 256000) {
                throw new RuntimeException;
            }
            $package[$part] = $zip->getFromName($part, 256001);
            if (! $package[$part] || ! mb_check_encoding($package[$part], 'UTF-8')) {
                throw new RuntimeException;
            }
        }
        $name = json_decode($package['theme.json'], true)['name'] ?? '';
        $html = cleanHtml($package[$entry]);
        $css = $package['style.css'];
        if (! is_string($name) || ! trim($name) || mb_strlen($name) > 80 || ! str_contains($html, '{{content}}') || preg_match('/[<>@]|url\s*\(/i', $css)) {
            throw new RuntimeException;
        }
        foreach ($designs as $known) {
            if (mb_strtolower(trim($known['name'])) === mb_strtolower(trim($name))) {
                throw new InvalidArgumentException('Bu isimde bir tema zaten kurulu.');
            }
        }
        $db->prepare('INSERT INTO designs(name,html,css) VALUES (?,?,?)')->execute([$name, $html, $css]);
        redirectTo('page=themes&uploaded='.$db->lastInsertId());
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (RuntimeException $exception) {
        $error = 'Tema kurulamadı. Paket yapısını, boyutunu ve tema adının benzersiz olduğunu kontrol edin.';
    }
}
