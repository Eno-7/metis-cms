<?php

function contactList(array $contacts): string
{
    $html = '';
    foreach ($contacts as $row) {
        if (! $row['active']) {
            continue;
        }
        $value = $row['value'];
        $href = match ($row['type']) {
            'phone','mobile' => 'tel:'.preg_replace('/[^+0-9]/', '', $value),
            'whatsapp' => 'https://wa.me/'.preg_replace('/\D/', '', $value),
            'email','support' => 'mailto:'.$value,
            default => ''
        };
        $html .= '<div><strong>'.e($row['label']).'</strong> · '.($href ? '<a href="'.e($href).'">'.e($value).'</a>' : nl2br(e($value))).'</div>';
    }

    return $html;
}

function receiveContact(PDO $db, string $recipient, string $lang, int $designId, array $hooks): string
{
    $reason = suiteCheck();
    if ($reason !== '') {
        return $reason;
    }
    $name = trim(filter_input(INPUT_POST, 'sender') ?? '');
    $email = trim(filter_input(INPUT_POST, 'email') ?? '');
    $message = trim(filter_input(INPUT_POST, 'message') ?? '');
    if (! $name || ! $message || mb_strlen($name) > 100 || mb_strlen($message) > 5000 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Adınızı, e-posta adresinizi ve mesajınızı kontrol edin.';
    }
    $details = [];
    foreach (['company' => 'Firma', 'phone' => 'Telefon', 'category' => 'Ürün grubu'] as $field => $label) {
        $value = trim(filter_input(INPUT_POST, $field) ?? '');
        if (mb_strlen($value) > 160 || preg_match('/[\r\n]/', $value)) {
            return $label.' alanını kontrol edin.';
        }
        if ($value !== '') {
            $details[] = $label.' · '.$value;
        }
    }
    if ($details) {
        $message = implode("\n", $details)."\n\n".$message;
    }
    if (time() - ($_SESSION['lastContact'] ?? 0) < 30) {
        return 'Yeni mesaj göndermeden önce 30 saniye bekleyin.';
    }
    $db->prepare('INSERT INTO submissions(sender,email,message) VALUES(?,?,?)')->execute([$name, $email, $message]);
    $id = $db->lastInsertId();
    $_SESSION['lastContact'] = time();
    $submission = ['id' => (int) $id, 'sender' => $name, 'email' => $email, 'message' => $message, 'lang' => $lang];
    themeHook($hooks, 'contact_saved', [$submission]);
    $recipient = themeHook($hooks, 'contact_recipient', [$recipient, $submission], $recipient);
    if (is_string($recipient) && $recipient && filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        $accepted = suiteMail($recipient, 'Yeni iletişim formu', "$name\n$email\n\n$message");
        $db->prepare('UPDATE submissions SET delivery=? WHERE id=?')->execute([$accepted ? 'Posta sistemine iletildi' : 'Gönderilemedi', $id]);
    }
    $_SESSION['received'] = true;
    if ($designId < 0) {
        header('Location: '.publicPath($_GET['slug'] ?? 'iletisim', $lang, $designId).'#quote-form', true, 303);
        exit;
    }
    redirectTo('preview=1&contact=1&lang='.rawurlencode($lang).'&design='.$designId.($designId < 0 ? '#quote-form' : ''));
}
