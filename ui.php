<?php
declare(strict_types=1);

require_once __DIR__ . '/i18n.php';

function topbar(bool $showLogout): void
{
    unset($showLogout);

    echo '<header class="topbar">';
    echo '<button class="back-link" type="button" aria-label="' . h(t('back')) . '" onclick="history.back()">';
    echo '<svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path d="M15 5L8 12l7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>';
    echo '</button>';
    echo '</header>';
}

function splash_tags(): string
{
    $screens = [
        [440, 956, 3], [420, 912, 3], [402, 874, 3], [430, 932, 3], [393, 852, 3],
        [428, 926, 3], [390, 844, 3], [375, 812, 3], [360, 780, 3], [414, 896, 3],
        [414, 896, 2], [414, 736, 3], [375, 667, 2], [320, 568, 2],
        [1032, 1376, 2], [1024, 1366, 2], [834, 1210, 2], [834, 1194, 2],
        [820, 1180, 2], [834, 1112, 2], [810, 1080, 2], [744, 1133, 2], [768, 1024, 2],
    ];
    $html = '';
    foreach ($screens as [$cssW, $cssH, $dpr]) {
        foreach (['portrait', 'landscape'] as $orientation) {
            $portrait = $orientation === 'portrait';
            $width = ($portrait ? $cssW : $cssH) * $dpr;
            $height = ($portrait ? $cssH : $cssW) * $dpr;
            $media = '(device-width: ' . $cssW . 'px) and (device-height: ' . $cssH . 'px) and (-webkit-device-pixel-ratio: ' . $dpr . ') and (orientation: ' . $orientation . ')';
            $html .= '    <link rel="apple-touch-startup-image" href="/assets/splash/' . $width . 'x' . $height . '.png?v=1" media="' . $media . '">' . "\n";
        }
    }

    return $html;
}

function favicon_tags(): string
{
    return <<<'HTML'
    <link rel="icon" href="/favicon.ico?v=6" sizes="48x48">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/favicon/icon-32.png?v=6">
    <link rel="icon" type="image/png" sizes="16x16" href="/assets/favicon/icon-16.png?v=6">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=6">
    <link rel="apple-touch-icon" sizes="167x167" href="/assets/favicon/icon-167.png?v=6">
    <link rel="apple-touch-icon" sizes="152x152" href="/assets/favicon/icon-152.png?v=6">
    <link rel="apple-touch-icon" sizes="120x120" href="/assets/favicon/icon-120.png?v=6">
    <link rel="manifest" href="/site.webmanifest?v=7">
    <meta name="msapplication-TileColor" content="#070707">
    <meta name="msapplication-TileImage" content="/assets/favicon/icon-144.png?v=6">
HTML
    . splash_tags();
}

function page_start(string $title, bool $back = true, bool $graphicFonts = false): void
{
    $lang = current_lang();
    $htmlLang = ['de' => 'de-CH', 'it' => 'it-CH', 'fr' => 'fr-CH', 'en' => 'en'][$lang];
    $safe = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $icons = favicon_tags();
    $fontHref = htmlspecialchars($graphicFonts ? graphic_google_fonts_href() : 'https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap', ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!doctype html>
<html lang="{$htmlLang}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#070707">
    <meta name="color-scheme" content="dark">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <style>html,body{background:#070707;color:#f7f7f7;color-scheme:dark}</style>
{$icons}
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <title>{$safe}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js" as="script">
    <link href="{$fontHref}" rel="stylesheet">
    <link rel="stylesheet" href="/css/app.css?v=264">
</head>
HTML;
    echo '<body' . club_button_theme_attr() . '>';
    echo i18n_script();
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
        'intensity' => 0.7,
        'gradientSize' => 0.95,
        'color1Weight' => 0.62,
        'color2Weight' => 1.55,
        'speed' => 0.32,
        'color1' => $colors['color1'],
        'color3' => $colors['color3'],
        'color5' => $colors['color5'],
    ];

    return '<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>'
        . '<script>window.cineluukGradient=' . json_encode($config, JSON_UNESCAPED_SLASHES) . ';</script>'
        . '<script src="/liquid-gradient.js?v=13"></script>';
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
        return $gold;
    }

    $rgb = mcm_hex_rgb($hex);
    if (max($rgb) < 0.2) {
        return $white;
    }

    $club = mcm_rgb_hsl(...$rgb);
    if ($club['s'] < 0.08) {
        return $gold;
    }

    $colors = [];
    foreach ($gold as $key => $slotRgb) {
        $slot = mcm_rgb_hsl($slotRgb[0], $slotRgb[1], $slotRgb[2]);
        $colors[$key] = mcm_hsl_rgb($club['h'], $slot['s'], $slot['l']);
    }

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
    $iconHover = $ink === '#ffffff' ? 'none' : 'invert(1)';

    return ' style="--btn:' . h($color) . ';--btn-ink:' . h($ink) . ';--icon-filter:' . $icon . ';--icon-filter-hover:' . $iconHover . '"';
}

function render_legal_links(): void
{
    echo '<p class="legal-links">';
    echo '<a href="/privacy.php">' . h(t('privacy_link')) . '</a>';
    echo '<span aria-hidden="true"> · </span>';
    echo '<a href="/terms.php">' . h(t('terms_link')) . '</a>';
    echo '</p>';
}

function render_home_actions(bool $onHome = false, bool $open = false): void
{
    echo '<div class="home-actions">';
    echo '<a class="upload-link" href="/templates.php" aria-label="' . h(t('templates')) . '">';
    echo '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V5M8 8.5L12 4.5l4 4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path><path d="M5 15.5V19h14v-3.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>';
    echo '</a>';
    if ($onHome) {
        echo '<button class="add-match' . ($open ? ' is-open' : '') . '" id="show-form" type="button" aria-label="' . h(t('add_match')) . '" aria-expanded="' . ($open ? 'true' : 'false') . '">';
    } else {
        echo '<a class="add-match" href="/?create=1" aria-label="' . h(t('add_match')) . '">';
    }
    echo '<svg viewBox="0 0 24 24" width="32" height="32" aria-hidden="true"><path d="M12 5v14M5 12h14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"></path></svg>';
    echo $onHome ? '</button>' : '</a>';
    echo '<a class="profile-link" href="/profile.php" aria-label="' . h(t('profile')) . '">';
    echo '<svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><circle cx="12" cy="8" r="3.2" fill="none" stroke="currentColor" stroke-width="2"></circle><path d="M5.5 19.2c1.4-3 3.7-4.4 6.5-4.4s5.1 1.4 6.5 4.4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path></svg>';
    echo '</a>';
    echo '</div>';
}

