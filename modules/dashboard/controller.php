<?php

declare(strict_types=1);
use MetisAnalytics\Client;
use MetisAnalytics\Google;

$analyticsEnabled = $extensions->ready('google-reports');
$analyticsConfig = [];
if ($analyticsEnabled) {
    try {
        $analyticsConfig = json_decode($db->query('SELECT config FROM plugin_metis_analytics WHERE id=1')->fetchColumn() ?: '{}', true, 32, JSON_THROW_ON_ERROR);
    } catch (Throwable) {
        $analyticsConfig = [];
    }
}
$analyticsDays = (int) ($analyticsConfig['days'] ?? 28);
if (! in_array($analyticsDays, [7, 28, 90], true)) {
    $analyticsDays = 28;
}
$analyticsConnected = ! empty($analyticsConfig['ga']) || ! empty($analyticsConfig['site']);
if (! isset($_POST['portalStats'])) {
    return;
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (! $analyticsEnabled || ! is_string($_POST['token'] ?? null) || ! hash_equals($_SESSION['token'], $_POST['token'])) {
    http_response_code(403);
    exit;
}
session_write_close();
$days = (int) $_POST['portalStats'];
if (! in_array($days, [7, 28, 90], true)) {
    http_response_code(400);
    exit;
}
$end = new DateTimeImmutable('today', new DateTimeZone('UTC'));
$start = $end->modify('-'.$days.' days');
$forms = [];
for ($date = $start; $date < $end; $date = $date->modify('+1 day')) {
    $forms[$date->format('Y-m-d')] = 0;
}
try {
    $query = $db->prepare('SELECT DATE(created) AS day_key,COUNT(*) AS qty FROM submissions WHERE created>=? AND created<? GROUP BY DATE(created)');
    $query->execute([$start->format('Y-m-d'), $end->format('Y-m-d')]);
    foreach ($query as $row) {
        $forms[$row['day_key']] = (int) $row['qty'];
    }
} catch (Throwable) {
    $forms = null;
}
$result = ['forms' => $forms];
if ($analyticsConnected && $days !== $analyticsDays) {
    $folder = $packages->directory($extensions->registry['google-reports']);
    $post = null;
    foreach (['ga', 'site'] as $source) {
        if (empty($analyticsConfig[$source])) {
            continue;
        }
        try {
            if (! empty($analyticsConfig['token'])) {
                require_once $folder.'/client.php';
                $result[$source] = Client::request('report', ['source' => $source, 'days' => $days], $analyticsConfig['token']);
            } else {
                require_once $folder.'/google.php';
                $post ??= Google::connect($analyticsConfig);
                $result[$source] = Google::report($source, $analyticsConfig[$source], $days, $post);
            }
        } catch (Throwable) {
            $result[$source] = ['error' => 'Rapor alınamadı. Bağlantı ayarlarını kontrol edin.'];
        }
    }
}
echo json_encode($result, JSON_THROW_ON_ERROR);
exit;
