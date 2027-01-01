<?php
declare(strict_types=1);
function suiteForm(string $slug, array $form): never
{
    global $db,$extensions,$isAdmin;
    $nonce = base64_encode(random_bytes(18));
    require_once dirname(__DIR__).'/plugins/site-head.php';
    $tags = metisSiteHead($extensions, $nonce, $isAdmin, "default-src 'none'; style-src 'self'; frame-ancestors 'self'; form-action 'self'; base-uri 'none'");
    $fields = [['Ad soyad', 'text', true, []], ['E-posta', 'email', true, []], ...$form['fields']];
    $done = ! empty($_SESSION['formDone'][$slug]);
    unset($_SESSION['formDone'][$slug]);
    $error = '';
    $values = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $done = false;
        $error = time() - ($_SESSION['lastContact'] ?? 0) < 30 ? '30 saniye bekleyin.' : suiteCheck('custom');
        $lines = [$form['title']];
        foreach ($fields as $i => [$label,$type,$required,$choices]) {
            $value = is_string($_POST['field'.$i] ?? null) ? trim($_POST['field'.$i]) : '';
            $values[] = $value;
            if (($required && $value === '') || mb_strlen($value) > ($type === 'textarea' ? 3000 : ($i === 0 ? 100 : 160)) || ($value !== '' && (($type === 'email' && ! filter_var($value, FILTER_VALIDATE_EMAIL)) || ($type === 'select' && ! in_array($value, $choices, true)) || ($type === 'checkbox' && $value !== '1')))) {
                $error = $error ?: $label.' alanını kontrol edin.';
            }
            $lines[] = $label.' · '.($type === 'checkbox' ? ($value ? 'Evet' : 'Hayır') : $value);
        }
        $message = implode("\n", $lines);
        if (mb_strlen($message) > 5000) {
            $error = 'Yanıtlarınızı kısaltın.';
        }
        if (! $error) {
            $db->prepare('INSERT INTO submissions(sender,email,message) VALUES(?,?,?)')->execute([$values[0], $values[1], $message]);
            $id = $db->lastInsertId();
            $_SESSION['lastContact'] = time();
            if ($form['recipient']) {
                $ok = suiteMail($form['recipient'], 'Yeni form mesajı', $message);
                $db->prepare('UPDATE submissions SET delivery=? WHERE id=?')->execute([$ok ? 'Posta sistemine iletildi' : 'Gönderilemedi', $id]);
            }
            $_SESSION['formDone'][$slug] = true;
            header('Location: /form/'.$slug, true, 303);
            exit;
        }
    }
    ?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($form['title'])?></title><link rel="stylesheet" href="/assets/suite.css"><?= $tags?></head><body><main class="mt-suite"><h1><?= e($form['title'])?></h1>
<?php if ($done) {?><p role="status"><?= e($form['success'])?></p><?php } else {?>
<p role="alert"><?= e($error)?></p><form method="post"><?= tokenField()?>
<?php foreach ($fields as $i => [$label,$type,$required,$choices]) {
    $attrs = ' name="field'.$i.'"'.($required ? ' required' : '');
    $v = $values[$i] ?? ''; ?>
<label><?= e($label)?><?= $required ? ' *' : ''?>
<?php if ($type === 'textarea') {?><textarea <?= $attrs?>><?= e($v)?></textarea>
<?php } elseif ($type === 'select') {?><select <?= $attrs?>><option value="">Seçin</option><?php foreach ($choices as $choice) {?><option <?= $choice === $v ? 'selected' : ''?>><?= e($choice)?></option><?php }?></select>
<?php } else {?><input type="<?= e($type)?>" <?= $attrs?> value="<?= $type === 'checkbox' ? '1' : e($v)?>" <?= $type === 'checkbox' && $v ? 'checked' : ''?>><?php }?></label>
<?php }echo suiteGuard('custom'); ?><button>Gönder</button></form><?php }?></main></body></html><?php exit;
}
