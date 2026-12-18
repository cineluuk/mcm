<?php
declare(strict_types=1);

function current_lang(): string
{
    mcm_session_start();
    $allowed = ['de', 'it', 'fr', 'en'];
    $pick = strtolower((string) ($_GET['lang'] ?? ''));
    if (in_array($pick, $allowed, true)) {
        $_SESSION['lang'] = $pick;
    }

    $lang = strtolower((string) ($_SESSION['lang'] ?? 'de'));

    return in_array($lang, $allowed, true) ? $lang : 'de';
}

function topbar(bool $showLogout): void
{
    unset($showLogout);

    echo '<header class="topbar">';
    echo '<button class="back-link" type="button" aria-label="Zurück" onclick="history.back()">';
    echo '<svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path d="M15 5L8 12l7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>';
    echo '</button>';
    echo '</header>';
}

function favicon_tags(): string
{
    return <<<'HTML'
    <link rel="icon" href="/favicon.ico?v=4" sizes="48x48">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/favicon/icon-32.png?v=4">
    <link rel="icon" type="image/png" sizes="16x16" href="/assets/favicon/icon-16.png?v=4">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=4">
    <link rel="apple-touch-icon" sizes="167x167" href="/assets/favicon/icon-167.png?v=4">
    <link rel="apple-touch-icon" sizes="152x152" href="/assets/favicon/icon-152.png?v=4">
    <link rel="apple-touch-icon" sizes="120x120" href="/assets/favicon/icon-120.png?v=4">
    <link rel="manifest" href="/site.webmanifest?v=4">
    <meta name="msapplication-TileColor" content="#f5c400">
    <meta name="msapplication-TileImage" content="/assets/favicon/icon-144.png?v=4">
HTML;
}

function page_start(string $title, bool $back = true): void
{
    $lang = current_lang();
    $htmlLang = ['de' => 'de-CH', 'it' => 'it-CH', 'fr' => 'fr-CH', 'en' => 'en'][$lang];
    $safe = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $icons = favicon_tags();
    echo <<<HTML
<!doctype html>
<html lang="{$htmlLang}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#070707">
{$icons}
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <title>{$safe}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Bebas+Neue&family=Oswald:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/app.css?v=133">
</head>
HTML;
    echo '<body' . club_button_theme_attr() . '>';
    $user = function_exists('current_user') ? current_user() : null;
    $club = is_array($user) ? (string) ($user['club'] ?? '') : '';
    echo liquid_gradient_tags($club !== '' ? swiss_team_color($club) : null);
    echo '<div class="app">';
}

function liquid_gradient_tags(?string $hex): string
{
    $colors = mcm_gradient_colors($hex);

    $config = [
        'soft' => 1,
        'intensity' => 0.78,
        'gradientSize' => 1.02,
        'color1Weight' => 0.74,
        'color2Weight' => 1.48,
        'speed' => 0.3,
        'color1' => $colors['color1'],
        'color2' => $colors['color2'],
        'color3' => $colors['color3'],
        'color4' => $colors['color4'],
        'color5' => $colors['color5'],
        'color6' => $colors['color6'],
    ];

    return '<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>'
        . '<script>window.cineluukGradient=' . json_encode($config, JSON_UNESCAPED_SLASHES) . ';</script>'
        . '<script src="/liquid-gradient.js?v=9"></script>';
}

function mcm_gradient_colors(?string $hex): array
{
    $gold = [
        'color1' => [0.9, 0.68, 0.1],
        'color3' => [0.75, 0.55, 0.16],
        'color5' => [0.82, 0.6, 0.1],
    ];
    $white = [
        'color1' => [0.95, 0.95, 0.95],
        'color3' => [0.78, 0.78, 0.78],
        'color5' => [0.86, 0.86, 0.86],
    ];
    if ($hex === null || preg_match('/^#[0-9A-F]{6}$/', $hex) !== 1) {
        return mcm_gradient_shades($gold);
    }

    $rgb = mcm_hex_rgb($hex);
    if (max($rgb) < 0.2) {
        return mcm_gradient_shades($white);
    }

    $club = mcm_rgb_hsl(...$rgb);
    if ($club['s'] < 0.08) {
        return mcm_gradient_shades($gold);
    }

    $colors = [];
    foreach ($gold as $key => $slotRgb) {
        $slot = mcm_rgb_hsl($slotRgb[0], $slotRgb[1], $slotRgb[2]);
        $colors[$key] = mcm_hsl_rgb($club['h'], min(1, $slot['s'] * 1.08), $slot['l']);
    }

    return mcm_gradient_shades($colors);
}

