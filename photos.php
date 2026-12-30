<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';

$user = require_login();

$matchId = (int) ($_GET['match'] ?? $_POST['match'] ?? 0);
$match = null;
if ($matchId > 0) {
    $stmt = db()->prepare(
        'SELECT id, title, kickoff_at, club, created_by
         FROM mcm_matches
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $matchId]);
    $match = $stmt->fetch();
    $stmt->closeCursor();
    if ($match === false) {
        header('Location: /photos.php', true, 302);
        exit;
    }
    require_match_access($user, $match);
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photo']) && !match_is_today((string) $match['kickoff_at'])) {
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => t('upload_fail')], JSON_UNESCAPED_UNICODE);
            exit;
        }
        header('Location: /', true, 302);
        exit;
    }
}

$error = '';
$ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ajax && !isset($_FILES['photo'])) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => t('upload_fail')], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photo'])) {
    $errorStatus = 400;
    if (!csrf_ok()) {
        $error = t('photo_resend');
    } else {
        $slug = club_slug((string) $user['club']);
        $targetMatch = $match === null ? active_match_id($user) : (int) $match['id'];
        $received = store_phone_photo($slug, $targetMatch, (int) $user['id'], $_POST['upload_id'] ?? '');
        if (isset($received['filename'])) {
            if ($ajax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok' => true,
                    'filename' => $received['filename'],
                    'match' => $targetMatch,
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $saved = $targetMatch !== null ? '/?saved=' . (int) $targetMatch : '/';
            header('Location: ' . $saved, true, 302);
            exit;
        }
        $error = (string) ($received['error'] ?? t('upload_fail'));
        if (!empty($received['incomplete'])) {
            $errorStatus = 408;
        }
    }
    if ($ajax) {
        http_response_code($errorStatus);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => $error], JSON_UNESCAPED_UNICODE);
        exit;
    }
    header('Location: /?upload=fail', true, 302);
    exit;
}

if ($match === null) {
    $activeId = active_match_id($user);
    if ($activeId !== null) {
        $active = db()->prepare('SELECT kickoff_at FROM mcm_matches WHERE id = :id LIMIT 1');
        $active->execute(['id' => $activeId]);
        $activeRow = $active->fetch();
        if ($activeRow !== false) {
            claim_photos_for_match($activeId, (string) $activeRow['kickoff_at'], club_slug((string) $user['club']));
        }
    }
    $images = visible_photos($user);
} else {
    $images = photos_for_match((int) $match['id'], (string) $match['kickoff_at'], $user);
}
$images = array_slice($images, 0, gallery_visible_limit());

page_start(t('gallery'), false);
?>
<div class="photos-page">
<?php render_brand_head($user, false); ?>
<?php render_gallery_title($user); ?>
<div data-gallery-live="page">
<?php if ($images === []): ?>
    <p class="empty"><?= $match === null ? h(t('no_photos')) : h(t('no_match_photos')) ?></p>
<?php else: ?>
    <div class="grid gallery-pick">
        <?php foreach ($images as $index => $img): ?>
            <?php render_gallery_page_item(basename($img), (int) $index); ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
</div>
</div>
<?php
render_gallery_live_script($match === null ? '/photos.php' : '/photos.php?match=' . (int) $match['id'], 'page', $match === null ? 0 : (int) $match['id']);
page_end('photos');
