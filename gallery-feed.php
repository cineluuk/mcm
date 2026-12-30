<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';

$user = require_login();
$matchId = (int) ($_GET['match'] ?? $_GET['id'] ?? 0);

if ($matchId > 0) {
    $stmt = db()->prepare(
        'SELECT id, title, kickoff_at, club, created_by
         FROM mcm_matches
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $matchId]);
    $match = $stmt->fetch();
    $stmt->closeCursor();
    if ($match === false) {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo '{"ok":false}';
        exit;
    }
    require_match_access($user, $match);
}
session_write_close();

$photos = [];
foreach (club_photos($user, gallery_feed_photo_paths()) as $img) {
    $filename = basename($img);
    $photos[] = [
        'name' => $filename,
        'thumb' => gallery_thumb_url($filename),
        'full' => gallery_photo_url($filename),
        'mtime' => (int) (@filemtime($img) ?: 0),
    ];
}

$json = json_encode(['ok' => true, 'photos' => $photos], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
header('Cache-Control: no-store');
if ($json === false) {
    http_response_code(500);
    exit;
}
$etag = '"' . hash('sha256', $json) . '"';
header('ETag: ' . $etag);
if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
    http_response_code(304);
    exit;
}
header('Content-Type: application/json; charset=utf-8');
echo $json;
