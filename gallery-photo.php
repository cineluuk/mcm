<?php
declare(strict_types=1);

require_once __DIR__ . '/ui.php';

$name = basename((string) ($_GET['f'] ?? ''));
$photo = valid_photo($name);
if ($photo === null) {
    http_response_code(404);
    header('Cache-Control: no-store');
    exit;
}

$path = __DIR__ . '/uploads/processed/' . $photo;
$mtime = filemtime($path);
$size = filesize($path);
if ($mtime === false || $size === false) {
    http_response_code(404);
    header('Cache-Control: no-store');
    exit;
}

$remain = max(0, ($mtime + gallery_photo_ttl()) - time());
header('Content-Type: image/jpeg');
header('Content-Length: ' . $size);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
header('Cache-Control: private, max-age=' . min(300, $remain));
header('X-Content-Type-Options: nosniff');

$modifiedSince = $_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '';
if ($modifiedSince !== '' && strtotime($modifiedSince) >= $mtime) {
    http_response_code(304);
    exit;
}

readfile($path);