function mcm_gradient_shades(array $colors): array
{
    $base = $colors['color1'];
    $colors['color2'] = [
        round($base[0] * 0.08, 4),
        round($base[1] * 0.08, 4),
        round($base[2] * 0.08, 4),
    ];
    $colors['color4'] = [
        round(($colors['color3'][0] * 0.1) + 0.02, 4),
        round(($colors['color3'][1] * 0.1) + 0.02, 4),
        round(($colors['color3'][2] * 0.1) + 0.02, 4),
    ];
    $colors['color6'] = [
        round($colors['color5'][0] * 0.09, 4),
        round($colors['color5'][1] * 0.09, 4),
        round($colors['color5'][2] * 0.09, 4),
    ];

    return $colors;
}

function mcm_hex_rgb(string $hex): array
{
    return [
        hexdec(substr($hex, 1, 2)) / 255,
        hexdec(substr($hex, 3, 2)) / 255,
        hexdec(substr($hex, 5, 2)) / 255,
    ];
}

function mcm_rgb_hsl(float $r, float $g, float $b): array
{
    $max = max($r, $g, $b);
    $min = min($r, $g, $b);
    $light = ($max + $min) / 2;
    $delta = $max - $min;
    if ($delta < 0.00001) {
        return ['h' => 0.0, 's' => 0.0, 'l' => $light];
    }

    $sat = $delta / (1 - abs((2 * $light) - 1));
    if ($r >= $g && $r >= $b) {
        $hue = fmod(($g - $b) / $delta, 6);
    } elseif ($g >= $b) {
        $hue = (($b - $r) / $delta) + 2;
    } else {
        $hue = (($r - $g) / $delta) + 4;
    }
    $hue *= 60;
    if ($hue < 0) {
        $hue += 360;
    }

    return ['h' => $hue, 's' => $sat, 'l' => $light];
}

function mcm_hsl_rgb(float $h, float $s, float $l): array
{
    $c = (1 - abs((2 * $l) - 1)) * $s;
    $hp = $h / 60;
    $x = $c * (1 - abs(fmod($hp, 2) - 1));
    $m = $l - ($c / 2);
    if ($hp < 1) {
        [$r, $g, $b] = [$c, $x, 0.0];
    } elseif ($hp < 2) {
        [$r, $g, $b] = [$x, $c, 0.0];
    } elseif ($hp < 3) {
        [$r, $g, $b] = [0.0, $c, $x];
    } elseif ($hp < 4) {
        [$r, $g, $b] = [0.0, $x, $c];
    } elseif ($hp < 5) {
        [$r, $g, $b] = [$x, 0.0, $c];
    } else {
        [$r, $g, $b] = [$c, 0.0, $x];
    }

    return [
        round($r + $m, 4),
        round($g + $m, 4),
        round($b + $m, 4),
    ];
}

function club_button_theme_attr(): string
{
    if (!function_exists('current_user')) {
        return '';
    }
    $user = current_user();
    if (!is_array($user)) {
        return '';
    }
    require_once __DIR__ . '/clubs.php';
    $color = swiss_team_color((string) ($user['club'] ?? ''));
    if ($color === null) {
        return '';
    }
    if (max(mcm_hex_rgb($color)) < 0.2) {
        $color = '#F2F2F2';
    }
    $ink = club_button_ink($color);
    $icon = $ink === '#ffffff' ? 'invert(1)' : 'none';

    return ' style="--btn:' . h($color) . ';--btn-ink:' . h($ink) . ';--icon-filter:' . $icon . '"';
}

function page_end(string $active): void
{
    unset($active);
    echo '</div></body></html>';
}

function club_initials(string $club): string
{
    $parts = preg_split('/\s+/u', trim($club)) ?: [];
    $letters = '';
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $letters .= mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8');
        if (mb_strlen($letters, 'UTF-8') >= 3) {
            break;
        }
    }

    return $letters !== '' ? $letters : '–';
}

function club_logo_file(string $club): ?string
{
    $key = club_key($club);
    if ($key === '') {
        return null;
    }

    $base = __DIR__ . '/uploads/clubs/' . hash('sha256', $key);
    foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
        $path = $base . '.' . $ext;
        if (is_file($path)) {
            return $path;
        }
    }

    return null;
}

