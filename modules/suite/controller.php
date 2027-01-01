<?php

declare(strict_types=1);
$sections = ['forms' => 'Form oluşturucu', 'mail' => 'SMTP', 'spam' => 'Spam koruması', 'privacy' => 'KVKK ve çerezler', 'media' => 'Görseller ve CDN', 'redirects' => '301 yönlendirmeleri', 'seo' => 'Sayfa SEO', 'cache' => 'Önbellek'];
$tab = is_string($_GET['tab'] ?? null) && isset($sections[$_GET['tab']]) ? $_GET['tab'] : 'forms';
$schemas = [
    'forms' => ['slug' => ['Adres kodu', 'text', ''], 'title' => ['Başlık'], 'recipient' => ['Bildirim adresi (isteğe bağlı)', 'email'], 'success' => ['Teşekkür mesajı', 'text', 'Mesajınızı aldık. Teşekkür ederiz.']],
    'mail' => ['enabled' => ['SMTP kullan', 'checkbox'], 'host' => ['Sunucu adı'], 'port' => ['Bağlantı noktası', [587, 465], 587], 'from' => ['Gönderen', 'email'], 'user' => ['Kullanıcı adı'], 'secret' => ['Parola', 'password']],
    'spam' => ['enabled' => ['Cloudflare Turnstile kullan', 'checkbox'], 'key' => ['Site anahtarı'], 'secret' => ['Gizli anahtar', 'password']],
    'privacy' => ['enabled' => ['Çerez tercihlerini ve Google Consent Mode’u etkinleştir', 'checkbox'], 'notice' => ['Bildirim metni', 'textarea', 'Ziyaret istatistikleri için izninizle analiz çerezleri kullanıyoruz.'], 'ack' => ['Form ve yorumlarda aydınlatma metni onayı iste', 'checkbox'], 'policy' => ['Politika sayfası', 'text', '/gizlilik']],
    'media' => ['disk' => ['Yeni görselleri dosya sisteminde sakla', 'checkbox'], 'webp' => ['Yeni görselleri WebP olarak optimize et', 'checkbox'], 'width' => ['En fazla genişlik (piksel)', 'number', 1920], 'quality' => ['WebP kalitesi (40–95)', 'number', 82], 'responsive' => ['Ekran genişliğine göre görsel boyutu sun', 'checkbox'], 'cdn' => ['CDN adresi (https://cdn.ornek.com)']],
    'redirects' => ['path' => ['Eski yol'], 'target' => ['Yeni yol']],
    'seo' => ['path' => ['Sayfa yolu', 'text', '/'], 'title' => ['Başlık'], 'description' => ['Açıklama', 'textarea'], 'image' => ['Paylaşım görseli (HTTPS)', 'url'], 'type' => ['Schema türü', ['', 'WebSite', 'WebPage', 'Article', 'Service', 'AboutPage', 'ContactPage']], 'noindex' => ['Arama sonuçlarından çıkar', 'checkbox']],
    'cache' => ['enabled' => ['Anonim ziyaretçiler için önbelleği aç', 'checkbox'], 'ttl' => ['Süre (60–3600 saniye)', 'number', 300], 'paths' => ['Sayfa yolları (her satıra bir yol)', 'textarea', '/']]];
