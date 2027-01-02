<?php
declare(strict_types=1);

require_once __DIR__ . '/i18n.php';

function club_lut_slug(string $club): string
{
    if (!function_exists('club_slug')) {
        require_once __DIR__ . '/auth.php';
    }

    return club_slug($club);
}

function club_lut_cube_path(string $slug): string
{
    return __DIR__ . '/data/luts/' . $slug . '.cube';
}

function club_lut_hald_path(string $slug): string
{
    return __DIR__ . '/data/luts/' . $slug . '-hald.png';
}

function club_lut_ready(string $club): bool
{
    $slug = club_lut_slug($club);
    return $slug !== '' && is_file(club_lut_cube_path($slug));
}

function club_lut_label(string $club): string
{
    $slug = club_lut_slug($club);
    $meta = __DIR__ . '/data/luts/' . $slug . '.txt';
    if ($slug === '' || !is_file($meta)) {
        return '';
    }

    return trim((string) file_get_contents($meta));
}

function save_club_lut(string $club, array $file): string
{
    $slug = club_lut_slug($club);
    if ($slug === '' || preg_match('/^[a-z0-9]{2,24}$/', $slug) !== 1) {
        return t('club_missing');
    }
    $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
        return t('lut_too_big');
    }
    if ($uploadError !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
        return t('lut_choose');
    }
    if ((int) ($file['size'] ?? 0) > 50 * 1024 * 1024) {
        return t('lut_too_big');
    }

    $original = basename((string) ($file['name'] ?? 'look.cube'));
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if ($ext !== 'cube') {
        return t('lut_type');
    }

    $parsed = parse_cube_lut((string) file_get_contents((string) $file['tmp_name']));
    if ($parsed === null) {
        return t('lut_read_fail');
    }

    $dir = __DIR__ . '/data/luts';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return t('lut_save_fail');
    }

    $cube = club_lut_cube_path($slug);
    $hald = club_lut_hald_path($slug);
    $cubeTemp = tempnam($dir, '.cube-');
    $haldTemp = tempnam($dir, '.hald-');
    try {
        if ($cubeTemp === false || $haldTemp === false || !copy((string) $file['tmp_name'], $cubeTemp)
            || !function_exists('imagecreatetruecolor') || !write_cube_hald($parsed, $haldTemp)
            || !chmod($cubeTemp, 0644) || !chmod($haldTemp, 0644)
            || !rename($cubeTemp, $cube) || !rename($haldTemp, $hald)) {
            return t('lut_save_fail');
        }
    } finally {
        foreach ([$cubeTemp, $haldTemp] as $temp) {
            if (is_string($temp) && is_file($temp)) {
                unlink($temp);
            }
        }
    }
    file_put_contents($dir . '/' . $slug . '.txt', $original);

    return '';
}

function remove_club_lut(string $club): string
{
    $slug = club_lut_slug($club);
    if ($slug === '') {
        return t('club_missing');
    }
    foreach ([club_lut_cube_path($slug), club_lut_hald_path($slug), __DIR__ . '/data/luts/' . $slug . '.txt'] as $path) {
        if (is_file($path) && !@unlink($path) && is_file($path)) {
            return t('lut_save_fail');
        }
    }
    return '';
}

function apply_club_lut(string $jpg, string $club): void
{
    $slug = club_lut_slug($club);
    $hald = $slug !== '' ? club_lut_hald_path($slug) : '';
    if ($hald === '' || !is_file($jpg) || !is_file($hald)) {
        return;
    }

    if (class_exists('Imagick')) {
        try {
            $image = new Imagick($jpg);
            $clut = new Imagick($hald);
            if ($image->haldClutImage($clut)) {
                $image->setImageFormat('jpeg');
                $image->setImageCompressionQuality(90);
                if ($image->writeImage($jpg)) {
                    return;
                }
            }
        } catch (Throwable $error) {
            // Continue with GD on hosts where Imagick cannot apply the HALD.
        }
    }

    if (!function_exists('imagecreatefromjpeg') || !function_exists('imagecreatefrompng')) {
        return;
    }
    $source = @imagecreatefromjpeg($jpg);
    $clut = @imagecreatefrompng($hald);
    if ($source === false || $clut === false || imagesx($clut) !== 512 || imagesy($clut) !== 512) {
        return;
    }
    $width = imagesx($source);
    $height = imagesy($source);
    $map = [];
    for ($y = 0; $y < 512; $y++) {
        for ($x = 0; $x < 512; $x++) {
            $map[] = imagecolorat($clut, $x, $y);
        }
    }
    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $rgb = imagecolorat($source, $x, $y);
            $index = (($rgb >> 18) & 63) + (($rgb >> 10) & 63) * 64 + (($rgb >> 2) & 63) * 4096;
            imagesetpixel($source, $x, $y, $map[$index]);
        }
    }
    $temp = tempnam(dirname($jpg), '.phone-lut-');
    if ($temp !== false) {
        if (!imagejpeg($source, $temp, 90) || !rename($temp, $jpg)) {
            @unlink($temp);
        }
    }
}

