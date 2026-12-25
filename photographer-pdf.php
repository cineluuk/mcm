<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/photographer.php';

$user = require_login();
$pdf = photographer_pdf($user);
$club = trim((string) ($user['club'] ?? 'mcm'));
$slug = preg_replace('/[^a-z0-9]+/i', '-', $club) ?: 'mcm';
$slug = trim((string) $slug, '-');

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="mcm-fotograf-' . $slug . '.pdf"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: no-store');
echo $pdf;
