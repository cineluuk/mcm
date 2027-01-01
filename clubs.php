<?php
declare(strict_types=1);

require_once __DIR__ . '/i18n.php';

function club_icon_url(string $slug, int $size = 64): string
{
    $size = max(32, min(512, $size));

    return '/club-icon.php?slug=' . rawurlencode($slug) . '&size=' . $size;
}

function swiss_teams_normalize(array $teams): array
{
    foreach ($teams as $index => $team) {
        $slug = (string) ($team['slug'] ?? '');
        if ($slug !== '') {
            $teams[$index]['logo'] = club_icon_url($slug, 384);
        }
    }

    return $teams;
}

function swiss_teams(): array
{
    static $teams = null;
    if (is_array($teams)) {
        return $teams;
    }

    $cache = __DIR__ . '/data/cineluuk-clubs.json';
    $cached = read_swiss_cache($cache, true);
    $hasColor = is_array($cached) && array_key_exists('color', $cached[0]);
    $hasShort = is_array($cached) && array_key_exists('short', $cached[0]);
    $hasLang = is_array($cached) && array_key_exists('language', $cached[0]);
    $hasList = is_array($cached) && (int) ($cached[0]['list'] ?? 0) === 5;
    if ($cached !== null && $hasColor && $hasShort && $hasLang && $hasList && is_file($cache) && filemtime($cache) >= time() - 10 * 60) {
        $teams = swiss_teams_normalize($cached);

        return $teams;
    }

    $fetched = fetch_cineluuk_clubs($cached !== null);
    if ($fetched === []) {
        $teams = swiss_teams_normalize($cached ?? []);

        return $teams;
    }

    $dir = dirname($cache);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    file_put_contents($cache, json_encode($fetched, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $teams = swiss_teams_normalize($fetched);

    return $teams;
}

function swiss_team_maps(): array
{
    static $maps = null;
    if (is_array($maps)) {
        return $maps;
    }

    $bySlug = [];
    $byFold = [];
    foreach (swiss_teams() as $team) {
        $slug = (string) ($team['slug'] ?? '');
        if ($slug === '') {
            continue;
        }
        $bySlug[$slug] = $team;
        $byFold[club_fold($slug)] = $slug;
        $nameFold = club_fold((string) ($team['name'] ?? ''));
        if ($nameFold !== '') {
            $byFold[$nameFold] = $slug;
        }
        $nameSlug = substr(preg_replace('/[^a-z0-9]+/', '', mb_strtolower((string) ($team['name'] ?? ''), 'UTF-8')) ?? '', 0, 24);
        if ($nameSlug !== '') {
            $byFold[$nameSlug] = $slug;
        }
    }
    $maps = ['slug' => $bySlug, 'fold' => $byFold];

    return $maps;
}

function swiss_team_logo(string $club, int $size = 64): ?string
{
    $team = swiss_team($club);
    if ($team === null) {
        return null;
    }
    $slug = (string) ($team['slug'] ?? '');
    if ($slug === '') {
        return (string) $team['logo'];
    }

    return club_icon_url($slug, $size);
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

    $maps = swiss_team_maps();

    return $maps['slug'][$ref] ?? null;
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

    $maps = swiss_team_maps();
    if (isset($maps['fold'][$fold])) {
        return $maps['fold'][$fold];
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

function club_players(string $club, bool $includePhotos = true): array
{
    $slug = club_ref($club);
    if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
        return [];
    }

    $cache = __DIR__ . '/data/api-fallback/players-' . $slug . '.json';
    $snapshotTime = is_file($cache) ? filemtime($cache) : false;
    $hasSnapshot = $snapshotTime !== false && $snapshotTime >= time() - 7 * 86400;
    $unavailable = false;
    $rows = cineluuk_api_data('/mcm/clubs/' . rawurlencode($slug) . '/players', $hasSnapshot, $unavailable);
    $fromSnapshot = $unavailable && $hasSnapshot;
    if ($fromSnapshot) {
        $rows = json_decode((string) @file_get_contents($cache), true);
    }

    $players = [];
    $snapshot = [];
    $apiPhotoAccess = [];
    foreach (is_array($rows) ? $rows : [] as $row) {
        if (!is_array($row)) {
            continue;
        }
        $id = preg_replace('/\D+/', '', (string) ($row['id'] ?? '')) ?? '';
        $name = trim((string) ($row['name'] ?? ''));
        if ($id === '' || $name === '') {
            continue;
        }
        $number = $row['shirtNumber'] ?? null;
        $photo = $fromSnapshot ? '' : trim((string) ($row['photo'] ?? ''));
        $apiPhotoAccess[$id] = $photo !== '';
        $position = trim((string) ($row['position'] ?? ''));
        $number = is_numeric($number) ? (int) $number : null;
        $snapshot[] = ['id' => $id, 'name' => $name, 'shirtNumber' => $number, 'position' => $position];
        $players[] = [
            'id' => $id,
            'name' => $name,
            'number' => $number,
            'position' => $position,
            'photo' => $includePhotos && $photo !== '' ? '/player-photo.php?id=' . rawurlencode($id) : '',
        ];
    }
    if (!$unavailable && is_array($rows)) {
        store_club_roster_snapshot($cache, $snapshot, $snapshotTime);
    } elseif (!$unavailable && $snapshotTime !== false) {
        @unlink($cache);
    }

    foreach (local_club_players($slug, $includePhotos) as $player) {
        $players[] = $player;
    }

    $hidden = club_player_hidden($slug);
    if ($includePhotos && session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['mcm_api_photo_access'] = [
            'club' => $slug,
            'until' => time() + ($unavailable ? 30 : 300),
            'players' => $fromSnapshot ? [] : array_diff_key($apiPhotoAccess, $hidden),
        ];
    }
    $players = array_values(array_filter($players, static function (array $player) use ($hidden): bool {
        return !isset($hidden[(string) $player['id']]);
    }));

    $edits = club_player_edits($slug);
    foreach ($players as $index => $player) {
        $edit = $edits[(string) $player['id']] ?? null;
        if ($edit === null) {
            continue;
        }
        $players[$index]['name'] = (string) $edit['name'];
        $players[$index]['number'] = $edit['number'];
        if ($includePhotos && !$fromSnapshot && (int) $edit['has_photo'] === 1) {
            $file = club_player_edit_photo_file($slug, (string) $player['id']);
            if ($file !== null) {
                $stamp = (string) filemtime($file);
                $players[$index]['photo'] = '/player-photo.php?id=' . rawurlencode('edit-' . $player['id']) . '&v=' . rawurlencode($stamp);
            }
        }
    }

    usort($players, static function (array $a, array $b): int {
        $left = $a['number'] ?? 999;
        $right = $b['number'] ?? 999;
        if ($left !== $right) {
            return $left <=> $right;
        }

        return strcasecmp((string) $a['name'], (string) $b['name']);
    });

    return $players;
}

function club_player_hidden(string $slug): array
{
    require_once __DIR__ . '/db.php';
    $stmt = db()->prepare('SELECT player_id FROM mcm_player_hidden WHERE club = :club');
    $stmt->execute(['club' => $slug]);
    $hidden = [];
    foreach ($stmt->fetchAll() as $row) {
        $hidden[(string) $row['player_id']] = true;
    }

    return $hidden;
}

function club_player_edits(string $slug): array
{
    require_once __DIR__ . '/db.php';
    $stmt = db()->prepare(
        'SELECT player_id, name, shirt_number, has_photo
         FROM mcm_player_edits
         WHERE club = :club'
    );
    $stmt->execute(['club' => $slug]);
    $edits = [];
    foreach ($stmt->fetchAll() as $row) {
        $edits[(string) $row['player_id']] = [
            'name' => (string) $row['name'],
            'number' => $row['shirt_number'] === null ? null : (int) $row['shirt_number'],
            'has_photo' => (int) $row['has_photo'],
        ];
    }

    return $edits;
}

function local_club_players(string $slug, bool $includePhotos = true): array
{
    require_once __DIR__ . '/db.php';
    $stmt = db()->prepare(
        'SELECT id, name, shirt_number, has_photo
         FROM mcm_players
         WHERE club = :club
         ORDER BY shirt_number IS NULL, shirt_number, name'
    );
    $stmt->execute(['club' => $slug]);
    $players = [];
    foreach ($stmt->fetchAll() as $row) {
        $id = 'local-' . (int) $row['id'];
        $photo = '';
        if ($includePhotos && (int) $row['has_photo'] === 1) {
            $file = __DIR__ . '/uploads/players/' . $id . '.jpg';
            $stamp = is_file($file) ? (string) filemtime($file) : '1';
            $photo = '/player-photo.php?id=' . rawurlencode($id) . '&v=' . rawurlencode($stamp);
        }
        $players[] = [
            'id' => $id,
            'name' => (string) $row['name'],
            'number' => $row['shirt_number'] === null ? null : (int) $row['shirt_number'],
            'position' => '',
            'photo' => $photo,
        ];
    }

    return $players;
}

function add_club_player(string $club, string $name, int $number, array $file): string
{
    $slug = club_ref($club);
    if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
        return t('club_missing');
    }
    $name = trim($name);
    if ($name === '' || mb_strlen($name) > 80) {
        return t('player_name_missing');
    }
    if ($number < 1 || $number > 99) {
        return t('shirt_range');
    }

    require_once __DIR__ . '/db.php';
    $stmt = db()->prepare(
        'INSERT INTO mcm_players (club, name, shirt_number, has_photo)
         VALUES (:club, :name, :number, 0)'
    );
    $stmt->execute([
        'club' => $slug,
        'name' => $name,
        'number' => $number,
    ]);
    $id = (int) db()->lastInsertId();
    if ($id < 1) {
        return t('player_save_fail');
    }

    $photoError = store_player_photo($id, $file, false);
    if ($photoError !== '') {
        db()->prepare('DELETE FROM mcm_players WHERE id = :id')->execute(['id' => $id]);
        return $photoError;
    }

    return '';
}

function player_initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    if (!is_array($parts) || $parts === []) {
        return '';
    }
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= mb_substr($part, 0, 1);
    }

    return mb_strtoupper($letters);
}

