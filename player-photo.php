<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/clubs.php';

$user = require_login();
header('Cache-Control: private, no-store');
$slug = club_ref((string) $user['club']);

$id = (string) ($_GET['id'] ?? '');
$isEdit = preg_match('/^edit-(\d{1,12})$/', $id, $edit) === 1;
$isLocal = preg_match('/^local-(\d{1,12})$/', $id, $local) === 1;
if ($slug === '' || (!$isEdit && !$isLocal && preg_match('/^\d{1,12}$/', $id) !== 1)) {
    http_response_code(404);
    exit;
}

$dir = __DIR__ . '/uploads/players';
$file = $dir . '/' . $id . '.jpg';
if ($isLocal) {
    $stmt = db()->prepare('SELECT 1 FROM mcm_players WHERE id = :id AND club = :club AND has_photo = 1');
    $stmt->execute(['id' => (int) $local[1], 'club' => $slug]);
    if ($stmt->fetchColumn() === false || !is_file($file)) {
        http_response_code(404);
        exit;
    }
    session_write_close();
    player_photo_send($file);
}

$access = $_SESSION['mcm_api_photo_access'] ?? [];
if (($access['club'] ?? '') !== $slug || ($access['until'] ?? 0) <= time()) {
    club_players((string) $user['club']);
    $access = $_SESSION['mcm_api_photo_access'] ?? [];
}
$sourceId = $isEdit ? (string) $edit[1] : $id;
$players = $access['players'] ?? [];
if (($access['club'] ?? '') !== $slug || ($access['until'] ?? 0) <= time()
    || !array_key_exists($sourceId, $players) || (!$isEdit && !$players[$sourceId])
    || isset(club_player_hidden($slug)[$sourceId])) {
    http_response_code(404);
    exit;
}

if ($isEdit) {
    $photo = (int) (club_player_edits($slug)[$sourceId]['has_photo'] ?? 0) === 1
        ? club_player_edit_photo_file($slug, $sourceId)
        : null;
    if ($photo === null) {
        http_response_code(404);
        exit;
    }
    session_write_close();
    player_photo_send($photo);
}

session_write_close();
if (!is_file($file) || filemtime($file) < time() - 7 * 24 * 3600) {
    $body = cineluuk_api_get('/mcm/players/' . rawurlencode($id) . '/photo');
    if (is_string($body) && str_starts_with($body, "\xFF\xD8")) {
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($file, $body);
    }
}
if (!is_file($file)) {
    http_response_code(404);
    exit;
}

player_photo_send($file);

function player_photo_send(string $file): void
{
    $ready = player_face_file($file);
    header('Content-Type: image/jpeg');
    header('Content-Length: ' . (string) filesize($ready));
    readfile($ready);
    exit;
}

function player_face_file(string $file): string
{
    $face = preg_replace('/\.jpg$/', '.face2.jpg', $file) ?? ($file . '.face2.jpg');
    if (is_file($face) && filemtime($face) >= filemtime($file)) {
        return $face;
    }
    if (player_face_write($file, $face)) {
        return $face;
    }

    return $file;
}

function player_face_rgb($image, int $x, int $y): array
{
    $color = imagecolorat($image, $x, $y);

    return [($color >> 16) & 255, ($color >> 8) & 255, $color & 255];
}

function player_face_dist(array $a, array $b): int
{
    return abs($a[0] - $b[0]) + abs($a[1] - $b[1]) + abs($a[2] - $b[2]);
}

function player_face_median(array $colors): array
{
    $out = [];
    for ($i = 0; $i < 3; $i++) {
        $vals = array_column($colors, $i);
        sort($vals);
        $out[] = $vals[(int) (count($vals) / 2)];
    }

    return $out;
}

function player_face_row_median($image, int $x0, int $x1, int $y): array
{
    $colors = [];
    for ($x = $x0; $x <= $x1; $x++) {
        $colors[] = player_face_rgb($image, $x, $y);
    }

    return player_face_median($colors);
}

function player_face_median_value(array $values): int
{
    sort($values);

    return $values[(int) (count($values) / 2)];
}

function player_face_box($image): array
{
    $width = imagesx($image);
    $height = imagesy($image);
    $outer = player_face_rgb($image, 2, 2);
    $tol = 28;
    $minX = $width;
    $minY = $height;
    $maxX = 0;
    $maxY = 0;
    for ($y = 0; $y < $height; $y += 2) {
        for ($x = 0; $x < $width; $x += 2) {
            if (player_face_dist(player_face_rgb($image, $x, $y), $outer) > $tol) {
                $minX = min($minX, $x);
                $minY = min($minY, $y);
                $maxX = max($maxX, $x);
                $maxY = max($maxY, $y);
            }
        }
    }
    $margin = min($minX, $minY, $width - 1 - $maxX, $height - 1 - $maxY);
    if ($maxX > $minX && $maxY > $minY && $margin >= min($width, $height) * 0.06) {
        return [$minX, $minY, $maxX, $maxY];
    }

    return [0, 0, $width - 1, $height - 1];
}

