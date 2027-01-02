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
    $deleteJson = $action === 'delete' && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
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
            $pdo = db();
            try {
                $pdo->beginTransaction();
                $dropPhotos = $pdo->prepare('DELETE FROM mcm_photos WHERE match_id = :id');
                $dropPhotos->execute(['id' => $editId]);
                $drop = $pdo->prepare('DELETE FROM mcm_matches WHERE id = :id');
                $drop->execute(['id' => $editId]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = t('match_delete_failed');
            }
            if ($error === '' && !$deleteJson) {
                header('Location: /', true, 302);
                exit;
            }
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
            header('Location: /?saved=match', true, 302);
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

            header('Location: /?saved=match', true, 302);
            exit;
        }
    }
    if ($deleteJson) {
        header('Content-Type: application/json; charset=utf-8');
        if ($error !== '') {
            http_response_code(400);
        }
        echo json_encode($error === '' ? ['ok' => true] : ['ok' => false, 'error' => $error]);
        exit;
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
$stadiumGroups = [];
foreach (swiss_stadiums() as $stadium) {
    $stadiumGroups[(string) $stadium['league']][] = $stadium;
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
    $homeLogo = isset($sides[0]) ? swiss_team_logo(trim((string) $sides[0]), 128) : null;
    $awayLogo = isset($sides[1]) ? swiss_team_logo(trim((string) $sides[1]), 128) : null;
    if ($homeLogo === null && $awayLogo === null) {
        $owner = (string) ($match['club'] ?? '');
        $homeLogo = club_logo_url($owner) ?? swiss_team_logo($owner, 128);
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
            <input class="club-query" id="<?= $id ?>-search" type="text" value="<?= $selected !== '' ? h($selected) : '' ?>" placeholder="<?= h(t('choose_match_club')) ?>" autocomplete="off" spellcheck="false" enterkeyhint="search" aria-label="<?= h($label) ?>" aria-autocomplete="list" aria-controls="<?= $id ?>-menu" aria-expanded="false" aria-haspopup="listbox" readonly>
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2"></path></svg>
        </div>
        <div class="club-menu" id="<?= $id ?>-menu" role="listbox" hidden>
            <p class="club-empty" hidden><?= h(t('no_club')) ?></p>
            <?php foreach ($groups as $league => $leagueTeams): ?>
                <div class="club-group">
                    <div class="club-league"><?= h($league) ?></div>
                    <?php foreach ($leagueTeams as $team): ?>
                        <button class="club-option<?= $selected === (string) $team['name'] ? ' is-selected' : '' ?>" type="button" role="option" data-name="<?= h((string) $team['name']) ?>" data-logo="<?= h((string) $team['logo']) ?>" data-stadium="<?= h((string) ($team['stadium'] ?? '')) ?>"<?= $selected === (string) $team['name'] ? ' aria-selected="true"' : '' ?>>
                            <img data-club-icon="<?= h(club_icon_url((string) $team['slug'], 128)) ?>" alt="" width="22" height="22">
                            <span><?= h((string) $team['name']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}

function calendar_day_label(string $iso): string
{
    $locales = ['de' => 'de_CH', 'fr' => 'fr_CH', 'it' => 'it_CH', 'en' => 'en_GB'];
    $locale = $locales[current_lang()] ?? 'de_CH';
    $moment = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $iso . ' 12:00:00', new DateTimeZone('Europe/Zurich'));
    if (!$moment instanceof DateTimeImmutable) {
        return $iso;
    }
    if (class_exists('IntlDateFormatter')) {
        $fmt = new IntlDateFormatter($locale, IntlDateFormatter::FULL, IntlDateFormatter::NONE, 'Europe/Zurich', IntlDateFormatter::GREGORIAN, 'EEEE, d. MMMM y');
        $label = $fmt->format($moment);
        if (is_string($label) && $label !== '') {
            return $label;
        }
    }

    return $moment->format('d.m.Y');
}

function render_home_calendar(array $calendar): void
{
    $today = (new DateTimeImmutable('now', new DateTimeZone('Europe/Zurich')))->format('Y-m-d');
    $byDay = [];
    foreach ($calendar as $match) {
        $day = (string) ($match['day'] ?? '');
        if ($day === '') {
            continue;
        }
        $byDay[$day][] = $match;
    }
    if ($byDay === []) {
        echo '<p class="empty">' . h(t('no_match')) . '</p>';
        return;
    }
    ksort($byDay);
    $days = array_keys($byDay);
    $nextDay = '';
    foreach ($days as $day) {
        if ($day >= $today) {
            $nextDay = $day;
            break;
        }
    }
    if ($nextDay === '' && $days !== []) {
        $nextDay = $days[count($days) - 1];
    }

    $camera = '<span class="action-icon" style="--action-icon:url(/assets/icon-camera.png)" aria-hidden="true"></span>';
    $people = '<span class="action-icon action-icon-wide" style="--action-icon:url(/assets/icon-lineup.png)" aria-hidden="true"></span>';
    $ball = '<span class="action-icon" style="--action-icon:url(/assets/icon-goal.png)" aria-hidden="true"></span>';
    $pencil = '<button class="edit-match" type="button" data-id="%d" aria-label="' . h(t('edit_match')) . '"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M4 20h4l10.5-10.5a1.5 1.5 0 0 0 0-2.1L16.6 5.5a1.5 1.5 0 0 0-2.1 0L4 16v4z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M13.5 6.5l4 4" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></button>';
    $lock = '<span class="lock" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="11" width="14" height="10" rx="1"></rect><path d="M8 11V8a4 4 0 0 1 8 0v3"></path></svg></span>';

    foreach ($byDay as $iso => $games) {
        usort($games, static function (array $left, array $right): int {
            $byKickoff = ((int) ($left['kickoff'] ?? 0)) <=> ((int) ($right['kickoff'] ?? 0));
            return $byKickoff !== 0 ? $byKickoff : (((int) ($left['id'] ?? 0)) <=> ((int) ($right['id'] ?? 0)));
        });
        $focusIndex = 0;
        if ($iso === $nextDay) {
            $nowMs = (int) round(microtime(true) * 1000);
            $holdMs = (int) (2.5 * 60 * 60 * 1000);
            $focusIndex = count($games) - 1;
            foreach ($games as $gameIndex => $game) {
                $start = (int) ($game['kickoff'] ?? 0);
                if ($start <= 0 || $nowMs < $start + $holdMs) {
                    $focusIndex = $gameIndex;
                    break;
                }
            }
        }
        foreach ($games as $index => $match) {
            $classes = 'day has-match';
            if ($iso === $today) {
                $classes .= ' is-today';
            }
            if ($iso === $nextDay && $index === $focusIndex) {
                $classes .= ' is-next';
            }
            $matchId = (int) ($match['id'] ?? 0);
            $kickoff = (int) ($match['kickoff'] ?? 0);
            echo '<section class="' . $classes . '" data-date="' . h((string) $iso) . '" data-match="' . $matchId . '" data-kickoff="' . $kickoff . '" id="day-' . h((string) $iso) . '-' . $matchId . '">';
            echo '<div class="day-label">' . h(calendar_day_label((string) $iso)) . '</div>';
            $homeLabel = (string) ($match['homeLabel'] ?? $match['home'] ?? $match['title'] ?? '');
            $awayLabel = (string) ($match['awayLabel'] ?? $match['away'] ?? '');
            $homeLogo = (string) ($match['homeLogo'] ?? '');
            $awayLogo = (string) ($match['awayLogo'] ?? '');
            echo '<div class="match' . (!empty($match['open']) ? '' : ' is-locked') . '">';
            if (empty($match['open'])) {
                echo $lock;
            }
            if (!empty($match['kickoff'])) {
                echo '<div class="live" data-start="' . (int) $match['kickoff'] . '" hidden><span>LIVE</span><i class="live-dot" aria-hidden="true"></i></div>';
            }
            echo '<strong class="fixture"><span class="side">';
            if ($homeLogo !== '') {
                echo '<img src="' . h($homeLogo) . '" alt="">';
            }
            echo '<span>' . h($homeLabel) . '</span></span>';
            if ((string) ($match['away'] ?? '') !== '') {
                echo '<span class="versus">–</span><span class="side side-away"><span>' . h($awayLabel) . '</span>';
                if ($awayLogo !== '') {
                    echo '<img src="' . h($awayLogo) . '" alt="">';
                }
                echo '</span>';
            }
            echo '</strong>';
            $detail = '';
            if ((string) ($match['venue'] ?? '') !== '') {
                $detail = (string) $match['venue'];
                if ((string) ($match['time'] ?? '') !== '') {
                    $detail .= ', ' . (string) $match['time'];
                }
            } elseif ((string) ($match['time'] ?? '') !== '') {
                $detail = (string) $match['time'];
            }
            $id = (int) ($match['id'] ?? 0);
            echo '<div class="meta-row"><span class="meta">' . h($detail);
            if (!empty($match['open'])) {
                echo sprintf($pencil, $id);
            }
            echo '</span></div>';
            if (!empty($match['open'])) {
                $onDay = $iso === $today;
                $idle = $onDay ? '' : ' is-idle';
                $disabled = $onDay ? '' : ' aria-disabled="true"';
                echo '<div class="match-actions' . $idle . '">';
                echo '<label class="shot' . ($onDay ? '' : ' is-idle') . '"' . $disabled . '>';
                echo '<input type="file" accept="image/*" data-match="' . $id . '"' . ($onDay ? '' : ' disabled') . '>';
                echo '<span class="orb">' . $camera . '</span><span>' . h(t('photo')) . '</span></label>';
                $actions = [
                    ['/lineup.php?id=' . $id, t('lineup'), $people],
                    ['/goal.php?id=' . $id, t('goal'), $ball],
                    ['/score.php?id=' . $id . '&kind=pause', t('calendar_halftime'), '<span class="orb-num">45</span>'],
                    ['/score.php?id=' . $id . '&kind=final', t('calendar_fulltime'), '<span class="orb-num">90</span>'],
                ];
                foreach ($actions as $action) {
                    if ($onDay) {
                        echo '<a href="' . h($action[0]) . '"><span class="orb">' . $action[2] . '</span><span>' . h($action[1]) . '</span></a>';
                    } else {
                        echo '<span class="is-idle" aria-disabled="true"><span class="orb">' . $action[2] . '</span><span>' . h($action[1]) . '</span></span>';
                    }
                }
                echo '</div>';
            }
            echo '</div>';
            echo '</section>';
        }
    }
}

page_start(t('calendar'), false);
$clubLogo = club_logo_url((string) $user['club']) ?? swiss_team_logo((string) $user['club'], 384);
?>
<link rel="preload" as="image" href="/assets/mcm-logo.webp?v=8">
<?php if (is_string($clubLogo) && $clubLogo !== ''): ?>
<link rel="preload" as="image" href="<?= h($clubLogo) ?>">
<?php endif; ?>
<style>
.home.is-booting{opacity:0}
.home.is-ready{opacity:1;transition:opacity .34s ease}
@media (prefers-reduced-motion:reduce){.home.is-ready{transition:none}}
</style>
<noscript><style>.home.is-booting{opacity:1}</style></noscript>
<script>
setTimeout(function () {
    var home = document.querySelector('.home');
    if (home && !home.classList.contains('is-ready')) {
        home.classList.remove('is-booting');
        home.classList.add('is-ready');
    }
}, 1800);
</script>
<div class="home<?= $error !== '' ? ' is-editing' : '' ?> is-booting">
    <?php render_brand_head($user, true, 'id="close-form" type="button" aria-label="' . h(t('back')) . '"', true); ?>
    <h1 id="home-title"><?= ($error !== '' && $editId === 0) ? h(t('new_match')) : h(t('calendar')) ?></h1>
    <div class="calendar" id="calendar"><?php render_home_calendar($calendar); ?></div>
    <button class="today-jump" id="today-jump" type="button" hidden><?= h(t('to_current_match')) ?></button>

<?php if ($error !== ''): ?>
    <p class="form-error"><?= h($error) ?></p>
<?php endif; ?>
<form class="form match-sheet" id="match-form" method="post" action="/"<?= $error === '' ? ' hidden' : '' ?>>
    <div class="match-sheet-fields" id="match-sheet-fields">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="match_id" id="match-id" value="<?= $editId > 0 ? (int) $editId : '' ?>">
    <?php team_picker('home', t('home_team'), $selectedHome, swiss_team_logo($selectedHome, 128) ?? '', $groups); ?>
    <?php team_picker('away', t('away_team'), $selectedAway, swiss_team_logo($selectedAway, 128) ?? '', $groups); ?>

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
    <div class="club-picker venue-picker" data-venue-picker>
        <div class="club-trigger" id="venue-trigger">
            <input class="club-query" id="venue" name="venue" type="text" maxlength="190" placeholder="<?= h(t('optional')) ?>" value="<?= h((string) ($_POST['venue'] ?? '')) ?>" autocomplete="off" spellcheck="false" enterkeyhint="done" aria-label="<?= h(t('venue')) ?>" aria-autocomplete="list" aria-controls="venue-menu" aria-expanded="false" aria-haspopup="listbox">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2"></path></svg>
        </div>
        <div class="club-menu" id="venue-menu" role="listbox" hidden>
            <p class="club-empty" hidden><?= h(t('no_venue')) ?></p>
            <?php foreach ($stadiumGroups as $league => $leagueStadiums): ?>
                <div class="club-group">
                    <div class="club-league"><?= h($league) ?></div>
                    <?php foreach ($leagueStadiums as $stadium): ?>
                        <?php
                        $stadiumName = (string) $stadium['name'];
                        $stadiumClubs = array_values(array_filter(array_map('strval', $stadium['clubs'] ?? [])));
                        $stadiumClubLabel = implode(', ', $stadiumClubs);
                        $stadiumSearch = trim($stadiumName . ' ' . $stadiumClubLabel);
                        ?>
                        <button class="club-option" type="button" role="option" data-name="<?= h($stadiumName) ?>" data-search="<?= h($stadiumSearch) ?>">
                            <span class="venue-stadium"><?= h($stadiumName) ?></span>
                            <?php if ($stadiumClubLabel !== ''): ?>
                                <span class="venue-club">(<?= h($stadiumClubLabel) ?>)</span>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <p class="form-error" id="match-error" hidden></p>
    </div>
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
<script src="/js/home.js?v=106"></script>
<script src="/js/when.js?v=9"></script>
<script>
(function () {
    var home = document.querySelector('.home');
    var form = document.getElementById('match-form');
    var opener = document.getElementById('show-form');
    var closer = document.getElementById('close-form');

    var homeTitle = document.getElementById('home-title');
    var i18n = window.MCM_I18N || {};

    function matchScroller() {
        return document.getElementById('match-sheet-fields') || form;
    }

    function updateMatchFade() {
        var scroller = matchScroller();
        if (!form || form.hidden || !scroller) {
            if (form) {
                form.classList.remove('is-fade-top', 'is-fade-bottom');
            }
            if (scroller && scroller !== form) {
                scroller.classList.remove('is-fade-top', 'is-fade-bottom');
            }
            return;
        }
        form.classList.remove('is-fade-top', 'is-fade-bottom');
        var overflow = scroller.scrollHeight - scroller.clientHeight;
        scroller.classList.toggle('is-fade-top', overflow > 8 && scroller.scrollTop > 4);
        scroller.classList.toggle('is-fade-bottom', overflow > 8 && scroller.scrollHeight - scroller.scrollTop - scroller.clientHeight > 4);
    }

    function setEditing(open) {
        form.hidden = !open;
        home.classList.toggle('is-editing', open);
        opener.classList.toggle('is-open', open);
        opener.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (!open) {
            if (homeTitle) {
                homeTitle.textContent = i18n.calendar || 'Spielkalender';
            }
            document.getElementById('calendar').dispatchEvent(new Event('mcm:calendar-shown'));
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
        caption.placeholder = clubName ? '' : (i18n.choose_match_club || 'Verein wählen');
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
        var venuePicker = document.querySelector('[data-venue-picker]');
        if (venuePicker && typeof venuePicker.closePicker === 'function') {
            venuePicker.closePicker();
        }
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
        var venuePicker = document.querySelector('[data-venue-picker]');
        if (venuePicker && typeof venuePicker.closePicker === 'function') {
            venuePicker.closePicker();
        }
        var note = document.getElementById('match-error');
        if (note) {
            note.hidden = true;
        }
    }

    function createFormDirty() {
        if (matchIdField.value !== '') {
            return false;
        }
        var homeField = document.getElementById('home');
        var awayField = document.getElementById('away');
        var venueField = document.getElementById('venue');
        var dateField = document.getElementById('date');
        var timeField = document.getElementById('time');
        return (homeField && homeField.value.trim() !== '')
            || (awayField && awayField.value.trim() !== '')
            || (venueField && venueField.value.trim() !== '')
            || (dateField && dateField.value !== defaultDate)
            || (timeField && timeField.value !== defaultTime);
    }

    function requestCloseCreate() {
        if (!createFormDirty()) {
            setEditing(false);
            return;
        }
        window.mcmConfirmChoice(
            i18n.confirm_leave_match || 'Möchtest du die Änderungen verwerfen oder speichern?',
            i18n.discard || 'Verwerfen',
            i18n.save || 'Speichern',
            function () {
                setEditing(false);
            },
            function () {
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit(saveButton);
                } else {
                    form.submit();
                }
            }
        );
    }

    opener.addEventListener('click', function () {
        if (form.hidden) {
            prepareCreate();
            setEditing(true);
        } else {
            requestCloseCreate();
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
    var matchFields = document.getElementById('match-sheet-fields');
    if (matchFields) {
        matchFields.addEventListener('scroll', updateMatchFade, { passive: true });
    }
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
            search.placeholder = field.value !== '' ? '' : (i18n.choose_match_club || 'Verein wählen');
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
                var venuePicker = document.querySelector('[data-venue-picker]');
                if (venuePicker && typeof venuePicker.closePicker === 'function') {
                    venuePicker.closePicker();
                }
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
                    venue.dispatchEvent(new Event('input', { bubbles: true }));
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

    (function () {
        var picker = document.querySelector('[data-venue-picker]');
        if (!picker) {
            return;
        }
        var trigger = picker.querySelector('.club-trigger');
        var search = document.getElementById('venue');
        var menu = picker.querySelector('.club-menu');
        var empty = picker.querySelector('.club-empty');
        var menuOpen = false;
        var closeTimer = 0;
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function foldVenue(value) {
            return String(value || '').toLocaleLowerCase('de').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '');
        }

        function markSelected() {
            var current = foldVenue(search.value);
            picker.querySelectorAll('.club-option').forEach(function (option) {
                var selected = current !== '' && foldVenue(option.getAttribute('data-name') || '') === current;
                option.classList.toggle('is-selected', selected);
                if (selected) {
                    option.setAttribute('aria-selected', 'true');
                } else {
                    option.removeAttribute('aria-selected');
                }
            });
        }

        function filter(queryValue) {
            var query = foldVenue(queryValue === undefined ? search.value : queryValue);
            var any = false;
            picker.querySelectorAll('.club-group').forEach(function (group) {
                var visible = false;
                group.querySelectorAll('.club-option').forEach(function (option) {
                    var haystack = option.getAttribute('data-search') || option.getAttribute('data-name') || '';
                    var show = query === '' || foldVenue(haystack).indexOf(query) !== -1;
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
            markSelected();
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
                    if (typeof other.closePicker === 'function') {
                        other.closePicker();
                    }
                });
                if (window.MCMWhen) {
                    window.MCMWhen.close();
                }
                menu.hidden = false;
                menu.scrollTop = 0;
                search.placeholder = i18n.search_venue || 'Spielort suchen';
                search.setAttribute('aria-expanded', 'true');
                picker.classList.add('is-searching');
                filter('');
                window.requestAnimationFrame(function () {
                    picker.classList.add('is-open');
                    search.focus();
                    search.select();
                });
                return;
            }
            picker.classList.remove('is-open', 'is-searching');
            search.placeholder = i18n.optional || 'optional';
            search.setAttribute('aria-expanded', 'false');
            markSelected();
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

        function choose(option) {
            search.value = option.getAttribute('data-name') || '';
            search.dispatchEvent(new Event('input', { bubbles: true }));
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
        search.addEventListener('input', function (event) {
            if (!event.isTrusted) {
                markSelected();
                return;
            }
            if (!menuOpen) {
                setOpen(true);
            } else {
                filter();
            }
        });
        search.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                var current = foldVenue(search.value);
                var exact = null;
                picker.querySelectorAll('.club-option:not([hidden])').forEach(function (option) {
                    if (!exact && foldVenue(option.getAttribute('data-name') || '') === current) {
                        exact = option;
                    }
                });
                if (exact) {
                    choose(exact);
                    return;
                }
                setOpen(false);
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
        search.addEventListener('input', markSelected);
    })();

    function sameClub(left, right) {
        return left.trim().toLocaleLowerCase('de') === right.trim().toLocaleLowerCase('de');
    }

    var deletingMatch = false;
    var deleteError = <?= script_json(t('match_delete_failed')) ?>;
    form.addEventListener('submit', function (event) {
        if (deletingMatch) {
            event.preventDefault();
            return;
        }
        if (event.submitter && event.submitter.id === 'delete-match') {
            event.preventDefault();
            window.mcmConfirmDelete(i18n.confirm_delete_match || 'Möchtest du dieses Spiel wirklich löschen?', function () {
                var data = new FormData(form);
                var note = document.getElementById('match-error');
                data.set('action', 'delete');
                deletingMatch = true;
                saveButton.disabled = true;
                note.hidden = true;
                var message = deleteError;
                window.mcmSaveProgress(deleteButton, 0.08);
                fetch(form.getAttribute('action') || window.location.href, {
                    method: 'POST',
                    body: data,
                    headers: { 'X-Requested-With': 'fetch' }
                }).then(async function (response) {
                    var result = await response.json().catch(function () { return {}; });
                    if (!response.ok || !result.ok) {
                        message = result.error || deleteError;
                        throw new Error(message);
                    }
                    window.mcmSaveResult(deleteButton, true, true);
                    window.setTimeout(function () { window.location.href = '/'; }, 1200);
                }).catch(function () {
                    window.mcmSaveResult(deleteButton, false);
                    note.textContent = message;
                    note.hidden = false;
                    deletingMatch = false;
                    saveButton.disabled = false;
                });
            });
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