function player_fields_error(string $name, int $number): string
{
    if ($name === '' || mb_strlen($name) > 80) {
        return t('player_name_missing');
    }
    if ($number < 1 || $number > 99) {
        return t('shirt_range');
    }

    return '';
}

function club_player_by_id(string $club, string $playerId): ?array
{
    foreach (club_players($club) as $player) {
        if ((string) $player['id'] === $playerId) {
            return $player;
        }
    }

    return null;
}

function update_club_player(string $club, string $playerId, string $name, int $number, array $file): string
{
    $slug = club_ref($club);
    if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
        return t('club_missing');
    }
    $name = trim($name);
    $fieldsError = player_fields_error($name, $number);
    if ($fieldsError !== '') {
        return $fieldsError;
    }
    if (preg_match('/^(?:local-)?\d{1,12}$/', $playerId) !== 1) {
        return t('player_missing');
    }
    if (club_player_by_id($club, $playerId) === null) {
        return t('player_missing');
    }

    require_once __DIR__ . '/db.php';
    $photoError = '';
    $isLocal = preg_match('/^local-(\d{1,12})$/', $playerId, $local) === 1;
    if ($isLocal) {
        $id = (int) $local[1];
        $owned = db()->prepare('SELECT id FROM mcm_players WHERE id = :id AND club = :club');
        $owned->execute(['id' => $id, 'club' => $slug]);
        if ($owned->fetch() === false) {
            return t('player_missing');
        }
        db()->prepare(
            'UPDATE mcm_players SET name = :name, shirt_number = :number WHERE id = :id AND club = :club'
        )->execute([
            'name' => $name,
            'number' => $number,
            'id' => $id,
            'club' => $slug,
        ]);
        $photoError = store_player_photo($id, $file, false);
    } else {
        $existing = club_player_edits($slug)[$playerId] ?? null;
        $hasPhoto = $existing !== null ? (int) $existing['has_photo'] : 0;
        $uploaded = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
        if ($uploaded && !move_legacy_player_edit_photo($playerId)) {
            return t('photo_save_fail');
        }
        $photoError = save_player_jpeg($file, club_player_edit_photo_path($slug, $playerId), false);
        if ($photoError === '') {
            if ($uploaded) {
                $hasPhoto = 1;
            }
            save_club_player_edit($slug, $playerId, $name, $number, $hasPhoto);
        }
    }

    return $photoError;
}

