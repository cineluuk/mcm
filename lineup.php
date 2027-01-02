<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/clubs.php';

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
$pageUrl = '/lineup.php?id=' . $id;
$format = graphic_active_format($club, 'lineup');
$storageSlug = graphic_format_storage_slug($club, 'lineup', $format);
$outputSize = graphic_output_size($club, 'lineup', $format);

page_start(t('lineup'), false, true);
echo graphic_font_face_css($storageSlug, 'lineup');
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
    <h1 class="gallery-title"><?= h(t('lineup')) ?></h1>
    <div class="graphic-layout">
    <div class="graphic-preview">
    <canvas id="preview" class="preview" width="<?= (int) $outputSize['width'] ?>" height="<?= (int) $outputSize['height'] ?>"></canvas>
    </div>
    <div class="graphic-controls">
    <?php render_photo_adjust(); ?>
    <div class="player-fields" data-unique-lineup>
        <section>
        <h2><?= h(t('starting_eleven')) ?></h2>
        <?php for ($i = 0; $i < 11; $i++): ?>
            <div class="lineup-player">
            <?php render_player_picker('p' . $i, t('player_n', ['n' => (string) ($i + 1)])); ?>
            <button class="captain-btn" type="button" data-captain-btn data-player="p<?= $i ?>" aria-label="<?= h(t('captain_mark')) ?>" aria-pressed="false">C</button>
            </div>
        <?php endfor; ?>
        </section>

        <section>
        <h2><?= h(t('substitutes')) ?></h2>
        <?php for ($i = 0; $i < 9; $i++): ?>
            <div class="lineup-player">
            <?php render_player_picker('s' . $i, t('sub_n', ['n' => (string) ($i + 1)])); ?>
            <button class="captain-btn" type="button" data-captain-btn data-player="s<?= $i ?>" aria-label="<?= h(t('captain_mark')) ?>" aria-pressed="false">C</button>
            </div>
        <?php endfor; ?>
        </section>
    </div>

    <button class="btn" id="save" type="button"><?= h(t('save_to_photos')) ?></button>
    </div>
    </div>
    <script>
        window.MCM_LINEUP = {
            photo: <?= script_json(gallery_photo_url($photo)) ?>,
            fixed: false,
            style: <?= script_json(graphic_text_style($club, 'lineup', $format)) ?>,
            match: <?= script_json((string) $match['title']) ?>,
            samples: {
                captain: <?= script_json(t('sample_player_1')) ?>,
                captainNumber: '1'
            }
        };
    </script>
    <script>
        window.MCM_PLAYERS = <?= script_json(club_players((string) $user['club'])) ?>;
    </script>
    <script src="/js/players.js?v=30"></script>
    <script src="/js/save-graphic.js?v=8"></script>
    <script src="/js/photo-gesture.js?v=10"></script>
    <script src="/js/graphic-text.js?v=23"></script>
    <script src="/js/lineup.js?v=36"></script>
<?php endif; ?>
</div>
<?php
render_home_actions();
page_end('calendar');