function page_end(string $active): void
{
    unset($active);
    $uploadNew = json_encode(t('upload_new_file'), JSON_UNESCAPED_UNICODE);
    echo <<<HTML
<script>
document.querySelectorAll('.file-pick input[type="file"]').forEach(function (input) {
    input.addEventListener('change', function () {
        if (input.id === 'player-photo') {
            return;
        }
        var pick = input.closest('.file-pick');
        var text = pick && pick.querySelector('.file-pick-text');
        var btn = pick && pick.querySelector('.file-pick-btn');
        var file = input.files && input.files[0];
        if (text) {
            text.textContent = file ? file.name : '';
        }
        if (btn && file && input.id !== 'lut' && !input.classList.contains('template-test-file')) {
            btn.textContent = {$uploadNew};
        }
    });
});
document.addEventListener('touchstart', function () {}, { passive: true });
</script>
HTML;
    echo '</div></body></html>';
}

function render_player_picker(string $id, string $placeholder): void
{
    $safeId = htmlspecialchars($id, ENT_QUOTES, 'UTF-8');
    $safePlaceholder = htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8');
    echo '<div class="club-picker player-picker" data-player-picker data-placeholder="' . $safePlaceholder . '">';
    echo '<div class="club-trigger">';
    echo '<span class="player-face-slot" hidden></span>';
    echo '<input class="club-query" id="' . $safeId . '" type="text" maxlength="40" value="" placeholder="' . $safePlaceholder . '" autocomplete="off" spellcheck="false" aria-label="' . $safePlaceholder . '" aria-autocomplete="list" aria-expanded="false" aria-haspopup="listbox" readonly>';
    echo '<span class="player-number"></span>';
    echo '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2"></path></svg>';
    echo '</div>';
    echo '<div class="club-menu" role="listbox" hidden></div>';
    echo '</div>';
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
        return t('logo_fail');
    }

    $info = @getimagesize((string) $file['tmp_name']);
    $types = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];
    if (!is_array($info) || !isset($types[$info[2]])) {
        return t('logo_type');
    }

    $dir = __DIR__ . '/uploads/clubs';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return t('logo_fail');
    }

    $hash = hash('sha256', club_key($club));
    foreach (glob($dir . '/' . $hash . '.*') ?: [] as $old) {
        unlink($old);
    }

    $target = $dir . '/' . $hash . '.' . $types[$info[2]];
    if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
        return t('logo_fail');
    }

    return null;
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function gallery_photo_ttl(): int
{
    return 48 * 3600;
}

function gallery_photo_expired(string $path): bool
{
    $mtime = @filemtime($path);

    return $mtime === false || $mtime < (time() - gallery_photo_ttl());
}

function delete_gallery_photo(string $name): void
{
    $name = basename($name);
    $path = __DIR__ . '/uploads/processed/' . $name;
    if (is_file($path)) {
        @unlink($path);
    }
    if (!function_exists('db')) {
        return;
    }
    try {
        $stmt = db()->prepare('DELETE FROM mcm_photos WHERE filename = :filename');
        $stmt->execute(['filename' => $name]);
    } catch (Throwable $e) {
        return;
    }
}

function purge_expired_gallery_photos(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $dir = __DIR__ . '/uploads/processed/';
    $images = array_merge(
        glob($dir . '*.jpg') ?: [],
        glob($dir . '*.JPG') ?: [],
        glob($dir . '*.jpeg') ?: [],
        glob($dir . '*.JPEG') ?: []
    );
    foreach ($images as $path) {
        if (is_file($path) && gallery_photo_expired($path)) {
            delete_gallery_photo(basename($path));
        }
    }

    if (!function_exists('db')) {
        return;
    }
    try {
        $rows = db()->query('SELECT filename FROM mcm_photos')->fetchAll();
    } catch (Throwable $e) {
        return;
    }
    foreach ($rows as $row) {
        $name = basename((string) ($row['filename'] ?? ''));
        if ($name === '') {
            continue;
        }
        $path = $dir . $name;
        if (!is_file($path) || gallery_photo_expired($path)) {
            delete_gallery_photo($name);
        }
    }
}

