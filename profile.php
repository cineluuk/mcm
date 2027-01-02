<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/clubs.php';
require_once __DIR__ . '/photographer.php';
require_once __DIR__ . '/lut.php';

$user = require_login();
$error = '';
$clubError = '';
$accountError = '';
$playerError = '';
$lutError = '';
$langError = '';
$saved = (string) ($_GET['saved'] ?? '');
$lutFlash = '';
if (!empty($_SESSION['lut_flash']) && is_string($_SESSION['lut_flash'])) {
    $lutFlash = $_SESSION['lut_flash'];
    unset($_SESSION['lut_flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $ajax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'fetch';

    if ($action === 'language') {
        $pick = strtolower(trim((string) ($_POST['lang'] ?? '')));
        if (!csrf_ok()) {
            $langError = t('form_again');
        } elseif (!in_array($pick, mcm_allowed_langs(), true)) {
            $langError = t('language_save_fail');
        } else {
            $slug = club_ref((string) $user['club']);
            if ($slug === '' || !mcm_save_club_language($slug, $pick)) {
                $langError = t('language_save_fail');
            } else {
                $_SESSION['lang'] = $pick;
                $_SESSION['lang_manual'] = true;
                header('Location: /profile.php', true, 302);
                exit;
            }
        }
    } elseif ($action === 'delete') {
        $club = club_ref((string) $user['club']);
        $accounts = (string) $user['role'] === 'admin' ? [] : (club_login_accounts()[$club] ?? []);
        if (!csrf_ok() || ($_POST['confirm_deactivation'] ?? '') !== '1' || $accounts === []) {
            $accountError = t('form_again');
        } else {
            $ids = array_column($accounts, 'id');
            $placeholders = implode(', ', array_fill(0, count($ids), '?'));
            $disable = db()->prepare("UPDATE mcm_users SET is_active = 0 WHERE id IN ($placeholders) AND role <> 'admin'");
            $disable->execute($ids);
            logout();
            header('Location: /login.php', true, 302);
            exit;
        }
    } elseif ($action === 'lut') {
        if (!csrf_ok()) {
            $lutError = t('form_again');
        } else {
            $lutError = save_club_lut((string) $user['club'], $_FILES['lut'] ?? []);
            if ($lutError === '') {
                $_SESSION['lut_flash'] = 'saved';
                header('Location: /profile.php?saved=lut#lut', true, 302);
                exit;
            }
        }
    } elseif ($action === 'lut-remove') {
        if (!csrf_ok()) {
            $lutError = t('form_again');
        } else {
            $lutError = remove_club_lut((string) $user['club']);
            if ($ajax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => $lutError === '', 'error' => $lutError], JSON_UNESCAPED_UNICODE);
                exit;
            }
            if ($lutError === '') {
                header('Location: /profile.php#lut', true, 302);
                exit;
            }
        }
    } elseif ($action === 'player-delete') {
        if (!csrf_ok()) {
            $playerError = t('form_again');
        } else {
            $playerError = delete_club_player((string) $user['club'], trim((string) ($_POST['player_id'] ?? '')));
            if ($playerError === '') {
                if ($ajax) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                header('Location: /profile.php?saved=player-deleted#player-db', true, 302);
                exit;
            }
        }
        if ($ajax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => $playerError !== '' ? $playerError : t('form_again')], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } elseif ($action === 'player') {
        if (!csrf_ok()) {
            $playerError = t('form_again');
        } else {
            $playerId = trim((string) ($_POST['player_id'] ?? ''));
            $playerName = (string) ($_POST['player_name'] ?? '');
            $playerNumber = (int) ($_POST['player_number'] ?? 0);
            $playerPhoto = $_FILES['player_photo'] ?? [];
            $playerError = $playerId === ''
                ? add_club_player((string) $user['club'], $playerName, $playerNumber, $playerPhoto)
                : update_club_player((string) $user['club'], $playerId, $playerName, $playerNumber, $playerPhoto);
            if ($playerError === '') {
                if ($ajax) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['ok' => true, 'players' => club_players((string) $user['club'])], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                header('Location: /profile.php?saved=player#player-db', true, 302);
                exit;
            }
        }
        if ($ajax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => $playerError], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } elseif ($action === 'password') {
        $current = (string) ($_POST['password_current'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $again = (string) ($_POST['password_again'] ?? '');
        $hashStmt = db()->prepare('SELECT password_hash FROM mcm_users WHERE id = :id LIMIT 1');
        $hashStmt->execute(['id' => $user['id']]);
        $storedHash = (string) $hashStmt->fetchColumn();
        if (!csrf_ok()) {
            $error = t('form_again');
        } elseif ($current === '' || !password_verify($current, $storedHash)) {
            $error = t('password_current_wrong');
        } elseif ($password === '' || $again === '') {
            $error = t('password_twice');
        } elseif (strlen($password) < 8) {
            $error = t('password_short');
        } elseif ($password !== $again) {
            $error = t('password_mismatch');
        } else {
            $stmt = db()->prepare('UPDATE mcm_users SET password_hash = :hash WHERE id = :id');
            $stmt->execute([
                'hash' => password_hash($password, PASSWORD_DEFAULT),
                'id' => $user['id'],
            ]);
            header('Location: /profile.php?saved=password', true, 302);
            exit;
        }
    } elseif ($action === 'club' && (string) $user['role'] === 'admin') {
        $club = trim((string) ($_POST['club'] ?? ''));
        if (!csrf_ok()) {
            $clubError = t('form_again');
        } elseif ($club === '' || mb_strlen($club) > 190) {
            $clubError = t('club_missing_name');
        } else {
            $old = (string) $user['club'];
            $stmt = db()->prepare('UPDATE mcm_users SET club = :club WHERE id = :id');
            $stmt->execute([
                'club' => $club,
                'id' => $user['id'],
            ]);
            $matches = db()->prepare(
                'UPDATE mcm_matches
                 SET club = :club
                 WHERE created_by = :id
                   AND (club IS NULL OR club = \'\' OR club = :old)'
            );
            $matches->execute([
                'club' => $club,
                'id' => $user['id'],
                'old' => $old,
            ]);
            move_club_logo($old, $club);
            $logoError = store_club_logo($club, $_FILES['logo'] ?? []);
            if ($logoError !== null) {
                $clubError = $logoError;
                $user['club'] = $club;
            } else {
                header('Location: /profile.php?saved=club', true, 302);
                exit;
            }
        }
    }
}

$lang = current_lang();

$languages = [
    'de' => ['Deutsch', '🇩🇪'],
    'fr' => ['Français', '🇫🇷'],
    'it' => ['Italiano', '🇮🇹'],
    'en' => ['English', '🇬🇧'],
];
$currentLanguage = $languages[$lang] ?? $languages['de'];

page_start(t('club_profile'), false);
?>
<div class="profile-page">
<a class="text-back" id="profile-back" href="/" aria-label="<?= h(t('back')) ?>">
    <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M15 5L8 12l7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
    <span><?= h(t('back')) ?></span>
</a>
<?php render_brand_head($user, false); ?>
<h1><?= h(t('club_profile')) ?></h1>
<div class="profile-grid">
    <section class="profile-block">
        <h2><?= h(t('connection')) ?></h2>
        <div class="ftp-card">
            <?php foreach (photographer_access_groups($user) as $group): ?>
                <h3><?= h((string) $group['title']) ?></h3>
                <dl>
                    <?php foreach ($group['rows'] as $label => $value): ?>
                        <dt><?= h((string) $label) ?></dt>
                        <dd><?= h((string) $value) ?></dd>
                    <?php endforeach; ?>
                </dl>
            <?php endforeach; ?>
            <button class="btn profile-action" id="share-photographer" type="button"><?= h(t('share_details')) ?></button>
        </div>
    </section>

    <section class="profile-block">
        <div class="profile-lang">
            <h2><?= h(t('language')) ?></h2>
            <?php if ($langError !== ''): ?>
                <p class="form-error"><?= h($langError) ?></p>
            <?php endif; ?>
            <form id="lang-form" method="post" action="/profile.php" hidden>
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="language">
                <input type="hidden" name="lang" id="lang-field" value="">
            </form>
            <div class="club-picker lang-picker" id="lang-picker">
                <button class="club-trigger" id="lang-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="lang-menu">
                    <span class="lang-flag" aria-hidden="true"><?= $currentLanguage[1] ?></span>
                    <span class="lang-name" id="lang-name"><?= h($currentLanguage[0]) ?></span>
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2"></path></svg>
                </button>
                <div class="club-menu" id="lang-menu" role="listbox" hidden>
                    <?php foreach ($languages as $code => $language): ?>
                        <button class="club-option<?= $lang === $code ? ' is-selected' : '' ?>" type="button" role="option" data-lang="<?= h($code) ?>"<?= $lang === $code ? ' aria-selected="true"' : '' ?>>
                            <span class="lang-flag" aria-hidden="true"><?= $language[1] ?></span>
                            <span><?= h($language[0]) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <h2><?= h(t('change_password')) ?></h2>
        <?php if ($error !== ''): ?>
            <p class="form-error"><?= h($error) ?></p>
        <?php endif; ?>
        <form class="form" method="post" action="/profile.php">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="password">
            <label for="password_current"><?= h(t('current_password')) ?></label>
            <div class="password-field">
                <input id="password_current" name="password_current" type="password" autocomplete="current-password" required>
                <button class="password-toggle" type="button" aria-controls="password_current" aria-pressed="false" aria-label="<?= h(t('password_show')) ?>" data-show="<?= h(t('password_show')) ?>" data-hide="<?= h(t('password_hide')) ?>">
                    <svg class="eye-closed" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M3 3l18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path><path d="M10.6 6.2A9.8 9.8 0 0 1 12 6c5.2 0 8.6 4.4 9.5 6-.3.5-1 1.6-2.1 2.7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path><path d="M6.7 6.8C4.2 8.4 2.8 10.8 2.5 12c.9 1.6 4.3 6 9.5 6 1.5 0 2.8-.4 4-1" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path></svg>
                    <svg class="eye-open" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M2.5 12S6 6 12 6s9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"></path><circle cx="12" cy="12" r="2.6" fill="none" stroke="currentColor" stroke-width="1.8"></circle></svg>
                </button>
            </div>
            <label for="password"><?= h(t('new_password')) ?></label>
            <div class="password-field">
                <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
                <button class="password-toggle" type="button" aria-controls="password" aria-pressed="false" aria-label="<?= h(t('password_show')) ?>" data-show="<?= h(t('password_show')) ?>" data-hide="<?= h(t('password_hide')) ?>">
                    <svg class="eye-closed" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M3 3l18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path><path d="M10.6 6.2A9.8 9.8 0 0 1 12 6c5.2 0 8.6 4.4 9.5 6-.3.5-1 1.6-2.1 2.7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path><path d="M6.7 6.8C4.2 8.4 2.8 10.8 2.5 12c.9 1.6 4.3 6 9.5 6 1.5 0 2.8-.4 4-1" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path></svg>
                    <svg class="eye-open" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M2.5 12S6 6 12 6s9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"></path><circle cx="12" cy="12" r="2.6" fill="none" stroke="currentColor" stroke-width="1.8"></circle></svg>
                </button>
            </div>
            <label for="password_again"><?= h(t('repeat_password')) ?></label>
            <div class="password-field">
                <input id="password_again" name="password_again" type="password" autocomplete="new-password" required minlength="8">
                <button class="password-toggle" type="button" aria-controls="password_again" aria-pressed="false" aria-label="<?= h(t('password_show')) ?>" data-show="<?= h(t('password_show')) ?>" data-hide="<?= h(t('password_hide')) ?>">
                    <svg class="eye-closed" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M3 3l18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path><path d="M10.6 6.2A9.8 9.8 0 0 1 12 6c5.2 0 8.6 4.4 9.5 6-.3.5-1 1.6-2.1 2.7" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path><path d="M6.7 6.8C4.2 8.4 2.8 10.8 2.5 12c.9 1.6 4.3 6 9.5 6 1.5 0 2.8-.4 4-1" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path></svg>
                    <svg class="eye-open" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M2.5 12S6 6 12 6s9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"></path><circle cx="12" cy="12" r="2.6" fill="none" stroke="currentColor" stroke-width="1.8"></circle></svg>
                </button>
            </div>
            <button class="btn profile-action" type="submit"><?= h(t('save')) ?></button>
        </form>
    </section>
</div>

<?php
$squad = club_players((string) $user['club']);
$editingPlayerId = $playerError !== '' ? trim((string) ($_POST['player_id'] ?? '')) : '';
$editingPlayer = null;
if ($editingPlayerId !== '') {
    foreach ($squad as $player) {
        if ((string) $player['id'] === $editingPlayerId) {
            $editingPlayer = $player;
            break;
        }
    }
}
?>
<section class="player-db" id="player-db">
    <h2><?= h(t('player_db')) ?></h2>
    <?php if ($playerError !== ''): ?>
        <p class="form-error"><?= h($playerError) ?></p>
    <?php endif; ?>
    <?php if ($saved === 'player-deleted'): ?>
        <p class="form-note"><?= h(t('player_deleted')) ?></p>
    <?php endif; ?>
    <div class="club-picker player-db-picker" id="player-db-picker">
        <div class="club-trigger" id="player-db-trigger">
            <input class="club-query" id="player-search" type="text" maxlength="80" value="" placeholder="<?= h(t('search_player')) ?>" autocomplete="off" spellcheck="false" enterkeyhint="search" aria-label="<?= h(t('search_player')) ?>" aria-autocomplete="list" aria-controls="player-results" aria-expanded="false" aria-haspopup="listbox">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2"></path></svg>
        </div>
        <div class="club-menu" id="player-results" role="listbox" hidden></div>
    </div>
    <button class="btn player-db-add" id="player-db-add" type="button"<?= ($playerError !== '' || $editingPlayerId !== '') ? ' hidden' : '' ?>><?= h(t('add_player')) ?></button>
    <div class="player-add-panel<?= ($playerError !== '' || $editingPlayerId !== '') ? ' is-open' : '' ?>" id="player-add-panel"<?= ($playerError !== '' || $editingPlayerId !== '') ? '' : ' hidden' ?>>
        <form class="player-add<?= $editingPlayerId !== '' ? ' is-editing' : '' ?>" id="player-add" method="post" action="/profile.php" enctype="multipart/form-data"<?= $playerError !== '' ? ' data-unsaved="1"' : '' ?>>
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" id="player-action" value="player">
            <input type="hidden" name="player_id" id="player-id" value="<?= h($editingPlayerId) ?>">
            <input id="player-name" name="player_name" type="text" maxlength="80" required placeholder="<?= h(t('name')) ?>" aria-label="<?= h(t('name')) ?>" value="<?= h($playerError !== '' ? (string) ($_POST['player_name'] ?? '') : '') ?>">
            <div class="player-number-field">
                <span class="player-number-hash" aria-hidden="true">#</span>
                <input id="player-number" name="player_number" type="number" min="1" max="99" required placeholder="<?= h(t('shirt_number')) ?>" aria-label="<?= h(t('shirt_number')) ?>" value="<?= h($playerError !== '' ? (string) ($_POST['player_number'] ?? '') : '') ?>">
            </div>
            <label class="file-pick" for="player-photo">
                <span class="file-pick-face" id="player-photo-face">
                    <span class="player-face"><?php
                        $facePhoto = $editingPlayer ? (string) ($editingPlayer['photo'] ?? '') : '';
                        $faceName = $editingPlayer
                            ? (string) ($editingPlayer['name'] ?? '')
                            : ($playerError !== '' ? (string) ($_POST['player_name'] ?? '') : '');
                        if ($facePhoto !== ''):
                    ?><img src="<?= h($facePhoto) ?>" alt=""><?php else: ?><?= h(player_initials($faceName)) ?><?php endif; ?></span>
                </span>
                <span class="file-pick-btn" id="player-photo-btn"><?= h($editingPlayerId !== '' ? t('upload_new_file') : t('choose_photo')) ?></span>
                <span class="file-pick-text" id="player-photo-text"></span>
                <input id="player-photo" name="player_photo" type="file" accept="image/jpeg,image/png,image/webp" aria-label="<?= h($editingPlayerId !== '' ? t('upload_new_file') : t('choose_photo')) ?>">
            </label>
            <p class="player-photo-hint"><?= h(t('player_photo_hint')) ?></p>
            <div class="player-add-actions">
                <button class="btn" id="player-save" type="submit"><?= $editingPlayerId !== '' ? h(t('player_save')) : h(t('player_add')) ?></button>
                <button class="btn btn-danger" id="player-delete" type="button"<?= $editingPlayerId !== '' ? '' : ' hidden' ?>><?= h(t('delete')) ?></button>
                <button class="btn btn-quiet" id="player-cancel" type="button"<?= ($playerError !== '' || $editingPlayerId !== '') ? '' : ' hidden' ?>><?= h(t('cancel')) ?></button>
            </div>
        </form>
    </div>
</section>

<section class="player-db" id="lut">
    <h2><?= h(t('lut_title')) ?></h2>
    <?php if ($lutError !== ''): ?>
        <p class="form-error"><?= h($lutError) ?></p>
    <?php endif; ?>
    <?php if ($lutFlash === 'saved'): ?>
        <p class="form-note"><?= h(t('lut_saved')) ?></p>
    <?php endif; ?>
    <?php if (club_lut_ready((string) $user['club'])): ?>
        <div class="lut-active">
            <p class="lut-active-line"><?= h(t('lut_active', ['name' => club_lut_label((string) $user['club'])])) ?></p>
            <form class="lut-remove" method="post" action="/profile.php">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="lut-remove">
                <button class="btn btn-danger" type="submit"><?= h(t('lut_remove')) ?></button>
            </form>
        </div>
    <?php else: ?>
        <form class="lut-upload" method="post" action="/profile.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="lut">
            <label class="file-pick" for="lut">
                <span class="file-pick-btn"><?= h(t('lut_file')) ?></span>
                <span class="file-pick-text"></span>
                <input id="lut" name="lut" type="file" accept=".cube,text/plain" required aria-label="<?= h(t('lut_file')) ?>">
            </label>
            <button class="btn" type="submit"><?= h(t('lut_save')) ?></button>
        </form>
    <?php endif; ?>
</section>

<?php if ((string) $user['role'] === 'admin'): ?>
    <h2><?= h(t('club')) ?></h2>
    <?php if ($clubError !== ''): ?>
        <p class="form-error"><?= h($clubError) ?></p>
    <?php endif; ?>
    <form class="form" method="post" action="/profile.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="club">
        <label for="club"><?= h(t('club')) ?></label>
        <input id="club" name="club" type="text" maxlength="190" required value="<?= h((string) ($clubError !== '' ? ($_POST['club'] ?? '') : $user['club'])) ?>" placeholder="FC St. Gallen">
        <label for="logo"><?= h(t('club_logo')) ?></label>
        <label class="file-pick" for="logo">
            <span class="file-pick-btn"><?= h(club_logo_url((string) $user['club']) ? t('upload_new_file') : t('choose_photo')) ?></span>
            <span class="file-pick-text"></span>
            <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp" aria-label="<?= h(club_logo_url((string) $user['club']) ? t('upload_new_file') : t('choose_photo')) ?>">
        </label>
        <button class="btn" type="submit"><?= h(t('save_club')) ?></button>
        <?php if ($saved === 'club'): ?>
            <p class="form-note"><?= h(t('saved')) ?></p>
        <?php endif; ?>
    </form>
<?php endif; ?>

<div class="account-actions" id="profile-legal">
    <?php if ($accountError !== ''): ?>
        <p class="form-error"><?= h($accountError) ?></p>
    <?php endif; ?>
    <a class="btn btn-danger" href="/logout.php"><?= h(t('logout')) ?></a>
    <?php if ((string) $user['role'] !== 'admin'): ?>
    <form id="delete-account" method="post" action="/profile.php">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="delete">
        <button class="btn btn-danger" id="delete-open" type="button"><?= h(t('delete_account')) ?></button>
    </form>
    <?php endif; ?>
    <p class="help-line"><?= h(t('help')) ?><a href="mailto:contact@cineluuk.ch">contact@cineluuk.ch</a><?= h(t('help_end')) ?></p>
    <?php render_legal_links(true); ?>
</div>
<div class="modal" id="delete-modal" hidden>
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="delete-title">
            <h2 id="delete-title"><?= h(t('delete_account')) ?></h2>
            <p><?= h(t('delete_sure')) ?></p>
            <label class="check-row" for="delete-agree">
                <input id="delete-agree" type="checkbox" name="confirm_deactivation" value="1" form="delete-account">
                <span><?= h(t('delete_agree')) ?></span>
            </label>
            <div class="modal-actions">
                <button class="btn btn-quiet" id="delete-cancel" type="button"><?= h(t('cancel')) ?></button>
                <button class="btn btn-danger" id="delete-confirm" type="button" disabled><?= h(t('delete_final')) ?></button>
            </div>
        </div>
    </div>
</div>
<script>
window.MCM_PLAYERS = <?= script_json($squad) ?>;
</script>
<script src="/js/players.js?v=31"></script>
<script>
(function () {
    var picker = document.getElementById('lang-picker');
    var trigger = document.getElementById('lang-trigger');
    var menu = document.getElementById('lang-menu');
    if (!picker || !trigger || !menu) {
        return;
    }
    var open = false;
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var closeTimer = 0;

    function finishClose(event) {
        if (open) {
            return;
        }
        if (event && (event.target !== menu || event.propertyName !== 'max-height')) {
            return;
        }
        menu.hidden = true;
        menu.removeEventListener('transitionend', finishClose);
        window.clearTimeout(closeTimer);
    }

    function setOpen(next) {
        if (next === open) {
            return;
        }
        open = next;
        trigger.setAttribute('aria-expanded', next ? 'true' : 'false');
        menu.removeEventListener('transitionend', finishClose);
        window.clearTimeout(closeTimer);
        if (next) {
            menu.hidden = false;
            window.requestAnimationFrame(function () {
                picker.classList.add('is-open');
            });
            return;
        }
        picker.classList.remove('is-open');
        if (reduceMotion) {
            menu.hidden = true;
            return;
        }
        menu.addEventListener('transitionend', finishClose);
        closeTimer = window.setTimeout(finishClose, 420);
    }

    trigger.addEventListener('click', function () {
        setOpen(!open);
    });
    menu.addEventListener('click', function (event) {
        var option = event.target.closest('.club-option');
        if (!option) {
            return;
        }
        var form = document.getElementById('lang-form');
        var field = document.getElementById('lang-field');
        if (!form || !field) {
            return;
        }
        field.value = option.getAttribute('data-lang') || '';
        form.submit();
    });
    document.addEventListener('click', function (event) {
        if (!picker.contains(event.target)) {
            setOpen(false);
        }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });
})();
(function () {
    var modal = document.getElementById('delete-modal');
    var opener = document.getElementById('delete-open');
    var cancel = document.getElementById('delete-cancel');
    var confirmButton = document.getElementById('delete-confirm');
    var agree = document.getElementById('delete-agree');
    var form = document.getElementById('delete-account');
    if (!modal || !opener || !form) {
        return;
    }

    function setModal(open) {
        modal.hidden = !open;
        document.body.classList.toggle('modal-open', open);
        if (!open) {
            agree.checked = false;
            confirmButton.disabled = true;
            return;
        }
        agree.focus();
    }

    opener.addEventListener('click', function () {
        setModal(true);
    });
    cancel.addEventListener('click', function () {
        setModal(false);
    });
    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            setModal(false);
        }
    });
    agree.addEventListener('change', function () {
        confirmButton.disabled = !agree.checked;
    });
    confirmButton.addEventListener('click', function () {
        if (!agree.checked) {
            return;
        }
        form.submit();
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) {
            setModal(false);
        }
    });
})();
</script>
<script>
document.getElementById('share-photographer').addEventListener('click', function () {
    var button = this;
    if (button.disabled) {
        return;
    }
    if (typeof window.mcmSaveProgress === 'function') {
        window.mcmSaveProgress(button, 0.08);
    } else {
        button.disabled = true;
    }
    fetch('/photographer-pdf.php', { credentials: 'same-origin' })
        .then(function (response) {
            if (!response.ok) {
                throw new Error('PDF');
            }
            if (typeof window.mcmSaveProgress === 'function') {
                window.mcmSaveProgress(button, 0.7);
            }
            var name = 'mcm-fotograf.pdf';
            var header = response.headers.get('Content-Disposition') || '';
            var match = header.match(/filename="([^"]+)"/);
            if (match) {
                name = match[1];
            }
            return response.blob().then(function (blob) {
                return { blob: blob, name: name };
            });
        })
        .then(function (fileInfo) {
            var file = new File([fileInfo.blob], fileInfo.name, { type: 'application/pdf' });
            var phone = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent || '')
                || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
            if (phone && navigator.canShare && navigator.canShare({ files: [file] })) {
                return navigator.share({
                    files: [file],
                    title: (window.MCM_I18N && window.MCM_I18N.pdf_title) || 'MCM Fotograf'
                });
            }
            var url = URL.createObjectURL(fileInfo.blob);
            var link = document.createElement('a');
            link.href = url;
            link.download = fileInfo.name;
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
        })
        .then(function () {
            if (typeof window.mcmSaveResult === 'function') {
                window.mcmSaveResult(button, true);
                return;
            }
            button.disabled = false;
        })
        .catch(function (error) {
            if (error && error.name === 'AbortError') {
                if (button.dataset.label) {
                    button.classList.remove('is-saving', 'is-saved', 'is-failed');
                    button.innerHTML = button.dataset.label;
                    button.removeAttribute('aria-label');
                }
                button.disabled = false;
                return;
            }
            if (typeof window.mcmSaveResult === 'function') {
                window.mcmSaveResult(button, false);
            }
            button.disabled = false;
            window.alert((window.MCM_I18N && window.MCM_I18N.pdf_fail) || 'Das PDF konnte nicht geteilt werden.');
        });
});
</script>
<script>
document.querySelectorAll('.password-toggle').forEach(function (button) {
    button.addEventListener('click', function () {
        var input = document.getElementById(button.getAttribute('aria-controls'));
        if (!input) {
            return;
        }
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', show ? 'true' : 'false');
        button.setAttribute('aria-label', show ? button.dataset.hide : button.dataset.show);
        button.classList.toggle('is-visible', show);
    });
});
</script>
<?php
page_end('profile');
