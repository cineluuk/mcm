<?php
declare(strict_types=1);

require_once __DIR__ . '/i18n.php';

function photographer_access(array $user): array
{
    $slug = club_slug((string) ($user['club'] ?? ''));
    $account = null;
    if ($slug !== '') {
        $stmt = db()->prepare(
            'SELECT ftp_user, ftp_pass
             FROM mcm_ftp_accounts
             WHERE club_slug = :slug
             LIMIT 1'
        );
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        if ($row !== false) {
            $account = $row;
        }
    }

    if ($account === null) {
        return [
            t('server') => '179.237.65.218',
            t('note') => t('no_camera'),
        ];
    }

    return [
        t('server') => '179.237.65.218',
        t('secure') => t('off'),
        t('port') => '21',
        t('username') => (string) $account['ftp_user'],
        t('password') => (string) $account['ftp_pass'],
        t('folder') => t('folder_value'),
        t('file_format') => t('camera_ftp_formats'),
    ];
}

function photographer_access_groups(array $user): array
{
    $access = photographer_access($user);
    if (isset($access[t('note')])) {
        return [
            [
                'title' => t('destination_settings'),
                'rows' => $access,
            ],
        ];
    }

    return [
        [
            'title' => t('destination_settings'),
            'rows' => [
                t('server') => $access[t('server')],
                t('secure') => $access[t('secure')],
                t('port') => $access[t('port')],
            ],
        ],
        [
            'title' => t('directory_settings'),
            'rows' => [
                t('username') => $access[t('username')],
                t('password') => $access[t('password')],
                t('folder') => $access[t('folder')],
                t('file_format') => $access[t('file_format')],
            ],
        ],
    ];
}

function photographer_pdf(array $user): string
{
    $club = trim((string) ($user['club'] ?? ''));

    return photographer_pdf_build($club, photographer_access_groups($user), photographer_crest_file($club));
}

