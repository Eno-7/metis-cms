<?php

declare(strict_types=1);

const TEAM_ROLES = ['admin' => 'Yönetici', 'editor' => 'Editör', 'author' => 'Yazar'];
const TEAM_OPS = ['read' => 'Görüntüle', 'create' => 'Ekle', 'edit' => 'Düzenle', 'delete' => 'Sil'];
function teamSchema(PDO $db): void
{
    if ($db->query("SELECT 1 FROM options WHERE `key`='team.schema.180'")->fetchColumn()) {
        return;
    }
    $db->exec('CREATE TABLE IF NOT EXISTS team_access (uid INT UNSIGNED PRIMARY KEY, role_name VARCHAR(16) NOT NULL, enabled TINYINT NOT NULL DEFAULT 1, grants_json TEXT, factor TEXT, last_tick BIGINT DEFAULT -1, recovery TEXT) ENGINE=InnoDB');
    $db->exec('CREATE TABLE IF NOT EXISTS team_sessions (sid CHAR(64) PRIMARY KEY, uid INT UNSIGNED NOT NULL, started BIGINT NOT NULL, seen BIGINT NOT NULL, agent VARCHAR(240), INDEX(uid)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $db->exec('CREATE TABLE IF NOT EXISTS team_audit (id BIGINT AUTO_INCREMENT PRIMARY KEY, stamp DATETIME NOT NULL, actor VARCHAR(190), event VARCHAR(255)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $db->exec('CREATE TABLE IF NOT EXISTS team_texts (post_id INT UNSIGNED NOT NULL, locale VARCHAR(64) NOT NULL, slug VARCHAR(190) NOT NULL, name TEXT NOT NULL, body LONGTEXT, title TEXT, description TEXT, PRIMARY KEY(post_id,locale), UNIQUE(locale,slug)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    $db->exec("INSERT IGNORE INTO team_access(uid,role_name) SELECT id,'admin' FROM administrators");
    $db->exec("INSERT IGNORE INTO options VALUES('team.schema.180','1')");
}
function teamLog(PDO $db, string $event, ?string $actor = null): void
{
    if (random_int(1, 100) === 1) {
        $db->exec('DELETE FROM team_audit WHERE stamp<UTC_TIMESTAMP()-INTERVAL 90 DAY LIMIT 500');
    }
    $db->prepare('INSERT INTO team_audit(stamp,actor,event) VALUES(UTC_TIMESTAMP(),?,?)')->execute([mb_substr($actor ?? $_SESSION['admin'] ?? 'Sistem', 0, 190), mb_substr($event, 0, 255)]);
}
function teamSession(PDO $db, array $admin): void
{
    session_regenerate_id(true);
    $_SESSION = ['authStamp' => hash('sha256', $admin['password_hash']), 'admin' => $admin['email'], 'seen' => time(), 'sessionKey' => bin2hex(random_bytes(32)), 'token' => bin2hex(random_bytes(32))];
    $db->prepare('DELETE FROM team_sessions WHERE seen<?')->execute([time() - 7200]);
    $db->prepare('INSERT INTO team_sessions VALUES(?,?,?,?,?)')->execute([teamSid(), $admin['id'], time(), time(), mb_substr(mb_scrub($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 240)]);
    teamLog($db, 'Oturum açıldı');
}
function teamSid(): string
{
    return hash('sha256', $_SESSION['sessionKey'] ?? '');
}
function teamRestore(PDO $db): array|false
{
    $q = $db->prepare('SELECT a.id,a.email,a.password_hash,t.role_name,t.grants_json FROM administrators a JOIN team_access t ON t.uid=a.id JOIN team_sessions s ON s.uid=a.id WHERE s.sid=? AND a.email=? AND t.enabled=1 AND s.seen>?');
    $q->execute([teamSid(), $_SESSION['admin'], time() - 7200]);
    $user = $q->fetch();
    if (! $user || ! hash_equals(hash('sha256', $user['password_hash']), $_SESSION['authStamp'] ?? '')) {
        return false;
    }
    $db->prepare('UPDATE team_sessions SET seen=? WHERE sid=?')->execute([time(), teamSid()]);

    return $user;
}
function teamRules(string $role, string $module): array
{
    if ($role === 'admin') {
        return array_keys(TEAM_OPS);
    }
    if ($module === 'media') {
        return ['read', 'create'];
    }
    if ($role === 'editor') {
        if (str_starts_with($module, 'content:') || in_array($module, ['translations', 'slider'], true)) {
            return array_keys(TEAM_OPS);
        }
        if ($module === 'comments') {
            return ['read', 'edit'];
        }
    }

    return $role === 'author' && $module === 'content:post' ? ['read', 'create'] : [];
}
function teamAllowed(string $module, string $op = 'read'): bool
{
    global $identity;
    $role = $identity['role_name'] ?? '';
    if ($role === 'admin') {
        return true;
    }
    if (! isset(TEAM_ROLES[$role])) {
        return false;
    }
    if (in_array($module, ['dashboard', 'account', 'security'], true)) {
        return true;
    }
    $grants = json_decode($identity['grants_json'] ?? '{}', true);

    return in_array($op, $grants[$module] ?? teamRules($role, $module), true);
}
function teamModule(string $page, array $query): string
{
    global $types;
    if ($page === 'content') {
        $type = $query['type'] ?? 'page';

        return 'content:'.(is_string($type) && isset($types[$type]) ? $type : 'page');
    }

    return $page;
}
function teamOp(string $page): string
{
    if (! $_POST && ! $_FILES) {
        return $page === 'content' && isset($_GET['edit']) ? (empty($_GET['id']) ? 'create' : 'edit') : 'read';
    }

    return match ($page) {
        'content' => isset($_POST['trash']) && (int) ($_GET['id'] ?? 0) ? 'delete' : ((int) ($_GET['id'] ?? 0) ? 'edit' : 'create'),
        'media' => 'create',
        'slider' => ($_POST['action'] ?? '') === 'delete' ? 'delete' : (($_POST['id'] ?? '') === 'new' ? 'create' : 'edit'),
        'translations' => isset($_POST['remove']) ? 'delete' : (! empty($GLOBALS['translationExists']) ? 'edit' : 'create'),
        default => 'edit'
    };
}
function teamDeny(PDO $db, string $module): never
{
    teamLog($db, 'Erişim reddedildi · '.$module);
    http_response_code(403);
    exit('Bu işlem için yetkiniz yok.');
}
function teamGuard(PDO $db, string $page): void
{
    $module = teamModule($page, $_GET);
    $op = teamOp($page);
    if ($page === 'content' && isset($_POST['visibility']) && ! teamAllowed($module, 'edit')) {
        teamDeny($db, $module);
    }
    if (! teamAllowed($module) || ($page !== 'translations' && ! teamAllowed($module, $op))) {
        teamDeny($db, $module);
    }
    if (($_POST || $_FILES) && $page !== 'translations') {
        $operation = TEAM_OPS[$op];
        $target = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        register_shutdown_function(static function () use ($db, $module, $operation, $target): void {
            if (! $db->inTransaction()) {
                teamLog($db, $module.' · '.$operation.($target ? ' #'.$target : '').' · HTTP '.http_response_code());
            }
        });
    }
}
function teamRequire(bool $valid, string $message): void
{
    if (! $valid) {
        throw new DomainException($message);
    }
}
function teamKey(): string
{
    $path = dirname(__DIR__, 2).'/config/.team-key';
    teamRequire(! is_link($path), 'Geçersiz anahtar yolu.');
    if (! file_exists($path)) {
        $key = random_bytes(32);
        $fp = @fopen($path, 'xb');
        teamRequire((bool) $fp, 'config klasörüne anahtar yazılamadı.');
        try {
            teamRequire(chmod($path, 0600) && fwrite($fp, $key) === 32 && fflush($fp), 'Kurulum anahtarı kaydedilemedi.');
        } catch (Throwable $error) {
            unlink($path);
            throw $error;
        } finally {
            fclose($fp);
        }
    }
    $key = file_get_contents($path);
    teamRequire(strlen($key) === 32, 'Güvenlik anahtarı okunamadı.');

    return $key;
}
function teamSecret(string $raw): string
{
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

    return base64_encode($nonce.sodium_crypto_secretbox($raw, $nonce, teamKey()));
}
function teamBase32(string $raw): string
{
    $bits = '';
    foreach (str_split($raw) as $byte) {
        $bits .= sprintf('%08b', ord($byte));
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $out .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[bindec(str_pad($chunk, 5, '0'))];
    }

    return $out;
}
function teamCode(string $raw, int $tick): string
{
    $digest = hash_hmac('sha1', pack('J', $tick), $raw, true);
    $offset = ord($digest[19]) & 15;
    $value = unpack('N', substr($digest, $offset, 4))[1] & 0x7FFFFFFF;

    return sprintf('%06d', $value % 1000000);
}
function teamTick(string $raw, string $code): int
{
    $now = intdiv(time(), 30);
    foreach ([$now, $now - 1, $now + 1] as $tick) {
        if (hash_equals(teamCode($raw, $tick), $code)) {
            return $tick;
        }
    }

    return -1;
}
function teamVerify(PDO $db, array $admin, string $code): bool
{
    if (! $admin['factor']) {
        return true;
    }
    if ($admin['recovery'] && password_verify($code, $admin['recovery'])) {
        $q = $db->prepare('UPDATE team_access SET recovery=NULL WHERE uid=? AND recovery=?');
        $q->execute([$admin['id'], $admin['recovery']]);

        return $q->rowCount() === 1;
    }
    $blob = base64_decode($admin['factor']);
    $key = sodium_crypto_secretbox_open(substr($blob, 24), substr($blob, 0, 24), teamKey());
    if (! $key) {
        return false;
    }
    $tick = teamTick($key, $code);
    if ($tick < 0) {
        return false;
    }
    $q = $db->prepare('UPDATE team_access SET last_tick=? WHERE uid=? AND last_tick<? AND factor=?');
    $q->execute([$tick, $admin['id'], $tick, $admin['factor']]);

    return $q->rowCount() === 1;
}
