<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';

$user = current_user();
if ($user === null) {
    http_response_code(403);
    header('Cache-Control: no-store');
    exit;
}

$name = basename((string) ($_GET['f'] ?? ''));
$photo = valid_photo($name);
if ($photo === null || !user_can_view_gallery_photo($user, $photo)) {
    http_response_code(404);
    header('Cache-Control: no-store');
    exit;
}

$path = __DIR__ . '/uploads/processed/' . $photo;
gallery_normalize_photo($path);
$wantThumb = ((string) ($_GET['s'] ?? '')) === 'thumb';
if ($wantThumb) {
    $thumb = gallery_ensure_thumb($path);
    if ($thumb !== null) {
        $path = $thumb;
    }
}

$mtime = filemtime($path);
$size = filesize($path);
if ($mtime === false || $size === false) {
    http_response_code(404);
    header('Cache-Control: no-store');
    exit;
}

$remain = max(0, (($wantThumb ? (filemtime(__DIR__ . '/uploads/processed/' . $photo) ?: $mtime) : $mtime) + gallery_photo_ttl()) - time());
header('Content-Type: image/jpeg');
header('Content-Length: ' . $size);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
header('Cache-Control: private, max-age=' . min($wantThumb ? 600 : 300, $remain));
header('X-Content-Type-Options: nosniff');

$modifiedSince = $_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '';
if ($modifiedSince !== '' && strtotime($modifiedSince) >= $mtime) {
    http_response_code(304);
    exit;
}

readfile($path);