function photographer_pdf_build(string $club, array $groups, ?string $crestFile): string
{
    $images = [];
    $logo = photographer_pdf_image(__DIR__ . '/assets/mcm-logo.png');
    if ($logo !== null) {
        $images['Im1'] = $logo;
    }
    $crest = $crestFile !== null ? photographer_pdf_image($crestFile) : null;
    if ($crest !== null) {
        $images['Im2'] = $crest;
    }

    $commands = [];
    $commands[] = '1 1 1 rg';
    $commands[] = '0 0 595 842 re f';

    $logoSize = 86.0;
    $crestSize = 68.0;
    $headerY = 742.0;
    $centerX = 297.5;
    if (isset($images['Im1'])) {
        $commands[] = photographer_pdf_draw_fitted('Im1', $images['Im1'], $centerX - 18 - $logoSize, $headerY, $logoSize, $logoSize);
    }
    $commands[] = '0.72 0.72 0.72 RG';
    $commands[] = '1.2 w';
    $commands[] = sprintf('%.2f %.2f m %.2f %.2f l S', $centerX, $headerY - 32, $centerX, $headerY + 32);
    if (isset($images['Im2'])) {
        $commands[] = photographer_pdf_draw_fitted('Im2', $images['Im2'], $centerX + 18, $headerY, $crestSize, $crestSize);
    } elseif ($club !== '') {
        require_once __DIR__ . '/ui.php';
        $initials = club_initials($club);
        $commands[] = photographer_pdf_text_at($initials, $centerX + 18 + ($crestSize / 2), $headerY - 8, 18, true, '0.55 0.42 0', 'center');
    }

    $titleY = 672.0;
    $titleSize = 22;
    $titleColor = photographer_pdf_title_color();
    $commands[] = photographer_pdf_text_at(t('photographer_access'), $centerX, $titleY, $titleSize, true, $titleColor, 'center');
    if ($club !== '') {
        $clubSize = round($titleSize * 1.15, 1);
        while ($clubSize > 16.1 && photographer_pdf_width($club, $clubSize, true) > 520) {
            $clubSize = round($clubSize - 0.5, 1);
        }
        $commands[] = photographer_pdf_text_at($club, $centerX, $titleY - 34, $clubSize, true, photographer_pdf_club_color($club), 'center');
    }

    $rowH = 44.0;
    $titleH = 28.0;
    $groupGap = 10.0;
    $cardX = 54.0;
    $cardW = 487.0;
    $padTop = 22.0;
    $padBottom = 14.0;
    $lastRow = 34.0;
    $rowCount = 0;
    $titleCount = 0;
    foreach ($groups as $group) {
        $titleCount += 1;
        $rowCount += count($group['rows'] ?? []);
    }
    $cardH = $padTop + $padBottom + $lastRow + (max(0, $rowCount - 1) * $rowH)
        + ($titleCount * $titleH) + (max(0, $titleCount - 1) * $groupGap);
    $cardTop = 568.0;
    $cardY = $cardTop - $cardH;
    $commands[] = photographer_pdf_round_rect($cardX, $cardY, $cardW, $cardH, 16, '0.965 0.965 0.965', '0.86 0.86 0.86');

    $textX = $cardX + 22;
    $y = $cardTop - $padTop - 8;
    $drawnRows = 0;
    foreach ($groups as $groupIndex => $group) {
        if ($groupIndex > 0) {
            $lineY = $y + 26;
            $commands[] = '0.86 0.86 0.86 RG';
            $commands[] = '0.6 w';
            $commands[] = sprintf('%.2f %.2f m %.2f %.2f l S', $cardX + 16, $lineY, $cardX + $cardW - 16, $lineY);
            $y -= $groupGap;
        }
        $title = (string) ($group['title'] ?? '');
        $commands[] = photographer_pdf_text_at($title, $textX, $y + 10, 12, true, '0.18 0.18 0.18', 'left');
        $y -= $titleH;
        foreach (($group['rows'] ?? []) as $label => $value) {
            if ($drawnRows > 0) {
                $lineY = $y + 26;
                $commands[] = '0.86 0.86 0.86 RG';
                $commands[] = '0.6 w';
                $commands[] = sprintf('%.2f %.2f m %.2f %.2f l S', $cardX + 16, $lineY, $cardX + $cardW - 16, $lineY);
            }
            $commands[] = photographer_pdf_text_at((string) $label, $textX, $y + 14, 10, false, '0.42 0.42 0.42', 'left');
            $valueSize = photographer_pdf_width((string) $value, 13, true) > ($cardW - 44) ? 11 : 13;
            $commands[] = photographer_pdf_text_at((string) $value, $textX, $y - 4, $valueSize, true, '0.08 0.08 0.08', 'left');
            $y -= $rowH;
            $drawnRows += 1;
        }
    }

    $helpY = $cardY - 28;
    $helpX = $textX;
    $helpSize = 12;
    $space = photographer_pdf_width(' ', $helpSize, false);
    $rightEdge = $cardX + $cardW - 22;
    $link = '';
    $paragraph = [sprintf('BT 0.18 0.18 0.18 rg /F2 %g Tf %.2f %.2f Td (Info: ) Tj /F1 %g Tf', $helpSize, $helpX, $helpY, $helpSize)];
    $helpX += photographer_pdf_width('Info:', $helpSize, true) + $space;
    foreach (explode(' ', t('pdf_connection_help')) as $word) {
        $isLink = $word === '{manual}';
        $text = $isLink ? t('pdf_inline_manual') : $word;
        $width = photographer_pdf_width($text, $helpSize, false);
        if ($helpX + $width > $rightEdge) {
            $helpX = $textX;
            $helpY -= 16;
            $paragraph[] = '0 -16 Td';
        }
        $encoded = photographer_pdf_text($text . ' ');
        if ($isLink) {
            $paragraph[] = sprintf('0.13 0.31 0.65 rg (%s) Tj 0.18 0.18 0.18 rg', $encoded);
            $commands[] = sprintf('0.13 0.31 0.65 RG 0.5 w %.2f %.2f m %.2f %.2f l S', $helpX, $helpY - 2, $helpX + $width, $helpY - 2);
            $link = sprintf(
                '<< /Type /Annot /Subtype /Link /Rect [%.2f %.2f %.2f %.2f] /Border [0 0 0] /A << /S /URI /URI (https://mcm.cineluuk.ch/MCM_Dokumentation_DE.pdf) >> >>',
                $helpX, $helpY - 3, $helpX + $width, $helpY + $helpSize
            );
        } else {
            $paragraph[] = sprintf('(%s) Tj', $encoded);
        }
        $helpX += $width + $space;
    }
    $commands[] = implode("\n", $paragraph) . ' ET';

    return photographer_pdf_document(implode("\n", $commands), $images, $link);
}

