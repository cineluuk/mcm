<?php
declare(strict_types=1);

require_once __DIR__ . '/clubs.php';

$slug = (string) ($_GET['slug'] ?? '');
if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
    http_response_code(404);
    exit;
}

$known = false;
foreach (swiss_teams() as $team) {
    if ((string) ($team['slug'] ?? '') === $slug) {
        $known = true;
        break;
    }
}
if (!$known) {
    http_response_code(404);
    exit;
}

$dir = __DIR__ . '/uploads/clubicons';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}
$file = $dir . '/' . $slug . '-128.png';
if (!is_file($file) || filemtime($file) < time() - 7 * 24 * 3600) {
    $body = cineluuk_api_get('/clubicons/' . rawurlencode($slug) . '?size=128');
    if (is_string($body) && $body !== '') {
        file_put_contents($file, $body);
    }
}
if (!is_file($file)) {
    http_response_code(404);
    exit;
}

header('Content-Type: image/png');
header('Cache-Control: public, max-age=86400');
header('Content-Length: ' . (string) filesize($file));
readfile($file);