function delete_club_player(string $club, string $playerId): string
{
    $slug = club_ref($club);
    if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
        return t('club_missing');
    }
    if (preg_match('/^(?:local-)?\d{1,12}$/', $playerId) !== 1) {
        return t('player_missing');
    }
    if (club_player_by_id($club, $playerId) === null) {
        return t('player_missing');
    }

    require_once __DIR__ . '/db.php';
    if (preg_match('/^local-(\d{1,12})$/', $playerId, $local) === 1) {
        $id = (int) $local[1];
        $owned = db()->prepare('SELECT id FROM mcm_players WHERE id = :id AND club = :club');
        $owned->execute(['id' => $id, 'club' => $slug]);
        if ($owned->fetch() === false) {
            return t('player_missing');
        }
        db()->prepare('DELETE FROM mcm_players WHERE id = :id AND club = :club')->execute([
            'id' => $id,
            'club' => $slug,
        ]);
        $photo = __DIR__ . '/uploads/players/local-' . $id . '.jpg';
        if (is_file($photo)) {
            unlink($photo);
        }

        return '';
    }

    if (!move_legacy_player_edit_photo($playerId)) {
        return t('photo_save_fail');
    }
    $driver = (string) db()->getAttribute(PDO::ATTR_DRIVER_NAME);
    $hideSql = $driver === 'sqlite'
        ? 'INSERT OR IGNORE INTO mcm_player_hidden (club, player_id) VALUES (:club, :player_id)'
        : 'INSERT IGNORE INTO mcm_player_hidden (club, player_id) VALUES (:club, :player_id)';
    db()->prepare($hideSql)->execute([
        'club' => $slug,
        'player_id' => $playerId,
    ]);
    db()->prepare('DELETE FROM mcm_player_edits WHERE club = :club AND player_id = :player_id')->execute([
        'club' => $slug,
        'player_id' => $playerId,
    ]);
    $editPhoto = club_player_edit_photo_path($slug, $playerId);
    if (is_file($editPhoto)) {
        unlink($editPhoto);
    }

    return '';
}

