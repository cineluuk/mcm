<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';

$user = require_login();
$matchId = (int) ($_GET['match'] ?? $_GET['id'] ?? 0);
$images = [];

if ($matchId > 0) {
    $stmt = db()->prepare(
        'SELECT id, title, kickoff_at, club, created_by
         FROM mcm_matches
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $matchId]);
    $match = $stmt->fetch();
    if ($match === false) {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo '{"ok":false}';
        exit;
    }
    require_match_access($user, $match);
    $images = photos_for_match((int) $match['id'], (string) $match['kickoff_at'], $user);
} else {
    $images = visible_photos($user);
}
$images = array_slice($images, 0, gallery_visible_limit());

$photos = [];
foreach ($images as $img) {
    $filename = basename($img);
    $photos[] = [
        'name' => $filename,
        'thumb' => gallery_thumb_url($filename),
        'full' => gallery_photo_url($filename),
        'mtime' => (int) (@filemtime($img) ?: 0),
    ];
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['ok' => true, 'photos' => $photos], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
