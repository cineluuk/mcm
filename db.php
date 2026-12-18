<?php
declare(strict_types=1);

function mcm_config(): array
{
    static $cfg = null;
    if (is_array($cfg)) {
        return $cfg;
    }

    $loaded = require __DIR__ . '/config.php';
    $cfg = is_array($loaded) ? $loaded : [];
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $host = (string) preg_replace('/:\d+$/', '', $host);
    $localFile = __DIR__ . '/config.local.php';
    if (($host === '127.0.0.1' || $host === 'localhost') && is_file($localFile)) {
        $local = require $localFile;
        if (is_array($local)) {
            $cfg = array_merge($cfg, $local);
        }
    }

    return $cfg;
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = mcm_config();

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    if (($cfg['driver'] ?? 'mysql') === 'sqlite') {
        $pdo = new PDO('sqlite:' . $cfg['path'], null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
        mcm_ensure_club_columns($pdo);

        return $pdo;
    }

    $pdo = new PDO(
        sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['name'],
            $cfg['charset']
        ),
        $cfg['user'],
        $cfg['pass'],
        $options
    );
    mcm_ensure_club_columns($pdo);

    return $pdo;
}

function mcm_ensure_club_columns(PDO $pdo): void
{
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $userCols = array_column($pdo->query('PRAGMA table_info(mcm_users)')->fetchAll(), 'name');
        if (!in_array('club', $userCols, true)) {
            $pdo->exec('ALTER TABLE mcm_users ADD COLUMN club TEXT');
        }
        $matchCols = array_column($pdo->query('PRAGMA table_info(mcm_matches)')->fetchAll(), 'name');
        if (!in_array('club', $matchCols, true)) {
            $pdo->exec('ALTER TABLE mcm_matches ADD COLUMN club TEXT');
        }
        mcm_ensure_photo_club($pdo);
        return;
    }

    if ($pdo->query("SHOW COLUMNS FROM mcm_users LIKE 'club'")->fetch() === false) {
        $pdo->exec('ALTER TABLE mcm_users ADD COLUMN club VARCHAR(190) NULL');
    }
    if ($pdo->query("SHOW COLUMNS FROM mcm_matches LIKE 'club'")->fetch() === false) {
        $pdo->exec('ALTER TABLE mcm_matches ADD COLUMN club VARCHAR(190) NULL');
    }
    mcm_ensure_photo_club($pdo);
}

function mcm_ensure_photo_club(PDO $pdo): void
{
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $photoCols = array_column($pdo->query('PRAGMA table_info(mcm_photos)')->fetchAll(), 'name');
        if (!in_array('club', $photoCols, true)) {
            $pdo->exec('ALTER TABLE mcm_photos ADD COLUMN club TEXT');
        }
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS mcm_ftp_accounts (
                club_slug TEXT PRIMARY KEY,
                club_name TEXT NOT NULL,
                ftp_user TEXT NOT NULL,
                ftp_pass TEXT NOT NULL
            )'
        );
        return;
    }

    if ($pdo->query("SHOW COLUMNS FROM mcm_photos LIKE 'club'")->fetch() === false) {
        $pdo->exec('ALTER TABLE mcm_photos ADD COLUMN club VARCHAR(64) NULL');
    }
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS mcm_ftp_accounts (
            club_slug VARCHAR(32) NOT NULL,
            club_name VARCHAR(190) NOT NULL,
            ftp_user VARCHAR(32) NOT NULL,
            ftp_pass VARCHAR(64) NOT NULL,
            PRIMARY KEY (club_slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}
