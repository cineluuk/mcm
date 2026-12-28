<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['ok' => false]);
    exit;
}

if (!csrf_ok()) {
    http_response_code(403);
    echo json_encode(['ok' => false]);
    exit;
}

mcm_session_start();
$now = time();
$hits = $_SESSION['imprint_hits'] ?? [];
$hits = is_array($hits) ? array_values(array_filter($hits, static fn ($time): bool => is_int($time) && $time > $now - 900)) : [];
if (count($hits) >= 8) {
    http_response_code(429);
    echo json_encode(['ok' => false]);
    exit;
}
$hits[] = $now;
$_SESSION['imprint_hits'] = $hits;

$token = (string) ($_POST['cf-turnstile-response'] ?? '');
$secret = trim((string) (mcm_config()['imprint_turnstile_secret'] ?? ''));
if ($secret === '' || !turnstile_ok($token, $secret, 'imprint', ['mcm.cineluuk.ch'])) {
    http_response_code(403);
    echo json_encode(['ok' => false]);
    exit;
}

$lang = strtolower((string) ($_POST['lang'] ?? 'de'));
if (!in_array($lang, ['de', 'fr', 'it', 'en'], true)) {
    $lang = 'de';
}
$country = [
    'de' => 'Schweiz',
    'fr' => 'Suisse',
    'it' => 'Svizzera',
    'en' => 'Switzerland',
][$lang];

echo json_encode([
    'ok' => true,
    'lines' => ['Lukas Schlegel', 'Obermattstrasse 44', '8805 Richterswil', $country],
], JSON_UNESCAPED_UNICODE);