function save_club_player_edit(string $slug, string $playerId, string $name, int $number, int $hasPhoto): void
{
    $driver = (string) db()->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        db()->prepare(
            'INSERT INTO mcm_player_edits (club, player_id, name, shirt_number, has_photo)
             VALUES (:club, :player_id, :name, :number, :has_photo)
             ON CONFLICT(club, player_id) DO UPDATE SET
                name = excluded.name,
                shirt_number = excluded.shirt_number,
                has_photo = excluded.has_photo'
        )->execute([
            'club' => $slug,
            'player_id' => $playerId,
            'name' => $name,
            'number' => $number,
            'has_photo' => $hasPhoto,
        ]);
        return;
    }

    db()->prepare(
        'INSERT INTO mcm_player_edits (club, player_id, name, shirt_number, has_photo)
         VALUES (:club, :player_id, :name, :number, :has_photo)
         ON DUPLICATE KEY UPDATE
            name = VALUES(name),
            shirt_number = VALUES(shirt_number),
            has_photo = VALUES(has_photo)'
    )->execute([
        'club' => $slug,
        'player_id' => $playerId,
        'name' => $name,
        'number' => $number,
        'has_photo' => $hasPhoto,
    ]);
}

function store_player_photo(int $id, array $file, bool $required = true): string
{
    $saved = save_player_jpeg($file, __DIR__ . '/uploads/players/local-' . $id . '.jpg', $required);
    if ($saved !== '') {
        return $saved;
    }
    if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        db()->prepare('UPDATE mcm_players SET has_photo = 1 WHERE id = :id')->execute(['id' => $id]);
    }

    return '';
}