function processed_photos(): array
{
    purge_expired_gallery_photos();

    $dir = __DIR__ . '/uploads/processed/';
    $images = array_merge(
        glob($dir . '*.jpg') ?: [],
        glob($dir . '*.JPG') ?: [],
        glob($dir . '*.jpeg') ?: [],
        glob($dir . '*.JPEG') ?: []
    );
    $images = array_values(array_filter($images, static function (string $path): bool {
        return is_file($path) && !gallery_photo_expired($path);
    }));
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
    if (gallery_photo_expired($path)) {
        delete_gallery_photo($name);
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

function match_is_today(string $kickoff): bool
{
    $moment = kickoff_moment($kickoff);
    if ($moment === null) {
        return false;
    }

    return $moment->format('Y-m-d') === (new DateTimeImmutable('now', new DateTimeZone('Europe/Zurich')))->format('Y-m-d');
}

function require_match_day(array $match): void
{
    if (!match_is_today((string) ($match['kickoff_at'] ?? ''))) {
        header('Location: /', true, 302);
        exit;
    }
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
        return ['error' => t('photo_choose')];
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['error' => t('upload_fail')];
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
        return ['error' => t('jpg_png')];
    }

    if ($clubSlug !== null && $clubSlug !== '') {
        require_once __DIR__ . '/lut.php';
        apply_club_lut($target, $clubSlug);
    }

    return ['filename' => $name];
}

function graphic_template_kinds(): array
{
    return [
        'lineup' => t('lineup'),
        'goal' => t('goal'),
        'pause' => t('halftime'),
        'final' => t('fulltime'),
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

function graphic_template_source_url(string $slug, string $kind): ?string
{
    $file = graphic_template_source_file($slug, $kind);
    if ($file === null || !is_file($file)) {
        return graphic_template_url($slug, $kind);
    }

    return '/uploads/templates/' . rawurlencode(basename($file)) . '?v=' . filemtime($file);
}

function graphic_text_fonts(): array
{
    return [
        'Bebas Neue' => 'Bebas Neue',
        'Anton' => 'Anton',
        'Oswald' => 'Oswald',
        'Teko' => 'Teko',
        'Barlow Condensed' => 'Barlow Condensed',
        'Staatliches' => 'Staatliches',
        'Russo One' => 'Russo One',
        'Archivo Black' => 'Archivo Black',
        'Archivo Narrow' => 'Archivo Narrow',
        'Fjalla One' => 'Fjalla One',
        'Passion One' => 'Passion One',
        'Alfa Slab One' => 'Alfa Slab One',
        'Bungee' => 'Bungee',
        'Rajdhani' => 'Rajdhani',
        'Saira Condensed' => 'Saira Condensed',
        'Pathway Gothic One' => 'Pathway Gothic One',
        'Yanone Kaffeesatz' => 'Yanone Kaffeesatz',
        'Roboto Condensed' => 'Roboto Condensed',
        'Montserrat' => 'Montserrat',
        'League Spartan' => 'League Spartan',
        'Big Shoulders Display' => 'Big Shoulders Display',
        'Alumni Sans' => 'Alumni Sans',
        'Squada One' => 'Squada One',
        'Chakra Petch' => 'Chakra Petch',
        'Arial' => 'Arial',
        'Georgia' => 'Georgia',
    ];
}

function graphic_google_fonts_href(): string
{
    $families = [];
    foreach (graphic_text_fonts() as $name) {
        if ($name === 'Arial' || $name === 'Georgia') {
            continue;
        }
        $families[] = 'family=' . str_replace(' ', '+', $name);
    }

    return 'https://fonts.googleapis.com/css2?' . implode('&', $families) . '&display=swap';
}

function graphic_custom_font_exts(): array
{
    return ['woff2', 'woff', 'otf', 'ttf'];
}

function graphic_custom_font_family(string $kind): string
{
    return 'MCM Club ' . $kind;
}

function graphic_custom_font_file(string $slug, string $kind): ?string
{
    if ($slug === '' || !isset(graphic_template_kinds()[$kind])) {
        return null;
    }
    foreach (graphic_custom_font_exts() as $ext) {
        $file = __DIR__ . '/uploads/templates/' . $slug . '__' . $kind . '.' . $ext;
        if (is_file($file)) {
            return $file;
        }
    }

    return null;
}

function graphic_custom_font_url(string $slug, string $kind): ?string
{
    $file = graphic_custom_font_file($slug, $kind);
    if ($file === null) {
        return null;
    }

    return '/uploads/templates/' . rawurlencode(basename($file)) . '?v=' . filemtime($file);
}

function graphic_custom_font_format(string $file): string
{
    $ext = strtolower((string) pathinfo($file, PATHINFO_EXTENSION));

    return [
        'woff2' => 'woff2',
        'woff' => 'woff',
        'ttf' => 'truetype',
        'otf' => 'opentype',
    ][$ext] ?? 'truetype';
}

function graphic_font_face_css(string $slug, ?string $onlyKind = null): string
{
    $css = '';
    foreach (graphic_template_kinds() as $kind => $label) {
        if ($onlyKind !== null && $kind !== $onlyKind) {
            continue;
        }
        $file = graphic_custom_font_file($slug, $kind);
        $url = graphic_custom_font_url($slug, $kind);
        if ($file === null || $url === null) {
            continue;
        }
        $family = graphic_custom_font_family($kind);
        $css .= '@font-face{font-family:"' . $family . '";src:url("' . $url . '") format("' . graphic_custom_font_format($file) . '");font-display:swap;}';
    }

    return $css === '' ? '' : '<style>' . $css . '</style>';
}

function graphic_font_bytes_ext(string $bytes): ?string
{
    if (strlen($bytes) < 4) {
        return null;
    }
    $head = substr($bytes, 0, 4);
    if ($head === 'wOF2') {
        return 'woff2';
    }
    if ($head === 'wOFF') {
        return 'woff';
    }
    if ($head === 'OTTO') {
        return 'otf';
    }
    if ($head === "\x00\x01\x00\x00" || $head === 'true' || $head === 'typ1') {
        return 'ttf';
    }

    return null;
}

function save_graphic_custom_font(string $slug, string $kind): array
{
    $file = $_FILES['custom_font'] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true];
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['error' => t('font_upload_fail')];
    }
    $size = (int) ($file['size'] ?? 0);
    if ($size < 16 || $size > 2 * 1024 * 1024) {
        return ['error' => t('font_too_big')];
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    $bytes = is_file($tmp) ? (string) file_get_contents($tmp) : '';
    $ext = graphic_font_bytes_ext($bytes);
    if ($ext === null) {
        return ['error' => t('font_type')];
    }
    $dir = __DIR__ . '/uploads/templates';
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        return ['error' => t('font_save_fail')];
    }
    foreach (graphic_custom_font_exts() as $old) {
        $oldFile = $dir . '/' . $slug . '__' . $kind . '.' . $old;
        if (is_file($oldFile)) {
            unlink($oldFile);
        }
    }
    $target = $dir . '/' . $slug . '__' . $kind . '.' . $ext;
    if (!move_uploaded_file($tmp, $target)) {
        return ['error' => t('font_save_fail')];
    }

    return ['ok' => true, 'saved' => true];
}

function graphic_template_ratios(): array
{
    return [
        '9:16' => ['width' => 1080, 'height' => 1920],
        '3:4' => ['width' => 1080, 'height' => 1440],
        '1:1' => ['width' => 1080, 'height' => 1080],
    ];
}

function graphic_template_ratio_key(string $slug, string $kind, ?array $saved = null): string
{
    $ratios = graphic_template_ratios();
    $key = is_array($saved) ? (string) ($saved['ratio'] ?? '') : '';
    if ($key === '4:3') {
        $key = '3:4';
    }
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

    $style = [
        'font' => 'Bebas Neue',
        'fontKey' => 'Bebas Neue',
        'color' => '#f5c400',
        'size' => $sizes[$kind] ?? 48,
        'x' => $place[0],
        'y' => $place[1],
        'ratio' => '9:16',
        'bold' => false,
        'italic' => false,
        'underline' => false,
        'align' => 'left',
        'uppercase' => $kind === 'lineup',
    ];
    if ($kind === 'lineup') {
        $style['showNumber'] = false;
        $style['showHash'] = true;
        $style['differentSubs'] = false;
        $style['parts'] = graphic_lineup_part_defaults($style);
    }
    if ($kind === 'goal' || $kind === 'pause' || $kind === 'final') {
        $style['parts'] = graphic_goal_part_defaults($style);
    }

    return $style;
}

function graphic_goal_part_keys(): array
{
    return ['score', 'scorer', 'minute'];
}

function graphic_lineup_part_keys(): array
{
    return ['number', 'name', 'captain', 'subNumber', 'subName', 'subCaptain'];
}

function graphic_style_part_keys(string $kind): array
{
    if ($kind === 'goal' || $kind === 'pause' || $kind === 'final') {
        return graphic_goal_part_keys();
    }
    if ($kind === 'lineup') {
        return graphic_lineup_part_keys();
    }

    return [];
}

function graphic_kind_uses_score_parts(string $kind): bool
{
    return $kind === 'goal' || $kind === 'pause' || $kind === 'final';
}

function graphic_lineup_part_defaults(array $base): array
{
    $size = (int) ($base['size'] ?? 48);
    $x = (int) ($base['x'] ?? 0);
    $y = (int) ($base['y'] ?? 0);
    $shared = [
        'font' => (string) ($base['fontKey'] ?? $base['font'] ?? 'Bebas Neue'),
        'fontKey' => (string) ($base['fontKey'] ?? $base['font'] ?? 'Bebas Neue'),
        'color' => (string) ($base['color'] ?? '#f5c400'),
        'size' => $size,
        'bold' => !empty($base['bold']),
        'italic' => !empty($base['italic']),
        'underline' => !empty($base['underline']),
        'align' => (string) ($base['align'] ?? 'left'),
        'uppercase' => !empty($base['uppercase']),
    ];

    $nameX = !empty($base['showNumber']) ? $x + (int) round($size * 1.7) : $x;
    $captainX = $x + (int) round($size * 8.2);
    $subY = $y + (int) round($size * 1.15 * 11);

    return [
        'number' => $shared + ['x' => $x, 'y' => $y],
        'name' => $shared + ['x' => $nameX, 'y' => $y],
        'captain' => $shared + ['x' => $captainX, 'y' => $y, 'uppercase' => false],
        'subNumber' => $shared + ['x' => $x, 'y' => $subY],
        'subName' => $shared + ['x' => $nameX, 'y' => $subY],
        'subCaptain' => $shared + ['x' => $captainX, 'y' => $subY, 'uppercase' => false],
    ];
}

function graphic_goal_part_defaults(array $base): array
{
    $size = (int) ($base['size'] ?? 72);
    $gap = (int) round($size * 1.2);
    $parts = [];
    foreach (graphic_goal_part_keys() as $index => $part) {
        $parts[$part] = [
            'font' => (string) ($base['fontKey'] ?? $base['font'] ?? 'Bebas Neue'),
            'fontKey' => (string) ($base['fontKey'] ?? $base['font'] ?? 'Bebas Neue'),
            'color' => (string) ($base['color'] ?? '#f5c400'),
            'size' => $size,
            'x' => (int) ($base['x'] ?? 0),
            'y' => (int) ($base['y'] ?? 0) + ($index * $gap),
            'bold' => !empty($base['bold']),
            'italic' => !empty($base['italic']),
            'underline' => !empty($base['underline']),
            'align' => (string) ($base['align'] ?? 'left'),
            'uppercase' => $part === 'scorer',
        ];
    }

    return $parts;
}

function graphic_resolve_font(string $slug, string $kind, string $font): array
{
    $customUrl = graphic_custom_font_url($slug, $kind);
    if ($font === 'custom' && $customUrl !== null) {
        return [
            'font' => graphic_custom_font_family($kind),
            'fontKey' => 'custom',
            'fontUrl' => $customUrl,
        ];
    }
    if (isset(graphic_text_fonts()[$font])) {
        return [
            'font' => $font,
            'fontKey' => $font,
        ];
    }

    return [
        'font' => 'Bebas Neue',
        'fontKey' => 'Bebas Neue',
    ];
}

function graphic_clean_part_style(string $slug, string $kind, array $saved, array $fallback): array
{
    if ($saved === []) {
        return $fallback;
    }
    $style = $fallback;
    $font = graphic_resolve_font($slug, $kind, (string) ($saved['font'] ?? $saved['fontKey'] ?? $fallback['fontKey'] ?? ''));
    $style['font'] = $font['font'];
    $style['fontKey'] = $font['fontKey'];
    if (isset($font['fontUrl'])) {
        $style['fontUrl'] = $font['fontUrl'];
    }
    $color = strtolower((string) ($saved['color'] ?? ''));
    if (preg_match('/^#[0-9a-f]{6}$/', $color) === 1) {
        $style['color'] = $color;
    }
    $size = (int) ($saved['size'] ?? 0);
    if ($size >= 16 && $size <= 200) {
        $style['size'] = $size;
    }
    if (is_numeric($saved['x'] ?? null)) {
        $style['x'] = (int) round((float) $saved['x']);
    }
    if (is_numeric($saved['y'] ?? null)) {
        $style['y'] = (int) round((float) $saved['y']);
    }
    $style['bold'] = !empty($saved['bold']);
    $style['italic'] = !empty($saved['italic']);
    $style['underline'] = !empty($saved['underline']);
    $align = (string) ($saved['align'] ?? $style['align']);
    if (in_array($align, ['left', 'center', 'right'], true)) {
        $style['align'] = $align;
    }
    if (array_key_exists('uppercase', $saved)) {
        $style['uppercase'] = !empty($saved['uppercase']);
    }

    return $style;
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
        $customUrl = graphic_custom_font_url($slug, $kind);
        if ($font === 'custom' && $customUrl !== null) {
            $style['font'] = graphic_custom_font_family($kind);
            $style['fontKey'] = 'custom';
            $style['fontUrl'] = $customUrl;
        } elseif (isset(graphic_text_fonts()[$font])) {
            $style['font'] = $font;
            $style['fontKey'] = $font;
        }
        $color = strtolower((string) ($saved['color'] ?? ''));
        if (preg_match('/^#[0-9a-f]{6}$/', $color) === 1) {
            $style['color'] = $color;
        }
        $size = (int) ($saved['size'] ?? 0);
        if ($size >= 16 && $size <= 200) {
            $style['size'] = $size;
        }
        $style['bold'] = !empty($saved['bold']);
        $style['italic'] = !empty($saved['italic']);
        $style['underline'] = !empty($saved['underline']);
        $align = (string) ($saved['align'] ?? 'left');
        if (in_array($align, ['left', 'center', 'right'], true)) {
            $style['align'] = $align;
        }
        if (array_key_exists('uppercase', $saved)) {
            $style['uppercase'] = !empty($saved['uppercase']);
        }
    }
    $style['ratio'] = graphic_template_ratio_key($slug, $kind, $saved);
    $place = graphic_pixel_position($kind, $style['ratio'], $saved);
    $style['x'] = $place['x'];
    $style['y'] = $place['y'];
    $style['imageZoom'] = 1.0;
    $style['imageX'] = null;
    $style['imageY'] = null;
    if (is_array($saved)) {
        $zoom = (float) ($saved['imageZoom'] ?? 1);
        if ($zoom >= 0.05 && $zoom <= 4) {
            $style['imageZoom'] = $zoom;
        }
        if (is_numeric($saved['imageX'] ?? null) && is_numeric($saved['imageY'] ?? null)) {
            $style['imageX'] = (int) round((float) $saved['imageX']);
            $style['imageY'] = (int) round((float) $saved['imageY']);
        }
        if ($kind === 'lineup') {
            $style['showNumber'] = !empty($saved['showNumber']);
            $style['showHash'] = !array_key_exists('showHash', $saved) || !empty($saved['showHash']);
            $style['differentSubs'] = !empty($saved['differentSubs']);
        }
    }
    if (graphic_style_part_keys($kind) !== []) {
        $defaults = graphic_kind_uses_score_parts($kind) ? graphic_goal_part_defaults($style) : graphic_lineup_part_defaults($style);
        $savedParts = is_array($saved) && is_array($saved['parts'] ?? null) ? $saved['parts'] : [];
        $parts = [];
        foreach (graphic_style_part_keys($kind) as $part) {
            $parts[$part] = graphic_clean_part_style(
                $slug,
                $kind,
                is_array($savedParts[$part] ?? null) ? $savedParts[$part] : [],
                $defaults[$part]
            );
        }
        $style['parts'] = $parts;
        $lead = graphic_kind_uses_score_parts($kind) ? 'score' : 'name';
        $style['font'] = $parts[$lead]['font'];
        $style['fontKey'] = $parts[$lead]['fontKey'];
        $style['color'] = $parts[$lead]['color'];
        $style['size'] = $parts[$lead]['size'];
        $style['x'] = $parts[$lead]['x'];
        $style['y'] = $parts[$lead]['y'];
        if (isset($parts[$lead]['fontUrl'])) {
            $style['fontUrl'] = $parts[$lead]['fontUrl'];
        }
    }

    return $style;
}

