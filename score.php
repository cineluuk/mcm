<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/clubs.php';

$kinds = [
    'pause' => ['title' => t('halftime_score'), 'badge' => t('badge_half'), 'file' => 'halbzeit.jpg'],
    'final' => ['title' => t('fulltime'), 'badge' => t('badge_final'), 'file' => 'endstand.jpg'],
];
$kind = (string) ($_GET['kind'] ?? '');
if (!isset($kinds[$kind])) {
    header('Location: /', true, 302);
    exit;
}
$graphic = $kinds[$kind];

$user = require_login();
$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT id, title, kickoff_at, club, created_by FROM mcm_matches WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$match = $stmt->fetch();

if ($match === false) {
    header('Location: /', true, 302);
    exit;
}

require_match_access($user, $match);
require_match_day($match);

$club = club_slug((string) $user['club']);
$images = photos_for_match($id, (string) $match['kickoff_at'], $user);
$photo = selected_processed_photo($images);
$pageUrl = '/score.php?id=' . $id . '&kind=' . rawurlencode($kind);
$format = graphic_active_format($club, $kind);
$storageSlug = graphic_format_storage_slug($club, $kind, $format);
$outputSize = graphic_output_size($club, $kind, $format);

page_start($graphic['title'], false, true);
echo graphic_font_face_css($storageSlug, $kind);
?>
<div class="graphic-page">
<a class="text-back" href="<?= h($photo === null ? '/' : $pageUrl) ?>" aria-label="<?= h(t('back')) ?>">
    <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M15 5L8 12l7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
    <span><?= h(t('back')) ?></span>
</a>
<?php render_brand_head($user, false); ?>
<?php if ($photo === null): ?>
    <?php render_processed_gallery($images, $pageUrl, (string) $match['title']); ?>
<?php else:
    $sides = preg_split('/\s+[–—-]\s+/u', (string) $match['title'], 2) ?: [];
    $homeClub = trim((string) ($sides[0] ?? ''));
    $awayClub = trim((string) ($sides[1] ?? ''));
    $ownRef = club_ref((string) $user['club']);
    $ownSide = ($awayClub !== '' && club_ref($awayClub) === $ownRef) ? 'away' : 'home';
    $ownPlayers = club_players((string) $user['club']);
    $homePlayers = $homeClub === ''
        ? ($ownSide === 'home' ? $ownPlayers : [])
        : (club_ref($homeClub) === $ownRef ? $ownPlayers : club_players($homeClub, false));
    $awayPlayers = $awayClub === ''
        ? ($ownSide === 'away' ? $ownPlayers : [])
        : (club_ref($awayClub) === $ownRef ? $ownPlayers : club_players($awayClub, false));
?>
    <h1 class="gallery-title"><?= h($graphic['title']) ?></h1>
    <div class="graphic-layout">
    <div class="graphic-preview">
    <canvas id="preview" class="preview" width="<?= (int) $outputSize['width'] ?>" height="<?= (int) $outputSize['height'] ?>"></canvas>
    </div>
    <div class="graphic-controls">
    <?php render_photo_adjust(); ?>
    <div class="score-row">
        <div>
            <label for="home"><?= h(t('home')) ?></label>
            <input id="home" type="text" inputmode="numeric" maxlength="2" placeholder="0">
        </div>
        <span>:</span>
        <div>
            <label for="away"><?= h(t('away')) ?></label>
            <input id="away" type="text" inputmode="numeric" maxlength="2" placeholder="0">
        </div>
    </div>

    <div id="score-goals" class="score-goals" hidden></div>

    <button class="btn" id="save" type="button"><?= h(t('save_to_photos')) ?></button>
    </div>
    </div>
    <script>
        window.MCM_SCORE = {
            photo: <?= script_json(gallery_photo_url($photo)) ?>,
            fixed: false,
            style: <?= script_json(graphic_text_style($club, $kind, $format)) ?>,
            match: <?= script_json((string) $match['title']) ?>,
            badge: <?= script_json($graphic['badge']) ?>,
            file: <?= script_json($graphic['file']) ?>,
            kind: <?= script_json($kind) ?>,
            defaultMinute: <?= script_json($kind === 'pause' ? '45' : '90') ?>,
            ownSide: <?= script_json($ownSide) ?>,
            labels: {
                goal: <?= script_json(t('goal_n')) ?>,
                scorer: <?= script_json(t('scorer')) ?>,
                minute: <?= script_json(t('goal_part_minute')) ?>,
                name: <?= script_json(t('name')) ?>,
                home: <?= script_json(t('home')) ?>,
                away: <?= script_json(t('away')) ?>
            }
        };
    </script>
    <script>
        window.MCM_PLAYERS = <?= script_json($ownPlayers) ?>;
        window.MCM_PLAYER_SQUADS = {
            home: <?= script_json($homePlayers) ?>,
            away: <?= script_json($awayPlayers) ?>
        };
    </script>
    <script src="/js/players.js?v=30"></script>
    <script src="/js/save-graphic.js?v=8"></script>
    <script src="/js/photo-gesture.js?v=10"></script>
    <script src="/js/graphic-text.js?v=23"></script>
    <script src="/js/score.js?v=29"></script>
<?php endif; ?>
</div>
<?php
render_home_actions();
page_end('calendar');
