<?php
declare(strict_types=1);

function swiss_teams(): array
{
    $cache = __DIR__ . '/data/cineluuk-clubs.json';
    $cached = read_swiss_cache($cache, true);
    $hasColor = is_array($cached) && array_key_exists('color', $cached[0]);
    $hasShort = is_array($cached) && array_key_exists('short', $cached[0]);
    if ($cached !== null && $hasColor && $hasShort && is_file($cache) && filemtime($cache) >= time() - 24 * 3600) {
        return $cached;
    }

    $teams = fetch_cineluuk_clubs();
    if ($teams === []) {
        return $cached ?? [];
    }

    $dir = dirname($cache);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    file_put_contents($cache, json_encode($teams, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    return $teams;
}

function swiss_team_logo(string $club): ?string
{
    $team = swiss_team($club);

    return $team === null ? null : (string) $team['logo'];
}

function swiss_team_name(string $club): ?string
{
    $team = swiss_team($club);

    return $team === null ? null : (string) $team['name'];
}

function swiss_team_label(string $club): string
{
    $team = swiss_team($club);
    if ($team === null) {
        return $club;
    }
    $short = trim((string) ($team['short'] ?? ''));

    return $short !== '' ? $short : (string) $team['name'];
}

function swiss_team_color(string $club): ?string
{
    $team = swiss_team($club);
    $color = strtoupper(trim((string) ($team['color'] ?? '')));

    return preg_match('/^#[0-9A-F]{6}$/', $color) === 1 ? $color : null;
}

function club_color_hex(string $value): string
{
    $color = strtoupper(trim($value));

    return preg_match('/^#[0-9A-F]{6}$/', $color) === 1 ? $color : '';
}

function club_button_ink(string $hex): string
{
    $red = hexdec(substr($hex, 1, 2));
    $green = hexdec(substr($hex, 3, 2));
    $blue = hexdec(substr($hex, 5, 2));
    $yiq = (($red * 299) + ($green * 587) + ($blue * 114)) / 1000;

    return $yiq >= 160 ? '#141414' : '#ffffff';
}

function swiss_team(string $club): ?array
{
    $ref = club_ref($club);
    if ($ref === '') {
        return null;
    }

    foreach (swiss_teams() as $team) {
        if ((string) ($team['slug'] ?? '') === $ref) {
            return $team;
        }
    }

    return null;
}

function club_ref(?string $value): string
{
    $fold = club_fold($value);
    if ($fold === '') {
        return '';
    }

    $aliases = [
        'fcbasel1893' => 'basel',
        'lausanne' => 'lausanne-sport',
        'yverdonsport' => 'yverdon',
        'neuchatelxamaxfc' => 'xamax',
        'etoilecarouge' => 'carouge',
        'stadelausanneouchy' => 'lausanne-ouchy',
        'rapperswil' => 'rapperswil-jona',
        'youngboysii' => 'young-boys-u21',
        'zurichii' => 'zuerich-u21',
        'luganoii' => 'lugano-u21',
        'luzernii' => 'luzern-u21',
        'baselii' => 'basel-u21',
        'bruhl' => 'bruehl',
    ];
    if (isset($aliases[$fold])) {
        return $aliases[$fold];
    }

    foreach (swiss_teams() as $team) {
        $slug = (string) ($team['slug'] ?? '');
        if ($slug === '' ) {
            continue;
        }
        if (club_fold($slug) === $fold || club_fold((string) ($team['name'] ?? '')) === $fold) {
            return $slug;
        }
    }

    return $fold;
}

function club_fold(?string $value): string
{
    $value = mb_strtolower(trim((string) $value), 'UTF-8');
    if ($value === '') {
        return '';
    }

    $value = strtr($value, [
        'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'à' => 'a', 'á' => 'a', 'â' => 'a',
        'ç' => 'c',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u',
        'ñ' => 'n',
    ]);

    return preg_replace('/[^a-z0-9]+/', '', $value) ?? '';
}

function read_swiss_cache(string $cache, bool $allowStale = false): ?array
{
    if (!is_file($cache) || (!$allowStale && filemtime($cache) < time() - 24 * 3600)) {
        return null;
    }

    $decoded = json_decode((string) file_get_contents($cache), true);
    if (!is_array($decoded) || $decoded === [] || !isset($decoded[0]['slug'])) {
        return null;
    }

    return $decoded;
}

function cineluuk_api_get(string $path): ?string
{
    if (!function_exists('curl_init') || !str_starts_with($path, '/clubicons')) {
        return null;
    }

    require_once __DIR__ . '/db.php';
    $key = trim((string) (mcm_config()['club_api_key'] ?? ''));
    if ($key === '') {
        return null;
    }

    $ch = curl_init('https://api.cineluuk.ch' . $path);
    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => ['X-API-Key: ' . $key],
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if (!is_string($body) || $code !== 200) {
        return null;
    }

    return $body;
}

function fetch_cineluuk_clubs(): array
{
    if (!function_exists('curl_init')) {
        return [];
    }

    $body = cineluuk_api_get('/clubicons');
    if ($body === null) {
        return [];
    }

    $rows = json_decode($body, true);
    if (!is_array($rows)) {
        return [];
    }

    $teams = [];
    foreach ($rows as $row) {
        if (!is_array($row) || !isset($row['slug'], $row['name'])) {
            continue;
        }
        $slug = (string) $row['slug'];
        if ($slug === '') {
            continue;
        }
        $stadium = '';
        if (isset($row['stadium']) && is_array($row['stadium'])) {
            $stadium = trim((string) ($row['stadium']['name'] ?? ''));
        }
        $primary = '';
        if (isset($row['colors']) && is_array($row['colors'])) {
            $primary = club_color_hex((string) ($row['colors']['primary'] ?? ''));
        }
        $teams[$slug] = [
            'slug' => $slug,
            'name' => (string) $row['name'],
            'logo' => '/club-icon.php?slug=' . rawurlencode($slug) . '&size=128',
            'league' => cineluuk_league($slug),
            'stadium' => $stadium,
            'color' => $primary,
            'short' => trim((string) ($row['shortName'] ?? '')),
        ];
    }

    return sort_swiss_teams($teams);
}

function cineluuk_league(string $slug): string
{
    $super = [
        'young-boys', 'basel', 'lugano', 'luzern', 'sion', 'st-gallen', 'winterthur',
        'zuerich', 'grasshoppers', 'lausanne-sport', 'servette', 'yverdon', 'aarau',
    ];
    $challenge = [
        'bellinzona', 'schaffhausen', 'thun', 'vaduz', 'wil', 'xamax',
        'lausanne-ouchy', 'nyon', 'carouge',
    ];
    if (in_array($slug, $super, true)) {
        return 'Super League';
    }
    if (in_array($slug, $challenge, true)) {
        return 'Challenge League';
    }

    return 'Promotion League';
}

function sort_swiss_teams(array $teams): array
{
    $list = array_values($teams);
    usort($list, static function (array $a, array $b): int {
        $league = ['Super League' => 0, 'Challenge League' => 1, 'Promotion League' => 2];
        $byLeague = ($league[$a['league']] ?? 9) <=> ($league[$b['league']] ?? 9);
        if ($byLeague !== 0) {
            return $byLeague;
        }

        return strcasecmp((string) $a['name'], (string) $b['name']);
    });

    return $list;
}