function graphic_frame(string $ratio): array
{
    $ratios = graphic_template_ratios();
    if ($ratio === '4:3') {
        $ratio = '3:4';
    }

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

function graphic_output_size(string $slug, string $kind): array
{
    $style = graphic_text_style($slug, $kind);
    $ratios = graphic_template_ratios();

    return $ratios[$style['ratio']] ?? $ratios['9:16'];
}

function selected_processed_photo(array $images): ?string
{
    $photo = valid_photo((string) ($_GET['photo'] ?? ''));
    if (!photo_in_list($images, $photo)) {
        return null;
    }

    return $photo;
}

function photographer_is_live(?array $user): bool
{
    if (!is_array($user)) {
        return false;
    }
    $slug = club_slug((string) ($user['club'] ?? ''));
    if ($slug === '') {
        return false;
    }
    $path = __DIR__ . '/data/camera-live.json';
    if (!is_file($path)) {
        return false;
    }
    $raw = file_get_contents($path);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        return false;
    }
    $updated = (int) ($data['updated'] ?? 0);
    if ($updated < time() - 40) {
        return false;
    }
    $clubs = $data['clubs'] ?? [];

    return is_array($clubs) && in_array($slug, $clubs, true);
}

function render_gallery_title(?array $user = null): void
{
    if ($user === null && function_exists('current_user')) {
        $current = current_user();
        $user = is_array($current) ? $current : null;
    }
    if (photographer_is_live($user)) {
        echo '<h1 class="gallery-title is-live">';
        echo '<span class="live-title__dot" aria-hidden="true"></span>';
        echo '<span class="live-title__text"><span class="live-title__live">' . h(t('live')) . '</span> ' . h(t('gallery')) . '</span>';
        echo '</h1>';
        return;
    }
    echo '<h1 class="gallery-title">' . h(t('gallery')) . '</h1>';
}

