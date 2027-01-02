<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/clubs.php';

$user = require_login();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT id, title, kickoff_at, club, created_by
     FROM mcm_matches
     WHERE id = :id
     LIMIT 1'
);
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
$pageUrl = '/goal.php?id=' . $id;
$format = graphic_active_format($club, 'goal');
$storageSlug = graphic_format_storage_slug($club, 'goal', $format);
$outputSize = graphic_output_size($club, 'goal', $format);

page_start(t('goal'), false, true);
echo graphic_font_face_css($storageSlug, 'goal');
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
    <h1 class="gallery-title"><?= h(t('goal')) ?></h1>
    <div class="graphic-layout">
    <div class="graphic-preview">
    <canvas id="preview" class="preview" width="<?= (int) $outputSize['width'] ?>" height="<?= (int) $outputSize['height'] ?>"></canvas>
    </div>
    <div class="graphic-controls">
    <?php render_photo_adjust(); ?>
    <label for="scorer"><?= h(t('scorer')) ?></label>
    <?php render_player_picker('scorer', t('name')); ?>

    <label for="minute"><?= h(t('minute')) ?></label>
    <div class="club-picker minute-picker" data-minute-picker>
        <div class="club-trigger">
            <input class="club-query minute-query" id="minute" type="text" maxlength="7" value="" placeholder="" autocomplete="off" spellcheck="false" inputmode="text" aria-label="<?= h(t('minute')) ?>" aria-autocomplete="list" aria-expanded="false" aria-haspopup="listbox">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2"></path></svg>
        </div>
        <div class="club-menu minute-menu" role="listbox" hidden></div>
    </div>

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

    <button class="btn" id="save" type="button"><?= h(t('save_to_photos')) ?></button>
    </div>
    </div>
    <script>
        window.MCM_GOAL = {
            photo: <?= script_json(gallery_photo_url($photo)) ?>,
            fixed: false,
            style: <?= script_json(graphic_text_style($club, 'goal', $format)) ?>,
            match: <?= script_json((string) $match['title']) ?>
        };
    </script>
    <script>
        window.MCM_PLAYERS = <?= script_json(club_players((string) $user['club'])) ?>;
    </script>
    <script src="/js/players.js?v=30"></script>
    <script src="/js/save-graphic.js?v=8"></script>
    <script src="/js/photo-gesture.js?v=10"></script>
    <script src="/js/graphic-text.js?v=23"></script>
    <script src="/js/goal.js?v=21"></script>
<?php endif; ?>
</div>
<?php
render_home_actions();
page_end('calendar');