function club_logo_url(string $club): ?string
{
    $file = club_logo_file($club);
    if ($file === null) {
        return null;
    }

    return '/uploads/clubs/' . rawurlencode(basename($file));
}

function move_club_logo(string $fromClub, string $toClub): void
{
    if (club_key($fromClub) === '' || club_key($fromClub) === club_key($toClub)) {
        return;
    }

    $file = club_logo_file($fromClub);
    if ($file === null) {
        return;
    }

    $dir = __DIR__ . '/uploads/clubs';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $target = $dir . '/' . hash('sha256', club_key($toClub)) . '.' . pathinfo($file, PATHINFO_EXTENSION);
    if ($file !== $target) {
        rename($file, $target);
    }
}

function store_club_logo(string $club, array $file): ?string
{
    if (!isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $error = (int) $file['error'];
    if ($error !== UPLOAD_ERR_OK) {
        return 'Das Logo hat nicht geklappt.';
    }

    $info = @getimagesize((string) $file['tmp_name']);
    $types = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    if (!is_array($info) || !isset($types[$info[2]])) {
        return 'Das Logo braucht JPG, PNG oder WebP.';
    }

    $dir = __DIR__ . '/uploads/clubs';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return 'Das Logo hat nicht geklappt.';
    }

    $hash = hash('sha256', club_key($club));
    foreach (glob($dir . '/' . $hash . '.*') ?: [] as $old) {
        unlink($old);
    }

    $target = $dir . '/' . $hash . '.' . $types[$info[2]];
    if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
        return 'Das Logo hat nicht geklappt.';
    }

    return null;
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function processed_photos(): array
{
    $dir = __DIR__ . '/uploads/processed/';
    $images = array_merge(
        glob($dir . '*.jpg') ?: [],
        glob($dir . '*.JPG') ?: [],
        glob($dir . '*.jpeg') ?: [],
        glob($dir . '*.JPEG') ?: []
    );
    usort($images, static function (string $a, string $b): int {
        return filemtime($b) <=> filemtime($a);
    });

    return $images;
}

function valid_photo(string $name): ?string
{
    $name = basename($name);
    $path = __DIR__ . '/uploads/processed/' . $name;
    if (preg_match('/^[A-Za-z0-9._-]+\.jpe?g$/i', $name) !== 1 || !is_file($path)) {
        return null;
    }

    return $name;
}

function kickoff_moment(string $value): ?DateTimeImmutable
{
    $value = substr(trim($value), 0, 19);
    $tz = new DateTimeZone('Europe/Zurich');
    $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value, $tz);

    return $dt === false ? null : $dt;
}

function kickoff_window(string $value): ?array
{
    $kickoff = kickoff_moment($value);
    if ($kickoff === null) {
        return null;
    }

    return [
        $kickoff->modify('-2 hours')->getTimestamp(),
        $kickoff->modify('+4 hours')->getTimestamp(),
    ];
}

function photo_club_slug(string $filename): ?string
{
    if (preg_match('/^([a-z0-9]{2,24})__.+$/', $filename, $match) !== 1) {
        return null;
    }

    return $match[1];
}

function attach_photo_to_match(int $matchId, string $filename, ?string $clubSlug = null): void
{
    $filename = basename($filename);
    if (valid_photo($filename) === null) {
        return;
    }
    if ($clubSlug === null) {
        $clubSlug = photo_club_slug($filename);
    }

    $stmt = db()->prepare(
        'SELECT id, match_id
         FROM mcm_photos
         WHERE filename = :filename
         LIMIT 1'
    );
    $stmt->execute(['filename' => $filename]);
    $row = $stmt->fetch();

    if ($row === false) {
        $insert = db()->prepare(
            'INSERT INTO mcm_photos (match_id, filename, club)
             VALUES (:match_id, :filename, :club)'
        );
        $insert->execute([
            'match_id' => $matchId,
            'filename' => $filename,
            'club' => $clubSlug !== '' ? $clubSlug : null,
        ]);
        return;
    }

    if ($row['match_id'] === null) {
        $update = db()->prepare(
            'UPDATE mcm_photos
             SET match_id = :match_id, club = COALESCE(club, :club)
             WHERE id = :id AND match_id IS NULL'
        );
        $update->execute([
            'match_id' => $matchId,
            'club' => $clubSlug !== '' ? $clubSlug : null,
            'id' => $row['id'],
        ]);
    }
}