function render_processed_gallery(array $images, string $pageUrl, string $matchTitle): void
{
    unset($matchTitle);
    render_gallery_title();
    if ($images === []) {
        echo '<p class="empty">' . h(t('no_photos')) . '</p>';
    } else {
        echo '<div class="gallery-pick-scroll">';
        echo '<div class="grid gallery-pick">';
        foreach ($images as $img) {
            $filename = basename($img);
            $href = $pageUrl . (str_contains($pageUrl, '?') ? '&' : '?') . 'photo=' . rawurlencode($filename);
            echo '<a class="item" href="' . h($href) . '">';
            echo '<img src="/uploads/processed/' . h(rawurlencode($filename)) . '" alt="" loading="lazy">';
            echo '</a>';
        }
        echo '</div></div>';
    }
    echo <<<'HTML'
<script>
(function () {
    var scroller = document.querySelector('.gallery-pick-scroll');
    function updateFade() {
        if (!scroller) {
            return;
        }
        var overflow = scroller.scrollHeight - scroller.clientHeight;
        scroller.classList.toggle('is-fade-top', overflow > 8 && scroller.scrollTop > 4);
        scroller.classList.toggle('is-fade-bottom', overflow > 8 && scroller.scrollHeight - scroller.scrollTop - scroller.clientHeight > 4);
    }
    if (scroller) {
        scroller.addEventListener('scroll', updateFade, { passive: true });
        window.addEventListener('resize', updateFade);
        updateFade();
        requestAnimationFrame(updateFade);
    }
    setTimeout(function () {
        if (document.visibilityState === 'visible') {
            window.location.reload();
        }
    }, 15000);
})();
</script>
HTML;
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
        return ['error' => t('template_missing')];
    }
    $font = (string) ($_POST['font'] ?? '');
    $hasCustom = graphic_custom_font_file($slug, $kind) !== null;
    if ($font === 'custom') {
        if (!$hasCustom) {
            return ['error' => t('font_missing')];
        }
    } elseif (!isset(graphic_text_fonts()[$font])) {
        return ['error' => t('font_missing')];
    }
    $align = (string) ($_POST['align'] ?? 'left');
    if (!in_array($align, ['left', 'center', 'right'], true)) {
        $align = 'left';
    }
    $color = strtolower((string) ($_POST['color'] ?? ''));
    if (preg_match('/^#[0-9a-f]{6}$/', $color) !== 1) {
        return ['error' => t('color_missing')];
    }
    $size = (int) ($_POST['size'] ?? 0);
    if ($size < 16 || $size > 200) {
        return ['error' => t('size_range')];
    }
    $ratio = (string) ($_POST['ratio'] ?? '');
    if ($ratio === '4:3') {
        $ratio = '3:4';
    }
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
        return ['error' => t('font_save_fail')];
    }
    $all = graphic_text_styles($slug);
    $savedStyle = [
        'font' => $font,
        'color' => $color,
        'size' => $size,
        'x' => $x,
        'y' => $y,
        'unit' => 'px',
        'ratio' => $ratio,
        'imageZoom' => graphic_posted_image_zoom(),
        'imageX' => is_numeric($_POST['image_x'] ?? null) ? (int) round((float) $_POST['image_x']) : null,
        'imageY' => is_numeric($_POST['image_y'] ?? null) ? (int) round((float) $_POST['image_y']) : null,
        'bold' => ((string) ($_POST['bold'] ?? '0')) === '1',
        'italic' => ((string) ($_POST['italic'] ?? '0')) === '1',
        'underline' => ((string) ($_POST['underline'] ?? '0')) === '1',
        'align' => $align,
        'uppercase' => ((string) ($_POST['uppercase'] ?? '0')) === '1',
    ];
    if ($kind === 'lineup') {
        $savedStyle['showNumber'] = isset($_POST['show_number']);
        $savedStyle['showHash'] = ((string) ($_POST['show_hash'] ?? '1')) !== '0';
        $savedStyle['differentSubs'] = isset($_POST['different_subs']);
    }
    if (graphic_style_part_keys($kind) !== []) {
        $postedParts = is_array($_POST['part'] ?? null) ? $_POST['part'] : [];
        $parts = [];
        foreach (graphic_style_part_keys($kind) as $part) {
            $posted = is_array($postedParts[$part] ?? null) ? $postedParts[$part] : [
                'font' => $font,
                'color' => $color,
                'size' => $size,
                'x' => $x,
                'y' => $y,
                'bold' => ((string) ($_POST['bold'] ?? '0')) === '1' ? '1' : '0',
                'italic' => ((string) ($_POST['italic'] ?? '0')) === '1' ? '1' : '0',
                'underline' => ((string) ($_POST['underline'] ?? '0')) === '1' ? '1' : '0',
                'align' => $align,
                'uppercase' => ((string) ($_POST['uppercase'] ?? '0')) === '1' ? '1' : '0',
            ];
            $partFont = (string) ($posted['font'] ?? $font);
            if ($partFont === 'custom') {
                if (!$hasCustom) {
                    return ['error' => t('font_missing')];
                }
            } elseif (!isset(graphic_text_fonts()[$partFont])) {
                return ['error' => t('font_missing')];
            }
            $partAlign = (string) ($posted['align'] ?? 'left');
            if (!in_array($partAlign, ['left', 'center', 'right'], true)) {
                $partAlign = 'left';
            }
            $partColor = strtolower((string) ($posted['color'] ?? ''));
            if (preg_match('/^#[0-9a-f]{6}$/', $partColor) !== 1) {
                return ['error' => t('color_missing')];
            }
            $partSize = (int) ($posted['size'] ?? 0);
            if ($partSize < 16 || $partSize > 200) {
                return ['error' => t('size_range')];
            }
            $partX = is_numeric($posted['x'] ?? null) ? (int) round((float) $posted['x']) : $x;
            $partY = is_numeric($posted['y'] ?? null) ? (int) round((float) $posted['y']) : $y;
            $parts[$part] = [
                'font' => $partFont,
                'color' => $partColor,
                'size' => $partSize,
                'x' => max(0, min($frame['width'], $partX)),
                'y' => max(0, min($frame['height'], $partY)),
                'bold' => ((string) ($posted['bold'] ?? '0')) === '1',
                'italic' => ((string) ($posted['italic'] ?? '0')) === '1',
                'underline' => ((string) ($posted['underline'] ?? '0')) === '1',
                'align' => $partAlign,
                'uppercase' => ((string) ($posted['uppercase'] ?? '0')) === '1',
            ];
        }
        $savedStyle['parts'] = $parts;
        $lead = graphic_kind_uses_score_parts($kind) ? 'score' : 'name';
        $savedStyle['font'] = $parts[$lead]['font'];
        $savedStyle['color'] = $parts[$lead]['color'];
        $savedStyle['size'] = $parts[$lead]['size'];
        $savedStyle['x'] = $parts[$lead]['x'];
        $savedStyle['y'] = $parts[$lead]['y'];
        $savedStyle['bold'] = $parts[$lead]['bold'];
        $savedStyle['italic'] = $parts[$lead]['italic'];
        $savedStyle['underline'] = $parts[$lead]['underline'];
        $savedStyle['align'] = $parts[$lead]['align'];
        $savedStyle['uppercase'] = $parts[$lead]['uppercase'];
    }
    $all[$kind] = $savedStyle;
    $written = file_put_contents(
        graphic_style_file($slug),
        json_encode($all, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );

    return $written === false ? ['error' => t('font_save_fail')] : ['ok' => true];
}

