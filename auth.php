<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/clubs.php';

function mcm_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $host = (string) preg_replace('/:\d+$/', '', $host);
    $local = $host === '127.0.0.1' || $host === 'localhost';
    $https = !$local
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_user_reset(): void
{
    current_user(true);
}

function current_user(bool $reset = false): ?array
{
    static $loaded = false;
    static $user = null;
    if ($reset) {
        $loaded = false;
        $user = null;

        return null;
    }
    if ($loaded) {
        return $user;
    }

    mcm_session_start();

    if (!isset($_SESSION['user_id'])) {
        $loaded = true;
        $user = null;

        return null;
    }

    $userId = (int) $_SESSION['user_id'];
    if ($userId < 1) {
        $loaded = true;
        $user = null;

        return null;
    }

    $stmt = db()->prepare(
        'SELECT id, username, role, is_active, club
         FROM mcm_users
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $userId]);
    $row = $stmt->fetch();

    if ($row === false || (int) $row['is_active'] !== 1) {
        logout();
        $loaded = true;
        $user = null;
        return null;
    }

    $user = $row;

    $user['id'] = (int) $user['id'];
    $user['is_active'] = (int) $user['is_active'];
    $user['club'] = trim((string) ($user['club'] ?? ''));
    if ((string) $user['role'] === 'admin') {
        $picked = $_SESSION['admin_club'] ?? '';
        $team = is_string($picked) ? swiss_team($picked) : null;
        if ($team !== null) {
            $user['club'] = (string) $team['name'];
        }
    }

    $loaded = true;

    return $user;
}

function club_key(?string $value): string
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }

    return mb_strtolower($value, 'UTF-8');
}

function club_slug(?string $value): string
{
    $slug = preg_replace('/[^a-z0-9]+/', '', club_key($value)) ?? '';

    return substr($slug, 0, 24);
}

function match_sides(array $match): array
{
    $title = (string) ($match['title'] ?? '');
    $sides = preg_split('/\s+[–—-]\s+/u', $title, 2) ?: [];
    if (count($sides) < 2) {
        return [];
    }

    return [trim((string) $sides[0]), trim((string) $sides[1])];
}

function club_plays_match(array $user, array $match): bool
{
    $userClub = club_ref($user['club'] ?? '');
    if ($userClub === '') {
        return false;
    }

    foreach (match_sides($match) as $side) {
        if (club_ref($side) === $userClub) {
            return true;
        }
    }

    return false;
}

function can_open_match(array $user, array $match): bool
{
    $userClub = club_ref((string) ($user['club'] ?? ''));
    $matchClub = club_ref((string) ($match['club'] ?? ''));
    if ($userClub !== '' && $matchClub !== '') {
        return $userClub === $matchClub;
    }

    $sides = match_sides($match);
    if ($sides !== []) {
        return club_plays_match($user, $match);
    }

    return (int) ($match['created_by'] ?? 0) === (int) ($user['id'] ?? 0);
}

function require_match_access(array $user, array $match): void
{
    if (!can_open_match($user, $match)) {
        header('Location: /', true, 302);
        exit;
    }
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        header('Location: /login.php', true, 302);
        exit;
    }

    return $user;
}

function turnstile_ok(string $token): bool
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $host = (string) preg_replace('/:\d+$/', '', $host);
    if ($host === '127.0.0.1' || $host === 'localhost') {
        return true;
    }

    $token = trim($token);
    $secret = trim((string) (mcm_config()['turnstile_secret'] ?? ''));
    if ($token === '' || $secret === '' || !function_exists('curl_init')) {
        return false;
    }

    $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    if ($ch === false) {
        return false;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_POSTFIELDS => http_build_query([
            'secret' => $secret,
            'response' => $token,
            'remoteip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        ]),
    ]);
    $body = curl_exec($ch);
    if (!is_string($body)) {
        return false;
    }

    $json = json_decode($body, true);

    return is_array($json) && ($json['success'] ?? false) === true;
}

