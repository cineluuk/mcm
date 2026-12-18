<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';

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

$club = club_slug((string) $user['club']);
$template = graphic_template_url($club, 'goal');
$templateSize = graphic_template_size($club, 'goal');

page_start('Tor', false);
render_brand_head($user);
?>
<?php if ($template === null): ?>
    <?php render_missing_template('Tor'); ?>
<?php else: ?>
    <h1 class="gallery-title">Tor</h1>
    <p class="lead"><?= h((string) $match['title']) ?></p>
    <div class="graphic-layout">
    <div class="graphic-preview">
    <canvas id="preview" class="preview is-fixed" width="<?= (int) $templateSize['width'] ?>" height="<?= (int) $templateSize['height'] ?>"></canvas>
    </div>
    <div class="graphic-form">
    <label for="scorer">Torschütze</label>
    <input id="scorer" type="text" maxlength="40" placeholder="Name" autocomplete="off">

    <label for="minute">Minute</label>
    <input id="minute" type="text" inputmode="numeric" maxlength="6" placeholder="23">

    <div class="score-row">
        <div>
            <label for="home">Heim</label>
            <input id="home" type="text" inputmode="numeric" maxlength="2" value="1">
        </div>
        <span>:</span>
        <div>
            <label for="away">Gast</label>
            <input id="away" type="text" inputmode="numeric" maxlength="2" value="0">
        </div>
    </div>

    <button class="btn" id="save" type="button">In Fotos sichern</button>
    </div>
    </div>
    <script>
        window.MCM_GOAL = {
            photo: <?= json_encode($template, JSON_UNESCAPED_SLASHES) ?>,
            fixed: true,
            style: <?= json_encode(graphic_text_style($club, 'goal'), JSON_UNESCAPED_UNICODE) ?>,
            match: <?= json_encode((string) $match['title'], JSON_UNESCAPED_UNICODE) ?>
        };
    </script>
    <script src="/js/save-graphic.js?v=4"></script>
    <script src="/js/photo-gesture.js?v=2"></script>
    <script src="/js/goal.js?v=8"></script>
<?php endif; ?>
<?php
page_end('calendar');
