<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';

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

$club = club_slug((string) $user['club']);
$template = graphic_template_url($club, 'lineup');
$templateSize = graphic_template_size($club, 'lineup');

page_start('Aufstellung', false);
render_brand_head($user);
?>
<?php if ($template === null): ?>
    <?php render_missing_template('Aufstellung'); ?>
<?php else: ?>
    <h1 class="gallery-title">Aufstellung</h1>
    <div class="graphic-layout">
    <div class="graphic-preview">
    <canvas id="preview" class="preview is-fixed" width="<?= (int) $templateSize['width'] ?>" height="<?= (int) $templateSize['height'] ?>"></canvas>
    </div>
    <div class="graphic-form">
    <div class="player-fields">
        <h2>Startelf</h2>
        <?php for ($i = 0; $i < 11; $i++): ?>
            <input id="p<?= $i ?>" type="text" maxlength="28" autocomplete="off" placeholder="Spieler <?= $i + 1 ?>" aria-label="Spieler <?= $i + 1 ?>">
        <?php endfor; ?>

        <h2>Auswechselspieler</h2>
        <?php for ($i = 0; $i < 7; $i++): ?>
            <input id="s<?= $i ?>" type="text" maxlength="28" autocomplete="off" placeholder="Auswechsel <?= $i + 1 ?>" aria-label="Auswechsel <?= $i + 1 ?>">
        <?php endfor; ?>
    </div>

    <button class="btn" id="save" type="button">In Fotos sichern</button>
    </div>
    </div>
    <script>
        window.MCM_LINEUP = {
            photo: <?= json_encode($template, JSON_UNESCAPED_SLASHES) ?>,
            fixed: true,
            style: <?= json_encode(graphic_text_style($club, 'lineup'), JSON_UNESCAPED_UNICODE) ?>,
            match: <?= json_encode((string) $match['title'], JSON_UNESCAPED_UNICODE) ?>
        };
    </script>
    <script src="/js/save-graphic.js?v=4"></script>
    <script src="/js/photo-gesture.js?v=2"></script>
    <script src="/js/lineup.js?v=9"></script>
<?php endif; ?>
<?php
page_end('calendar');
