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
    <link rel="manifest" href="/site.webmanifest?v=8">
    <meta name="apple-mobile-web-app-title" content="MCM">
    <meta name="application-name" content="MCM">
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
    unset($graphicFonts);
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
    <link rel="preload" href="/assets/fonts/bebas-neue-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/css/fonts.css?v=1">
    <link rel="stylesheet" href="/css/app.css?v=374">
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

    return '<script>window.cineluukGradient=' . json_encode($config, JSON_UNESCAPED_SLASHES) . ';</script>'
        . '<script defer src="/js/load-gradient.js?v=2"></script>';
}

function mcm_logo_src(): string
{
    return '/assets/mcm-logo.webp?v=8';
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

function render_legal_links(bool $fromProfile = false): void
{
    $origin = $fromProfile ? '?from=profile' : '';
    $links = [
        'privacy_link' => '/privacy.php' . $origin,
        'manual_link' => '/MCM_Dokumentation_DE.pdf',
        'terms_link' => '/terms.php' . $origin,
    ];
    echo '<p class="legal-links">';
    $separator = '';
    foreach ($links as $key => $path) {
        $external = $key === 'manual_link' ? ' target="_blank" rel="noopener noreferrer"' : '';
        echo $separator . '<a href="' . h($path) . '" data-label-key="' . h($key) . '"' . $external . '>' . h(t($key)) . '</a>';
        $separator = '<span aria-hidden="true"> · </span>';
    }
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
    echo '<div class="modal confirm-modal" id="confirm-delete-modal" hidden>';
    echo '<div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="confirm-delete-text">';
    echo '<p id="confirm-delete-text"></p>';
    echo '<div class="modal-actions">';
    echo '<button class="btn btn-cancel" id="confirm-delete-cancel" type="button">' . h(t('cancel')) . '</button>';
    echo '<button class="btn btn-danger" id="confirm-delete-ok" type="button">' . h(t('delete')) . '</button>';
    echo '</div></div></div>';
    echo '<script src="/js/save-feedback.js?v=10"></script>';
    echo '<script src="/js/confirm-delete.js?v=3"></script>';
    echo '<script>if("serviceWorker" in navigator){navigator.serviceWorker.register("/sw.js?v=3");}</script>';
    echo '</div></body></html>';
}

function render_photo_adjust(): void
{
    echo '<details class="photo-adjust">';
    echo '<summary>' . h(t('photo_adjust')) . '</summary>';
    echo '<div class="photo-adjust-body">';
    echo '<p class="photo-adjust-hint">' . h(t('move_photo')) . '</p>';
    echo '<label for="zoom">' . h(t('zoom')) . '</label>';
    echo '<input id="zoom" type="range" min="100" max="250" value="100">';
    echo '<label for="brightness">' . h(t('brightness')) . '</label>';
    echo '<input id="brightness" type="range" min="40" max="160" value="100">';
    echo '<label for="saturation">' . h(t('saturation')) . '</label>';
    echo '<input id="saturation" type="range" min="0" max="200" value="100">';
    echo '</div></details>';
}

function render_player_picker(string $id, string $placeholder): void
{
    $safeId = htmlspecialchars($id, ENT_QUOTES, 'UTF-8');
    $safePlaceholder = htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8');
    echo '<div class="club-picker player-picker" data-player-picker data-placeholder="' . $safePlaceholder . '">';
    echo '<div class="club-trigger">';
    echo '<span class="player-face-slot" hidden></span>';
    echo '<input class="club-query" id="' . $safeId . '" type="text" maxlength="40" value="" placeholder="' . $safePlaceholder . '" autocomplete="off" spellcheck="false" aria-label="' . $safePlaceholder . '" aria-autocomplete="list" aria-expanded="false" aria-haspopup="listbox" readonly>';
    echo '<span class="player-chosen-name" hidden></span>';
    echo '<span class="player-number"></span>';
    echo '<button class="player-clear" type="button" hidden aria-label="' . h(t('clear_player')) . '"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"></path></svg></button>';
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

function script_json(mixed $value): string
{
    return json_encode(
        $value,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
    );
}

function gallery_photo_ttl(): int
{
    return 48 * 3600;
}

function gallery_visible_limit(): int
{
    return 48;
}

function gallery_eager_limit(): int
{
    return 6;
}

function gallery_photo_expired(string $path): bool
{
    $mtime = @filemtime($path);

    return $mtime === false || $mtime <= (time() - gallery_photo_ttl());
}

function delete_gallery_photo(string $name): bool
{
    $name = basename($name);
    $path = __DIR__ . '/uploads/processed/' . $name;
    clearstatcache(true, $path);
    if (is_file($path) && !gallery_photo_expired($path)) {
        return true;
    }
    if (is_file($path) && !@unlink($path) && is_file($path)) {
        return false;
    }
    $thumb = gallery_thumb_file($name);
    if (is_file($thumb) && !@unlink($thumb) && is_file($thumb)) {
        return false;
    }
    @unlink(__DIR__ . '/data/gallery-feed-cache.json');
    if (!function_exists('db')) {
        return true;
    }
    try {
        $stmt = db()->prepare('DELETE FROM mcm_photos WHERE filename = :filename');
        $stmt->execute(['filename' => $name]);
    } catch (Throwable $e) {
        return false;
    }

    return true;
}

function purge_expired_gallery_photos(): bool
{
    static $result = null;
    if ($result !== null) {
        return $result;
    }
    $result = true;

    $dir = __DIR__ . '/uploads/processed/';
    $images = array_merge(
        glob($dir . '*.jpg') ?: [],
        glob($dir . '*.JPG') ?: [],
        glob($dir . '*.jpeg') ?: [],
        glob($dir . '*.JPEG') ?: []
    );
    foreach ($images as $path) {
        if (is_file($path) && gallery_photo_expired($path) && !delete_gallery_photo(basename($path))) {
            $result = false;
        }
    }
    foreach (glob($dir . '.phone-*.jpg') ?: [] as $path) {
        if (gallery_photo_expired($path) && !@unlink($path) && is_file($path)) {
            $result = false;
        }
    }
    foreach (glob(__DIR__ . '/uploads/processed/.thumbs/*.jpg') ?: [] as $thumb) {
        $name = basename($thumb);
        $full = __DIR__ . '/uploads/processed/' . $name;
        // A request may still be writing this temporary thumbnail.
        if (preg_match('/\.jpe?g\.tmp\.jpg$/i', $name) === 1 && !gallery_photo_expired($thumb)) {
            continue;
        }
        if ((!is_file($full) || gallery_photo_expired($full)) && !@unlink($thumb) && is_file($thumb)) {
            $result = false;
        }
    }

    if (!function_exists('db')) {
        return $result;
    }
    try {
        $rows = db()->query('SELECT filename FROM mcm_photos')->fetchAll();
    } catch (Throwable $e) {
        $result = false;
        return $result;
    }
    foreach ($rows as $row) {
        $name = basename((string) ($row['filename'] ?? ''));
        if ($name === '') {
            continue;
        }
        $path = $dir . $name;
        if ((!is_file($path) || gallery_photo_expired($path)) && !delete_gallery_photo($name)) {
            $result = false;
        }
    }

    return $result;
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

function gallery_feed_photo_paths(): array
{
    $dir = __DIR__ . '/uploads/processed';
    $cacheFile = __DIR__ . '/data/gallery-feed-cache.json';
    $before = @stat($dir);
    $now = time();

    // An FTP upload or deletion changes the directory stat. Only reuse a scan
    // from after the directory's last change to avoid same-second stat collisions.
    if ($before === false || max($before['mtime'], $before['ctime']) >= $now) {
        return processed_photos();
    }
    $signature = [$before['dev'], $before['ino'], $before['mtime'], $before['ctime']];
    $cached = json_decode((string) @file_get_contents($cacheFile), true);
    if (is_array($cached) && ($cached['directory'] ?? null) === $signature
        && ($cached['scanned'] ?? 0) > $now - 60 && is_array($cached['names'] ?? null)) {
        return array_map(static fn (string $name): string => $dir . '/' . basename($name), $cached['names']);
    }

    $paths = processed_photos();
    clearstatcache(true, $dir);
    $after = @stat($dir);
    if ($after !== false && $signature === [$after['dev'], $after['ino'], $after['mtime'], $after['ctime']]) {
        $json = json_encode(['directory' => $signature, 'scanned' => $now, 'names' => array_map('basename', $paths)]);
        if ($json !== false) {
            @file_put_contents($cacheFile, $json, LOCK_EX);
        }
    }

    return $paths;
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

function gallery_photo_url(string $filename, bool $thumb = false): string
{
    $url = '/gallery-photo.php?f=' . rawurlencode(basename($filename));
    if ($thumb) {
        $url .= '&s=thumb&v=' . gallery_thumb_edge();
    }

    return $url;
}

function gallery_thumb_url(string $filename): string
{
    return gallery_photo_url($filename, true);
}

function gallery_photo_max_edge(): int
{
    return 2560;
}

function gallery_thumb_edge(): int
{
    return 1080;
}

function gallery_thumb_quality(): int
{
    return 82;
}

function gallery_thumb_file(string $filename): string
{
    return __DIR__ . '/uploads/processed/.thumbs/' . basename($filename);
}

function gallery_normalize_photo(string $path): void
{
    if (!is_file($path)) {
        return;
    }
    $info = @getimagesize($path);
    if (!is_array($info)) {
        return;
    }
    $width = (int) ($info[0] ?? 0);
    $height = (int) ($info[1] ?? 0);
    $max = gallery_photo_max_edge();
    if ($width < 1 || $height < 1 || ($width <= $max && $height <= $max)) {
        return;
    }

    @ini_set('memory_limit', '512M');
    $scale = min($max / $width, $max / $height);
    $nextWidth = max(1, (int) round($width * $scale));
    $nextHeight = max(1, (int) round($height * $scale));
    $tmp = $path . '.norm.jpg';
    $saved = false;

    if (class_exists('Imagick')) {
        try {
            $image = new Imagick($path);
            if (method_exists($image, 'autoOrient')) {
                $image->autoOrient();
            }
            $image->thumbnailImage($nextWidth, $nextHeight, true);
            $image->setImageFormat('jpeg');
            $image->setImageCompressionQuality(88);
            $saved = (bool) $image->writeImage($tmp);
            $image->clear();
        } catch (Throwable $e) {
            $saved = false;
        }
    }

    if (!$saved && function_exists('imagecreatefromjpeg')) {
        $src = @imagecreatefromjpeg($path);
        if ($src !== false) {
            $dst = imagecreatetruecolor($nextWidth, $nextHeight);
            if ($dst !== false) {
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nextWidth, $nextHeight, $width, $height);
                $saved = imagejpeg($dst, $tmp, 88);
            }
        }
    }

    if ($saved && is_file($tmp)) {
        $keptMtime = @filemtime($path);
        rename($tmp, $path);
        if (is_int($keptMtime) && $keptMtime > 0) {
            @touch($path, $keptMtime);
        }
        $thumb = gallery_thumb_file(basename($path));
        if (is_file($thumb)) {
            @unlink($thumb);
        }
        return;
    }
    if (is_file($tmp)) {
        @unlink($tmp);
    }
}

function gallery_ensure_thumb(string $path): ?string
{
    if (!is_file($path)) {
        return null;
    }
    gallery_normalize_photo($path);
    $thumb = gallery_thumb_file(basename($path));
    $dir = dirname($thumb);
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        return null;
    }
    $info = @getimagesize($path);
    if (!is_array($info)) {
        return null;
    }
    $width = (int) ($info[0] ?? 0);
    $height = (int) ($info[1] ?? 0);
    if ($width < 1 || $height < 1) {
        return null;
    }
    $edge = gallery_thumb_edge();
    $needed = min($edge, max($width, $height));
    $srcMtime = @filemtime($path);
    $thumbMtime = is_file($thumb) ? @filemtime($thumb) : false;
    $thumbInfo = is_file($thumb) ? @getimagesize($thumb) : false;
    $thumbEdge = is_array($thumbInfo) ? max((int) ($thumbInfo[0] ?? 0), (int) ($thumbInfo[1] ?? 0)) : 0;
    if (
        $thumbMtime !== false
        && $srcMtime !== false
        && $thumbMtime >= $srcMtime
        && filesize($thumb) > 0
        && $thumbEdge >= $needed
    ) {
        return $thumb;
    }

    $scale = min(1, $edge / max($width, $height));
    $nextWidth = max(1, (int) round($width * $scale));
    $nextHeight = max(1, (int) round($height * $scale));
    $tmp = $thumb . '.tmp.jpg';
    $saved = false;
    $quality = gallery_thumb_quality();

    if (class_exists('Imagick')) {
        try {
            $image = new Imagick($path);
            if (method_exists($image, 'autoOrient')) {
                $image->autoOrient();
            }
            $image->thumbnailImage($nextWidth, $nextHeight, true);
            $image->setImageFormat('jpeg');
            $image->setImageCompressionQuality($quality);
            $saved = (bool) $image->writeImage($tmp);
            $image->clear();
        } catch (Throwable $e) {
            $saved = false;
        }
    }

    if (!$saved && function_exists('imagecreatefromjpeg')) {
        $src = @imagecreatefromjpeg($path);
        if ($src !== false) {
            $dst = imagecreatetruecolor($nextWidth, $nextHeight);
            if ($dst !== false) {
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nextWidth, $nextHeight, $width, $height);
                $saved = imagejpeg($dst, $tmp, $quality);
            }
        }
    }

    if (!$saved || !is_file($tmp)) {
        @unlink($tmp);
        return null;
    }
    rename($tmp, $thumb);

    return is_file($thumb) ? $thumb : null;
}

function user_can_view_gallery_photo(array $user, string $filename): bool
{
    $wanted = club_slug((string) ($user['club'] ?? ''));
    if ($wanted === '') {
        return false;
    }

    $fromName = photo_club_slug($filename);
    if ($fromName !== null && $fromName === $wanted) {
        return true;
    }

    try {
        $stmt = db()->prepare(
            'SELECT p.club, m.club AS match_club
             FROM mcm_photos p
             LEFT JOIN mcm_matches m ON m.id = p.match_id
             WHERE p.filename = :filename
             LIMIT 1'
        );
        $stmt->execute(['filename' => $filename]);
        $row = $stmt->fetch();
    } catch (Throwable $e) {
        return false;
    }

    if ($row === false) {
        return false;
    }

    $photoClub = club_slug((string) ($row['club'] ?? ''));
    $matchClub = club_slug((string) ($row['match_club'] ?? ''));

    return $photoClub === $wanted || $matchClub === $wanted;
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
    $stmt->closeCursor();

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

function club_photos(array $user, ?array $processedPaths = null): array
{
    $slug = club_slug((string) ($user['club'] ?? ''));
    if ($slug === '') {
        return [];
    }

    $paths = [];
    $seen = [];
    foreach ($processedPaths ?? processed_photos() as $path) {
        $name = basename($path);
        if (photo_club_slug($name) !== $slug || ($processedPaths !== null && gallery_photo_expired($path))) {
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

    return array_slice($paths, 0, gallery_visible_limit());
}

function render_gallery_page_item(string $filename, int $index): void
{
    $eager = $index < gallery_eager_limit();
    $thumb = gallery_thumb_url($filename);
    echo '<span class="item is-pending" data-photo="' . h($filename) . '">';
    echo '<span class="gallery-spin" aria-hidden="true"></span>';
    if ($eager) {
        echo '<img src="' . h($thumb) . '" alt="" decoding="async" loading="eager"' . ($index < 2 ? ' fetchpriority="high"' : '') . '>';
    } else {
        echo '<img data-src="' . h($thumb) . '" alt="" decoding="async" loading="lazy">';
    }
    echo '</span>';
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

function phone_photo_kind(string $path): string
{
    $handle = @fopen($path, 'rb');
    $head = is_resource($handle) ? (string) fread($handle, 32) : '';
    if (is_resource($handle)) {
        fclose($handle);
    }
    if (str_starts_with($head, "\xFF\xD8\xFF")) {
        return 'jpeg';
    }
    if (str_starts_with($head, "\x89PNG\r\n\x1A\n")) {
        return 'png';
    }
    if (str_starts_with($head, 'RIFF') && str_contains(substr($head, 0, 16), 'WEBP')) {
        return 'webp';
    }
    if (str_starts_with($head, 'GIF87a') || str_starts_with($head, 'GIF89a')) {
        return 'gif';
    }
    if (strlen($head) >= 12 && substr($head, 4, 4) === 'ftyp') {
        $brand = strtolower(substr($head, 8, 4));
        if (in_array($brand, ['heic', 'heif', 'mif1', 'msf1', 'heix', 'hevc', 'miaf'], true)) {
            return 'heic';
        }
    }

    $info = @getimagesize($path);
    if (!is_array($info)) {
        return '';
    }

    return match ((int) ($info[2] ?? 0)) {
        IMAGETYPE_JPEG => 'jpeg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_GIF => 'gif',
        default => '',
    };
}

function phone_photo_orient_image($image, int $orientation)
{
    if ($orientation === 2) {
        imageflip($image, IMG_FLIP_HORIZONTAL);
    } elseif ($orientation === 3) {
        $image = imagerotate($image, 180, 0) ?: $image;
    } elseif ($orientation === 4) {
        imageflip($image, IMG_FLIP_VERTICAL);
    } elseif ($orientation === 5) {
        imageflip($image, IMG_FLIP_HORIZONTAL);
        $image = imagerotate($image, 270, 0) ?: $image;
    } elseif ($orientation === 6) {
        $image = imagerotate($image, 270, 0) ?: $image;
    } elseif ($orientation === 7) {
        imageflip($image, IMG_FLIP_HORIZONTAL);
        $image = imagerotate($image, 90, 0) ?: $image;
    } elseif ($orientation === 8) {
        $image = imagerotate($image, 90, 0) ?: $image;
    }

    return $image;
}

function phone_photo_write_jpeg($image, string $target): bool
{
    if ($image === false) {
        return false;
    }
    return imagejpeg($image, $target, 90);
}

function phone_photo_from_imagick(string $tmp, string $target): bool
{
    if (!class_exists('Imagick')) {
        return false;
    }
    try {
        $image = new Imagick();
        $image->readImage($tmp);
        if (method_exists($image, 'autoOrient')) {
            $image->autoOrient();
        } elseif (method_exists($image, 'autoOrientImage')) {
            $image->autoOrientImage();
        }
        $image->setImageFormat('jpeg');
        $image->setImageCompressionQuality(90);
        $image->stripImage();
        $saved = $image->writeImage($target);
        $image->clear();

        return (bool) $saved;
    } catch (Throwable $e) {
        return false;
    }
}

function store_phone_photo(string $clubSlug, ?int $matchId, int $userId, mixed $uploadId): array
{
    if (!is_string($uploadId) || ($uploadId !== '' && preg_match('/^[a-f0-9]{32}$/D', $uploadId) !== 1)) {
        return ['error' => t('upload_fail')];
    }
    $dir = __DIR__ . '/uploads/processed';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return ['error' => t('upload_fail')];
    }

    $prefix = $clubSlug === '' ? '' : $clubSlug . '__';
    $lock = null;
    if ($uploadId === '') {
        $name = $prefix . 'PHONE_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.jpg';
    } else {
        $key = substr(hash('sha256', $clubSlug . ':' . $userId . ':' . $matchId . ':' . $uploadId), 0, 32);
        $name = $prefix . 'PHONE_' . $key . '.jpg';
        // Serialize retries without leaving a lock file for each phone photo.
        $lock = @fopen($dir . '/.phone-upload-' . substr($key, 0, 2) . '.lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            if (is_resource($lock)) {
                fclose($lock);
            }
            return ['error' => t('upload_fail')];
        }
    }

    try {
        $received = $lock !== null && valid_photo($name) !== null
            ? ['filename' => $name]
            : receive_phone_photo($clubSlug, $name);
        if ($matchId !== null && isset($received['filename'])) {
            attach_photo_to_match($matchId, $received['filename'], $clubSlug);
        }
        return $received;
    } finally {
        if ($lock !== null) {
            fclose($lock);
        }
    }
}

function receive_phone_photo(string $clubSlug, string $name): array
{
    if (!isset($_FILES['photo'])) {
        return [];
    }

    $file = $_FILES['photo'];
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return ['error' => t('photo_choose')];
    }
    if ($error === UPLOAD_ERR_PARTIAL) {
        return ['error' => t('upload_fail'), 'incomplete' => true];
    }
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        return ['error' => t('upload_fail')];
    }
    if ($error !== UPLOAD_ERR_OK) {
        return ['error' => t('upload_fail')];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['error' => t('upload_fail')];
    }

    $dir = __DIR__ . '/uploads/processed';
    $target = $dir . '/.phone-' . bin2hex(random_bytes(12)) . '.jpg';
    $kind = phone_photo_kind($tmp);
    $saved = false;

    if ($kind === 'jpeg') {
        $saved = move_uploaded_file($tmp, $target);
        if ($saved && function_exists('exif_read_data') && function_exists('imagecreatefromjpeg')) {
            $exif = @exif_read_data($target);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            if ($orientation >= 2 && $orientation <= 8) {
                $image = @imagecreatefromjpeg($target);
                if ($image !== false) {
                    $saved = phone_photo_write_jpeg(phone_photo_orient_image($image, $orientation), $target);
                }
            }
        }
    } elseif ($kind === 'png' && function_exists('imagecreatefrompng')) {
        $saved = phone_photo_write_jpeg(@imagecreatefrompng($tmp), $target);
    } elseif ($kind === 'webp' && function_exists('imagecreatefromwebp')) {
        $saved = phone_photo_write_jpeg(@imagecreatefromwebp($tmp), $target);
    } elseif ($kind === 'gif' && function_exists('imagecreatefromgif')) {
        $saved = phone_photo_write_jpeg(@imagecreatefromgif($tmp), $target);
    }

    if (!$saved) {
        $saved = phone_photo_from_imagick($tmp, $target);
    }

    if (!$saved) {
        if (is_file($target)) {
            unlink($target);
        }

        return ['error' => t('jpg_png')];
    }

    if ($clubSlug !== '') {
        require_once __DIR__ . '/lut.php';
        apply_club_lut($target, $clubSlug);
    }
    gallery_normalize_photo($target);
    $published = $dir . '/' . $name;
    if (!@rename($target, $published)) {
        @unlink($target);
        return ['error' => t('upload_fail')];
    }
    gallery_ensure_thumb($published);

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

function graphic_default_template_file(string $kind): ?string
{
    if (!isset(graphic_template_kinds()[$kind])) {
        return null;
    }

    return __DIR__ . '/assets/templates/default__' . $kind . '.jpg';
}

function graphic_template_public_url(string $file): ?string
{
    if (!is_file($file)) {
        return null;
    }
    $assets = __DIR__ . '/assets/templates/';
    if (str_starts_with($file, $assets)) {
        return '/assets/templates/' . rawurlencode(basename($file)) . '?v=' . filemtime($file);
    }

    return '/uploads/templates/' . rawurlencode(basename($file)) . '?v=' . filemtime($file);
}

function graphic_template_own_url(string $slug, string $kind): ?string
{
    $file = graphic_template_file($slug, $kind);
    if ($file === null) {
        return null;
    }

    return graphic_template_public_url($file);
}

function graphic_template_url(string $slug, string $kind): ?string
{
    $own = graphic_template_own_url($slug, $kind);
    if ($own !== null) {
        return $own;
    }
    $default = graphic_default_template_file($kind);

    return $default === null ? null : graphic_template_public_url($default);
}

function graphic_template_ready(string $slug, string $kind): bool
{
    return graphic_template_url($slug, $kind) !== null;
}

function graphic_template_source_url(string $slug, string $kind): ?string
{
    $file = graphic_template_source_file($slug, $kind);
    if ($file !== null && is_file($file)) {
        return graphic_template_public_url($file);
    }
    $own = graphic_template_own_url($slug, $kind);
    if ($own !== null) {
        return $own;
    }
    $defaultSource = graphic_default_template_source_file($kind);
    if ($defaultSource !== null && is_file($defaultSource)) {
        return graphic_template_public_url($defaultSource);
    }

    return graphic_template_url($slug, $kind);
}

function graphic_template_own_source_url(string $slug, string $kind): ?string
{
    $file = graphic_template_source_file($slug, $kind);
    if ($file !== null && is_file($file)) {
        return graphic_template_public_url($file);
    }

    return graphic_template_own_url($slug, $kind);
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

function graphic_custom_font_exts(): array
{
    return ['woff2', 'woff', 'otf', 'ttf'];
}

function graphic_custom_font_family(string $slug, string $kind): string
{
    return 'MCM Club ' . $kind . ' ' . $slug;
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
        $family = graphic_custom_font_family($slug, $kind);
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

function graphic_number_mark_file(string $slug): ?string
{
    $file = __DIR__ . '/uploads/templates/' . $slug . '__number.png';

    return is_file($file) ? $file : null;
}

function graphic_number_mark_url(string $slug): ?string
{
    $file = graphic_number_mark_file($slug);
    if ($file === null) {
        return null;
    }

    return '/uploads/templates/' . rawurlencode(basename($file)) . '?v=' . filemtime($file);
}

function delete_graphic_number_mark(string $slug): array
{
    $file = graphic_number_mark_file($slug);
    if ($file !== null && !unlink($file)) {
        return ['error' => t('number_mark_fail')];
    }

    return ['ok' => true];
}

function save_graphic_number_mark(string $slug): array
{
    $file = $_FILES['number_mark'] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['error' => t('number_mark_fail')];
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['error' => t('number_mark_fail')];
    }
    $size = (int) ($file['size'] ?? 0);
    if ($size < 16 || $size > 2 * 1024 * 1024) {
        return ['error' => t('number_mark_too_big')];
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    $info = @getimagesize($tmp);
    $image = false;
    if (is_array($info) && $info[2] === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) {
        $image = imagecreatefromjpeg($tmp);
    } elseif (is_array($info) && $info[2] === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
        $image = imagecreatefrompng($tmp);
    } elseif (is_array($info) && defined('IMAGETYPE_WEBP') && $info[2] === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
        $image = imagecreatefromwebp($tmp);
    }
    if ($image === false) {
        return ['error' => t('jpg_png')];
    }
    $width = imagesx($image);
    $height = imagesy($image);
    if ($width < 8 || $height < 8 || $width > 2048 || $height > 2048) {
        imagedestroy($image);
        return ['error' => t('number_mark_too_big')];
    }
    $dir = __DIR__ . '/uploads/templates';
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        imagedestroy($image);
        return ['error' => t('number_mark_fail')];
    }
    imagealphablending($image, true);
    imagesavealpha($image, true);
    $target = $dir . '/' . $slug . '__number.png';
    $stored = imagepng($image, $target);
    imagedestroy($image);
    if (!$stored) {
        return ['error' => t('number_mark_fail')];
    }

    return ['ok' => true, 'url' => graphic_number_mark_url($slug)];
}

function graphic_captain_mark_path(string $slug, bool $substitute): string
{
    return __DIR__ . '/uploads/templates/' . $slug . ($substitute ? '__sub-captain.png' : '__captain.png');
}

function graphic_captain_mark_file(string $slug, bool $substitute = false): ?string
{
    $file = graphic_captain_mark_path($slug, $substitute);

    return is_file($file) ? $file : null;
}

function graphic_captain_mark_url(string $slug, bool $substitute = false): ?string
{
    $file = graphic_captain_mark_file($slug, $substitute);
    if ($file === null) {
        return null;
    }

    return '/uploads/templates/' . rawurlencode(basename($file)) . '?v=' . filemtime($file);
}

function delete_graphic_captain_mark(string $slug, bool $substitute = false): array
{
    $file = graphic_captain_mark_file($slug, $substitute);
    if ($file !== null && !unlink($file)) {
        return ['error' => t('captain_mark_fail')];
    }

    return ['ok' => true];
}

function save_graphic_captain_mark(string $slug, bool $substitute = false): array
{
    $file = $_FILES['captain_mark'] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['error' => t('captain_mark_fail')];
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['error' => t('captain_mark_fail')];
    }
    $size = (int) ($file['size'] ?? 0);
    if ($size < 16 || $size > 2 * 1024 * 1024) {
        return ['error' => t('captain_mark_too_big')];
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    $info = @getimagesize($tmp);
    $image = false;
    if (is_array($info) && $info[2] === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) {
        $image = imagecreatefromjpeg($tmp);
    } elseif (is_array($info) && $info[2] === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
        $image = imagecreatefrompng($tmp);
    } elseif (is_array($info) && defined('IMAGETYPE_WEBP') && $info[2] === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
        $image = imagecreatefromwebp($tmp);
    }
    if ($image === false) {
        return ['error' => t('jpg_png')];
    }
    $width = imagesx($image);
    $height = imagesy($image);
    if ($width < 8 || $height < 8 || $width > 2048 || $height > 2048) {
        imagedestroy($image);
        return ['error' => t('captain_mark_too_big')];
    }
    $dir = __DIR__ . '/uploads/templates';
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        imagedestroy($image);
        return ['error' => t('captain_mark_fail')];
    }
    imagealphablending($image, true);
    imagesavealpha($image, true);
    $target = graphic_captain_mark_path($slug, $substitute);
    $stored = imagepng($image, $target);
    imagedestroy($image);
    if (!$stored) {
        return ['error' => t('captain_mark_fail')];
    }

    return ['ok' => true, 'url' => graphic_captain_mark_url($slug, $substitute)];
}

function graphic_template_ratios(): array
{
    return [
        '9:16' => ['width' => 1080, 'height' => 1920],
        '3:4' => ['width' => 1080, 'height' => 1440],
        '1:1' => ['width' => 1080, 'height' => 1080],
    ];
}

function graphic_format_key(string $value): ?string
{
    $value = $value === '4:3' ? '3:4' : $value;
    return isset(graphic_template_ratios()[$value]) ? $value : null;
}

function graphic_primary_format(string $club, string $kind): string
{
    return graphic_template_ratio_key($club, $kind, graphic_text_styles($club)[$kind] ?? null);
}

function graphic_active_format_file(string $club, string $kind): string
{
    return __DIR__ . '/uploads/templates/' . $club . '__' . $kind . '__active-format.json';
}

function graphic_active_format(string $club, string $kind): string
{
    $path = graphic_active_format_file($club, $kind);
    $saved = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
    return (is_string($saved) ? graphic_format_key($saved) : null) ?? graphic_primary_format($club, $kind);
}

function graphic_set_active_format(string $club, string $kind, string $format): bool
{
    $path = graphic_active_format_file($club, $kind);
    $temp = tempnam(dirname($path), '.format-');
    if ($temp === false) {
        return false;
    }
    if (file_put_contents($temp, json_encode($format)) !== false && rename($temp, $path)) {
        return true;
    }
    unlink($temp);
    return false;
}

function graphic_format_storage_slug(string $club, string $kind, string $format): string
{
    $primary = graphic_primary_format($club, $kind);
    if ($format === $primary || graphic_format_key($format) === null) {
        return $club;
    }
    return $club . '__format-' . str_replace(':', 'x', $format);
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
        $file = graphic_default_template_file($kind);
    }
    if ($file === null || !is_file($file)) {
        return graphic_default_text_styles()[$kind]['ratio'] ?? '9:16';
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

function graphic_legacy_default_size(string $kind): int
{
    $sizes = [
        'lineup' => 48,
        'goal' => 72,
        'pause' => 96,
        'final' => 96,
    ];

    return $sizes[$kind] ?? 48;
}

function graphic_default_text_color(?string $slug = null): string
{
    if ($slug === null || $slug === '') {
        return '#f5c400';
    }
    require_once __DIR__ . '/clubs.php';
    $color = swiss_team_color($slug);
    if ($color === null) {
        return '#f5c400';
    }

    return strtolower($color);
}

function graphic_upgrade_legacy_look(array $style, string $kind, string $slug, bool $pixelStyle): array
{
    $defaults = graphic_text_style_defaults($kind, $slug);
    if (strtolower((string) ($style['color'] ?? '')) === '#f5c400') {
        $style['color'] = $defaults['color'];
    }
    if (!$pixelStyle && (int) ($style['size'] ?? 0) === graphic_legacy_default_size($kind)) {
        $style['size'] = (int) $defaults['size'];
    }

    return $style;
}

function graphic_text_style_defaults(string $kind, ?string $slug = null): array
{
    $sizes = [
        'lineup' => 108,
        'goal' => 108,
        'pause' => 108,
        'final' => 108,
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
        'color' => graphic_default_text_color($slug),
        'size' => $sizes[$kind] ?? 64,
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
        $style['numberMark'] = 'hash';
        $style['differentSubs'] = false;
        $style['lineupLayout'] = 'stack';
        $style['subLineupLayout'] = 'stack';
        $style += graphic_lineup_spacing([]);
        $style['parts'] = graphic_lineup_part_defaults($style);
    }
    if ($kind === 'goal' || $kind === 'pause' || $kind === 'final') {
        $style['parts'] = graphic_goal_part_defaults($style, $kind);
    }

    return $style;
}

function graphic_lineup_spacing(array $values): array
{
    $spacing = [];
    foreach (['lineupSpacing', 'subLineupSpacing'] as $key) {
        $spacing[$key] = max(65, min(200, is_numeric($values[$key] ?? null) ? (int) $values[$key] : 100));
    }
    foreach (['lineupNumberOffset', 'subLineupNumberOffset'] as $key) {
        $spacing[$key] = max(-150, min(150, is_numeric($values[$key] ?? null) ? (int) $values[$key] : 0));
    }
    $captainScale = $values['subCaptainScale'] ?? null;
    $spacing['subCaptainScale'] = is_numeric($captainScale) ? max(50, min(200, (int) $captainScale)) : 100;
    $inlineEnd = $values['subLineupInlineEndX'] ?? null;
    $spacing['subLineupInlineEndX'] = is_numeric($inlineEnd) ? max(24, min(1080, (int) $inlineEnd)) : 1056;
    $mode = $values['subNumberMode'] ?? 'inherit';
    $spacing['subNumberMode'] = in_array($mode, ['inherit', 'show', 'hide'], true) ? $mode : 'inherit';

    return $spacing;
}

function graphic_goal_part_keys(): array
{
    return ['title', 'score', 'scorer', 'minute'];
}

function graphic_lineup_part_keys(): array
{
    return ['title', 'number', 'name', 'captain', 'subNumber', 'subName'];
}

function graphic_style_part_keys(string $kind): array
{
    if ($kind === 'pause' || $kind === 'final') {
        return ['title', 'score', 'scorer', 'minute'];
    }
    if ($kind === 'goal') {
        return graphic_goal_part_keys();
    }
    if ($kind === 'lineup') {
        return graphic_lineup_part_keys();
    }

    return [];
}

function graphic_default_title_text(string $kind): string
{
    if ($kind === 'lineup') {
        return t('lineup_title_default');
    }
    if ($kind === 'goal') {
        return t('goal_title_default');
    }
    if ($kind === 'pause') {
        return t('halftime');
    }
    if ($kind === 'final') {
        return t('fulltime');
    }

    return '';
}

function graphic_title_part_defaults(array $base, string $kind): array
{
    $size = (int) ($base['size'] ?? 108);

    return [
        'font' => (string) ($base['fontKey'] ?? $base['font'] ?? 'Bebas Neue'),
        'fontKey' => (string) ($base['fontKey'] ?? $base['font'] ?? 'Bebas Neue'),
        'color' => (string) ($base['color'] ?? '#f5c400'),
        'size' => $size,
        'x' => 540,
        'y' => 56,
        'bold' => !empty($base['bold']),
        'italic' => !empty($base['italic']),
        'underline' => !empty($base['underline']),
        'align' => 'center',
        'uppercase' => false,
        'text' => graphic_default_title_text($kind),
    ];
}

function graphic_clean_title_text(string $value): string
{
    $text = trim((string) preg_replace('/\s+/u', ' ', $value));
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, 40);
    }

    return substr($text, 0, 40);
}

function graphic_kind_uses_score_parts(string $kind): bool
{
    return $kind === 'goal' || $kind === 'pause' || $kind === 'final';
}

function graphic_lineup_part_defaults(array $base): array
{
    $size = (int) ($base['size'] ?? 108);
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
        'title' => graphic_title_part_defaults($base, 'lineup'),
        'number' => $shared + ['x' => $x, 'y' => $y],
        'name' => $shared + ['x' => $nameX, 'y' => $y],
        'captain' => $shared + ['x' => $captainX, 'y' => $y, 'uppercase' => false],
        'subNumber' => $shared + ['x' => $x, 'y' => $subY],
        'subName' => $shared + ['x' => $nameX, 'y' => $subY],
    ];
}