$config = suiteConfig();
$many = in_array($tab, ['forms', 'redirects', 'seo'], true);
$suiteItems = $config[$tab] ?? [];
$edit = (string) ($_GET['edit'] ?? '');
$suiteSelection = $many ? ($suiteItems[$edit] ?? []) : $suiteItems;
if (is_string($suiteSelection)) {
    $suiteSelection = ['path' => $edit, 'target' => $suiteSelection];
}
$suiteTypes = ['text' => 'Kısa metin', 'textarea' => 'Uzun metin', 'email' => 'E-posta', 'tel' => 'Telefon', 'select' => 'Seçim', 'checkbox' => 'Onay kutusu'];
function suitePath(string $value): bool
{
    return (bool) preg_match('~^/(?:[a-zA-Z0-9_-][a-zA-Z0-9_.-]*(?:/[a-zA-Z0-9_-][a-zA-Z0-9_.-]*)*/?)?$~D', $value);
}
function suiteAssert(bool $ok, string $message): void
{
    if (! $ok) {
        throw new DomainException($message);
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $op = $_POST['op'] ?? 'save';
        if ($op === 'clear' && $tab === 'cache') {
            suiteClear();
            redirectTo('page=suite&tab=cache&cleared=1');
        }
        if ($op === 'test' && $tab === 'mail') {
            suiteAssert(! empty($suiteItems['enabled']) && suiteMail((string) ($_POST['test'] ?? ''), 'Metis SMTP testi', 'Bu ileti Metis CMS üzerinden gönderildi.'), 'Gönderim başarısız. Kayıtlı SMTP ayarlarını ve alıcıyı kontrol edin.');
            redirectTo('page=suite&tab=mail&sent=1');
        }
        if ($op === 'delete' && $many && isset($suiteItems[$edit])) {
            unset($config[$tab][$edit]);
        } else {
            $d = [];
            foreach ($schemas[$tab] as $k => $spec) {
                $v = $_POST[$k] ?? '';
                suiteAssert(is_string($v) && mb_check_encoding($v) && mb_strlen($v) <= 2000, 'Geçersiz alan.');
                $t = $spec[1] ?? 'text';
                $d[$k] = $t === 'checkbox' ? $v === '1' : trim($v);
                if (is_array($t)) {
                    suiteAssert(in_array($v, array_map('strval', $t), true), 'Seçim geçersiz.');
                }
                if ($t === 'email' && $v !== '') {
                    suiteAssert((bool) filter_var($v, FILTER_VALIDATE_EMAIL), 'E-posta adresini kontrol edin.');
                }
            }
            if ($tab === 'forms') {
                suiteAssert((bool) preg_match('/^[a-z0-9][a-z0-9-]{0,59}$/D', $d['slug']) && $d['title'] !== '' && $d['success'] !== '', 'Başlığı, teşekkür mesajını ve adres kodunu kontrol edin.');
                $d['fields'] = [];
                suiteAssert(is_array($_POST['fields'] ?? []), 'Alan listesini kontrol edin.');
                foreach ($_POST['fields'] ?? [] as $field) {
                    suiteAssert(is_array($field) && is_string($field['label'] ?? null) && is_string($field['type'] ?? null) && is_string($field['choices'] ?? null), 'Form alanlarını kontrol edin.');
                    $label = trim($field['label']);
                    if ($label === '') {
                        continue;
                    }
                    $t = $field['type'];
                    $choices = array_values(array_filter(array_map('trim', explode('|', $field['choices'])), 'strlen'));
                    suiteAssert(isset($suiteTypes[$t]) && mb_strlen($label) <= 100 && count($d['fields']) < 20 && ($t !== 'select' || $choices) && strlen($field['choices']) <= 500 && ! array_filter($choices, fn (string $choice): bool => mb_strlen($choice) > 160), 'Alanları ve seçenekleri kontrol edin. En çok 20 alan ekleyebilirsiniz.');
                    $d['fields'][] = [$label, $t, isset($field['required']), $choices];
                }
            }
            if (isset($d['path'])) {
                suiteAssert(suitePath($d['path']), 'Yol / ile başlamalı. Örnek /hakkimizda');
            }
            if ($tab === 'redirects') {
                suiteAssert(suitePath($d['target']), 'Hedef yerel bir yol olmalı.');
                $seen = [$d['path'] => true];
                $next = $d['target'];
                while (true) {
                    suiteAssert(! isset($seen[$next]), 'Bu yönlendirme döngü oluşturuyor.');
                    $seen[$next] = true;
                    if (! isset($suiteItems[$next])) {
                        break;
                    }
                    $next = $suiteItems[$next];
                }
            }
            if ($tab === 'seo' && $d['image']) {
                suiteAssert(str_starts_with($d['image'], 'https://') && filter_var($d['image'], FILTER_VALIDATE_URL), 'HTTPS görsel adresi girin.');
            }
            if ($tab === 'privacy') {
                suiteAssert(suitePath($d['policy']) && $d['notice'] !== '', 'Bildirim ve politika sayfası yolu gerekli.');
            }
            if ($tab === 'media') {
                $d['cdn'] = rtrim($d['cdn'], '/');
                suiteAssert(! $d['cdn'] || preg_match('~^https://[a-z0-9.-]+$~iD', $d['cdn']), 'CDN için HTTPS alan adı girin.');
                suiteAssert(ctype_digit($d['width']) && $d['width'] >= 320 && $d['width'] <= 4096 && ctype_digit($d['quality']) && $d['quality'] >= 40 && $d['quality'] <= 95, 'Genişlik 320–4096, kalite 40–95 arasında olmalı.');
                suiteAssert(! ($d['webp'] || $d['responsive']) || function_exists('imagewebp'), 'GD WebP desteği gerekli.');
                if ($d['disk']) {
                    $dir = suiteRoot().'/content/media';
                    suiteAssert((is_dir($dir) || @mkdir($dir, 0700, true)) && is_writable($dir), 'content/media yazılabilir olmalı.');
                }
            }
            if ($tab === 'cache') {
                suiteAssert(! $d['enabled'] || is_writable(suiteRoot().'/config/.page-cache') || is_writable(suiteRoot().'/config'), 'Önbellek klasörüne yazılamıyor.');
                $d['paths'] = array_values(array_filter(array_map('trim', explode("\n", $d['paths']))));
                suiteAssert(ctype_digit($d['ttl']) && $d['ttl'] >= 60 && $d['ttl'] <= 3600 && $d['paths'] && ! array_filter($d['paths'], fn (string $p): bool => ! suitePath($p)), 'Süreyi ve sayfa yollarını kontrol edin.');
            }
            if (isset($d['secret'])) {
                $keys = suitePrivate();
                if (($_POST['secret'] ?? '') !== '') {
                    $keys[$tab] = $_POST['secret'];
                }
                unset($d['secret']);
                if ($d['enabled']) {
                    suiteAssert(! empty($keys[$tab]) && function_exists('curl_init'), 'Gizli anahtar veya parola ve cURL gerekli.');
                    suiteAssert($tab === 'mail' ? ($d['from'] && $d['user'] && filter_var($d['host'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) : (bool) preg_match('/^[a-zA-Z0-9_-]+$/D', $d['key']), 'Bağlantı bilgilerini kontrol edin.');
                }
                if (($_POST['secret'] ?? '') !== '') {
                    suiteAssert(suiteFile(suiteRoot().'/config/site-secrets.php', '<?php return '.var_export($keys, true).';'), 'Gizli bilgi kaydedilemedi.');
                }
            }
            if ($many) {
                $id = $d['slug'] ?? $d['path'];
                suiteAssert($edit === $id || ($edit === '' && ! isset($suiteItems[$id])), 'Mevcut kaydı düzenleyin veya farklı bir adres girin.');
                $config[$tab][$id] = $tab === 'redirects' ? $d['target'] : $d;
            } else {
                $config[$tab] = $d;
            }
        }
        $json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        suiteAssert($json !== false && strlen($json) < 64000, 'Ayar boyutu sınırını veya karakterleri kontrol edin.');
        saveOption($db, 'suite.settings', $json);
        redirectTo('page=suite&tab='.$tab.'&saved=1');
    } catch (DomainException $ex) {
        $error = $ex->getMessage();
        if (isset($d) && is_array($d)) {
            unset($d['secret']);
            $suiteSelection = $d + $suiteSelection;
        }
    }
}
