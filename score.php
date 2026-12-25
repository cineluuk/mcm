<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';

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
$outputSize = graphic_output_size($club, $kind);

page_start($graphic['title'], false, true);
echo graphic_font_face_css($club, $kind);
?>
<div class="graphic-page">
<a class="text-back" href="<?= h($photo === null ? '/' : $pageUrl) ?>" aria-label="<?= h(t('back')) ?>">
    <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M15 5L8 12l7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
    <span><?= h(t('back')) ?></span>
</a>
<?php render_brand_head($user, false); ?>
<?php if ($photo === null): ?>
    <?php render_processed_gallery($images, $pageUrl, (string) $match['title']); ?>
<?php else: ?>
    <h1 class="gallery-title"><?= h($graphic['title']) ?></h1>
    <div class="graphic-layout">
    <div class="graphic-preview">
    <canvas id="preview" class="preview" width="<?= (int) $outputSize['width'] ?>" height="<?= (int) $outputSize['height'] ?>"></canvas>
    </div>
    <div class="graphic-controls">
    <div class="photo-adjust">
        <label for="zoom"><?= h(t('zoom')) ?></label>
        <input id="zoom" type="range" min="100" max="250" value="100">
    </div>
    <label for="scorers"><?= h(t('score_part_scorers')) ?></label>
    <textarea id="scorers" maxlength="240" rows="3"></textarea>

    <label for="minute"><?= h(t('goal_part_minute')) ?></label>
    <input id="minute" type="text" inputmode="numeric" maxlength="6" value="<?= $kind === 'pause' ? '45' : '90' ?>">

    <div class="score-row">
        <div>
            <label for="home"><?= h(t('home')) ?></label>
            <input id="home" type="text" inputmode="numeric" maxlength="2" value="0">
        </div>
        <span>:</span>
        <div>
            <label for="away"><?= h(t('away')) ?></label>
            <input id="away" type="text" inputmode="numeric" maxlength="2" value="0">
        </div>
    </div>

    <button class="btn" id="save" type="button"><?= h(t('save_to_photos')) ?></button>
    </div>
    </div>
    <script>
        window.MCM_SCORE = {
            photo: <?= json_encode('/uploads/processed/' . rawurlencode($photo), JSON_UNESCAPED_SLASHES) ?>,
            fixed: false,
            style: <?= json_encode(graphic_text_style($club, $kind), JSON_UNESCAPED_UNICODE) ?>,
            match: <?= json_encode((string) $match['title'], JSON_UNESCAPED_UNICODE) ?>,
            badge: <?= json_encode($graphic['badge'], JSON_UNESCAPED_UNICODE) ?>,
            file: <?= json_encode($graphic['file'], JSON_UNESCAPED_UNICODE) ?>
        };
    </script>
    <script src="/js/save-graphic.js?v=6"></script>
    <script src="/js/photo-gesture.js?v=2"></script>
    <script src="/js/graphic-text.js?v=4"></script>
    <script src="/js/score.js?v=10"></script>
<?php endif; ?>
</div>
<?php
render_home_actions();
page_end('calendar');