function graphic_goal_part_defaults(array $base, string $kind = 'goal'): array
{
    $size = (int) ($base['size'] ?? 108);
    $gap = (int) round($size * 1.2);
    $parts = [];
    $keys = graphic_style_part_keys($kind);
    if ($keys === []) {
        $keys = graphic_goal_part_keys();
    }
    $scoreIndex = 0;
    foreach ($keys as $part) {
        $partSize = $size;
        if ($part === 'title') {
            $parts[$part] = graphic_title_part_defaults($base, $kind);
            continue;
        }
        $partY = (int) ($base['y'] ?? 0);
        $partY += $scoreIndex * $gap;
        $scoreIndex += 1;
        $parts[$part] = [
            'font' => (string) ($base['fontKey'] ?? $base['font'] ?? 'Bebas Neue'),
            'fontKey' => (string) ($base['fontKey'] ?? $base['font'] ?? 'Bebas Neue'),
            'color' => (string) ($base['color'] ?? '#f5c400'),
            'size' => $partSize,
            'x' => (int) ($base['x'] ?? 0),
            'y' => $partY,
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
            'font' => graphic_custom_font_family($slug, $kind),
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

function graphic_text_max_size(string $part, string $kind = ''): int
{
    return $part === 'title' || ($part === 'score' && ($kind === 'pause' || $kind === 'final')) ? 320 : 200;
}

function graphic_outline_color($value): string
{
    return is_string($value) && preg_match('/^#[0-9a-f]{6}$/iD', $value) === 1 ? strtolower($value) : '';
}

function graphic_outline_width($value): int
{
    return is_numeric($value) && (int) $value > 0 ? min(32, (int) $value) : 0;
}

function graphic_clean_part_style(string $slug, string $kind, string $part, array $saved, array $fallback): array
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
    $style['outlineColor'] = graphic_outline_color($saved['outlineColor'] ?? '');
    $style['outlineWidth'] = graphic_outline_width($saved['outlineWidth'] ?? 0);
    $size = (int) ($saved['size'] ?? 0);
    if ($size >= 16 && $size <= graphic_text_max_size($part, $kind)) {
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

function graphic_sponsor_url(string $slug, string $kind, int $slot, array $record): ?string
{
    $file = $record['file'] ?? '';
    $prefix = $slug . '__' . $kind . '__sponsor-' . $slot . '-';
    if (!is_string($file) || preg_match('/^' . preg_quote($prefix, '/') . '[a-f0-9]{24}\.webp$/D', $file) !== 1) {
        return null;
    }
    return graphic_template_public_url(__DIR__ . '/uploads/templates/' . $file);
}

function graphic_sponsor_upload(string $temp, string $target): bool
{
    $info = @getimagesize($temp);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
        || max($info[0], $info[1]) > 3072 || !function_exists('imagewebp')) {
        return false;
    }
    $bytes = file_get_contents($temp);
    $source = $bytes === false ? false : @imagecreatefromstring($bytes);
    if ($source === false) {
        return false;
    }
    $scale = min(1, 768 / max($info[0], $info[1]));
    $width = max(1, (int) round($info[0] * $scale));
    $height = max(1, (int) round($info[1] * $scale));
    $image = imagecreatetruecolor($width, $height);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
    return imagewebp($image, $target, 88) && is_file($target) && filesize($target) > 0;
}

function graphic_save_sponsors(string $slug, string $kind, array $previous, array $frame): array
{
    $posted = is_array($_POST['sponsor'] ?? null) ? $_POST['sponsor'] : [];
    $uploads = $_FILES['sponsor_file'] ?? [];
    $records = [];
    $newFiles = [];
    for ($slot = 1; $slot <= 4; $slot++) {
        $layout = is_array($posted[$slot] ?? null) ? $posted[$slot] : [];
        if (($layout['remove'] ?? '') === '1') {
            continue;
        }
        $old = is_array($previous[$slot] ?? null) ? $previous[$slot] : [];
        $uploadError = $uploads['error'][$slot] ?? UPLOAD_ERR_NO_FILE;
        if ($uploadError !== UPLOAD_ERR_NO_FILE) {
            $file = $slug . '__' . $kind . '__sponsor-' . $slot . '-' . bin2hex(random_bytes(12)) . '.webp';
            $target = __DIR__ . '/uploads/templates/' . $file;
            $tmp = (string) ($uploads['tmp_name'][$slot] ?? '');
            if ($uploadError !== UPLOAD_ERR_OK || (int) ($uploads['size'][$slot] ?? 0) > 2 * 1024 * 1024
                || !is_uploaded_file($tmp) || !graphic_sponsor_upload($tmp, $target)) {
                foreach (array_merge($newFiles, [$target]) as $path) {
                    if (is_file($path)) {
                        unlink($path);
                    }
                }
                return ['error' => t('sponsor_upload_error')];
            }
            $newFiles[] = $target;
        } elseif (graphic_sponsor_url($slug, $kind, $slot, $old) !== null) {
            $file = $old['file'];
        } else {
            continue;
        }
        $records[$slot] = [
            'file' => $file,
            'x' => max(0, min($frame['width'], (int) ($layout['x'] ?? $old['x'] ?? 72))),
            'y' => max(0, min($frame['height'], (int) ($layout['y'] ?? $old['y'] ?? $frame['height'] - 170))),
            'size' => max(24, min(480, (int) ($layout['size'] ?? $old['size'] ?? 144))),
        ];
    }
    return ['records' => $records, 'newFiles' => $newFiles];
}

function graphic_remove_replaced_sponsors(string $slug, string $kind, array $previous, array $current): void
{
    foreach ($previous as $slot => $record) {
        if (is_array($record) && ($current[$slot]['file'] ?? null) !== ($record['file'] ?? null)
            && graphic_sponsor_url($slug, $kind, (int) $slot, $record) !== null) {
            unlink(__DIR__ . '/uploads/templates/' . $record['file']);
        }
    }
}

function graphic_default_text_styles(): array
{
    static $styles;
    if (is_array($styles)) {
        return $styles;
    }
    $file = __DIR__ . '/assets/templates/default__style.json';
    if (!is_file($file)) {
        return [];
    }
    $decoded = json_decode((string) file_get_contents($file), true);

    return $styles = is_array($decoded) ? $decoded : [];
}

function graphic_text_style(string $club, string $kind, ?string $format = null): array
{
    $format = graphic_format_key($format ?? '') ?? graphic_active_format($club, $kind);
    $slug = graphic_format_storage_slug($club, $kind, $format);
    $style = graphic_text_style_defaults($kind, $club);
    $saved = graphic_text_styles($slug)[$kind] ?? null;
    if (!is_array($saved) || !empty($saved['useDefault'])) {
        $saved = graphic_default_text_styles()[$kind] ?? null;
        if (isset($saved['formats'][$format])) {
            $saved = $saved['formats'][$format];
        }
        if (is_array($saved) && $saved['ratio'] !== $format) {
            $heightScale = graphic_frame($format)['height'] / graphic_frame($saved['ratio'])['height'];
            $saved['y'] = (int) round($saved['y'] * $heightScale);
            foreach ($saved['parts'] as $part => $position) {
                $saved['parts'][$part]['y'] = (int) round($position['y'] * $heightScale);
                $saved['parts'][$part]['size'] = max(16, (int) round($position['size'] * min(1, $heightScale)));
            }
        }
    }
    if (!is_array($saved)) {
        $saved = null;
    } else {
        $font = (string) ($saved['font'] ?? '');
        $customUrl = graphic_custom_font_url($slug, $kind);
        if ($font === 'custom' && $customUrl !== null) {
            $style['font'] = graphic_custom_font_family($slug, $kind);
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
        if ($size >= 16 && $size <= graphic_text_max_size('score', $kind)) {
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
        $style = graphic_upgrade_legacy_look($style, $kind, $club, ($saved['unit'] ?? '') === 'px');
    }
    $style['ratio'] = $format;
    $style['sponsors'] = [];
    foreach ($saved['sponsors'] ?? [] as $slot => $sponsor) {
        if ((int) $slot >= 1 && (int) $slot <= 4 && is_array($sponsor)) {
            $url = graphic_sponsor_url($slug, $kind, (int) $slot, $sponsor);
            if ($url !== null) {
                $style['sponsors'][(int) $slot] = array_replace($sponsor, ['url' => $url]);
            }
        }
    }
    $place = graphic_pixel_position($kind, $style['ratio'], $saved);
    $style['x'] = $place['x'];
    $style['y'] = $place['y'];
    $style['imageZoom'] = 1.0;
    $style['imageX'] = null;
    $style['imageY'] = null;
    if (is_array($saved)) {
        $zoom = (float) ($saved['imageZoom'] ?? 1.0);
        if (abs($zoom - 2.1) < 0.001 && !isset($saved['imageX'], $saved['imageY'])) {
            $zoom = 1.0;
        }
        if ($zoom >= 0.05 && $zoom <= 4) {
            $style['imageZoom'] = $zoom;
        }
        if (is_numeric($saved['imageX'] ?? null) && is_numeric($saved['imageY'] ?? null)) {
            $style['imageX'] = (int) round((float) $saved['imageX']);
            $style['imageY'] = (int) round((float) $saved['imageY']);
        }
        if ($kind === 'lineup') {
            $style['showNumber'] = !empty($saved['showNumber']);
            $mark = (string) ($saved['numberMark'] ?? '');
            if (!in_array($mark, ['hash', 'none', 'custom'], true)) {
                $mark = (!array_key_exists('showHash', $saved) || !empty($saved['showHash'])) ? 'hash' : 'none';
            }
            $style['numberMark'] = $mark;
            $style['showHash'] = $mark === 'hash';
            $style['differentSubs'] = !empty($saved['differentSubs']);
            $layout = (string) ($saved['lineupLayout'] ?? 'stack');
            $style['lineupLayout'] = $layout === 'inline' ? 'inline' : 'stack';
            $subLayout = (string) ($saved['subLineupLayout'] ?? 'stack');
            $style['subLineupLayout'] = $subLayout === 'inline' ? 'inline' : 'stack';
            $style = array_replace($style, graphic_lineup_spacing($saved));
        }
    }
    if (graphic_style_part_keys($kind) !== []) {
        $defaults = graphic_kind_uses_score_parts($kind) ? graphic_goal_part_defaults($style, $kind) : graphic_lineup_part_defaults($style);
        $savedParts = is_array($saved) && is_array($saved['parts'] ?? null) ? $saved['parts'] : [];
        $parts = [];
        foreach (graphic_style_part_keys($kind) as $part) {
            $savedPart = is_array($savedParts[$part] ?? null) ? $savedParts[$part] : [];
            $parts[$part] = graphic_clean_part_style(
                $slug,
                $kind,
                $part,
                $savedPart,
                $defaults[$part]
            );
            if ($savedPart !== []) {
                $parts[$part] = graphic_upgrade_legacy_look($parts[$part], $kind, $club, ($saved['unit'] ?? '') === 'px');
            }
            if ($part === 'title') {
                $titleText = array_key_exists('text', $savedPart)
                    ? graphic_clean_title_text((string) $savedPart['text'])
                    : graphic_default_title_text($kind);
                if ($kind === 'pause' && in_array($titleText, ['Halbzeitstand', 'Score à la mi-temps', 'Risultato intervallo', 'Half-time score'], true)) {
                    $titleText = graphic_default_title_text($kind);
                }
                $parts[$part]['text'] = $titleText;
            }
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
    if ($kind === 'lineup') {
        $markUrl = graphic_captain_mark_url($slug);
        if ($markUrl !== null) {
            $style['captainMarkUrl'] = $markUrl;
        }
        $subMarkUrl = graphic_captain_mark_url($slug, true);
        if ($subMarkUrl !== null) {
            $style['subCaptainMarkUrl'] = $subMarkUrl;
        }
        $numberMarkUrl = graphic_number_mark_url($slug);
        if ($numberMarkUrl !== null) {
            $style['numberMarkUrl'] = $numberMarkUrl;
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

function graphic_output_size(string $slug, string $kind, ?string $format = null): array
{
    return graphic_frame(graphic_format_key($format ?? '') ?? graphic_active_format($slug, $kind));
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

function render_gallery_live_script(string $pageUrl, string $mode, int $matchId = 0): void
{
    $config = [
        'feed' => '/gallery-feed.php' . ($matchId > 0 ? '?match=' . $matchId : ''),
        'pageUrl' => $pageUrl,
        'mode' => $mode,
        'empty' => $mode === 'page' || $mode === 'pick' ? t('no_photos') : t('no_match_photos'),
        'interval' => 4000,
        'limit' => gallery_visible_limit(),
        'eager' => gallery_eager_limit(),
    ];
    echo '<script>window.MCM_GALLERY_LIVE=' . json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';</script>';
    echo '<script src="/js/gallery-live.js?v=5" defer></script>';
}

function render_processed_gallery(array $images, string $pageUrl, string $matchTitle): void
{
    unset($matchTitle);
    render_gallery_title();
    echo '<div data-gallery-live="pick">';
    if ($images === []) {
        echo '<p class="empty">' . h(t('no_photos')) . '</p>';
    } else {
        echo '<div class="gallery-pick-scroll">';
        echo '<div class="grid gallery-pick">';
        foreach ($images as $img) {
            $filename = basename($img);
            $href = $pageUrl . (str_contains($pageUrl, '?') ? '&' : '?') . 'photo=' . rawurlencode($filename);
            echo '<a class="item" href="' . h($href) . '">';
            echo '<img src="' . h(gallery_thumb_url($filename)) . '" alt="" loading="lazy" decoding="async">';
            echo '</a>';
        }
        echo '</div></div>';
    }
    echo '</div>';
    echo <<<'HTML'
<script>
(function () {
    var scroller = document.querySelector('.gallery-pick-scroll');
    function updateFade() {
        if (!scroller) {
            return;
        }
        var overflow = document.documentElement.scrollHeight - window.innerHeight;
        scroller.classList.toggle('is-fade-top', overflow > 8 && window.scrollY > 4);
        scroller.classList.toggle('is-fade-bottom', overflow > 8 && document.documentElement.scrollHeight - window.scrollY - window.innerHeight > 4);
    }
    if (scroller) {
        window.addEventListener('scroll', updateFade, { passive: true });
        window.addEventListener('resize', updateFade);
        updateFade();
        requestAnimationFrame(updateFade);
    }
    window.mcmGalleryFade = updateFade;
})();
</script>
HTML;
    $matchId = 0;
    if (preg_match('/[?&](?:match|id)=(\d+)/', $pageUrl, $found) === 1) {
        $matchId = (int) $found[1];
    }
    render_gallery_live_script($pageUrl, 'pick', $matchId);
}

function graphic_template_size(string $slug, string $kind): array
{
    $file = graphic_template_file($slug, $kind);
    if ($file === null || !is_file($file)) {
        $file = graphic_default_template_file($kind);
    }
    if ($file !== null && is_file($file)) {
        $info = @getimagesize($file);
        if (is_array($info) && (int) $info[0] > 0 && (int) $info[1] > 0) {
            return ['width' => (int) $info[0], 'height' => (int) $info[1]];
        }
    }

    return ['width' => 1080, 'height' => 1350];
}

function save_graphic_text_style(string $slug, string $kind, array $previousStyle): array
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
    $stylePart = (string) ($_POST['style_part'] ?? '');
    $size = (int) ($_POST['size'] ?? $previousStyle['parts'][$stylePart]['size'] ?? $previousStyle['size']);
    $maxSize = graphic_text_max_size($stylePart, $kind);
    if ($size < 16 || $size > $maxSize) {
        return ['error' => t('size_range', ['max' => $maxSize])];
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
        $numberMark = (string) ($_POST['show_hash'] ?? '1');
        if (!in_array($numberMark, ['0', '1', 'custom'], true)) {
            $numberMark = '1';
        }
        $savedStyle['numberMark'] = $numberMark === 'custom' ? 'custom' : ($numberMark === '0' ? 'none' : 'hash');
        $savedStyle['showHash'] = $savedStyle['numberMark'] === 'hash';
        $savedStyle['differentSubs'] = isset($_POST['different_subs']);
        $savedStyle['lineupLayout'] = ((string) ($_POST['lineup_layout'] ?? 'stack')) === 'inline' ? 'inline' : 'stack';
        $savedStyle['subLineupLayout'] = ((string) ($_POST['sub_lineup_layout'] ?? 'stack')) === 'inline' ? 'inline' : 'stack';
        $savedStyle += graphic_lineup_spacing($_POST);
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
            $partMaxSize = graphic_text_max_size($part, $kind);
            if ($partSize < 16 || $partSize > $partMaxSize) {
                return ['error' => t('size_range', ['max' => $partMaxSize])];
            }
            $partX = is_numeric($posted['x'] ?? null) ? (int) round((float) $posted['x']) : $x;
            $partY = is_numeric($posted['y'] ?? null) ? (int) round((float) $posted['y']) : $y;
            $parts[$part] = [
                'font' => $partFont,
                'color' => $partColor,
                'outlineColor' => graphic_outline_color($posted['outlineColor'] ?? ''),
                'outlineWidth' => graphic_outline_width($posted['outlineWidth'] ?? 0),
                'size' => $partSize,
                'x' => max(0, min($frame['width'], $partX)),
                'y' => max(0, min($frame['height'], $partY)),
                'bold' => ((string) ($posted['bold'] ?? '0')) === '1',
                'italic' => ((string) ($posted['italic'] ?? '0')) === '1',
                'underline' => ((string) ($posted['underline'] ?? '0')) === '1',
                'align' => $partAlign,
                'uppercase' => ((string) ($posted['uppercase'] ?? '0')) === '1',
            ];
            if ($part === 'title') {
                $parts[$part]['text'] = graphic_clean_title_text((string) ($posted['text'] ?? ''));
            }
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
    $previousSponsors = $all[$kind]['sponsors'] ?? [];
    $sponsors = graphic_save_sponsors($slug, $kind, $previousSponsors, $frame);
    if (isset($sponsors['error'])) {
        return $sponsors;
    }
    $savedStyle['sponsors'] = $sponsors['records'];
    $all[$kind] = $savedStyle;
    $image = save_graphic_template($slug, $kind, $previousStyle);
    if (isset($image['error'])) {
        foreach ($sponsors['newFiles'] as $path) {
            unlink($path);
        }
        return $image;
    }
    $written = file_put_contents(
        graphic_style_file($slug),
        json_encode($all, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        LOCK_EX
    );

    if ($written === false) {
        foreach ($sponsors['newFiles'] as $path) {
            unlink($path);
        }
        return ['error' => t('font_save_fail')];
    }
    graphic_remove_replaced_sponsors($slug, $kind, $previousSponsors, $sponsors['records']);
    return ['ok' => true];
}

function graphic_template_source_file(string $slug, string $kind): ?string
{
    $file = graphic_template_file($slug, $kind);
    if ($file === null) {
        return null;
    }

    return substr($file, 0, -4) . '__source.jpg';
}

function graphic_default_template_source_file(string $kind): ?string
{
    $file = graphic_default_template_file($kind);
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
    $zoom = max(0.05, $minZoom / 2, min(4.0, $zoom));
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

function reset_graphic_template(string $slug, string $kind, string $format): array
{
    $reset = delete_graphic_template($slug, $kind);
    if (isset($reset['error'])) {
        return $reset;
    }
    $font = graphic_custom_font_file($slug, $kind);
    if ($font !== null && !unlink($font)) {
        return ['error' => t('upload_fail')];
    }
    if ($kind === 'lineup') {
        foreach ([delete_graphic_captain_mark($slug), delete_graphic_captain_mark($slug, true), delete_graphic_number_mark($slug)] as $mark) {
            if (isset($mark['error'])) {
                return $mark;
            }
        }
    }
    $styles = graphic_text_styles($slug);
    $previousSponsors = $styles[$kind]['sponsors'] ?? [];
    $styles[$kind] = ['ratio' => $format, 'useDefault' => true];
    $json = json_encode($styles, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents(graphic_style_file($slug), $json, LOCK_EX) === false) {
        return ['error' => t('font_save_fail')];
    }
    graphic_remove_replaced_sponsors($slug, $kind, $previousSponsors, []);

    return ['ok' => true];
}

function save_graphic_template(string $slug, string $kind, array $previousStyle): array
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
        $x = is_numeric($_POST['image_x'] ?? null) ? (int) round((float) $_POST['image_x']) : null;
        $y = is_numeric($_POST['image_y'] ?? null) ? (int) round((float) $_POST['image_y']) : null;
        if (is_file($target) && $ratio === $previousStyle['ratio']
            && abs(graphic_posted_image_zoom() - $previousStyle['imageZoom']) < 0.0005
            && $x === $previousStyle['imageX'] && $y === $previousStyle['imageY']) {
            return ['skipped' => true];
        }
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

    $tmp = (string) $file['tmp_name'];
    $info = @getimagesize($tmp);
    $image = false;
    if (is_array($info) && $info[2] === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) {
        $image = @imagecreatefromjpeg($tmp);
        if ($image !== false && function_exists('exif_read_data')) {
            $exif = @exif_read_data($tmp);
            $image = phone_photo_orient_image($image, (int) ($exif['Orientation'] ?? 1));
        }
    } elseif (is_array($info) && $info[2] === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
        $image = imagecreatefrompng((string) $file['tmp_name']);
    } elseif (is_array($info) && $info[2] === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
        $image = imagecreatefromwebp((string) $file['tmp_name']);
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
    $clubLogo = $club !== '' ? (club_logo_url($club) ?? swiss_team_logo($club, 384)) : null;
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
    echo '<img class="logo" src="' . h(mcm_logo_src()) . '" alt="' . ($user === null ? '' : 'Matchday Content Manager') . '">';
    echo '<span class="brand-rule" aria-hidden="true"></span>';
    if ($user === null) {
        echo '<p class="brand-name">Matchday<br>Content<br>Manager</p>';
    } else {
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
    }
    echo '</div></div>';
}

function render_fotogallery(array $user, array $images, string $pageUrl, string $uploadError): void
{
    render_brand_head($user);
    echo '<div class="gallery-caption">';
    render_gallery_title($user);
    echo '</div>';
    if ($uploadError !== '') {
        echo '<p class="form-error">' . h($uploadError) . '</p>';
    }
    echo '<div data-gallery-live="column">';
    if ($images === []) {
        echo '<p class="empty">' . h(t('no_match_photos')) . '</p>';
    } else {
        echo '<div class="grid gallery-column">';
        foreach ($images as $img) {
            $filename = basename($img);
            $href = $pageUrl . (str_contains($pageUrl, '?') ? '&' : '?') . 'photo=' . rawurlencode($filename);
            echo '<a class="item" href="' . h($href) . '">';
            echo '<img src="' . h(gallery_thumb_url($filename)) . '" alt="" loading="lazy" decoding="async">';
            echo '</a>';
        }
        echo '</div>';
    }
    echo '</div>';
    $matchId = 0;
    if (preg_match('/[?&](?:match|id)=(\d+)/', $pageUrl, $found) === 1) {
        $matchId = (int) $found[1];
    }
    render_gallery_live_script($pageUrl, 'column', $matchId);
}

function render_match_gallery(array $images, string $pageUrl, string $uploadError): void
{
    echo '<h2>' . h(t('choose_photo')) . '</h2>';
    echo '<p class="lead">' . h(t('match_photos_lead')) . '</p>';

    echo '<div data-gallery-live="grid">';
    if ($images === []) {
        echo '<p class="empty">' . h(t('no_match_photos')) . '</p>';
    } else {
        echo '<div class="grid">';
        foreach ($images as $img) {
            $filename = basename($img);
            $href = $pageUrl . '&photo=' . rawurlencode($filename);
            echo '<a class="item" href="' . h($href) . '">';
            echo '<img src="' . h(gallery_thumb_url($filename)) . '" alt="" loading="lazy" decoding="async">';
            echo '</a>';
        }
        echo '</div>';
    }
    echo '</div>';

    if ($uploadError !== '') {
        echo '<p class="form-error">' . h($uploadError) . '</p>';
    }

    echo '<form class="form" method="post" action="' . h($pageUrl) . '" enctype="multipart/form-data">';
    echo '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
    echo '<label for="photo">' . h(t('or_phone')) . '</label>';
    echo '<label class="file-pick" for="photo">';
    echo '<span class="file-pick-btn">' . h(t('choose_photo')) . '</span>';
    echo '<span class="file-pick-text"></span>';
    echo '<input id="photo" name="photo" type="file" accept="image/*" aria-label="' . h(t('choose_photo')) . '">';
    echo '</label>';
    echo '<button class="btn" type="submit">' . h(t('upload')) . '</button>';
    echo '</form>';
    $matchId = 0;
    if (preg_match('/[?&](?:match|id)=(\d+)/', $pageUrl, $found) === 1) {
        $matchId = (int) $found[1];
    }
    render_gallery_live_script($pageUrl, 'grid', $matchId);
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
