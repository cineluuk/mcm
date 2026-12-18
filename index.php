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
            $error = 'Dieses Spiel kannst du nicht ändern.';
            $existing = null;
            $editId = 0;
        }
    }

    if ($error === '' && $action === 'delete') {
        if (!csrf_ok()) {
            $error = 'Bitte das Formular erneut senden.';
        } elseif ($existing === null) {
            $error = 'Dieses Spiel kannst du nicht löschen.';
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
            $error = 'Bitte das Formular erneut senden.';
        } elseif (club_key($user['club']) === '') {
            $error = 'Zuerst im Profil den Verein eintragen.';
        } elseif ($homeName === '' || $awayName === '') {
            $error = 'Heimteam und Gastteam auswählen.';
        } elseif (club_ref($homeName) === club_ref($awayName)) {
            $error = 'Heim und Gast müssen zwei verschiedene Vereine sein.';
        } elseif (club_ref($homeName) !== club_ref((string) $user['club']) && club_ref($awayName) !== club_ref((string) $user['club'])) {
            $error = 'Dein Verein muss als Heim- oder Gastteam dabei sein.';
        } elseif ($kickoff === false) {
            $error = 'Datum und Uhrzeit brauchen wir.';
        } elseif (mb_strlen($title) > 190) {
            $error = 'Die Begegnung ist zu lang.';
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

$matches = db()->query(
    'SELECT id, title, kickoff_at, venue, club, created_by
     FROM mcm_matches
     ORDER BY kickoff_at DESC'
)->fetchAll();

$tomorrow = (new DateTimeImmutable('now', new DateTimeZone('Europe/Zurich')))->modify('+1 day');
$defaultDate = $tomorrow->format('Y-m-d');
$defaultTime = '15:00';
$groups = [];
foreach ($teams as $team) {
    $groups[(string) $team['league']][] = $team;
}
$selectedHome = (string) ($_POST['home'] ?? '');
$selectedAway = (string) ($_POST['away'] ?? '');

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
    $calendar[] = [
        'id' => (int) $match['id'],
        'title' => $title,
        'time' => $moment instanceof DateTimeImmutable ? $moment->format('H:i') : '',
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
    <label id="<?= $id ?>-label" for="<?= $id ?>-trigger"><?= h($label) ?></label>
    <div class="club-picker" data-picker="<?= $id ?>">
        <input type="hidden" name="<?= $id ?>" id="<?= $id ?>" value="<?= h($selected) ?>">
        <button class="club-trigger" id="<?= $id ?>-trigger" type="button" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="<?= $id ?>-label">
            <img class="club-mini" alt=""<?= $selectedLogo === '' ? ' hidden' : ' src="' . h($selectedLogo) . '"' ?>>
            <span><?= $selected !== '' ? h($selected) : 'Verein wählen' ?></span>
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2"></path></svg>
        </button>
        <div class="club-menu" role="listbox" hidden>
            <input class="club-search" type="search" placeholder="Suchen" autocomplete="off" aria-label="<?= h($label) ?> suchen">
            <?php foreach ($groups as $league => $leagueTeams): ?>
                <div class="club-group">
                    <div class="club-league"><?= h($league) ?></div>
                    <?php foreach ($leagueTeams as $team): ?>
                        <button class="club-option<?= $selected === (string) $team['name'] ? ' is-selected' : '' ?>" type="button" role="option" data-name="<?= h((string) $team['name']) ?>" data-logo="<?= h((string) $team['logo']) ?>" data-stadium="<?= h((string) ($team['stadium'] ?? '')) ?>"<?= $selected === (string) $team['name'] ? ' aria-selected="true"' : '' ?>>
                            <img src="<?= h((string) $team['logo']) ?>" alt="" width="22" height="22">
                            <span><?= h((string) $team['name']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}

page_start('Spielkalender', false);
?>
<div class="home<?= $error !== '' ? ' is-editing' : '' ?>">
    <?php render_brand_head($user, true, 'id="close-form" type="button" aria-label="Zurück"', true); ?>
    <h1 id="home-title"><?= ($error !== '' && $editId === 0) ? 'Neues Spiel eintragen' : 'Spielkalender' ?></h1>
    <div class="calendar" id="calendar"></div>
    <button class="today-jump" id="today-jump" type="button" hidden>Heute</button>

<?php if ($error !== ''): ?>
    <p class="form-error"><?= h($error) ?></p>
<?php endif; ?>
<form class="form match-sheet" id="match-form" method="post" action="/"<?= $error === '' ? ' hidden' : '' ?>>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="match_id" id="match-id" value="<?= $editId > 0 ? (int) $editId : '' ?>">
    <?php team_picker('home', 'Heimteam', $selectedHome, swiss_team_logo($selectedHome) ?? '', $groups); ?>
    <?php team_picker('away', 'Gastteam', $selectedAway, swiss_team_logo($selectedAway) ?? '', $groups); ?>

    <div class="match-when">
        <div>
            <label for="date">Datum</label>
            <input id="date" name="date" type="date" required value="<?= h((string) ($_POST['date'] ?? $defaultDate)) ?>">
        </div>
        <div>
            <label for="time">Uhrzeit</label>
            <input id="time" name="time" type="time" required value="<?= h((string) ($_POST['time'] ?? $defaultTime)) ?>">
        </div>
    </div>

    <label for="venue">Spielort</label>
    <input id="venue" name="venue" type="text" maxlength="190" placeholder="optional" value="<?= h((string) ($_POST['venue'] ?? '')) ?>">

    <p class="form-error" id="match-error" hidden></p>
    <button class="btn" id="save-match" type="submit"><?= $editId > 0 ? 'Ändern und speichern' : 'Speichern' ?></button>
    <button class="btn btn-danger" id="delete-match" type="submit" name="action" value="delete" formnovalidate<?= $editId > 0 ? '' : ' hidden' ?>>Löschen</button>
</form>
<div class="home-actions">
<a class="upload-link" href="/templates.php" aria-label="Vorlagen">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V5M8 8.5L12 4.5l4 4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path><path d="M5 15.5V19h14v-3.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
</a>
<button class="add-match<?= $error !== '' ? ' is-open' : '' ?>" id="show-form" type="button" aria-label="Spiel eintragen" aria-expanded="<?= $error !== '' ? 'true' : 'false' ?>">
    <svg viewBox="0 0 24 24" width="32" height="32" aria-hidden="true"><path d="M12 5v14M5 12h14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"></path></svg>
</button>
<a class="profile-link" href="/profile.php" aria-label="Profil">
    <svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><circle cx="12" cy="8" r="3.2" fill="none" stroke="currentColor" stroke-width="2"></circle><path d="M5.5 19.2c1.4-3 3.7-4.4 6.5-4.4s5.1 1.4 6.5 4.4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path></svg>
</a>
</div>
</div>
<script>
window.MCM_CALENDAR = <?= json_encode($calendar, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
window.MCM_CSRF = <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
window.MCM_CLUB = <?= json_encode(swiss_team_name((string) $user['club']) ?? (string) $user['club'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script src="/js/home.js?v=34"></script>
<script>
(function () {
    var home = document.querySelector('.home');
    var form = document.getElementById('match-form');
    var opener = document.getElementById('show-form');
    var closer = document.getElementById('close-form');

    var homeTitle = document.getElementById('home-title');

    function setEditing(open) {
        form.hidden = !open;
        home.classList.toggle('is-editing', open);
        opener.classList.toggle('is-open', open);
        opener.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (!open && homeTitle) {
            homeTitle.textContent = 'Spielkalender';
        }
    }

    var saveButton = document.getElementById('save-match');
    var deleteButton = document.getElementById('delete-match');
    var matchIdField = document.getElementById('match-id');
    var defaultDate = <?= json_encode($defaultDate) ?>;
    var defaultTime = <?= json_encode($defaultTime) ?>;

    ['date', 'time'].forEach(function (id) {
        var field = document.getElementById(id);
        if (!field) {
            return;
        }
        field.addEventListener('click', function () {
            if (typeof field.showPicker !== 'function') {
                return;
            }
            try {
                field.showPicker();
            } catch (err) {
            }
        });
    });

    function fillPicker(name, clubName, logoUrl) {
        var picker = form.querySelector('[data-picker="' + name + '"]');
        var field = picker.querySelector('input[type="hidden"]');
        var logo = picker.querySelector('.club-mini');
        var caption = picker.querySelector('.club-trigger span');
        field.value = clubName || '';
        caption.textContent = clubName || 'Verein wählen';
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
            homeTitle.textContent = 'Neues Spiel eintragen';
        }
        matchIdField.value = '';
        saveButton.textContent = 'Speichern';
        deleteButton.hidden = true;
        fillPicker('home', '', '');
        fillPicker('away', '', '');
        document.getElementById('date').value = defaultDate;
        document.getElementById('time').value = defaultTime;
        document.getElementById('venue').value = '';
        var note = document.getElementById('match-error');
        if (note) {
            note.hidden = true;
        }
    }

    function prepareEdit(match) {
        matchIdField.value = String(match.id);
        saveButton.textContent = 'Ändern und speichern';
        deleteButton.hidden = false;
        fillPicker('home', match.home || '', match.homeLogo || '');
        fillPicker('away', match.away || '', match.awayLogo || '');
        document.getElementById('date').value = match.day || defaultDate;
        document.getElementById('time').value = match.time || defaultTime;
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

    document.querySelectorAll('[data-picker]').forEach(function (picker) {
        var field = picker.querySelector('input[type="hidden"]');
        var trigger = picker.querySelector('.club-trigger');
        var logo = picker.querySelector('.club-mini');
        var label = picker.querySelector('.club-trigger span');
        var menu = picker.querySelector('.club-menu');
        var search = picker.querySelector('.club-search');

        function setOpen(open) {
            if (open) {
                document.querySelectorAll('.club-menu').forEach(function (other) {
                    if (other !== menu) {
                        other.hidden = true;
                    }
                });
            }
            menu.hidden = !open;
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                menu.classList.remove('is-scrolled');
                menu.scrollTop = 0;
                search.value = '';
                filter();
                search.focus();
            }
        }

        menu.addEventListener('scroll', function () {
            menu.classList.toggle('is-scrolled', menu.scrollTop > 2);
        });

        function foldClub(value) {
            return value.toLocaleLowerCase('de').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '');
        }

        function filter() {
            var query = foldClub(search.value);
            picker.querySelectorAll('.club-group').forEach(function (group) {
                var visible = false;
                group.querySelectorAll('.club-option').forEach(function (option) {
                    var show = query === '' || foldClub(option.getAttribute('data-name') || '').indexOf(query) !== -1;
                    option.hidden = !show;
                    if (show) {
                        visible = true;
                    }
                });
                group.hidden = !visible;
            });
        }

        trigger.addEventListener('click', function () {
            setOpen(menu.hidden);
        });
        search.addEventListener('input', filter);
        search.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
            }
        });
        menu.addEventListener('click', function (event) {
            var option = event.target.closest('.club-option');
            if (!option) {
                return;
            }
            var name = option.getAttribute('data-name');
            field.value = name;
            label.textContent = name;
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
            if (!window.confirm('Dieses Spiel löschen?')) {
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
            missing.querySelector('.club-trigger').click();
            return;
        }
        var club = window.MCM_CLUB || '';
        if (!sameClub(homeField.value, club) && !sameClub(awayField.value, club)) {
            event.preventDefault();
            if (note) {
                note.hidden = false;
                note.textContent = 'Dein Verein muss als Heim- oder Gastteam dabei sein.';
            }
        }
    });
})();
</script>
<?php if ($upload === 'ok' || $upload === 'fail'): ?>
<div class="upload-pop<?= $upload === 'fail' ? ' is-fail' : '' ?>" id="upload-pop">
    <p><?= $upload === 'ok' ? 'Foto in Galerie gespeichert.' : 'Foto nicht gespeichert.' ?></p>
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