function player_face_measure($image): ?array
{
    $height = imagesy($image);
    [$x0, $y0, $x1, $y1] = player_face_box($image);
    $bw = $x1 - $x0 + 1;
    $bh = $y1 - $y0 + 1;
    $topBg = player_face_median([
        player_face_rgb($image, $x0 + 3, $y0 + 3),
        player_face_rgb($image, $x1 - 3, $y0 + 3),
        player_face_rgb($image, $x0 + 3, min($height - 1, $y0 + 10)),
        player_face_rgb($image, $x1 - 3, min($height - 1, $y0 + 10)),
    ]);
    $widths = [];
    $lefts = [];
    $rights = [];
    $sides = [];
    for ($p = 0.30; $p <= 0.50; $p += 0.04) {
        $y = $y0 + (int) round($bh * $p);
        $edge = max(4, (int) round($bw * 0.04));
        $leftBg = player_face_row_median($image, $x0, min($x1, $x0 + $edge), $y);
        $rightBg = player_face_row_median($image, max($x0, $x1 - $edge), $x1, $y);
        $sides[] = $leftBg;
        $sides[] = $rightBg;
        $cx = (int) (($x0 + $x1) / 2);
        $left = $x0;
        $right = $x1;
        $run = 0;
        for ($x = $cx; $x >= $x0; $x--) {
            if (player_face_dist(player_face_rgb($image, $x, $y), $leftBg) <= 40) {
                $run++;
                if ($run >= 4) {
                    $left = min($x1, $x + 4);
                    break;
                }
            } else {
                $run = 0;
                $left = $x;
            }
        }
        $run = 0;
        for ($x = $cx; $x <= $x1; $x++) {
            if (player_face_dist(player_face_rgb($image, $x, $y), $rightBg) <= 40) {
                $run++;
                if ($run >= 4) {
                    $right = max($x0, $x - 4);
                    break;
                }
            } else {
                $run = 0;
                $right = $x;
            }
        }
        if ($right - $left > $bw * 0.28) {
            $widths[] = $right - $left + 1;
            $lefts[] = $left;
            $rights[] = $right;
        }
    }
    if ($widths === []) {
        return null;
    }
    $headW = player_face_median_value($widths);
    $left = player_face_median_value($lefts);
    $right = player_face_median_value($rights);
    $cx = (int) (($left + $right) / 2);
    $top = $y0;
    for ($y = $y0; $y <= $y1; $y++) {
        $hit = 0;
        for ($x = $left; $x <= $right; $x += 2) {
            if (player_face_dist(player_face_rgb($image, $x, $y), $topBg) > 36) {
                $hit++;
            }
        }
        if ($hit > ($right - $left) * 0.12) {
            $top = $y;
            break;
        }
    }
    $fill = player_face_median($sides);
    if (player_face_dist($fill, $topBg) > 70) {
        $fill = $topBg;
    }

    return [
        'box' => [$x0, $y0, $x1, $y1],
        'top' => $top,
        'cx' => $cx,
        'headW' => $headW,
        'bg' => $fill,
    ];
}

function player_face_write(string $source, string $target): bool
{
    if (!function_exists('imagecreatefromjpeg')) {
        return false;
    }
    $image = @imagecreatefromjpeg($source);
    if ($image === false) {
        return false;
    }
    $measured = player_face_measure($image);
    if ($measured === null) {
        return false;
    }
    $size = 512;
    $scale = ($size * 0.52) / max(1, $measured['headW']);
    [$x0, $y0, $x1, $y1] = $measured['box'];
    $out = imagecreatetruecolor($size, $size);
    $bg = $measured['bg'];
    $fill = imagecolorallocate($out, $bg[0], $bg[1], $bg[2]);
    imagefilledrectangle($out, 0, 0, $size - 1, $size - 1, $fill);
    $dx = (int) round(($size / 2) + ($x0 - $measured['cx']) * $scale);
    $dy = (int) round(($size * 0.12) + ($y0 - $measured['top']) * $scale);
    $dw = max(1, (int) round(($x1 - $x0 + 1) * $scale));
    $dh = max(1, (int) round(($y1 - $y0 + 1) * $scale));
    imagecopyresampled($out, $image, $dx, $dy, $x0, $y0, $dw, $dh, $x1 - $x0 + 1, $y1 - $y0 + 1);

    return imagejpeg($out, $target, 90);
}