function claim_photos_for_match(int $matchId, string $kickoff, string $clubSlug): void
{
    if ($clubSlug === '') {
        return;
    }

    $window = kickoff_window($kickoff);
    if ($window === null) {
        return;
    }

    [$from, $to] = $window;
    foreach (processed_photos() as $path) {
        $name = basename($path);
        if (photo_club_slug($name) !== $clubSlug) {
            continue;
        }
        $mtime = filemtime($path);
        if ($mtime === false || $mtime < $from || $mtime > $to) {
            continue;
        }
        attach_photo_to_match($matchId, $name, $clubSlug);
    }
}

function club_photos(array $user): array
{
    $slug = club_slug((string) ($user['club'] ?? ''));
    if ($slug === '') {
        return [];
    }

    $paths = [];
    $seen = [];
    foreach (processed_photos() as $path) {
        $name = basename($path);
        if (photo_club_slug($name) !== $slug) {
            continue;
        }
        $paths[] = $path;
        $seen[$name] = true;
    }

    $stmt = db()->prepare(
        'SELECT filename
         FROM mcm_photos
         WHERE club = :club'
    );
    $stmt->execute(['club' => $slug]);
    foreach ($stmt->fetchAll() as $row) {
        $name = valid_photo((string) $row['filename']);
        if ($name === null || isset($seen[$name])) {
            continue;
        }
        $paths[] = __DIR__ . '/uploads/processed/' . $name;
        $seen[$name] = true;
    }

    usort($paths, static function (string $a, string $b): int {
        return filemtime($b) <=> filemtime($a);
    });

    return $paths;
}

function photos_for_match(int $matchId, string $kickoff, array $user): array
{
    unset($matchId, $kickoff);

    return club_photos($user);
}

function active_match_id(array $user): ?int
{
    $rows = db()->query('SELECT id, kickoff_at, club, created_by FROM mcm_matches')->fetchAll();
    $now = time();
    $bestId = null;
    $bestDist = PHP_INT_MAX;

    foreach ($rows as $row) {
        if (!can_open_match($user, $row)) {
            continue;
        }
        $moment = kickoff_moment((string) $row['kickoff_at']);
        $window = kickoff_window((string) $row['kickoff_at']);
        if ($moment === null || $window === null || $now < $window[0] || $now > $window[1]) {
            continue;
        }
        $dist = abs($now - $moment->getTimestamp());
        if ($dist < $bestDist) {
            $bestDist = $dist;
            $bestId = (int) $row['id'];
        }
    }

    return $bestId;
}

function visible_photos(array $user): array
{
    return club_photos($user);
}

function photo_in_list(array $images, ?string $photo): bool
{
    if ($photo === null) {
        return false;
    }

    foreach ($images as $img) {
        if (basename($img) === $photo) {
            return true;
        }
    }

    return false;
}

function receive_phone_photo(?string $clubSlug = null): array
{
    if (!isset($_FILES['photo'])) {
        return [];
    }

    $file = $_FILES['photo'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['error' => 'Bitte ein Foto wählen.'];
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['error' => 'Upload hat nicht geklappt.'];
    }

    $info = @getimagesize((string) $file['tmp_name']);
    $prefix = $clubSlug !== null && $clubSlug !== '' ? $clubSlug . '__' : '';
    $name = $prefix . 'PHONE_' . date('Ymd_His') . '.jpg';
    $target = __DIR__ . '/uploads/processed/' . $name;
    $saved = false;

    if (is_array($info) && $info[2] === IMAGETYPE_JPEG) {
        $saved = move_uploaded_file((string) $file['tmp_name'], $target);
    } elseif (is_array($info) && $info[2] === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
        $image = imagecreatefrompng((string) $file['tmp_name']);
        if ($image !== false) {
            $saved = imagejpeg($image, $target, 90);
            imagedestroy($image);
        }
    }

    if (!$saved) {
        return ['error' => 'Nur JPG oder PNG.'];
    }

    return ['filename' => $name];
}

function graphic_template_kinds(): array
{
    return [
        'lineup' => 'Aufstellung',
        'goal' => 'Tor',
        'pause' => 'Halbzeit',
        'final' => 'Endstand',
    ];
}