function parse_cube_lut(string $text): ?array
{
    $size = 0;
    $rows = [];
    foreach (preg_split('/\R/', $text) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, 'TITLE') || str_starts_with($line, 'DOMAIN_') || str_starts_with($line, 'LUT_1D_SIZE')) {
            continue;
        }
        if (preg_match('/^LUT_3D_SIZE\s+(\d+)/', $line, $match) === 1) {
            $size = (int) $match[1];
            continue;
        }
        if (preg_match('/^([0-9.]+)\s+([0-9.]+)\s+([0-9.]+)/', $line, $match) !== 1) {
            continue;
        }
        $rows[] = [(float) $match[1], (float) $match[2], (float) $match[3]];
    }
    if ($size < 2 || $size > 64 || count($rows) !== $size * $size * $size) {
        return null;
    }

    $max = 0.0;
    foreach ($rows as $row) {
        $max = max($max, $row[0], $row[1], $row[2]);
    }
    if ($max > 1.5) {
        foreach ($rows as $i => $row) {
            $rows[$i] = [$row[0] / 255, $row[1] / 255, $row[2] / 255];
        }
    }

    return ['size' => $size, 'rows' => $rows];
}

function sample_cube_lut(array $lut, float $r, float $g, float $b): array
{
    $size = (int) $lut['size'];
    $rows = $lut['rows'];
    $max = $size - 1;
    $rf = max(0, min($max, $r * $max));
    $gf = max(0, min($max, $g * $max));
    $bf = max(0, min($max, $b * $max));
    $r0 = (int) floor($rf);
    $g0 = (int) floor($gf);
    $b0 = (int) floor($bf);
    $r1 = min($max, $r0 + 1);
    $g1 = min($max, $g0 + 1);
    $b1 = min($max, $b0 + 1);
    $rd = $rf - $r0;
    $gd = $gf - $g0;
    $bd = $bf - $b0;

    $at = static function (int $ri, int $gi, int $bi) use ($rows, $size): array {
        return $rows[$ri + $gi * $size + $bi * $size * $size];
    };

    $c00 = lerp_rgb($at($r0, $g0, $b0), $at($r1, $g0, $b0), $rd);
    $c10 = lerp_rgb($at($r0, $g1, $b0), $at($r1, $g1, $b0), $rd);
    $c01 = lerp_rgb($at($r0, $g0, $b1), $at($r1, $g0, $b1), $rd);
    $c11 = lerp_rgb($at($r0, $g1, $b1), $at($r1, $g1, $b1), $rd);
    $c0 = lerp_rgb($c00, $c10, $gd);
    $c1 = lerp_rgb($c01, $c11, $gd);

    return lerp_rgb($c0, $c1, $bd);
}

function lerp_rgb(array $a, array $b, float $t): array
{
    return [
        $a[0] + ($b[0] - $a[0]) * $t,
        $a[1] + ($b[1] - $a[1]) * $t,
        $a[2] + ($b[2] - $a[2]) * $t,
    ];
}

function write_cube_hald(array $lut, string $target): bool
{
    $level = 64;
    $width = 512;
    $out = imagecreatetruecolor($width, $width);
    if ($out === false) {
        return false;
    }

    for ($y = 0; $y < $width; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $index = $y * $width + $x;
            $mapped = sample_cube_lut(
                $lut,
                ($index % $level) / ($level - 1),
                (intdiv($index, $level) % $level) / ($level - 1),
                intdiv($index, $level * $level) / ($level - 1)
            );
            $red = (int) round(max(0, min(1, $mapped[0])) * 255);
            $green = (int) round(max(0, min(1, $mapped[1])) * 255);
            $blue = (int) round(max(0, min(1, $mapped[2])) * 255);
            imagesetpixel($out, $x, $y, ($red << 16) | ($green << 8) | $blue);
        }
    }

    return imagepng($out, $target, 6);
}
