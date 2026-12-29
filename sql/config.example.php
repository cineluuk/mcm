<?php
declare(strict_types=1);

// Vorlage für mcm_config.php. Echte Passwörter und Schlüssel nur dort speichern.
// Live liegt die Datei in sites/private/mcm_config.php, lokal im MCM-Ordner.
// mcm_config.php gehört nicht ins Git-Repo.
return [
    // MySQL bei Infomaniak. host, name, user und pass müssen zum Datenbankbenutzer passen.
    'host' => 'm49jb1.myd.infomaniak.com',
    'name' => 'm49jb1_mcm',
    'user' => '',
    'pass' => '',
    'charset' => 'utf8mb4',

    // Cineluuk API für Vereine, Spielpläne, Spieler und Logos.
    'api_base' => 'https://api.cineluuk.ch',
    'api_key' => '',

    // Cloudflare Turnstile für das Login.
    'turnstile_site' => '',
    'turnstile_secret' => '',

    // Zweites Cloudflare Turnstile für das Impressum in Datenschutz und Nutzungsbedingungen.
    // Site-Key und Secret-Key vom neuen Widget hier eintragen. Das Login bleibt beim ersten Turnstile.
    'imprint_turnstile_site' => '',
    'imprint_turnstile_secret' => '',

    // Optional for HTTPS Webcron (HTTP Basic user: mcm-cleanup).
    // Set a dedicated random password of at least 32 characters here in the private config.
    'gallery_cleanup_password' => '',
];
