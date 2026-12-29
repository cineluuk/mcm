<?php
declare(strict_types=1);

// Run on the web host from cron, independently of gallery traffic.
// Example: */5 * * * * /path/to/php /path/to/mcm/cleanup-gallery.php
require_once __DIR__ . '/db.php';

$webCron = PHP_SAPI !== 'cli';
if ($webCron) {
    header('Cache-Control: no-store');
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
    if (!in_array($https, ['on', '1'], true)) {
        http_response_code(404);
        exit;
    }
    $password = (string) (mcm_config()['gallery_cleanup_password'] ?? '');
    if (strlen($password) < 32) {
        http_response_code(404);
        exit;
    }
    if (($_SERVER['PHP_AUTH_USER'] ?? '') !== 'mcm-cleanup'
        || !hash_equals($password, (string) ($_SERVER['PHP_AUTH_PW'] ?? ''))) {
        header('WWW-Authenticate: Basic realm="MCM maintenance"');
        http_response_code(401);
        exit;
    }
}

require_once __DIR__ . '/ui.php';

if (!purge_expired_gallery_photos()) {
    if ($webCron) {
        http_response_code(500);
        exit;
    }
    fwrite(STDERR, "MCM: Galerie-Bereinigung unvollständig. Datei- und Datenbankzugriff prüfen.\n");
    exit(1);
}

if ($webCron) {
    http_response_code(204);
}