function graphic_template_file(string $slug, string $kind): ?string
{
    if ($slug === '' || !isset(graphic_template_kinds()[$kind])) {
        return null;
    }

    return __DIR__ . '/uploads/templates/' . $slug . '__' . $kind . '.jpg';
}

function graphic_template_url(string $slug, string $kind): ?string
{
    $file = graphic_template_file($slug, $kind);
    if ($file === null || !is_file($file)) {
        return null;
    }

    return '/uploads/templates/' . rawurlencode(basename($file)) . '?v=' . filemtime($file);
}

function graphic_text_fonts(): array
{
    return [
        'Bebas Neue' => 'Bebas Neue',
        'Anton' => 'Anton',
        'Oswald' => 'Oswald',
        'Arial' => 'Arial',
        'Georgia' => 'Georgia',
    ];
}

function graphic_template_ratios(): array
{
    return [
        '9:16' => ['width' => 1080, 'height' => 1920],
        '4:3' => ['width' => 1440, 'height' => 1080],
        '1:1' => ['width' => 1080, 'height' => 1080],
    ];
}

function graphic_template_ratio_key(string $slug, string $kind, ?array $saved = null): string
{
    $ratios = graphic_template_ratios();
    $key = is_array($saved) ? (string) ($saved['ratio'] ?? '') : '';
    if (isset($ratios[$key])) {
        return $key;
    }

    $file = graphic_template_file($slug, $kind);
    if ($file === null || !is_file($file)) {
        return '9:16';
    }

    $size = graphic_template_size($slug, $kind);
    $ratio = $size['width'] / max(1, $size['height']);
    $best = '9:16';
    $bestGap = PHP_FLOAT_MAX;
    foreach ($ratios as $name => $box) {
        $gap = abs($ratio - ($box['width'] / $box['height']));
        if ($gap < $bestGap) {
            $best = $name;
            $bestGap = $gap;
        }
    }

    return $best;
}

function graphic_text_style_defaults(string $kind): array
{
    $sizes = [
        'lineup' => 48,
        'goal' => 72,
        'pause' => 96,
        'final' => 96,
    ];

    $places = [
        'lineup' => [8, 20],
        'goal' => [6, 58],
        'pause' => [6, 68],
        'final' => [6, 68],
    ];
    $place = $places[$kind] ?? [8, 20];

    return [
        'font' => 'Bebas Neue',
        'color' => '#f5c400',
        'size' => $sizes[$kind] ?? 48,
        'x' => $place[0],
        'y' => $place[1],
        'ratio' => '9:16',
    ];
}

function graphic_style_file(string $slug): string
{
    return __DIR__ . '/uploads/templates/' . $slug . '__style.json';
}

function graphic_text_styles(string $slug): array
{
    $file = graphic_style_file($slug);
    if (!is_file($file)) {
        return [];
    }
    $decoded = json_decode((string) file_get_contents($file), true);

    return is_array($decoded) ? $decoded : [];
}

function graphic_text_style(string $slug, string $kind): array
{
    $style = graphic_text_style_defaults($kind);
    $saved = graphic_text_styles($slug)[$kind] ?? null;
    if (!is_array($saved)) {
        $saved = null;
    } else {
        $font = (string) ($saved['font'] ?? '');
        if (isset(graphic_text_fonts()[$font])) {
            $style['font'] = $font;
        }
        $color = strtolower((string) ($saved['color'] ?? ''));
        if (preg_match('/^#[0-9a-f]{6}$/', $color) === 1) {
            $style['color'] = $color;
        }
        $size = (int) ($saved['size'] ?? 0);
        if ($size >= 16 && $size <= 200) {
            $style['size'] = $size;
        }
    }
    $style['ratio'] = graphic_template_ratio_key($slug, $kind, $saved);
    $place = graphic_pixel_position($kind, $style['ratio'], $saved);
    $style['x'] = $place['x'];
    $style['y'] = $place['y'];

    return $style;
}

function graphic_frame(string $ratio): array
{
    $ratios = graphic_template_ratios();

    return $ratios[$ratio] ?? $ratios['9:16'];
}

