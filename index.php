<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/clubs.php';

date_default_timezone_set('Europe/Zurich');

$user = require_login();
$error = '';
$upload = (string) ($_GET['upload'] ?? '');
$teams = swiss_teams();
$known = [];
foreach ($teams as $team) {
    $known[club_ref((string) $team['name'])] = (string) $team['name'];
}

$editId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $editId = (int) ($_POST['match_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? 'save');
    $existing = null;
    if ($editId > 0) {
        $lookup = db()->prepare(
            'SELECT id, title, kickoff_at, venue, club, created_by
             FROM mcm_matches
             WHERE id = :id
             LIMIT 1'
        );
        $lookup->execute(['id' => $editId]);
        $existing = $lookup->fetch();
        if ($existing === false || !can_open_match($user, $existing)) {
            $error = t('match_edit_denied');
            $existing = null;
            $editId = 0;
        }
    }

    if ($error === '' && $action === 'delete') {
        if (!csrf_ok()) {
            $error = t('form_again');
        } elseif ($existing === null) {
            $error = t('match_delete_denied');
        } else {
            $dropPhotos = db()->prepare('DELETE FROM mcm_photos WHERE match_id = :id');
            $dropPhotos->execute(['id' => $editId]);
            $drop = db()->prepare('DELETE FROM mcm_matches WHERE id = :id');
            $drop->execute(['id' => $editId]);
            header('Location: /', true, 302);
            exit;
        }
    } elseif ($error === '') {
        $home = trim((string) ($_POST['home'] ?? ''));
        $away = trim((string) ($_POST['away'] ?? ''));
        $date = trim((string) ($_POST['date'] ?? ''));
        $time = trim((string) ($_POST['time'] ?? ''));
        $venue = trim((string) ($_POST['venue'] ?? ''));
        $homeName = $known[club_ref($home)] ?? '';
        $awayName = $known[club_ref($away)] ?? '';

        $tz = new DateTimeZone('Europe/Zurich');
        $kickoff = DateTimeImmutable::createFromFormat('Y-m-d H:i', $date . ' ' . $time, $tz);
        $title = $homeName . ' – ' . $awayName;

        if (!csrf_ok()) {
            $error = t('form_again');
        } elseif (club_key($user['club']) === '') {
            $error = t('club_first');
        } elseif ($homeName === '' || $awayName === '') {
            $error = t('pick_teams');
        } elseif (club_ref($homeName) === club_ref($awayName)) {
            $error = t('teams_differ');
        } elseif (club_ref($homeName) !== club_ref((string) $user['club']) && club_ref($awayName) !== club_ref((string) $user['club'])) {
            $error = t('club_must_play');
        } elseif ($kickoff === false) {
            $error = t('need_datetime');
        } elseif (mb_strlen($title) > 190) {
            $error = t('match_too_long');
        } elseif ($existing !== null) {
            $update = db()->prepare(
                'UPDATE mcm_matches
                 SET title = :title, kickoff_at = :kickoff, venue = :venue
                 WHERE id = :id'
            );
            $update->execute([
                'title' => $title,
                'kickoff' => $kickoff->format('Y-m-d H:i:s'),
                'venue' => $venue === '' ? null : $venue,
                'id' => $editId,
            ]);
            header('Location: /', true, 302);
            exit;
        } else {
            $stmt = db()->prepare(
                'INSERT INTO mcm_matches (title, kickoff_at, venue, club, created_by)
                 VALUES (:title, :kickoff, :venue, :club, :created_by)'
            );
            $stmt->execute([
                'title' => $title,
                'kickoff' => $kickoff->format('Y-m-d H:i:s'),
                'venue' => $venue === '' ? null : $venue,
                'club' => $user['club'],
                'created_by' => $user['id'],
            ]);

            header('Location: /', true, 302);
            exit;
        }
    }
}

sync_club_schedule((string) $user['club']);

$matches = db()->query(
    'SELECT id, title, kickoff_at, venue, club, created_by
     FROM mcm_matches
     ORDER BY kickoff_at DESC'
)->fetchAll();

$tomorrow = (new DateTimeImmutable('now', new DateTimeZone('Europe/Zurich')))->modify('+1 day');
$defaultDate = $tomorrow->format('Y-m-d');
$defaultTime = '15:00';
$timeValue = (string) ($_POST['time'] ?? $defaultTime);
$groups = [];
foreach ($teams as $team) {
    $groups[(string) $team['league']][] = $team;
}
$selectedHome = (string) ($_POST['home'] ?? '');
$selectedAway = (string) ($_POST['away'] ?? '');

$untimed = [];
foreach (club_schedule((string) $user['club']) as $game) {
    if (($game['time'] ?? '') !== '') {
        continue;
    }
    $opponentSlug = trim((string) ($game['opponentSlug'] ?? ''));
    if ($opponentSlug === '') {
        $opponentSlug = club_ref((string) ($game['opponent'] ?? ''));
    }
    if ($opponentSlug !== '') {
        $untimed[$game['date'] . '|' . $opponentSlug] = true;
    }
}

$calendar = [];
foreach ($matches as $match) {
    if (!can_open_match($user, $match)) {
        continue;
    }
    $moment = kickoff_moment((string) $match['kickoff_at']);
    $title = (string) $match['title'];
    $sides = preg_split('/\s+[–—-]\s+/u', $title, 2) ?: [];
    $homeLogo = isset($sides[0]) ? swiss_team_logo(trim((string) $sides[0])) : null;
    $awayLogo = isset($sides[1]) ? swiss_team_logo(trim((string) $sides[1])) : null;
    if ($homeLogo === null && $awayLogo === null) {
        $owner = (string) ($match['club'] ?? '');
        $homeLogo = club_logo_url($owner) ?? swiss_team_logo($owner);
    }
    $time = $moment instanceof DateTimeImmutable ? $moment->format('H:i') : '';
    if ($time === '15:00' && $moment instanceof DateTimeImmutable) {
        $day = $moment->format('Y-m-d');
        $clubSlug = club_ref((string) ($match['club'] ?? $user['club']));
        foreach ($sides as $side) {
            $sideSlug = club_ref(trim((string) $side));
            if ($sideSlug !== '' && $sideSlug !== $clubSlug && isset($untimed[$day . '|' . $sideSlug])) {
                $time = '';
                break;
            }
        }
    }
    $calendar[] = [
        'id' => (int) $match['id'],
        'title' => $title,
        'time' => $time,
        'day' => $moment instanceof DateTimeImmutable ? $moment->format('Y-m-d') : '',
        'kickoff' => $moment instanceof DateTimeImmutable ? $moment->getTimestamp() * 1000 : 0,
        'venue' => (string) ($match['venue'] ?? ''),
        'club' => (string) ($match['club'] ?? ''),
        'home' => isset($sides[1]) ? trim((string) $sides[0]) : $title,
        'away' => isset($sides[1]) ? trim((string) $sides[1]) : '',
        'homeLabel' => isset($sides[1]) ? swiss_team_label(trim((string) $sides[0])) : $title,
        'awayLabel' => isset($sides[1]) ? swiss_team_label(trim((string) $sides[1])) : '',
        'homeLogo' => $homeLogo ?? '',
        'awayLogo' => $awayLogo ?? '',
        'open' => can_open_match($user, $match),
    ];
}

/**
 * @param array<string, list<array<string, mixed>>> $groups
 */
function team_picker(string $name, string $label, string $selected, string $selectedLogo, array $groups): void
{
    $id = h($name);
    ?>
    <label id="<?= $id ?>-label" for="<?= $id ?>-search"><?= h($label) ?></label>
    <div class="club-picker" data-picker="<?= $id ?>">
        <input type="hidden" name="<?= $id ?>" id="<?= $id ?>" value="<?= h($selected) ?>">
        <div class="club-trigger" id="<?= $id ?>-trigger">
            <img class="club-mini" alt=""<?= $selectedLogo === '' ? ' hidden' : ' src="' . h($selectedLogo) . '"' ?>>
            <input class="club-query" id="<?= $id ?>-search" type="text" value="<?= $selected !== '' ? h($selected) : '' ?>" placeholder="<?= h(t('choose_club')) ?>" autocomplete="off" spellcheck="false" enterkeyhint="search" aria-label="<?= h($label) ?>" aria-autocomplete="list" aria-controls="<?= $id ?>-menu" aria-expanded="false" aria-haspopup="listbox" readonly>
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2"></path></svg>
        </div>
        <div class="club-menu" id="<?= $id ?>-menu" role="listbox" hidden>
            <p class="club-empty" hidden><?= h(t('no_club')) ?></p>
            <?php foreach ($groups as $league => $leagueTeams): ?>
                <div class="club-group">
                    <div class="club-league"><?= h($league) ?></div>
                    <?php foreach ($leagueTeams as $team): ?>
                        <button class="club-option<?= $selected === (string) $team['name'] ? ' is-selected' : '' ?>" type="button" role="option" data-name="<?= h((string) $team['name']) ?>" data-logo="<?= h((string) $team['logo']) ?>" data-stadium="<?= h((string) ($team['stadium'] ?? '')) ?>"<?= $selected === (string) $team['name'] ? ' aria-selected="true"' : '' ?>>
                            <img data-club-icon="<?= h(club_icon_url((string) $team['slug'], 64)) ?>" alt="" width="22" height="22">
                            <span><?= h((string) $team['name']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}

page_start(t('calendar'), false);
?>
<div class="home<?= $error !== '' ? ' is-editing' : '' ?>">
    <?php render_brand_head($user, true, 'id="close-form" type="button" aria-label="' . h(t('back')) . '"', true); ?>
    <h1 id="home-title"><?= ($error !== '' && $editId === 0) ? h(t('new_match')) : h(t('calendar')) ?></h1>
    <div class="calendar" id="calendar"></div>
    <button class="today-jump" id="today-jump" type="button" hidden><?= h(t('to_current_match')) ?></button>

<?php if ($error !== ''): ?>
    <p class="form-error"><?= h($error) ?></p>
<?php endif; ?>
<form class="form match-sheet" id="match-form" method="post" action="/"<?= $error === '' ? ' hidden' : '' ?>>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="match_id" id="match-id" value="<?= $editId > 0 ? (int) $editId : '' ?>">
    <?php team_picker('home', t('home_team'), $selectedHome, swiss_team_logo($selectedHome) ?? '', $groups); ?>
    <?php team_picker('away', t('away_team'), $selectedAway, swiss_team_logo($selectedAway) ?? '', $groups); ?>

    <div class="match-when">
        <div class="when-picker" data-when="date">
            <label for="date-trigger"><?= h(t('date')) ?></label>
            <input id="date" name="date" type="hidden" required value="<?= h((string) ($_POST['date'] ?? $defaultDate)) ?>">
            <button class="when-trigger" id="date-trigger" type="button" aria-haspopup="dialog" aria-expanded="false">
                <span class="when-value"></span>
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2"></path></svg>
            </button>
            <div class="when-panel" hidden></div>
        </div>
        <div class="when-picker when-time" data-when="time">
            <label for="time-input"><?= h(t('time')) ?></label>
            <input id="time" name="time" type="hidden" required value="<?= h($timeValue) ?>">
            <div class="when-trigger when-time-trigger" id="time-trigger">
                <input class="when-time-input" id="time-input" type="text" inputmode="numeric" autocomplete="off" spellcheck="false" maxlength="5" aria-label="<?= h(t('time')) ?>">
                <button class="when-time-toggle" id="time-toggle" type="button" aria-haspopup="dialog" aria-expanded="false" aria-label="<?= h(t('choose_time')) ?>">
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2"></path></svg>
                </button>
            </div>
            <div class="when-panel when-time-panel" id="time-panel" hidden>
                <div class="when-time-box">
                    <div class="when-wheel-highlight" aria-hidden="true"></div>
                    <div class="when-wheel-col">
                        <span class="when-wheel-caption"><?= h(t('hour')) ?></span>
                        <div class="when-wheel" id="time-hour" data-wheel="hour" tabindex="0" role="listbox" aria-label="<?= h(t('hour')) ?>"></div>
                    </div>
                    <span class="when-wheel-colon" aria-hidden="true">:</span>
                    <div class="when-wheel-col">
                        <span class="when-wheel-caption"><?= h(t('minute')) ?></span>
                        <div class="when-wheel" id="time-minute" data-wheel="minute" tabindex="0" role="listbox" aria-label="<?= h(t('minute')) ?>"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <label for="venue"><?= h(t('venue')) ?></label>
    <input id="venue" name="venue" type="text" maxlength="190" placeholder="<?= h(t('optional')) ?>" value="<?= h((string) ($_POST['venue'] ?? '')) ?>">

    <p class="form-error" id="match-error" hidden></p>
    <button class="btn" id="save-match" type="submit"><?= $editId > 0 ? h(t('save_changes')) : h(t('save')) ?></button>
    <button class="btn btn-danger" id="delete-match" type="submit" name="action" value="delete" formnovalidate<?= $editId > 0 ? '' : ' hidden' ?>><?= h(t('delete')) ?></button>
</form>
<?php render_home_actions(true, $error !== ''); ?>
</div>
<script>
window.MCM_CALENDAR = <?= json_encode($calendar, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
window.MCM_CSRF = <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
window.MCM_PHOTO_SAVED = <?= json_encode((string) ((int) ($_GET['saved'] ?? 0) ?: ''), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
window.MCM_CLUB = <?= json_encode(swiss_team_name((string) $user['club']) ?? (string) $user['club'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script src="/js/home.js?v=77"></script>
<script src="/js/when.js?v=7"></script>
<script>
(function () {
    var home = document.querySelector('.home');
    var form = document.getElementById('match-form');
    var opener = document.getElementById('show-form');
    var closer = document.getElementById('close-form');

    var homeTitle = document.getElementById('home-title');
    var i18n = window.MCM_I18N || {};

    function updateMatchFade() {
        if (!form || form.hidden) {
            form.classList.remove('is-fade-top', 'is-fade-bottom');
            return;
        }
        var overflow = form.scrollHeight - form.clientHeight;
        form.classList.toggle('is-fade-top', overflow > 8 && form.scrollTop > 4);
        form.classList.toggle('is-fade-bottom', overflow > 8 && form.scrollHeight - form.scrollTop - form.clientHeight > 4);
    }

    function setEditing(open) {
        form.hidden = !open;
        home.classList.toggle('is-editing', open);
        opener.classList.toggle('is-open', open);
        opener.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (!open && homeTitle) {
            homeTitle.textContent = i18n.calendar || 'Spielkalender';
        }
        if (open && window.MCMWhen) {
            window.MCMWhen.sync();
        }
        updateMatchFade();
        requestAnimationFrame(updateMatchFade);
    }

    var saveButton = document.getElementById('save-match');
    var deleteButton = document.getElementById('delete-match');
    var matchIdField = document.getElementById('match-id');
    var defaultDate = <?= json_encode($defaultDate) ?>;
    var defaultTime = <?= json_encode($defaultTime) ?>;

    function fillPicker(name, clubName, logoUrl) {
        var picker = form.querySelector('[data-picker="' + name + '"]');
        var field = picker.querySelector('input[type="hidden"]');
        var logo = picker.querySelector('.club-mini');
        var caption = picker.querySelector('.club-query');
        field.value = clubName || '';
        caption.value = clubName || '';
        caption.placeholder = clubName ? '' : (i18n.choose_club || 'Verein wählen');
        caption.readOnly = true;
        picker.classList.remove('is-open', 'is-searching');
        picker.querySelector('.club-menu').hidden = true;
        caption.setAttribute('aria-expanded', 'false');
        if (logoUrl) {
            logo.hidden = false;
            logo.src = logoUrl;
        } else {
            logo.hidden = true;
            logo.removeAttribute('src');
        }
        picker.querySelectorAll('.club-option').forEach(function (item) {
            var selected = clubName !== '' && item.getAttribute('data-name') === clubName;
            item.classList.toggle('is-selected', selected);
            if (selected) {
                item.setAttribute('aria-selected', 'true');
            } else {
                item.removeAttribute('aria-selected');
            }
        });
    }

    function prepareCreate() {
        if (homeTitle) {
            homeTitle.textContent = i18n.new_match || 'Neues Spiel eintragen';
        }
        matchIdField.value = '';
        saveButton.textContent = i18n.save || 'Speichern';
        deleteButton.hidden = true;
        fillPicker('home', '', '');
        fillPicker('away', '', '');
        document.getElementById('date').value = defaultDate;
        document.getElementById('time').value = defaultTime;
        if (window.MCMWhen) {
            window.MCMWhen.sync();
            window.MCMWhen.close();
        }
        document.getElementById('venue').value = '';
        var note = document.getElementById('match-error');
        if (note) {
            note.hidden = true;
        }
    }

    function prepareEdit(match) {
        matchIdField.value = String(match.id);
        saveButton.textContent = i18n.save_changes || 'Ändern und speichern';
        deleteButton.hidden = false;
        fillPicker('home', match.home || '', match.homeLogo || '');
        fillPicker('away', match.away || '', match.awayLogo || '');
        document.getElementById('date').value = match.day || defaultDate;
        document.getElementById('time').value = match.time || defaultTime;
        if (window.MCMWhen) {
            window.MCMWhen.sync();
            window.MCMWhen.close();
        }
        document.getElementById('venue').value = match.venue || '';
        var note = document.getElementById('match-error');
        if (note) {
            note.hidden = true;
        }
    }

    opener.addEventListener('click', function () {
        if (form.hidden) {
            prepareCreate();
            setEditing(true);
        } else {
            setEditing(false);
        }
    });
    closer.addEventListener('click', function () {
        setEditing(false);
    });
    if (new URLSearchParams(window.location.search).get('create') === '1' && form.hidden) {
        prepareCreate();
        setEditing(true);
    }
    form.addEventListener('scroll', updateMatchFade, { passive: true });
    window.addEventListener('resize', updateMatchFade);
    updateMatchFade();
    requestAnimationFrame(updateMatchFade);
    document.getElementById('calendar').addEventListener('click', function (event) {
        var button = event.target.closest('.edit-match');
        if (!button) {
            return;
        }
        var id = Number(button.getAttribute('data-id'));
        var match = (window.MCM_CALENDAR || []).find(function (item) {
            return Number(item.id) === id;
        });
        if (!match) {
            return;
        }
        prepareEdit(match);
        setEditing(true);
    });

    function hydrateClubIcons(root) {
        (root || document).querySelectorAll('img[data-club-icon]').forEach(function (img) {
            var src = img.getAttribute('data-club-icon');
            if (src && img.getAttribute('src') !== src) {
                img.src = src;
            }
        });
    }

    function preloadClubIcons() {
        hydrateClubIcons(form);
    }

    if (document.readyState === 'complete') {
        (window.requestIdleCallback || function (fn) { window.setTimeout(fn, 1); })(preloadClubIcons);
    } else {
        window.addEventListener('load', function () {
            (window.requestIdleCallback || function (fn) { window.setTimeout(fn, 1); })(preloadClubIcons);
        });
    }

    document.querySelectorAll('[data-picker]').forEach(function (picker) {
        var field = picker.querySelector('input[type="hidden"]');
        var trigger = picker.querySelector('.club-trigger');
        var logo = picker.querySelector('.club-mini');
        var search = picker.querySelector('.club-query');
        var menu = picker.querySelector('.club-menu');
        var empty = picker.querySelector('.club-empty');
        var menuOpen = false;
        var closeTimer = 0;
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function showClosedValue() {
            search.readOnly = true;
            search.value = field.value;
            search.placeholder = field.value !== '' ? '' : (i18n.choose_club || 'Verein wählen');
            search.setAttribute('aria-expanded', 'false');
            logo.hidden = field.value === '' || !logo.getAttribute('src');
            picker.classList.remove('is-searching');
        }

        function showSearchValue() {
            search.readOnly = false;
            search.value = '';
            search.placeholder = i18n.search_club || 'Verein suchen';
            search.setAttribute('aria-expanded', 'true');
            logo.hidden = true;
            picker.classList.add('is-searching');
            filter();
        }

        function finishClose(event) {
            if (menuOpen) {
                return;
            }
            if (event && (event.target !== menu || (event.propertyName !== 'max-height' && event.propertyName !== 'opacity'))) {
                return;
            }
            menu.hidden = true;
            menu.removeEventListener('transitionend', finishClose);
            window.clearTimeout(closeTimer);
        }

        function setOpen(open) {
            if (open === menuOpen) {
                if (open) {
                    search.focus();
                }
                return;
            }
            menuOpen = open;
            menu.removeEventListener('transitionend', finishClose);
            window.clearTimeout(closeTimer);
            if (open) {
                document.querySelectorAll('[data-picker]').forEach(function (other) {
                    if (other !== picker && typeof other.closePicker === 'function') {
                        other.closePicker();
                    }
                });
                hydrateClubIcons(menu);
                menu.hidden = false;
                menu.scrollTop = 0;
                showSearchValue();
                window.requestAnimationFrame(function () {
                    picker.classList.add('is-open');
                    search.focus();
                });
                return;
            }
            picker.classList.remove('is-open');
            showClosedValue();
            if (reduceMotion) {
                menu.hidden = true;
                return;
            }
            menu.addEventListener('transitionend', finishClose);
            closeTimer = window.setTimeout(finishClose, 420);
        }

        picker.closePicker = function () {
            setOpen(false);
        };

        menu.addEventListener('scroll', function () {
            menu.classList.toggle('is-scrolled', menu.scrollTop > 2);
        });

        function foldClub(value) {
            return value.toLocaleLowerCase('de').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '');
        }

        function filter() {
            var query = foldClub(search.value);
            var any = false;
            picker.querySelectorAll('.club-group').forEach(function (group) {
                var visible = false;
                group.querySelectorAll('.club-option').forEach(function (option) {
                    var show = query === '' || foldClub(option.getAttribute('data-name') || '').indexOf(query) !== -1;
                    option.hidden = !show;
                    if (show) {
                        visible = true;
                        any = true;
                    }
                });
                group.hidden = !visible;
            });
            if (empty) {
                empty.hidden = any;
            }
        }

        function choose(option) {
            var name = option.getAttribute('data-name');
            field.value = name;
            search.value = name;
            search.placeholder = '';
            var note = document.getElementById('match-error');
            if (note) {
                note.hidden = true;
            }
            logo.hidden = false;
            logo.src = option.getAttribute('data-logo');
            if (picker.getAttribute('data-picker') === 'home') {
                var venue = document.getElementById('venue');
                var stadium = option.getAttribute('data-stadium') || '';
                if (venue && stadium !== '') {
                    venue.value = stadium;
                }
            }
            picker.querySelectorAll('.club-option').forEach(function (item) {
                var selected = item === option;
                item.classList.toggle('is-selected', selected);
                if (selected) {
                    item.setAttribute('aria-selected', 'true');
                } else {
                    item.removeAttribute('aria-selected');
                }
            });
            setOpen(false);
        }

        trigger.addEventListener('click', function (event) {
            if (menuOpen && event.target === search) {
                return;
            }
            setOpen(!menuOpen);
        });
        search.addEventListener('focus', function () {
            if (!menuOpen) {
                setOpen(true);
            }
        });
        search.addEventListener('input', filter);
        search.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                var first = menu.querySelector('.club-option:not([hidden])');
                if (first) {
                    choose(first);
                }
            }
            if (event.key === 'Escape') {
                setOpen(false);
                search.blur();
            }
        });
        menu.addEventListener('click', function (event) {
            var option = event.target.closest('.club-option');
            if (!option) {
                return;
            }
            choose(option);
        });
        document.addEventListener('click', function (event) {
            if (!picker.contains(event.target)) {
                setOpen(false);
            }
        });
    });

    function sameClub(left, right) {
        return left.trim().toLocaleLowerCase('de') === right.trim().toLocaleLowerCase('de');
    }

    form.addEventListener('submit', function (event) {
        if (event.submitter && event.submitter.id === 'delete-match') {
            if (!window.confirm(i18n.confirm_delete_match || 'Dieses Spiel löschen?')) {
                event.preventDefault();
            }
            return;
        }
        var homeField = document.getElementById('home');
        var awayField = document.getElementById('away');
        var note = document.getElementById('match-error');
        if (homeField.value === '' || awayField.value === '') {
            event.preventDefault();
            var missing = homeField.value === '' ? form.querySelector('[data-picker="home"]') : form.querySelector('[data-picker="away"]');
            missing.querySelector('.club-query').focus();
            return;
        }
        var dateField = document.getElementById('date');
        var timeField = document.getElementById('time');
        if (!/^\d{4}-\d{2}-\d{2}$/.test(dateField.value) || !/^\d{2}:\d{2}$/.test(timeField.value)) {
            event.preventDefault();
            (dateField.value === '' ? document.getElementById('date-trigger') : document.getElementById('time-hour')).focus();
            return;
        }
        var club = window.MCM_CLUB || '';
        if (!sameClub(homeField.value, club) && !sameClub(awayField.value, club)) {
            event.preventDefault();
            if (note) {
                note.hidden = false;
                note.textContent = i18n.club_must_play || 'Dein Verein muss als Heim- oder Gastteam dabei sein.';
            }
        }
    });
})();
</script>
<?php if ($upload === 'ok' || $upload === 'fail'): ?>
<div class="upload-pop<?= $upload === 'fail' ? ' is-fail' : '' ?>" id="upload-pop">
    <p><?= $upload === 'ok' ? h(t('photo_saved')) : h(t('photo_not_saved')) ?></p>
</div>
<script>
(function () {
    var pop = document.getElementById('upload-pop');
    if (!pop) {
        return;
    }
    function closePop() {
        pop.remove();
    }
    pop.addEventListener('click', closePop);
    setTimeout(closePop, 2600);
    if (window.history.replaceState) {
        window.history.replaceState(null, '', '/');
    }
})();
</script>
<?php endif; ?>
<?php
page_end('calendar');