function club_player_edit_photo_path(string $slug, string $playerId): string
{
    return __DIR__ . '/uploads/players/edits/' . $slug . '/' . $playerId . '.jpg';
}

function club_player_edit_photo_file(string $slug, string $playerId): ?string
{
    $file = club_player_edit_photo_path($slug, $playerId);
    if (is_file($file)) {
        return $file;
    }

    $legacy = __DIR__ . '/uploads/players/edit-' . $playerId . '.jpg';
    if (!is_file($legacy)) {
        return null;
    }
    return legacy_player_edit_photo_owner($playerId) === $slug ? $legacy : null;
}

function legacy_player_edit_photo_owner(string $playerId): ?string
{
    $stmt = db()->prepare('SELECT club FROM mcm_player_edits WHERE player_id = :id AND has_photo = 1 LIMIT 2');
    $stmt->execute(['id' => $playerId]);
    $clubs = $stmt->fetchAll(PDO::FETCH_COLUMN);

    return count($clubs) === 1 && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string) $clubs[0]) === 1
        ? (string) $clubs[0]
        : null;
}

function move_legacy_player_edit_photo(string $playerId): bool
{
    $legacy = __DIR__ . '/uploads/players/edit-' . $playerId . '.jpg';
    if (!is_file($legacy)) {
        return true;
    }

    $owner = legacy_player_edit_photo_owner($playerId);
    $target = $owner === null ? $legacy . '.unassigned' : club_player_edit_photo_path($owner, $playerId);
    if (is_file($target)) {
        $target = $legacy . '.unassigned';
    }
    if (file_exists($target)) {
        return false;
    }

    $dir = dirname($target);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return false;
    }

    return rename($legacy, $target);
}

function save_player_jpeg(array $file, string $path, bool $required): string
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return $required ? t('photo_missing') : '';
    }
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
        return t('photo_save_fail');
    }
    if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return t('photo_too_big');
    }

    $info = @getimagesize((string) $file['tmp_name']);
    $type = is_array($info) ? (int) ($info[2] ?? 0) : 0;
    $source = match ($type) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg((string) $file['tmp_name']),
        IMAGETYPE_PNG => @imagecreatefrompng((string) $file['tmp_name']),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp((string) $file['tmp_name']) : false,
        default => false,
    };
    if ($source === false) {
        return t('photo_type');
    }

    $width = imagesx($source);
    $height = imagesy($source);
    $side = min($width, $height);
    $left = (int) (($width - $side) / 2);
    $top = max(0, (int) (($height - $side) * 0.08));
    if ($top + $side > $height) {
        $top = $height - $side;
    }
    $canvas = imagecreatetruecolor(480, 480);
    $light = imagecolorallocate($canvas, 244, 241, 234);
    imagefilledrectangle($canvas, 0, 0, 479, 479, $light);
    imagecopyresampled($canvas, $source, 0, 0, $left, $top, 480, 480, $side, $side);

    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $saved = imagejpeg($canvas, $path, 86);
    if (!$saved) {
        return t('photo_save_fail');
    }

    return '';
}