function photographer_pdf_title_color(): string
{
    return sprintf('%.3f %.3f %.3f', 255 / 255, 196 / 255, 37 / 255);
}

function photographer_pdf_club_color(string $club): string
{
    require_once __DIR__ . '/clubs.php';
    $hex = swiss_team_color($club);
    if ($hex === null) {
        return '0.12 0.12 0.12';
    }
    $red = hexdec(substr($hex, 1, 2));
    $green = hexdec(substr($hex, 3, 2));
    $blue = hexdec(substr($hex, 5, 2));
    $yiq = (($red * 299) + ($green * 587) + ($blue * 114)) / 1000;
    if ($yiq >= 210) {
        return '0.12 0.12 0.12';
    }

    return sprintf('%.3f %.3f %.3f', $red / 255, $green / 255, $blue / 255);
}

function photographer_crest_file(string $club): ?string
{
    if ($club === '') {
        return null;
    }
    require_once __DIR__ . '/ui.php';
    require_once __DIR__ . '/clubs.php';

    $custom = club_logo_file($club);
    if ($custom !== null) {
        return $custom;
    }

    $team = swiss_team($club);
    $slug = is_array($team) ? (string) ($team['slug'] ?? '') : '';
    return club_icon_source_file($slug);
}

function photographer_pdf_image(string $file): ?array
{
    if (!is_file($file) || !function_exists('imagecreatetruecolor')) {
        return null;
    }
    $info = @getimagesize($file);
    if (!is_array($info)) {
        return null;
    }
    $source = match ($info[2]) {
        IMAGETYPE_PNG => @imagecreatefrompng($file),
        IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file) : false,
        default => false,
    };
    if ($source === false) {
        return null;
    }

    $width = imagesx($source);
    $height = imagesy($source);
    $rgb = '';
    $alpha = '';
    $transparent = false;
    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $color = imagecolorat($source, $x, $y);
            $rgb .= chr(($color >> 16) & 255) . chr(($color >> 8) & 255) . chr($color & 255);
            $opacity = 255 - (int) round(((($color >> 24) & 0x7F) * 255) / 127);
            if ($opacity < 255) {
                $transparent = true;
            }
            $alpha .= chr($opacity);
        }
    }

    $image = [
        'width' => $width,
        'height' => $height,
        'rgb' => gzcompress($rgb, 9),
        'alpha' => $transparent ? gzcompress($alpha, 9) : null,
    ];
    if (!is_string($image['rgb']) || ($transparent && !is_string($image['alpha']))) {
        return null;
    }

    return $image;
}

function photographer_pdf_draw_image(string $name, float $x, float $y, float $w, float $h): string
{
    return sprintf("q %.2f 0 0 %.2f %.2f %.2f cm /%s Do Q", $w, $h, $x, $y, $name);
}

function photographer_pdf_draw_fitted(string $name, array $image, float $boxX, float $centerY, float $boxW, float $boxH): string
{
    $srcW = max(1, (int) ($image['width'] ?? 1));
    $srcH = max(1, (int) ($image['height'] ?? 1));
    $scale = min($boxW / $srcW, $boxH / $srcH);
    $drawW = $srcW * $scale;
    $drawH = $srcH * $scale;
    $x = $boxX + (($boxW - $drawW) / 2);
    $y = $centerY - ($drawH / 2);

    return photographer_pdf_draw_image($name, $x, $y, $drawW, $drawH);
}

function photographer_pdf_round_rect(float $x, float $y, float $w, float $h, float $r, string $fill, string $stroke): string
{
    $r = min($r, $w / 2, $h / 2);
    $c = $r * 0.5523;
    $path = sprintf(
        '%.2f %.2f m %.2f %.2f l %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f l %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f l %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f l %.2f %.2f %.2f %.2f %.2f %.2f c h',
        $x + $r,
        $y,
        $x + $w - $r,
        $y,
        $x + $w - $r + $c,
        $y,
        $x + $w,
        $y + $r - $c,
        $x + $w,
        $y + $r,
        $x + $w,
        $y + $h - $r,
        $x + $w,
        $y + $h - $r + $c,
        $x + $w - $r + $c,
        $y + $h,
        $x + $w - $r,
        $y + $h,
        $x + $r,
        $y + $h,
        $x + $r - $c,
        $y + $h,
        $x,
        $y + $h - $r + $c,
        $x,
        $y + $h - $r,
        $x,
        $y + $r,
        $x,
        $y + $r - $c,
        $x + $r - $c,
        $y,
        $x + $r,
        $y
    );

    return $fill . " rg\n" . $stroke . " RG\n1 w\n" . $path . " B";
}

