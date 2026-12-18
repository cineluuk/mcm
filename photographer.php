<?php
declare(strict_types=1);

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
            'Server' => '179.237.65.218',
            'Hinweis' => 'Für diesen Verein ist noch kein eigener Kamerazugang eingerichtet.',
        ];
    }

    return [
        'Server' => '179.237.65.218',
        'Port' => '21',
        'Secure Protocol' => 'Aus',
        'Benutzer' => (string) $account['ftp_user'],
        'Passwort' => (string) $account['ftp_pass'],
        'Ordner' => '/ (oder leer lassen)',
        'Dateiformat' => 'RAW (.ARW)',
    ];
}

function photographer_pdf(array $user): string
{
    $access = photographer_access($user);
    $club = trim((string) ($user['club'] ?? ''));
    $lines = [];
    $lines[] = ['text' => 'MCM', 'size' => 28, 'bold' => true, 'color' => 'yellow', 'gap' => 34];
    $lines[] = ['text' => 'Verbindungsadresse für Fotografen', 'size' => 16, 'bold' => false, 'color' => 'beige', 'gap' => 28];
    if ($club !== '') {
        $lines[] = ['text' => 'Verein: ' . $club, 'size' => 13, 'bold' => true, 'color' => 'white', 'gap' => 26];
    }
    $lines[] = ['text' => 'Kamerazugang', 'size' => 16, 'bold' => true, 'color' => 'yellow', 'gap' => 22];
    foreach ($access as $label => $value) {
        $lines[] = ['text' => $label . ': ' . $value, 'size' => 12, 'bold' => false, 'color' => 'white', 'gap' => 18];
    }

    return photographer_pdf_document($lines);
}

function photographer_pdf_document(array $lines): string
{
    $pages = [];
    $commands = [];
    $y = 800;
    foreach ($lines as $line) {
        $gap = (int) $line['gap'];
        if ($y - $gap < 48) {
            $pages[] = implode("\n", $commands);
            $commands = [];
            $y = 800;
        }
        $y -= $gap;
        $color = match ($line['color']) {
            'yellow' => '0.961 0.769 0 rg',
            'beige' => '0.953 0.918 0.824 rg',
            default => '0.12 0.12 0.12 rg',
        };
        $font = !empty($line['bold']) ? 'F2' : 'F1';
        $size = (int) $line['size'];
        $text = photographer_pdf_text((string) $line['text']);
        $commands[] = sprintf("BT %s /%s %d Tf 48 %.2f Td (%s) Tj ET", $color, $font, $size, $y, $text);
    }
    $pages[] = implode("\n", $commands);

    $objects = [];
    $objects[] = "<< /Type /Catalog /Pages 2 0 R >>";
    $kids = [];
    $pageObjectNumbers = [];
    $next = 3;
    foreach ($pages as $index => $content) {
        $contentNumber = $next + 1;
        $pageObjectNumbers[] = $next;
        $kids[] = $next . ' 0 R';
        $next += 2;
    }
    $objects[] = '<< /Type /Pages /Count ' . count($pages) . ' /Kids [' . implode(' ', $kids) . '] >>';
    $cursor = 3;
    foreach ($pages as $content) {
        $contentNumber = $cursor + 1;
        $objects[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 100 0 R /F2 101 0 R >> >> /Contents {$contentNumber} 0 R >>";
        $objects[] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
        $cursor += 2;
    }
    $font1 = count($objects) + 1;
    $font2 = $font1 + 1;
    $pdfObjects = $objects;
    foreach ($pdfObjects as $i => $body) {
        $pdfObjects[$i] = str_replace(['100 0 R', '101 0 R'], [$font1 . ' 0 R', $font2 . ' 0 R'], $body);
    }
    $pdfObjects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $pdfObjects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($pdfObjects as $number => $body) {
        $offsets[] = strlen($pdf);
        $pdf .= ($number + 1) . " 0 obj\n" . $body . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $count = count($pdfObjects) + 1;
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