function store_club_roster_snapshot(string $path, array $players, int|false $mtime): void
{
    $json = json_encode($players, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        return;
    }
    if ($mtime !== false && @file_get_contents($path) === $json) {
        if ($mtime < time() - 3600) {
            @touch($path);
        }
        return;
    }

    $dir = dirname($path);
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        return;
    }
    $temp = @tempnam($dir, '.roster-');
    if ($temp !== false && (@file_put_contents($temp, $json) !== strlen($json) || !@rename($temp, $path))) {
        @unlink($temp);
    }
}

function cineluuk_api_get(string $path, bool $hasFallback = false, bool &$unavailable = false): ?string
{
    $unavailable = false;
    if (!function_exists('curl_init') || !str_starts_with($path, '/mcm/') || str_contains($path, '..')) {
        return null;
    }

    require_once __DIR__ . '/db.php';
    $cfg = mcm_config();
    $key = trim((string) ($cfg['api_key'] ?? $cfg['football_key'] ?? $cfg['club_api_key'] ?? ''));
    $base = rtrim(trim((string) ($cfg['api_base'] ?? 'https://api.cineluuk.ch')), '/');
    if ($key === '' || $base === '' || !str_starts_with($base, 'https://')) {
        return null;
    }

    $retryDir = __DIR__ . '/data/api-fallback';
    $originRetry = $retryDir . '/retry-' . hash('sha256', $base);
    $pathRetry = $retryDir . '/retry-' . hash('sha256', $base . $path);
    $cutoff = time() - 30;
    foreach ([$originRetry, $pathRetry] as $retryFile) {
        if (is_file($retryFile) && filemtime($retryFile) > $cutoff) {
            $unavailable = true;
            return null;
        }
    }

    $ch = curl_init($base . $path);
    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT_MS => $hasFallback ? 650 : 1500,
        CURLOPT_TIMEOUT_MS => $hasFallback ? 1500 : 8000,
        CURLOPT_HTTPHEADER => ['X-Api-Key: ' . $key],
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_errno($ch);
    $unavailable = $error !== 0 || $code >= 500 || in_array($code, [408, 429], true);
    if ($unavailable) {
        if (is_dir($retryDir) || @mkdir($retryDir, 0700, true)) {
            // A connection with no HTTP response can affect every endpoint on this host.
            @touch($error !== 0 && $code === 0 ? $originRetry : $pathRetry);
        }
    }
    if (!is_string($body) || $code !== 200) {
        return null;
    }

    return $body;
}

function cineluuk_api_data(string $path, bool $hasFallback = false, bool &$unavailable = false): mixed
{
    $body = cineluuk_api_get($path, $hasFallback, $unavailable);
    $decoded = is_string($body) ? json_decode($body, true) : null;
    if (!is_array($decoded) || !array_key_exists('data', $decoded)) {
        $unavailable = $unavailable || is_string($body);
        return null;
    }

    return $decoded['data'];
}