function photographer_pdf_text_at(string $text, float $x, float $y, float $size, bool $bold, string $color, string $align): string
{
    $encoded = photographer_pdf_text($text);
    $width = photographer_pdf_width($text, $size, $bold);
    if ($align === 'center') {
        $x -= $width / 2;
    } elseif ($align === 'right') {
        $x -= $width;
    }
    $font = $bold ? 'F2' : 'F1';

    return sprintf('BT %s rg /%s %.2f Tf %.2f %.2f Td (%s) Tj ET', $color, $font, $size, $x, $y, $encoded);
}

function photographer_pdf_width(string $text, float $size, bool $bold): float
{
    $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
    if ($encoded === false) {
        $encoded = $text;
    }
    $regular = [
        278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,
        556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,
        1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,
        667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,
        333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,
        556,556,333,500,278,556,500,722,500,500,500,334,260,334,584,
    ];
    $heavy = [
        278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,
        556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,
        975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,
        667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,
        333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,
        611,611,389,556,333,611,556,778,556,556,500,389,280,389,584,
    ];
    $table = $bold ? $heavy : $regular;
    $width = 0;
    $length = strlen($encoded);
    for ($i = 0; $i < $length; $i++) {
        $code = ord($encoded[$i]);
        $width += ($code >= 32 && $code <= 126) ? $table[$code - 32] : 556;
    }

    return $width * $size / 1000;
}

function photographer_pdf_document(string $content, array $images, string $link): string
{
    $objects = [];
    $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objects[] = '<< /Type /Pages /Count 1 /Kids [3 0 R] >>';

    $font1 = 5;
    $font2 = 6;
    $next = 7;
    $xobjects = [];
    $imageObjects = [];
    foreach ($images as $name => $image) {
        $imageNumber = $next++;
        $maskNumber = null;
        if (is_string($image['alpha'])) {
            $maskNumber = $next++;
        }
        $xobjects[] = '/' . $name . ' ' . $imageNumber . ' 0 R';
        $mask = $maskNumber !== null ? ' /SMask ' . $maskNumber . ' 0 R' : '';
        $imageObjects[$imageNumber] = '<< /Type /XObject /Subtype /Image /Width ' . $image['width'] . ' /Height ' . $image['height']
            . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode' . $mask
            . ' /Length ' . strlen($image['rgb']) . " >>\nstream\n" . $image['rgb'] . "\nendstream";
        if ($maskNumber !== null) {
            $imageObjects[$maskNumber] = '<< /Type /XObject /Subtype /Image /Width ' . $image['width'] . ' /Height ' . $image['height']
                . ' /ColorSpace /DeviceGray /BitsPerComponent 8 /Filter /FlateDecode /Length ' . strlen($image['alpha'])
                . " >>\nstream\n" . $image['alpha'] . "\nendstream";
        }
    }

    $resources = '<< /Font << /F1 ' . $font1 . ' 0 R /F2 ' . $font2 . ' 0 R >>';
    if ($xobjects !== []) {
        $resources .= ' /XObject << ' . implode(' ', $xobjects) . ' >>';
    }
    $resources .= ' >>';
    $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources ' . $resources . ' /Contents 4 0 R /Annots [' . $next . ' 0 R] >>';
    $objects[] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
    $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

    ksort($imageObjects);
    foreach ($imageObjects as $body) {
        $objects[] = $body;
    }
    $objects[] = $link;

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $number => $body) {
        $offsets[] = strlen($pdf);
        $pdf .= ($number + 1) . " 0 obj\n" . $body . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $count = count($objects) + 1;
    $pdf .= "xref\n0 {$count}\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i < $count; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer << /Size {$count} /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

    return $pdf;
}

function photographer_pdf_text(string $text): string
{
    $text = str_replace(['–', '—', '’', '“', '”'], ['-', '-', "'", '"', '"'], $text);
    $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
    if ($encoded === false) {
        $encoded = $text;
    }
    $encoded = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded);

    return $encoded;
}