function graphic_pixel_position(string $kind, string $ratio, ?array $saved): array
{
    $frame = graphic_frame($ratio);
    $defaults = graphic_text_style_defaults($kind);
    if (is_array($saved) && ($saved['unit'] ?? '') === 'px') {
        $x = is_numeric($saved['x'] ?? null) ? (float) $saved['x'] : 0;
        $y = is_numeric($saved['y'] ?? null) ? (float) $saved['y'] : 0;
    } else {
        $xPercent = is_array($saved) && is_numeric($saved['x'] ?? null) ? (float) $saved['x'] : (float) $defaults['x'];
        $yPercent = is_array($saved) && is_numeric($saved['y'] ?? null) ? (float) $saved['y'] : (float) $defaults['y'];
        $x = max(0, min(100, $xPercent)) / 100 * $frame['width'];
        $y = max(0, min(100, $yPercent)) / 100 * $frame['height'];
    }

    return [
        'x' => (int) round(max(0, min($frame['width'], $x))),
        'y' => (int) round(max(0, min($frame['height'], $y))),
    ];
}

function graphic_template_size(string $slug, string $kind): array
{
    $file = graphic_template_file($slug, $kind);
    if ($file !== null && is_file($file)) {
        $info = @getimagesize($file);
        if (is_array($info) && (int) $info[0] > 0 && (int) $info[1] > 0) {
            return ['width' => (int) $info[0], 'height' => (int) $info[1]];
        }
    }

    return ['width' => 1080, 'height' => 1350];
}

function save_graphic_text_style(string $slug, string $kind): array
{
    if ($slug === '' || !isset(graphic_template_kinds()[$kind])) {
        return ['error' => 'Diese Vorlage gibt es nicht.'];
    }
    $font = (string) ($_POST['font'] ?? '');
    if (!isset(graphic_text_fonts()[$font])) {
        return ['error' => 'Diese Schrift gibt es nicht.'];
    }
    $color = strtolower((string) ($_POST['color'] ?? ''));
    if (preg_match('/^#[0-9a-f]{6}$/', $color) !== 1) {
        return ['error' => 'Bitte eine Farbe wählen.'];
    }
    $size = (int) ($_POST['size'] ?? 0);
    if ($size < 16 || $size > 200) {
        return ['error' => 'Die Grösse muss zwischen 16 und 200 liegen.'];
    }
    $ratio = (string) ($_POST['ratio'] ?? '');
    if (!isset(graphic_template_ratios()[$ratio])) {
        $ratio = graphic_template_ratio_key($slug, $kind, graphic_text_styles($slug)[$kind] ?? null);
    }
    $frame = graphic_frame($ratio);
    $fallback = graphic_pixel_position($kind, $ratio, graphic_text_styles($slug)[$kind] ?? null);
    $x = is_numeric($_POST['x'] ?? null) ? (int) round((float) $_POST['x']) : $fallback['x'];
    $y = is_numeric($_POST['y'] ?? null) ? (int) round((float) $_POST['y']) : $fallback['y'];
    $x = max(0, min($frame['width'], $x));
    $y = max(0, min($frame['height'], $y));

    $dir = dirname(graphic_style_file($slug));
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        return ['error' => 'Die Schrift konnte nicht gespeichert werden.'];
    }
    $all = graphic_text_styles($slug);
    $all[$kind] = [
        'font' => $font,
        'color' => $color,
        'size' => $size,
        'x' => $x,
        'y' => $y,
        'unit' => 'px',
        'ratio' => $ratio,
    ];
    $written = file_put_contents(
        graphic_style_file($slug),
        json_encode($all, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );

    return $written === false ? ['error' => 'Die Schrift konnte nicht gespeichert werden.'] : ['ok' => true];
}

function graphic_template_source_file(string $slug, string $kind): ?string
{
    $file = graphic_template_file($slug, $kind);
    if ($file === null) {
        return null;
    }

    return substr($file, 0, -4) . '__source.jpg';
}

function graphic_crop_template($image, string $ratioKey)
{
    $ratios = graphic_template_ratios();
    $box = $ratios[$ratioKey] ?? $ratios['9:16'];
    $targetRatio = $box['width'] / $box['height'];
    $width = imagesx($image);
    $height = imagesy($image);
    $imageRatio = $width / max(1, $height);
    if ($imageRatio > $targetRatio) {
        $cropHeight = $height;
        $cropWidth = (int) round($height * $targetRatio);
        $sx = (int) round(($width - $cropWidth) / 2);
        $sy = 0;
    } else {
        $cropWidth = $width;
        $cropHeight = (int) round($width / $targetRatio);
        $sx = 0;
        $sy = (int) round(($height - $cropHeight) / 2);
    }
    $cropWidth = max(1, min($width, $cropWidth));
    $cropHeight = max(1, min($height, $cropHeight));
    $sx = max(0, min($width - $cropWidth, $sx));
    $sy = max(0, min($height - $cropHeight, $sy));
    $cropped = imagecreatetruecolor($box['width'], $box['height']);
    $black = imagecolorallocate($cropped, 0, 0, 0);
    imagefilledrectangle($cropped, 0, 0, $box['width'], $box['height'], $black);
    imagecopyresampled(
        $cropped,
        $image,
        0,
        0,
        $sx,
        $sy,
        $box['width'],
        $box['height'],
        $cropWidth,
        $cropHeight
    );

    return $cropped;
}

