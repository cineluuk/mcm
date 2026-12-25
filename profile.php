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
$saved = (string) ($_GET['saved'] ?? '');
$lutFlash = '';
if (!empty($_SESSION['lut_flash']) && is_string($_SESSION['lut_flash'])) {
    $lutFlash = $_SESSION['lut_flash'];
    unset($_SESSION['lut_flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        if (!csrf_ok()) {
            $accountError = t('form_again');
        } else {
            $id = (int) $user['id'];
            $clear = db()->prepare('UPDATE mcm_matches SET created_by = NULL WHERE created_by = :id');
            $clear->execute(['id' => $id]);
            $drop = db()->prepare('DELETE FROM mcm_users WHERE id = :id');
            $drop->execute(['id' => $id]);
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
                header('Location: /profile.php#lut', true, 302);
                exit;
            }
        }
    } elseif ($action === 'lut-remove') {
        if (!csrf_ok()) {
            $lutError = t('form_again');
        } else {
            remove_club_lut((string) $user['club']);
            header('Location: /profile.php?saved=lut-removed#lut', true, 302);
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
                header('Location: /profile.php?saved=player#player-db', true, 302);
                exit;
            }
        }
    } elseif ($action === 'password') {
        $password = (string) ($_POST['password'] ?? '');
        $again = (string) ($_POST['password_again'] ?? '');
        if (!csrf_ok()) {
            $error = t('form_again');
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
    'de' => ['Deutsch/German/Tedesco', '🇩🇪'],
    'fr' => ['Français/French/Francese', '🇫🇷'],
    'it' => ['Italiano/Italian/Italienisch', '🇮🇹'],
    'en' => ['English/Englisch/Inglese', '🇬🇧'],
];
$currentLanguage = $languages[$lang] ?? $languages['de'];

page_start(t('club_profile'), false);
?>
<div class="profile-page">
<a class="text-back" href="/" aria-label="<?= h(t('back')) ?>">
    <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M15 5L8 12l7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
    <span><?= h(t('back')) ?></span>
</a>
<?php render_brand_head($user, false); ?>
<h1><?= h(t('club_profile')) ?></h1>
<div class="profile-grid">
    <section class="profile-block">
        <h2><?= h(t('connection')) ?></h2>
        <div class="ftp-card">
            <dl>
                <?php foreach (photographer_access($user) as $label => $value): ?>
                    <dt><?= h($label) ?></dt>
                    <dd><?= h($value) ?></dd>
                <?php endforeach; ?>
            </dl>
            <button class="btn" id="share-photographer" type="button"><?= h(t('share_details')) ?></button>
        </div>
    </section>

    <section class="profile-block">
        <div class="profile-lang">
            <h2><?= h(t('language')) ?></h2>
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
            <label for="password"><?= h(t('new_password')) ?></label>
            <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
            <label for="password_again"><?= h(t('repeat_password')) ?></label>
            <input id="password_again" name="password_again" type="password" autocomplete="new-password" required minlength="8">
            <button class="btn" type="submit"><?= h(t('save')) ?></button>
            <?php if ($saved === 'password'): ?>
                <p class="form-note"><?= h(t('saved')) ?></p>
            <?php endif; ?>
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
    <?php if ($saved === 'player'): ?>
        <p class="form-note"><?= h(t('player_saved')) ?></p>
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
        <form class="player-add<?= $editingPlayerId !== '' ? ' is-editing' : '' ?>" id="player-add" method="post" action="/profile.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="player">
            <input type="hidden" name="player_id" id="player-id" value="<?= h($editingPlayerId) ?>">
            <input id="player-name" name="player_name" type="text" maxlength="80" required placeholder="<?= h(t('name')) ?>" aria-label="<?= h(t('name')) ?>" value="<?= h($playerError !== '' ? (string) ($_POST['player_name'] ?? '') : '') ?>">
            <input id="player-number" name="player_number" type="number" min="1" max="99" required placeholder="<?= h(t('shirt_number')) ?>" aria-label="<?= h(t('shirt_number')) ?>" value="<?= h($playerError !== '' ? (string) ($_POST['player_number'] ?? '') : '') ?>">
            <label class="file-pick" for="player-photo">
                <span class="file-pick-face" id="player-photo-face"<?= $editingPlayer ? '' : ' hidden' ?>>
                    <?php if ($editingPlayer): ?>
                        <span class="player-face"><?php if ((string) ($editingPlayer['photo'] ?? '') !== ''): ?><img src="<?= h((string) $editingPlayer['photo']) ?>" alt=""><?php endif; ?></span>
                    <?php endif; ?>
                </span>
                <span class="file-pick-btn" id="player-photo-btn"><?= h($editingPlayerId !== '' ? t('upload_new_file') : t('choose_photo')) ?></span>
                <span class="file-pick-text" id="player-photo-text"></span>
                <input id="player-photo" name="player_photo" type="file" accept="image/jpeg,image/png,image/webp"<?= $editingPlayerId !== '' ? '' : ' required' ?> aria-label="<?= h($editingPlayerId !== '' ? t('upload_new_file') : t('choose_photo')) ?>">
            </label>
            <p class="player-photo-hint"><?= h(t('player_photo_hint')) ?></p>
            <div class="player-add-actions">
                <button class="btn" id="player-save" type="submit"><?= $editingPlayerId !== '' ? h(t('player_save')) : h(t('player_add')) ?></button>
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
    <?php elseif ($saved === 'lut-removed'): ?>
        <p class="form-note"><?= h(t('lut_removed')) ?></p>
    <?php endif; ?>
    <?php if (club_lut_ready((string) $user['club'])): ?>
        <div class="lut-active">
            <p class="lut-box-label"><?= h(t('lut_active')) ?></p>
            <p class="lut-active-name"><?= h(club_lut_label((string) $user['club'])) ?></p>
            <form class="lut-remove" method="post" action="/profile.php">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="lut-remove">
                <button class="btn btn-quiet" type="submit"><?= h(t('lut_remove')) ?></button>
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

<div class="account-actions">
    <?php if ($accountError !== ''): ?>
        <p class="form-error"><?= h($accountError) ?></p>
    <?php endif; ?>
    <a class="btn btn-danger" href="/logout.php"><?= h(t('logout')) ?></a>
    <form id="delete-account" method="post" action="/profile.php">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="delete">
        <button class="btn btn-danger" id="delete-open" type="button"><?= h(t('delete_account')) ?></button>
    </form>
    <p class="help-line"><?= h(t('help')) ?><a href="mailto:contact@cineluuk.ch">contact@cineluuk.ch</a><?= h(t('help_end')) ?></p>
    <?php render_legal_links(); ?>
</div>
<div class="modal" id="delete-modal" hidden>
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="delete-title">
            <h2 id="delete-title"><?= h(t('delete_account')) ?></h2>
            <p><?= h(t('delete_sure')) ?></p>
            <label class="check-row" for="delete-agree">
                <input id="delete-agree" type="checkbox">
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
window.MCM_PLAYERS = <?= json_encode($squad, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="/js/players.js?v=13"></script>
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
        window.location.href = '?lang=' + option.getAttribute('data-lang');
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
    button.disabled = true;
    fetch('/photographer-pdf.php', { credentials: 'same-origin' })
        .then(function (response) {
            if (!response.ok) {
                throw new Error('PDF');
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
        .catch(function (error) {
            if (!error || error.name !== 'AbortError') {
                window.alert((window.MCM_I18N && window.MCM_I18N.pdf_fail) || 'Das PDF konnte nicht geteilt werden.');
            }
        })
        .then(function () {
            button.disabled = false;
        });
});
</script>
<?php
page_end('profile');