function attempt_login(string $password, string $club): bool
{
    $password = trim($password);
    $club = trim($club);
    if ($password === '' || $club === '') {
        return false;
    }

    $team = swiss_team($club);
    if ($team === null) {
        return false;
    }
    $clubName = (string) $team['name'];
    $wanted = (string) $team['slug'];

    $admins = db()->query(
        "SELECT id, password_hash
         FROM mcm_users
         WHERE role = 'admin' AND is_active = 1"
    )->fetchAll();
    foreach ($admins as $admin) {
        if (!password_verify($password, (string) $admin['password_hash'])) {
            continue;
        }
        mcm_session_start();
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $admin['id'];
        $_SESSION['admin_club'] = $clubName;
        apply_club_language($clubName);

        return true;
    }

    $users = db()->query(
        'SELECT id, password_hash, is_active, club, role
         FROM mcm_users
         WHERE is_active = 1'
    )->fetchAll();

    $matched = null;
    foreach ($users as $user) {
        if ((string) ($user['role'] ?? '') === 'admin') {
            continue;
        }
        $stored = trim((string) ($user['club'] ?? ''));
        $storedKey = club_ref($stored);
        if ($storedKey !== '' && $storedKey !== $wanted) {
            continue;
        }
        if (!password_verify($password, (string) $user['password_hash'])) {
            continue;
        }
        $matched = $user;
        if ($storedKey === $wanted) {
            break;
        }
    }

    if ($matched === null) {
        return false;
    }

    if (club_key((string) ($matched['club'] ?? '')) === '') {
        $update = db()->prepare('UPDATE mcm_users SET club = :club WHERE id = :id');
        $update->execute([
            'club' => $clubName,
            'id' => (int) $matched['id'],
        ]);
    }

    mcm_session_start();
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $matched['id'];
    unset($_SESSION['admin_club']);
    apply_club_language($clubName);

    return true;
}

function ensure_club_test_passwords(): array
{
    require_once __DIR__ . '/clubs.php';
    $pdo = db();
    $hash = password_hash('test', PASSWORD_DEFAULT);
    $users = $pdo->query(
        "SELECT id, club
         FROM mcm_users
         WHERE role <> 'admin'"
    )->fetchAll();
    $byClub = [];
    foreach ($users as $user) {
        $key = club_ref((string) ($user['club'] ?? ''));
        if ($key !== '' && !isset($byClub[$key])) {
            $byClub[$key] = (int) $user['id'];
        }
    }

    $update = $pdo->prepare('UPDATE mcm_users SET password_hash = :hash, is_active = 1 WHERE id = :id');
    $insert = $pdo->prepare(
        'INSERT INTO mcm_users (username, email, password_hash, role, is_active, club)
         VALUES (:username, NULL, :hash, \'social\', 1, :club)'
    );
    $exists = $pdo->prepare('SELECT id FROM mcm_users WHERE username = :username LIMIT 1');

    $updated = 0;
    $created = 0;
    foreach (swiss_teams() as $team) {
        $slug = (string) ($team['slug'] ?? '');
        $name = (string) ($team['name'] ?? '');
        if ($slug === '' || $name === '') {
            continue;
        }
        if (isset($byClub[$slug])) {
            $update->execute([
                'hash' => $hash,
                'id' => $byClub[$slug],
            ]);
            $updated++;
            continue;
        }

        $username = $slug;
        $suffix = 2;
        while (true) {
            $exists->execute(['username' => $username]);
            if ($exists->fetch() === false) {
                break;
            }
            $username = $slug . '-' . $suffix;
            $suffix++;
        }
        $insert->execute([
            'username' => $username,
            'hash' => $hash,
            'club' => $name,
        ]);
        $created++;
    }

    return [
        'updated' => $updated,
        'created' => $created,
    ];
}

function csrf_token(): string
{
    mcm_session_start();

    if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf']) || $_SESSION['csrf'] === '') {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }

    return $_SESSION['csrf'];
}

function csrf_ok(): bool
{
    $sent = (string) ($_POST['csrf'] ?? '');
    $token = csrf_token();

    return $sent !== '' && hash_equals($token, $sent);
}

function logout(): void
{
    current_user_reset();
    mcm_session_start();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        $cookie = [
            'expires' => time() - 42000,
            'path' => $params['path'] !== '' ? $params['path'] : '/',
            'secure' => (bool) $params['secure'],
            'httponly' => (bool) $params['httponly'],
            'samesite' => 'Lax',
        ];
        if ($params['domain'] !== '') {
            $cookie['domain'] = $params['domain'];
        }
        setcookie(session_name(), '', $cookie);
    }

    session_destroy();
}