function graphic_fit_template($image)
{
    $width = imagesx($image);
    $height = imagesy($image);
    $scale = min(1, 1920 / max($width, $height, 1));
    $nextWidth = max(1, (int) round($width * $scale));
    $nextHeight = max(1, (int) round($height * $scale));
    $fitted = imagecreatetruecolor($nextWidth, $nextHeight);
    $black = imagecolorallocate($fitted, 0, 0, 0);
    imagefilledrectangle($fitted, 0, 0, $nextWidth, $nextHeight, $black);
    imagecopyresampled($fitted, $image, 0, 0, 0, 0, $nextWidth, $nextHeight, $width, $height);
    imagedestroy($image);

    return $fitted;
}

function graphic_crop_file(string $source, string $target, string $ratio): array
{
    $image = @imagecreatefromjpeg($source);
    if ($image === false) {
        return ['error' => 'Upload hat nicht geklappt.'];
    }
    $cropped = graphic_crop_template($image, $ratio);
    imagedestroy($image);
    $saved = imagejpeg($cropped, $target, 90);
    imagedestroy($cropped);

    return $saved ? ['ok' => true] : ['error' => 'Upload hat nicht geklappt.'];
}

function save_graphic_template(string $slug, string $kind): array
{
    $target = graphic_template_file($slug, $kind);
    if ($target === null) {
        return ['error' => 'Diese Vorlage gibt es nicht.'];
    }
    $source = graphic_template_source_file($slug, $kind);
    $dir = dirname($target);
    if ($source === null || (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir))) {
        return ['error' => 'Upload hat nicht geklappt.'];
    }

    $ratio = (string) ($_POST['ratio'] ?? '');
    if (!isset(graphic_template_ratios()[$ratio])) {
        $ratio = '9:16';
    }

    $file = $_FILES['template'] ?? null;
    $hasUpload = is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if (!$hasUpload) {
        if (!is_file($source) && is_file($target)) {
            $existing = @imagecreatefromjpeg($target);
            if ($existing === false) {
                return ['error' => 'Upload hat nicht geklappt.'];
            }
            $fitted = graphic_fit_template($existing);
            $stored = imagejpeg($fitted, $source, 92);
            imagedestroy($fitted);
            if (!$stored) {
                return ['error' => 'Upload hat nicht geklappt.'];
            }
        }
        if (!is_file($source)) {
            return ['skipped' => true];
        }

        return graphic_crop_file($source, $target, $ratio);
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['error' => 'Upload hat nicht geklappt.'];
    }

    $info = @getimagesize((string) $file['tmp_name']);
    $image = false;
    if (is_array($info) && $info[2] === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) {
        $image = imagecreatefromjpeg((string) $file['tmp_name']);
    } elseif (is_array($info) && $info[2] === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
        $image = imagecreatefrompng((string) $file['tmp_name']);
    }
    if ($image === false) {
        return ['error' => 'Nur JPG oder PNG.'];
    }

    $fitted = graphic_fit_template($image);
    $stored = imagejpeg($fitted, $source, 92);
    imagedestroy($fitted);
    if (!$stored) {
        return ['error' => 'Upload hat nicht geklappt.'];
    }

    return graphic_crop_file($source, $target, $ratio);
}

function render_missing_template(string $title): void
{
    echo '<h1 class="gallery-title">' . h($title) . '</h1>';
    echo '<p class="lead">Für diese Grafik ist noch keine Vorlage hinterlegt.</p>';
    echo '<a class="btn" href="/templates.php">Vorlage hochladen</a>';
}

