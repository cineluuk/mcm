<?php
declare(strict_types=1);

require_once __DIR__ . '/clubs.php';

$slug = (string) ($_GET['slug'] ?? '');
if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
    http_response_code(404);
    exit;
}

$maps = swiss_team_maps();
if (!isset($maps['slug'][$slug])) {
    http_response_code(404);
    exit;
}

$size = (int) ($_GET['size'] ?? 384);
$file = club_icon_sized_file($slug, $size);
if ($file === null) {
    http_response_code(404);
    exit;
}

header('Content-Type: image/png');
header('Cache-Control: public, max-age=86400');
header('Content-Length: ' . (string) filesize($file));
readfile($file);
