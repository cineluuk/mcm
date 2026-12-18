<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';

$kinds = [
    'pause' => ['title' => 'Halbzeitstand', 'badge' => 'HALBZEIT', 'file' => 'halbzeit.jpg'],
    'final' => ['title' => 'Endstand', 'badge' => 'ENDSTAND', 'file' => 'endstand.jpg'],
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

$club = club_slug((string) $user['club']);
$template = graphic_template_url($club, $kind);
$templateSize = graphic_template_size($club, $kind);

page_start($graphic['title'], false);
render_brand_head($user);
?>
<?php if ($template === null): ?>
    <?php render_missing_template($graphic['title']); ?>
<?php else: ?>
    <h1 class="gallery-title"><?= h($graphic['title']) ?></h1>
    <p class="lead"><?= h((string) $match['title']) ?></p>
    <div class="graphic-layout">
    <div class="graphic-preview">
    <canvas id="preview" class="preview is-fixed" width="<?= (int) $templateSize['width'] ?>" height="<?= (int) $templateSize['height'] ?>"></canvas>
    </div>
    <div class="graphic-form">
    <div class="score-row">
        <div>
            <label for="home">Heim</label>
            <input id="home" type="text" inputmode="numeric" maxlength="2" value="0">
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
        window.MCM_SCORE = {
            photo: <?= json_encode($template, JSON_UNESCAPED_SLASHES) ?>,
            fixed: true,
            style: <?= json_encode(graphic_text_style($club, $kind), JSON_UNESCAPED_UNICODE) ?>,
            match: <?= json_encode((string) $match['title'], JSON_UNESCAPED_UNICODE) ?>,
            badge: <?= json_encode($graphic['badge'], JSON_UNESCAPED_UNICODE) ?>,
            file: <?= json_encode($graphic['file'], JSON_UNESCAPED_UNICODE) ?>
        };
    </script>
    <script src="/js/save-graphic.js?v=4"></script>
    <script src="/js/photo-gesture.js?v=2"></script>
    <script src="/js/score.js?v=7"></script>
<?php endif; ?>
<?php
page_end('calendar');