function render_brand_head(?array $user, bool $back = true, string $buttonAttrs = '', bool $profileLink = false): void
{
    require_once __DIR__ . '/clubs.php';
    $club = (string) ($user['club'] ?? '');
    $clubLogo = $club !== '' ? (club_logo_url($club) ?? swiss_team_logo($club)) : null;
    echo '<div class="gallery-head">';
    if ($back) {
        $attrs = $buttonAttrs !== '' ? $buttonAttrs : 'type="button" aria-label="Zurück" onclick="history.back()"';
        echo '<button class="back-link" ' . $attrs . '>';
        echo '<svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path d="M15 5L8 12l7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>';
        echo '</button>';
    } else {
        echo '<span></span>';
    }
    echo '<div class="brand-lockup">';
    echo '<img class="logo" src="/assets/mcm-logo.png?v=5" alt="Matchday Content Manager">';
    echo '<span class="brand-rule" aria-hidden="true"></span>';
    if ($profileLink) {
        echo '<a class="club-mark" href="/profile.php" aria-label="Profil">';
    } else {
        echo '<span class="club-mark">';
    }
    if ($clubLogo !== null) {
        echo '<img src="' . h($clubLogo) . '" alt="' . h($club) . '">';
    } else {
        echo '<span>' . h(club_initials($club)) . '</span>';
    }
    echo $profileLink ? '</a>' : '</span>';
    echo '</div></div>';
}

function render_fotogallery(array $user, array $images, string $pageUrl, string $uploadError): void
{
    render_brand_head($user);
    echo '<h1 class="gallery-title">Fotogallery</h1>';
    if ($uploadError !== '') {
        echo '<p class="form-error">' . h($uploadError) . '</p>';
    }
    if ($images === []) {
        echo '<p class="empty">Noch keine Bilder von diesem Spiel.</p>';
    } else {
        echo '<div class="grid gallery-column">';
        foreach ($images as $img) {
            $filename = basename($img);
            $href = $pageUrl . (str_contains($pageUrl, '?') ? '&' : '?') . 'photo=' . rawurlencode($filename);
            echo '<a class="item" href="' . h($href) . '">';
            echo '<img src="/uploads/processed/' . h(rawurlencode($filename)) . '" alt="" loading="lazy">';
            echo '</a>';
        }
        echo '</div>';
    }
    echo <<<'HTML'
<script>
setTimeout(function () {
    if (document.visibilityState === 'visible') {
        window.location.reload();
    }
}, 15000);
</script>
HTML;
}

function render_match_gallery(array $images, string $pageUrl, string $uploadError): void
{
    echo '<h2>Foto wählen</h2>';
    echo '<p class="lead">Nur Bilder von diesem Spiel. Aufnahmen von 2 Stunden vor dem Anpfiff bis 4 Stunden danach erscheinen hier von selbst.</p>';

    if ($images === []) {
        echo '<p class="empty">Noch keine Bilder von diesem Spiel.</p>';
    } else {
        echo '<div class="grid">';
        foreach ($images as $img) {
            $filename = basename($img);
            $href = $pageUrl . '&photo=' . rawurlencode($filename);
            echo '<a class="item" href="' . h($href) . '">';
            echo '<img src="/uploads/processed/' . h(rawurlencode($filename)) . '" alt="" loading="lazy">';
            echo '</a>';
        }
        echo '</div>';
    }

    if ($uploadError !== '') {
        echo '<p class="form-error">' . h($uploadError) . '</p>';
    }

    echo '<form class="form" method="post" action="' . h($pageUrl) . '" enctype="multipart/form-data">';
    echo '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
    echo '<label for="photo">Oder mit dem Handy aufnehmen</label>';
    echo '<input id="photo" name="photo" type="file" accept="image/jpeg,image/png" capture="environment">';
    echo '<button class="btn" type="submit">Hochladen</button>';
    echo '</form>';
    echo <<<'HTML'
<script>
setTimeout(function () {
    var input = document.getElementById('photo');
    if (document.visibilityState === 'visible' && (!input || !input.value)) {
        window.location.reload();
    }
}, 15000);
</script>
HTML;
}

function format_kickoff(string $value): string
{
    $dt = kickoff_moment($value);
    if ($dt === null) {
        return $value;
    }

    $days = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'];
    $months = [1 => 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'];

    return $days[(int) $dt->format('w')] . ' ' . $dt->format('j') . '. ' . $months[(int) $dt->format('n')] . ' · ' . $dt->format('H:i');
}