function club_schedule(string $club): array
{
    static $schedules = [];
    $slug = club_ref($club);
    if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
        return [];
    }
    if (isset($schedules[$slug])) {
        return $schedules[$slug];
    }

    $cache = __DIR__ . '/data/schedule-' . $slug . '.json';
    $cached = is_file($cache) ? json_decode((string) file_get_contents($cache), true) : null;
    if (is_array($cached) && filemtime($cache) >= time() - 30 * 60) {
        return $schedules[$slug] = $cached;
    }

    $rows = cineluuk_api_data('/mcm/clubs/' . rawurlencode($slug) . '/schedule', is_array($cached));
    if (!is_array($rows)) {
        return $schedules[$slug] = is_array($cached) ? $cached : [];
    }

    $schedule = [];
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $date = trim((string) ($row['date'] ?? ''));
        $opponent = trim((string) ($row['opponent'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || $opponent === '') {
            continue;
        }
        $time = trim((string) ($row['time'] ?? ''));
        if (preg_match('/^\d{2}:\d{2}$/', $time) !== 1) {
            $time = '';
        }
        $venue = mb_strtolower(trim((string) ($row['venue'] ?? '')), 'UTF-8');
        $opponentSlug = trim((string) ($row['opponentSlug'] ?? ''));
        $schedule[] = [
            'date' => $date,
            'time' => $time,
            'opponent' => $opponent,
            'opponentSlug' => $opponentSlug,
            'home' => $venue !== 'auswärts' && $venue !== 'auswaerts',
        ];
    }

    $dir = dirname($cache);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    file_put_contents($cache, json_encode($schedule, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    return $schedules[$slug] = $schedule;
}

function sync_club_schedule(string $club): void
{
    $team = swiss_team($club);
    $clubName = $team !== null ? (string) $team['name'] : trim($club);
    $clubSlug = club_ref($clubName);
    if ($clubSlug === '') {
        return;
    }

    $schedule = club_schedule($clubName);
    if ($schedule === []) {
        return;
    }

    require_once __DIR__ . '/db.php';
    $existing = db()->query('SELECT id, title, kickoff_at, club FROM mcm_matches')->fetchAll();
    $seen = [];
    foreach ($existing as $match) {
        if (club_ref((string) ($match['club'] ?? '')) !== $clubSlug) {
            continue;
        }
        $moment = substr((string) ($match['kickoff_at'] ?? ''), 0, 10);
        foreach (preg_split('/\s+[–—-]\s+/u', (string) ($match['title'] ?? ''), 2) ?: [] as $side) {
            $sideSlug = club_ref(trim((string) $side));
            if ($sideSlug !== '' && $sideSlug !== $clubSlug) {
                $seen[$moment . '|' . $sideSlug] = true;
            }
        }
    }

    $insert = db()->prepare(
        'INSERT INTO mcm_matches (title, kickoff_at, venue, club, created_by)
         VALUES (:title, :kickoff, :venue, :club, NULL)'
    );
    $homeStadium = trim((string) ($team['stadium'] ?? ''));

    foreach ($schedule as $game) {
        $opponentRef = trim((string) ($game['opponentSlug'] ?? ''));
        if ($opponentRef === '') {
            $opponentRef = (string) $game['opponent'];
        }
        $opponentTeam = swiss_team($opponentRef);
        $opponentName = $opponentTeam !== null ? (string) $opponentTeam['name'] : (string) $game['opponent'];
        $opponentSlug = $opponentTeam !== null ? (string) $opponentTeam['slug'] : club_ref($opponentName);
        $key = $game['date'] . '|' . $opponentSlug;
        if ($opponentSlug === '' || isset($seen[$key])) {
            continue;
        }

        $homeName = !empty($game['home']) ? $clubName : $opponentName;
        $awayName = !empty($game['home']) ? $opponentName : $clubName;
        $time = $game['time'] !== '' ? $game['time'] : '15:00';
        $venue = '';
        if (!empty($game['home'])) {
            $venue = $homeStadium;
        } elseif ($opponentTeam !== null) {
            $venue = trim((string) ($opponentTeam['stadium'] ?? ''));
        }

        $insert->execute([
            'title' => $homeName . ' – ' . $awayName,
            'kickoff' => $game['date'] . ' ' . $time . ':00',
            'venue' => $venue === '' ? null : $venue,
            'club' => $clubName,
        ]);
        $seen[$key] = true;
    }
}

function fetch_cineluuk_clubs(bool $hasFallback = false): array
{
    if (!function_exists('curl_init')) {
        return [];
    }

    $rows = cineluuk_api_data('/mcm/clubs', $hasFallback);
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
        $league = '';
        if (isset($row['league']) && is_array($row['league'])) {
            $league = trim((string) (($row['league']['label'] ?? '') ?: ($row['league']['name'] ?? '')));
        }
        $teams[$slug] = [
            'slug' => $slug,
            'name' => (string) $row['name'],
            'logo' => club_icon_url($slug, 384),
            'league' => $league,
            'stadium' => $stadium,
            'color' => $primary,
            'short' => trim((string) ($row['shortName'] ?? '')),
            'language' => strtolower(trim((string) ($row['language'] ?? 'de'))),
            'list' => 5,
        ];
    }

    return sort_swiss_teams($teams);
}

function league_rank(string $league): int
{
    $value = mb_strtolower($league, 'UTF-8');
    if (str_starts_with($value, 'super league')) {
        return 0;
    }
    if (str_starts_with($value, 'challenge league')) {
        return 1;
    }
    if (str_starts_with($value, 'promotion league')) {
        return 2;
    }
    if (str_starts_with($value, '1. liga')) {
        return 3;
    }
    if (str_starts_with($value, '2. liga')) {
        return 4;
    }

    return 9;
}

function swiss_stadiums(): array
{
    $byName = [];
    foreach (swiss_teams() as $team) {
        $name = trim((string) ($team['stadium'] ?? ''));
        if ($name === '') {
            continue;
        }
        if (!isset($byName[$name])) {
            $byName[$name] = [
                'name' => $name,
                'league' => (string) ($team['league'] ?? ''),
                'clubs' => [],
            ];
        }
        $club = trim((string) ($team['name'] ?? ''));
        if ($club !== '' && !in_array($club, $byName[$name]['clubs'], true)) {
            $byName[$name]['clubs'][] = $club;
        }
    }

    return array_values($byName);
}

function sort_swiss_teams(array $teams): array
{
    $list = array_values($teams);
    usort($list, static function (array $a, array $b): int {
        $byLeague = league_rank((string) $a['league']) <=> league_rank((string) $b['league']);
        if ($byLeague !== 0) {
            return $byLeague;
        }
        $byLabel = strcasecmp((string) $a['league'], (string) $b['league']);
        if ($byLabel !== 0) {
            return $byLabel;
        }

        return strcasecmp((string) $a['name'], (string) $b['name']);
    });

    return $list;
}

function club_icon_source_file(string $slug): ?string
{
    if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
        return null;
    }

    $dir = __DIR__ . '/uploads/clubicons';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $file = $dir . '/' . $slug . '-mcm.png';
    $hasLogo = is_file($file);
    if (!$hasLogo || filemtime($file) < time() - 7 * 24 * 3600) {
        $body = cineluuk_api_get('/mcm/clubs/' . rawurlencode($slug) . '/logo', $hasLogo);
        if (is_string($body) && str_starts_with($body, "\x89PNG")) {
            file_put_contents($file, $body);
        }
    }

    return is_file($file) ? $file : null;
}