function graphic_template_source_file(string $slug, string $kind): ?string
{
    $file = graphic_template_file($slug, $kind);
    if ($file === null) {
        return null;
    }

    return substr($file, 0, -4) . '__source.jpg';
}

function graphic_posted_image_zoom(): float
{
    $zoom = is_numeric($_POST['image_zoom'] ?? null) ? (float) $_POST['image_zoom'] : 1.0;
    if ($zoom < 0.05) {
        return 0.05;
    }
    if ($zoom > 4) {
        return 4.0;
    }

    return $zoom;
}

function graphic_cover_scale(int $imageWidth, int $imageHeight, int $frameWidth, int $frameHeight): float
{
    return max($frameWidth / max(1, $imageWidth), $frameHeight / max(1, $imageHeight));
}

function graphic_contain_scale(int $imageWidth, int $imageHeight, int $frameWidth, int $frameHeight): float
{
    return min($frameWidth / max(1, $imageWidth), $frameHeight / max(1, $imageHeight));
}

/**
 * @return array{zoom: float, x: int, y: int, width: float, height: float}
 */
function graphic_image_placement($image, string $ratioKey, ?float $zoom, ?float $x, ?float $y): array
{
    $frame = graphic_frame($ratioKey);
    $imageWidth = imagesx($image);
    $imageHeight = imagesy($image);
    $cover = graphic_cover_scale($imageWidth, $imageHeight, $frame['width'], $frame['height']);
    $contain = graphic_contain_scale($imageWidth, $imageHeight, $frame['width'], $frame['height']);
    $minZoom = $cover > 0 ? $contain / $cover : 1.0;
    $zoom = $zoom ?? 1.0;
    $zoom = max($minZoom, min(4.0, $zoom));
    $drawnWidth = $imageWidth * $cover * $zoom;
    $drawnHeight = $imageHeight * $cover * $zoom;
    if ($x === null || $y === null) {
        $x = ($frame['width'] - $drawnWidth) / 2;
        $y = ($frame['height'] - $drawnHeight) / 2;
    }
    if ($drawnWidth >= $frame['width']) {
        $x = max($frame['width'] - $drawnWidth, min(0, $x));
    } else {
        $x = max(0, min($frame['width'] - $drawnWidth, $x));
    }
    if ($drawnHeight >= $frame['height']) {
        $y = max($frame['height'] - $drawnHeight, min(0, $y));
    } else {
        $y = max(0, min($frame['height'] - $drawnHeight, $y));
    }

    return [
        'zoom' => $zoom,
        'x' => (int) round($x),
        'y' => (int) round($y),
        'width' => $drawnWidth,
        'height' => $drawnHeight,
    ];
}