function club_icon_sized_file(string $slug, int $size): ?string
{
    $source = club_icon_source_file($slug);
    if ($source === null) {
        return null;
    }

    $size = max(32, min(512, $size));
    $info = @getimagesize($source);
    $width = is_array($info) ? (int) ($info[0] ?? 0) : 0;
    $height = is_array($info) ? (int) ($info[1] ?? 0) : 0;
    if ($width < 1 || $height < 1 || max($width, $height) <= $size || !function_exists('imagecreatefrompng')) {
        return $source;
    }

    $target = dirname($source) . '/' . $slug . '-mcm-' . $size . '.png';
    if (is_file($target) && filemtime($target) >= filemtime($source)) {
        return $target;
    }

    $src = @imagecreatefrompng($source);
    if ($src === false) {
        return $source;
    }

    $scale = min($size / $width, $size / $height);
    $nextWidth = max(1, (int) round($width * $scale));
    $nextHeight = max(1, (int) round($height * $scale));
    $dst = imagecreatetruecolor($nextWidth, $nextHeight);
    if ($dst === false) {
        return $source;
    }

    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
    if ($transparent !== false) {
        imagefilledrectangle($dst, 0, 0, $nextWidth, $nextHeight, $transparent);
    }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nextWidth, $nextHeight, $width, $height);
    $saved = imagepng($dst, $target, 6);

    return $saved && is_file($target) ? $target : $source;
}