function graphic_crop_template($image, string $ratioKey, ?float $zoom = null, ?float $x = null, ?float $y = null)
{
    $frame = graphic_frame($ratioKey);
    $place = graphic_image_placement($image, $ratioKey, $zoom, $x, $y);
    $cropped = imagecreatetruecolor($frame['width'], $frame['height']);
    $black = imagecolorallocate($cropped, 0, 0, 0);
    imagefilledrectangle($cropped, 0, 0, $frame['width'], $frame['height'], $black);

    $drawnLeft = $place['x'];
    $drawnTop = $place['y'];
    $drawnRight = $drawnLeft + $place['width'];
    $drawnBottom = $drawnTop + $place['height'];
    $left = max(0, $drawnLeft);
    $top = max(0, $drawnTop);
    $right = min($frame['width'], $drawnRight);
    $bottom = min($frame['height'], $drawnBottom);
    if ($right > $left && $bottom > $top && $place['width'] > 0 && $place['height'] > 0) {
        $srcX = ($left - $drawnLeft) / $place['width'] * imagesx($image);
        $srcY = ($top - $drawnTop) / $place['height'] * imagesy($image);
        $srcW = ($right - $left) / $place['width'] * imagesx($image);
        $srcH = ($bottom - $top) / $place['height'] * imagesy($image);
        imagecopyresampled(
            $cropped,
            $image,
            (int) round($left),
            (int) round($top),
            (int) round($srcX),
            (int) round($srcY),
            max(1, (int) round($right - $left)),
            max(1, (int) round($bottom - $top)),
            max(1, (int) round($srcW)),
            max(1, (int) round($srcH))
        );
    }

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
        return ['error' => t('upload_fail')];
    }
    $zoom = graphic_posted_image_zoom();
    $x = is_numeric($_POST['image_x'] ?? null) ? (float) $_POST['image_x'] : null;
    $y = is_numeric($_POST['image_y'] ?? null) ? (float) $_POST['image_y'] : null;
    $cropped = graphic_crop_template($image, $ratio, $zoom, $x, $y);
    imagedestroy($image);
    $saved = imagejpeg($cropped, $target, 90);
    imagedestroy($cropped);

    return $saved ? ['ok' => true] : ['error' => t('upload_fail')];
}

function delete_graphic_template(string $slug, string $kind): array
{
    $target = graphic_template_file($slug, $kind);
    $source = graphic_template_source_file($slug, $kind);
    if ($target === null || $source === null) {
        return ['error' => t('template_missing')];
    }
    foreach ([$target, $source] as $file) {
        if (is_file($file) && !unlink($file)) {
            return ['error' => t('upload_fail')];
        }
    }

    return ['ok' => true];
}

function save_graphic_template(string $slug, string $kind): array
{
    $target = graphic_template_file($slug, $kind);
    if ($target === null) {
        return ['error' => t('template_missing')];
    }
    $source = graphic_template_source_file($slug, $kind);
    $dir = dirname($target);
    if ($source === null || (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir))) {
        return ['error' => t('upload_fail')];
    }

    $ratio = (string) ($_POST['ratio'] ?? '');
    if ($ratio === '4:3') {
        $ratio = '3:4';
    }
    if (!isset(graphic_template_ratios()[$ratio])) {
        $ratio = '9:16';
    }

    $file = $_FILES['template'] ?? null;
    $hasUpload = is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if (!$hasUpload) {
        if (!is_file($source) && is_file($target)) {
            $existing = @imagecreatefromjpeg($target);
            if ($existing === false) {
                return ['error' => t('upload_fail')];
            }
            $fitted = graphic_fit_template($existing);
            $stored = imagejpeg($fitted, $source, 92);
            imagedestroy($fitted);
            if (!$stored) {
                return ['error' => t('upload_fail')];
            }
        }
        if (!is_file($source)) {
            return ['skipped' => true];
        }

        return graphic_crop_file($source, $target, $ratio);
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['error' => t('upload_fail')];
    }

    $info = @getimagesize((string) $file['tmp_name']);
    $image = false;
    if (is_array($info) && $info[2] === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) {
        $image = imagecreatefromjpeg((string) $file['tmp_name']);
    } elseif (is_array($info) && $info[2] === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
        $image = imagecreatefrompng((string) $file['tmp_name']);
    }
    if ($image === false) {
        return ['error' => t('jpg_png')];
    }

    $fitted = graphic_fit_template($image);
    $stored = imagejpeg($fitted, $source, 92);
    imagedestroy($fitted);
    if (!$stored) {
        return ['error' => t('upload_fail')];
    }

    return graphic_crop_file($source, $target, $ratio);
}

function render_missing_template(string $title): void
{
    echo '<h1 class="gallery-title">' . h($title) . '</h1>';
    echo '<p class="lead">' . h(t('missing_template')) . '</p>';
    echo '<a class="btn" href="/templates.php">' . h(t('upload_template')) . '</a>';
}

function render_brand_head(?array $user, bool $back = true, string $buttonAttrs = '', bool $profileLink = false): void
{
    require_once __DIR__ . '/clubs.php';
    $club = (string) ($user['club'] ?? '');
    $clubLogo = $club !== '' ? (club_logo_url($club) ?? swiss_team_logo($club)) : null;
    echo '<div class="gallery-head">';
    if ($back) {
        $attrs = $buttonAttrs !== '' ? $buttonAttrs : 'type="button" aria-label="' . h(t('back')) . '" onclick="history.back()"';
        echo '<button class="back-link" ' . $attrs . '>';
        echo '<svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path d="M15 5L8 12l7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>';
        echo '</button>';
    } else {
        echo '<span></span>';
    }
    echo '<div class="brand-lockup">';
    echo '<img class="logo" src="/assets/mcm-logo.png?v=6" alt="Matchday Content Manager">';
    echo '<span class="brand-rule" aria-hidden="true"></span>';
    if ($profileLink) {
        echo '<a class="club-mark" href="/profile.php" aria-label="' . h(t('profile')) . '">';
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
    echo '<div class="gallery-caption">';
    render_gallery_title($user);
    if ($images === []) {
        echo '<p class="empty">' . h(t('no_match_photos')) . '</p>';
    }
    echo '</div>';
    if ($uploadError !== '') {
        echo '<p class="form-error">' . h($uploadError) . '</p>';
    }
    if ($images !== []) {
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
    echo '<h2>' . h(t('choose_photo')) . '</h2>';
    echo '<p class="lead">' . h(t('match_photos_lead')) . '</p>';

    if ($images === []) {
        echo '<p class="empty">' . h(t('no_match_photos')) . '</p>';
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
    echo '<label for="photo">' . h(t('or_phone')) . '</label>';
    echo '<label class="file-pick" for="photo">';
    echo '<span class="file-pick-btn">' . h(t('choose_photo')) . '</span>';
    echo '<span class="file-pick-text"></span>';
    echo '<input id="photo" name="photo" type="file" accept="image/jpeg,image/png" capture="environment" aria-label="' . h(t('choose_photo')) . '">';
    echo '</label>';
    echo '<button class="btn" type="submit">' . h(t('upload')) . '</button>';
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

    $days = [t('wd_su'), t('wd_mo'), t('wd_tu'), t('wd_we'), t('wd_th'), t('wd_fr'), t('wd_sa')];
    $months = [
        1 => t('mon_short_1'), t('mon_short_2'), t('mon_short_3'), t('mon_short_4'),
        t('mon_short_5'), t('mon_short_6'), t('mon_short_7'), t('mon_short_8'),
        t('mon_short_9'), t('mon_short_10'), t('mon_short_11'), t('mon_short_12'),
    ];

    return $days[(int) $dt->format('w')] . ' ' . $dt->format('j') . '. ' . $months[(int) $dt->format('n')] . ' · ' . $dt->format('H:i');
}
