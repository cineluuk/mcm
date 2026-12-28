<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';

$user = require_login();
$slug = club_slug((string) $user['club']);
$kinds = graphic_template_kinds();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kind = (string) ($_POST['kind'] ?? '');
    $wantsJson = (string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    if (!csrf_ok()) {
        $error = t('graphic_resend');
        if ($wantsJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => $error], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } elseif (!isset($kinds[$kind])) {
        $error = t('template_missing');
        if ($wantsJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => $error], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } elseif ((string) ($_POST['action'] ?? '') === 'clear_test') {
        $cleared = delete_graphic_template($slug, $kind);
        if ($wantsJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(isset($cleared['error']) ? ['ok' => false, 'error' => $cleared['error']] : ['ok' => true], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (isset($cleared['error'])) {
            $error = (string) $cleared['error'];
        } else {
            header('Location: /templates.php', true, 302);
            exit;
        }
    } elseif ((string) ($_POST['action'] ?? '') === 'save_captain_mark') {
        $savedMark = $kind === 'lineup' ? save_graphic_captain_mark($slug) : ['error' => t('captain_mark_fail')];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(isset($savedMark['error']) ? ['ok' => false, 'error' => $savedMark['error']] : ['ok' => true, 'url' => $savedMark['url']], JSON_UNESCAPED_UNICODE);
        exit;
    } elseif ((string) ($_POST['action'] ?? '') === 'clear_captain_mark') {
        $clearedMark = $kind === 'lineup' ? delete_graphic_captain_mark($slug) : ['error' => t('captain_mark_fail')];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(isset($clearedMark['error']) ? ['ok' => false, 'error' => $clearedMark['error']] : ['ok' => true], JSON_UNESCAPED_UNICODE);
        exit;
    } elseif ((string) ($_POST['action'] ?? '') === 'save_number_mark') {
        $savedMark = $kind === 'lineup' ? save_graphic_number_mark($slug) : ['error' => t('number_mark_fail')];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(isset($savedMark['error']) ? ['ok' => false, 'error' => $savedMark['error']] : ['ok' => true, 'url' => $savedMark['url']], JSON_UNESCAPED_UNICODE);
        exit;
    } elseif ((string) ($_POST['action'] ?? '') === 'clear_number_mark') {
        $clearedMark = $kind === 'lineup' ? delete_graphic_number_mark($slug) : ['error' => t('number_mark_fail')];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(isset($clearedMark['error']) ? ['ok' => false, 'error' => $clearedMark['error']] : ['ok' => true], JSON_UNESCAPED_UNICODE);
        exit;
    } else {
        $fontFile = save_graphic_custom_font($slug, $kind);
        if (!empty($fontFile['saved'])) {
            $_POST['font'] = 'custom';
            if (graphic_style_part_keys($kind) !== []) {
                $stylePart = (string) ($_POST['style_part'] ?? $_POST['goal_part'] ?? '');
                $allowedParts = graphic_style_part_keys($kind);
                if (!in_array($stylePart, $allowedParts, true)) {
                    $stylePart = $kind === 'lineup' ? 'name' : 'score';
                }
                if (!is_array($_POST['part'] ?? null)) {
                    $_POST['part'] = [];
                }
                if (!is_array($_POST['part'][$stylePart] ?? null)) {
                    $_POST['part'][$stylePart] = [];
                }
                $_POST['part'][$stylePart]['font'] = 'custom';
            }
        }
        $style = isset($fontFile['error']) ? $fontFile : save_graphic_text_style($slug, $kind);
        $image = isset($style['error']) ? ['skipped' => true] : save_graphic_template($slug, $kind);
        if (isset($style['error'])) {
            $error = (string) $style['error'];
        } elseif (isset($image['error'])) {
            $error = (string) $image['error'];
        } elseif ($wantsJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
            exit;
        } else {
            header('Location: /templates.php?saved=' . rawurlencode($kind), true, 302);
            exit;
        }
        if ($wantsJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => $error], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
}

page_start(t('templates_title'), false, true);
echo graphic_font_face_css($slug);
?>
<div class="templates-page">
<a class="text-back" href="/" aria-label="<?= h(t('back')) ?>">
    <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M15 5L8 12l7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
    <span><?= h(t('back')) ?></span>
</a>
<?php render_brand_head($user, false); ?>
<h1><?= h(t('templates_title')) ?></h1>
<?php if ($error !== ''): ?>
    <p class="form-error"><?= h($error) ?></p>
<?php endif; ?>
<?php
$samples = [
    'lineup' => [
        t('sample_player_1'), t('sample_player_2'), t('sample_player_3'), t('sample_player_4'),
        t('sample_player_5'), t('sample_player_6'), t('sample_player_7'), t('sample_player_8'),
        t('sample_player_9'), t('sample_player_10'), t('sample_player_11'),
    ],
    'goal' => ['2 : 1', t('sample_player'), "23'"],
    'pause' => ['1 : 0', t('sample_player_1'), "45'"],
    'final' => ['2 : 1', t('sample_player_1'), "90'"],
];
?>
<div class="template-grid">
<?php foreach ($kinds as $kind => $label): ?>
    <?php
    $ownUrl = graphic_template_own_source_url($slug, $kind);
    $url = graphic_template_source_url($slug, $kind);
    $style = graphic_text_style($slug, $kind);
    $oldSizes = [
        'lineup' => [48, 64],
        'goal' => [50, 64, 72, 92],
        'pause' => [67, 84, 96, 120],
        'final' => [67, 84, 96, 120],
    ];
    $olds = $oldSizes[$kind] ?? [];
    if (in_array((int) $style['size'], $olds, true)) {
        $style['size'] = 108;
    }
    if (!empty($style['parts']) && is_array($style['parts'])) {
        foreach ($style['parts'] as $partKey => $partStyle) {
            if (in_array((int) ($partStyle['size'] ?? 0), $olds, true)) {
                $style['parts'][$partKey]['size'] = 108;
            }
        }
        $lead = ($kind === 'goal' || $kind === 'pause' || $kind === 'final') ? 'score' : 'name';
        if (isset($style['parts'][$lead]['size'])) {
            $style['size'] = (int) $style['parts'][$lead]['size'];
        }
    }
    if (abs((float) $style['imageZoom'] - 2.1) < 0.001) {
        $style['imageZoom'] = 1.0;
    }
    $hasOwnImage = $ownUrl !== null;
    $hasImage = $url !== null;
    $hasCustom = graphic_custom_font_file($slug, $kind) !== null;
    $fontKey = (string) ($style['fontKey'] ?? $style['font']);
    ?>
    <section class="template-card">
        <h2><?= h($label) ?></h2>
        <form class="template-style" method="post" action="/templates.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="kind" value="<?= h($kind) ?>">
            <input type="hidden" name="ratio" value="<?= h($style['ratio']) ?>">
            <input type="hidden" name="x" value="<?= (int) $style['x'] ?>">
            <input type="hidden" name="y" value="<?= (int) $style['y'] ?>">
            <input type="hidden" name="bold" value="<?= !empty($style['bold']) ? '1' : '0' ?>">
            <input type="hidden" name="italic" value="<?= !empty($style['italic']) ? '1' : '0' ?>">
            <input type="hidden" name="underline" value="<?= !empty($style['underline']) ? '1' : '0' ?>">
            <input type="hidden" name="align" value="<?= h((string) $style['align']) ?>">
            <input type="hidden" name="uppercase" value="<?= !empty($style['uppercase']) ? '1' : '0' ?>">
            <?php if (graphic_style_part_keys($kind) !== []): ?>
            <input type="hidden" name="style_part" value="<?= $kind === 'lineup' ? 'name' : 'score' ?>">
            <?php if ($kind === 'goal'): ?>
            <input type="hidden" name="goal_part" value="score">
            <?php endif; ?>
            <?php foreach (graphic_style_part_keys($kind) as $partKey): ?>
                <?php $partStyle = $style['parts'][$partKey]; ?>
                <input type="hidden" name="part[<?= h($partKey) ?>][font]" value="<?= h((string) ($partStyle['fontKey'] ?? $partStyle['font'])) ?>">
                <input type="hidden" name="part[<?= h($partKey) ?>][color]" value="<?= h((string) $partStyle['color']) ?>">
                <input type="hidden" name="part[<?= h($partKey) ?>][size]" value="<?= (int) $partStyle['size'] ?>">
                <input type="hidden" name="part[<?= h($partKey) ?>][x]" value="<?= (int) $partStyle['x'] ?>">
                <input type="hidden" name="part[<?= h($partKey) ?>][y]" value="<?= (int) $partStyle['y'] ?>">
                <input type="hidden" name="part[<?= h($partKey) ?>][bold]" value="<?= !empty($partStyle['bold']) ? '1' : '0' ?>">
                <input type="hidden" name="part[<?= h($partKey) ?>][italic]" value="<?= !empty($partStyle['italic']) ? '1' : '0' ?>">
                <input type="hidden" name="part[<?= h($partKey) ?>][underline]" value="<?= !empty($partStyle['underline']) ? '1' : '0' ?>">
                <input type="hidden" name="part[<?= h($partKey) ?>][align]" value="<?= h((string) $partStyle['align']) ?>">
                <input type="hidden" name="part[<?= h($partKey) ?>][uppercase]" value="<?= !empty($partStyle['uppercase']) ? '1' : '0' ?>">
                <?php if ($partKey === 'title'): ?>
                <input type="hidden" name="part[title][text]" value="<?= h((string) ($partStyle['text'] ?? '')) ?>">
                <?php endif; ?>
            <?php endforeach; ?>
            <?php endif; ?>
            <div class="template-upload">
            <label class="file-pick template-test-pick" data-upload="<?= h(t('test_image')) ?>" data-remove="<?= h(t('test_image_remove')) ?>">
                <span class="file-pick-btn"><?= h($hasOwnImage ? t('test_image_remove') : t('test_image')) ?></span>
                <input class="template-test-file" name="template" type="file" accept="image/jpeg,image/png,image/webp" aria-label="<?= h($hasOwnImage ? t('test_image_remove') : t('test_image')) ?>"<?= $hasOwnImage ? ' disabled' : '' ?>>
            </label>
            <label class="template-format">
                <span class="template-field-label"><?= h(t('format')) ?></span>
                <select class="template-format-select" aria-label="<?= h(t('format')) ?>">
                    <?php foreach (graphic_template_ratios() as $ratioKey => $ratioBox): ?>
                        <option value="<?= h($ratioKey) ?>"<?= $style['ratio'] === $ratioKey ? ' selected' : '' ?>><?= h($ratioKey) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            </div>
            <div class="template-preview">
            <div class="template-preview-frame">
            <canvas class="template-stage" data-kind="<?= h($kind) ?>" data-lines="<?= h(json_encode($samples[$kind], JSON_UNESCAPED_UNICODE)) ?>"<?= $kind === 'lineup' ? ' data-subs="' . h(json_encode([t('sample_sub_1'), t('sample_sub_2'), t('sample_sub_3'), t('sample_sub_4'), t('sample_sub_5'), t('sample_sub_6'), t('sample_sub_7'), t('sample_sub_8'), t('sample_sub_9')], JSON_UNESCAPED_UNICODE)) . '"' : '' ?><?= $kind === 'lineup' && !empty($style['captainMarkUrl']) ? ' data-captain-mark="' . h((string) $style['captainMarkUrl']) . '"' : '' ?><?= $kind === 'lineup' && !empty($style['numberMarkUrl']) ? ' data-number-mark="' . h((string) $style['numberMarkUrl']) . '"' : '' ?> data-zoom="<?= h((string) $style['imageZoom']) ?>" data-image-x="<?= $style['imageX'] === null ? '' : h((string) $style['imageX']) ?>" data-image-y="<?= $style['imageY'] === null ? '' : h((string) $style['imageY']) ?>" data-font-family="<?= h(graphic_custom_font_family($kind)) ?>" data-custom-label="<?= h(t('custom_font')) ?>"<?= $hasImage ? ' data-src="' . h($url) . '"' : '' ?><?= $hasOwnImage ? ' data-own-src="' . h((string) $ownUrl) . '"' : '' ?><?= (!$hasOwnImage && $hasImage) ? ' data-default-src="' . h($url) . '"' : '' ?>></canvas>
            </div>
            </div>
            <div class="template-tools">
                <input type="hidden" name="image_zoom" value="<?= h((string) $style['imageZoom']) ?>">
                <input type="hidden" name="image_x" value="<?= $style['imageX'] === null ? '' : h((string) $style['imageX']) ?>">
                <input type="hidden" name="image_y" value="<?= $style['imageY'] === null ? '' : h((string) $style['imageY']) ?>">
                <p class="template-field-label"><?= h(t('template_elements')) ?></p>
                <?php if ($kind === 'goal'): ?>
                <div class="template-parts is-scoreboard" role="group">
                    <button type="button" data-part="title" aria-pressed="false"><?= h(t('score_part_title')) ?></button>
                    <button type="button" class="is-on" data-part="score" aria-pressed="true"><?= h(t('goal_part_score')) ?></button>
                    <button type="button" data-part="scorer" aria-pressed="false"><?= h(t('goal_part_player')) ?></button>
                    <button type="button" data-part="minute" aria-pressed="false"><?= h(t('goal_part_minute')) ?></button>
                </div>
                <label class="template-title-text" hidden>
                    <input type="text" maxlength="40" value="<?= h((string) ($style['parts']['title']['text'] ?? '')) ?>" aria-label="<?= h(t('score_part_title')) ?>">
                </label>
                <?php elseif ($kind === 'pause' || $kind === 'final'): ?>
                <div class="template-parts is-scoreboard" role="group">
                    <button type="button" data-part="title" aria-pressed="false"><?= h(t('score_part_title')) ?></button>
                    <button type="button" class="is-on" data-part="score" aria-pressed="true"><?= h($kind === 'pause' ? t('halftime_score') : t('fulltime')) ?></button>
                    <button type="button" data-part="scorer" aria-pressed="false"><?= h(t('score_part_scorers')) ?></button>
                    <button type="button" data-part="minute" aria-pressed="false"><?= h(t('goal_part_minute')) ?></button>
                </div>
                <label class="template-title-text" hidden>
                    <input type="text" maxlength="40" value="<?= h((string) ($style['parts']['title']['text'] ?? '')) ?>" aria-label="<?= h(t('score_part_title')) ?>">
                </label>
                <?php elseif ($kind === 'lineup'): ?>
                <div class="template-parts is-scoreboard" role="group">
                    <button type="button" data-part="title" aria-pressed="false"><?= h(t('score_part_title')) ?></button>
                    <button type="button" data-part="number" aria-pressed="false"><?= h(t('lineup_part_number')) ?></button>
                    <button type="button" class="is-on" data-part="name" aria-pressed="true"><?= h(t('lineup_part_name')) ?></button>
                    <button type="button" data-part="captain" aria-pressed="false"><?= h(t('lineup_part_captain')) ?></button>
                </div>
                <label class="template-title-text" hidden>
                    <input type="text" maxlength="40" value="<?= h((string) ($style['parts']['title']['text'] ?? '')) ?>" aria-label="<?= h(t('score_part_title')) ?>">
                </label>
                <div class="template-parts" id="lineup-sub-parts" role="group"<?= empty($style['differentSubs']) ? ' hidden' : '' ?>>
                    <button type="button" data-part="subNumber" aria-pressed="false"><?= h(t('lineup_part_sub_number')) ?></button>
                    <button type="button" data-part="subName" aria-pressed="false"><?= h(t('lineup_part_sub_name')) ?></button>
                    <button type="button" data-part="subCaptain" aria-pressed="false"><?= h(t('lineup_part_sub_captain')) ?></button>
                </div>
                <div class="template-captain-mark" hidden>
                    <button class="template-mark-btn template-captain-btn<?= empty($style['captainMarkUrl']) ? '' : ' is-remove' ?>" type="button" data-upload="<?= h(t('captain_mark_upload')) ?>" data-remove="<?= h(t('mark_remove')) ?>"><?= h(empty($style['captainMarkUrl']) ? t('captain_mark_upload') : t('mark_remove')) ?></button>
                    <input class="template-captain-file" type="file" accept="image/jpeg,image/png,image/webp" hidden aria-label="<?= h(t('captain_mark_upload')) ?>">
                    <p class="template-captain-hint"><?= h(t('captain_mark_size')) ?></p>
                </div>
                <?php endif; ?>
                <p class="template-field-label"><?= h(t('template_text')) ?></p>
                <div class="template-bar">
                    <select name="font" aria-label="<?= h(t('font')) ?>">
                        <?php foreach (graphic_text_fonts() as $fontValue => $fontLabel): ?>
                            <option value="<?= h($fontValue) ?>"<?= $fontKey === $fontValue ? ' selected' : '' ?>><?= h($fontLabel) ?></option>
                        <?php endforeach; ?>
                        <?php if ($hasCustom): ?>
                            <option value="custom"<?= $fontKey === 'custom' ? ' selected' : '' ?>><?= h(t('custom_font')) ?></option>
                        <?php endif; ?>
                    </select>
                    <label class="template-icon-btn" aria-label="<?= h(t('upload_font')) ?>">
                        <input class="template-font-file" name="custom_font" type="file" accept=".ttf,.otf,.woff,.woff2,font/ttf,font/otf,font/woff,font/woff2">
                        <span aria-hidden="true">Aa+</span>
                    </label>
                    <input name="color" type="color" value="<?= h($style['color']) ?>" aria-label="<?= h(t('color')) ?>">
                </div>
                <div class="template-bar template-marks">
                    <button type="button" class="template-icon-btn<?= !empty($style['bold']) ? ' is-on' : '' ?>" data-flag="bold" aria-label="<?= h(t('bold')) ?>" aria-pressed="<?= !empty($style['bold']) ? 'true' : 'false' ?>">B</button>
                    <button type="button" class="template-icon-btn<?= !empty($style['italic']) ? ' is-on' : '' ?>" data-flag="italic" aria-label="<?= h(t('italic')) ?>" aria-pressed="<?= !empty($style['italic']) ? 'true' : 'false' ?>"><i>I</i></button>
                    <button type="button" class="template-icon-btn<?= !empty($style['underline']) ? ' is-on' : '' ?>" data-flag="underline" aria-label="<?= h(t('underline')) ?>" aria-pressed="<?= !empty($style['underline']) ? 'true' : 'false' ?>"><u>U</u></button>
                    <button type="button" class="template-icon-btn<?= !empty($style['uppercase']) ? ' is-on' : '' ?>" data-flag="uppercase" aria-label="<?= h(t('uppercase')) ?>" aria-pressed="<?= !empty($style['uppercase']) ? 'true' : 'false' ?>">AA</button>
                    <button type="button" class="template-icon-btn<?= $style['align'] === 'left' ? ' is-on' : '' ?>" data-align="left" aria-label="<?= h(t('align_left')) ?>" aria-pressed="<?= $style['align'] === 'left' ? 'true' : 'false' ?>">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M4 6h16M4 12h10M4 18h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path></svg>
                    </button>
                    <button type="button" class="template-icon-btn<?= $style['align'] === 'right' ? ' is-on' : '' ?>" data-align="right" aria-label="<?= h(t('align_right')) ?>" aria-pressed="<?= $style['align'] === 'right' ? 'true' : 'false' ?>">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M4 6h16M10 12h10M6 18h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path></svg>
                    </button>
                </div>
                <label class="template-slider">
                    <span aria-hidden="true">A</span>
                    <input name="size" type="range" min="16" max="200" value="<?= (int) $style['size'] ?>" aria-label="<?= h(t('size')) ?>">
                    <span class="template-size-lg" aria-hidden="true">A</span>
                </label>
                <p class="template-slider-caption<?= $hasOwnImage ? '' : ' is-disabled' ?>"><?= h(t('preview_image_size')) ?></p>
                <label class="template-slider<?= $hasOwnImage ? '' : ' is-disabled' ?>">
                    <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><rect x="4" y="6" width="16" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"></rect><circle cx="9" cy="11" r="1.4" fill="currentColor"></circle><path d="M7 16l3.2-3.2 2.2 2.2L16 11l3 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                    <input class="template-zoom" type="range" min="0.2" max="4" step="0.01" value="<?= h((string) $style['imageZoom']) ?>" aria-label="<?= h(t('preview_image_size')) ?>"<?= $hasOwnImage ? '' : ' disabled' ?>>
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="11" cy="11" r="6" fill="none" stroke="currentColor" stroke-width="1.8"></circle><path d="M16 16l4 4M11 8v6M8 11h6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path></svg>
                </label>
                <?php if ($kind === 'lineup'): ?>
                <div class="lineup-options">
                    <label class="lineup-check">
                        <input id="lineup-number" name="show_number" type="checkbox" value="1"<?= !empty($style['showNumber']) ? ' checked' : '' ?>>
                        <span><?= h(t('show_number')) ?></span>
                    </label>
                    <div class="lineup-hash" id="lineup-hash"<?= empty($style['showNumber']) ? ' hidden' : '' ?>>
                        <label class="lineup-check">
                            <input type="radio" name="show_hash" value="1"<?= (($style['numberMark'] ?? 'hash') === 'hash') ? ' checked' : '' ?>>
                            <span><?= h(t('with_hash')) ?></span>
                        </label>
                        <label class="lineup-check">
                            <input type="radio" name="show_hash" value="0"<?= (($style['numberMark'] ?? '') === 'none') ? ' checked' : '' ?>>
                            <span><?= h(t('without_hash')) ?></span>
                        </label>
                        <label class="lineup-check">
                            <input type="radio" name="show_hash" value="custom"<?= (($style['numberMark'] ?? '') === 'custom') ? ' checked' : '' ?>>
                            <span><?= h(t('own_number_mark')) ?></span>
                        </label>
                    </div>
                    <div class="template-captain-mark template-number-mark" id="lineup-number-mark" hidden>
                        <button class="template-mark-btn template-number-btn<?= empty($style['numberMarkUrl']) ? '' : ' is-remove' ?>" type="button" data-upload="<?= h(t('mark_upload')) ?>" data-remove="<?= h(t('mark_remove')) ?>"><?= h(empty($style['numberMarkUrl']) ? t('mark_upload') : t('mark_remove')) ?></button>
                        <input class="template-number-file" type="file" accept="image/jpeg,image/png,image/webp" hidden aria-label="<?= h(t('mark_upload')) ?>">
                        <p class="template-captain-hint"><?= h(t('number_mark_size')) ?></p>
                    </div>
                    <label class="lineup-check">
                        <input id="lineup-subs" name="different_subs" type="checkbox" value="1"<?= !empty($style['differentSubs']) ? ' checked' : '' ?>>
                        <span><?= h(t('different_subs')) ?></span>
                    </label>
                    <label class="lineup-check">
                        <input id="lineup-preview-subs" type="checkbox" value="1"<?= !empty($style['differentSubs']) ? ' checked' : '' ?>>
                        <span><?= h(t('preview_subs')) ?></span>
                    </label>
                    <p class="template-field-label"><?= h(t('lineup_layout')) ?></p>
                    <div class="lineup-layout">
                        <label class="lineup-check">
                            <input type="radio" name="lineup_layout" value="stack"<?= (($style['lineupLayout'] ?? 'stack') !== 'inline') ? ' checked' : '' ?>>
                            <span><?= h(t('lineup_layout_stack')) ?></span>
                        </label>
                        <label class="lineup-check">
                            <input type="radio" name="lineup_layout" value="inline"<?= (($style['lineupLayout'] ?? '') === 'inline') ? ' checked' : '' ?>>
                            <span><?= h(t('lineup_layout_inline')) ?></span>
                        </label>
                    </div>
                    <div class="lineup-sub-layout" id="lineup-sub-layout">
                        <p class="template-field-label"><?= h(t('sub_lineup_layout')) ?></p>
                        <div class="lineup-layout">
                            <label class="lineup-check">
                                <input type="radio" name="sub_lineup_layout" value="stack"<?= (($style['subLineupLayout'] ?? 'stack') !== 'inline') ? ' checked' : '' ?>>
                                <span><?= h(t('lineup_layout_stack')) ?></span>
                            </label>
                            <label class="lineup-check">
                                <input type="radio" name="sub_lineup_layout" value="inline"<?= (($style['subLineupLayout'] ?? '') === 'inline') ? ' checked' : '' ?>>
                                <span><?= h(t('lineup_layout_inline')) ?></span>
                            </label>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <button class="btn" type="submit"><?= h(t('save')) ?></button>
        </form>
    </section>
<?php endforeach; ?>
</div>
</div>
<script src="/js/graphic-text.js?v=12"></script>
<script>
function templatePartLabelFits(button) {
    return button.scrollWidth <= button.clientWidth && button.scrollHeight <= button.clientHeight;
}

function fitTemplatePartLabels() {
    document.querySelectorAll('.template-parts button').forEach(function (button) {
        if (!button.clientWidth) {
            return;
        }
        var size = 16;
        var canWrap = /\s/.test(button.textContent);
        button.style.whiteSpace = 'nowrap';
        button.style.fontSize = size + 'px';
        while (size > (canWrap ? 14 : 12) && !templatePartLabelFits(button)) {
            size -= 0.5;
            button.style.fontSize = size + 'px';
        }
        if (!templatePartLabelFits(button) && canWrap) {
            button.style.whiteSpace = 'normal';
            size = 15;
            button.style.fontSize = size + 'px';
        }
        while (size > 11 && !templatePartLabelFits(button)) {
            size -= 0.5;
            button.style.fontSize = size + 'px';
        }
    });
}

document.querySelectorAll('.template-style').forEach(function (form) {
    var canvas = form.querySelector('.template-stage');
    var tools = form.querySelector('.template-tools');
    var testFile = form.querySelector('.template-test-file');
    var testPick = form.querySelector('.template-test-pick');
    var previewUrl = '';
    var saved = canvas.getAttribute('data-own-src') || '';
    var defaultSrc = canvas.getAttribute('data-default-src') || '';
    var fontFile = form.querySelector('.template-font-file');
    var ratioField = form.querySelector('input[name="ratio"]');
    var font = form.querySelector('select[name="font"]');
    var color = form.querySelector('input[type="color"]');
    var size = form.querySelector('input[name="size"]');
    var xField = form.querySelector('input[name="x"]');
    var yField = form.querySelector('input[name="y"]');
    var zoomField = form.querySelector('input[name="image_zoom"]');
    var imageXField = form.querySelector('input[name="image_x"]');
    var imageYField = form.querySelector('input[name="image_y"]');
    var zoomSlider = form.querySelector('.template-zoom');
    var boldField = form.querySelector('input[name="bold"]');
    var italicField = form.querySelector('input[name="italic"]');
    var underlineField = form.querySelector('input[name="underline"]');
    var alignField = form.querySelector('input[name="align"]');
    var uppercaseField = form.querySelector('input[name="uppercase"]');
    var stylePartField = form.querySelector('input[name="style_part"]');
    var goalPartField = form.querySelector('input[name="goal_part"]');
    var kind = canvas.getAttribute('data-kind') || '';
    var scoreParts = kind === 'goal' || kind === 'pause' || kind === 'final';
    var styleParts = (kind === 'pause' || kind === 'final' || kind === 'goal') ? ['title', 'score', 'scorer', 'minute'] : (kind === 'lineup' ? ['title', 'number', 'name', 'captain', 'subNumber', 'subName', 'subCaptain'] : []);
    var titleTextField = form.querySelector('.template-title-text input');
    var titleTextWrap = form.querySelector('.template-title-text');
    var titleHidden = form.querySelector('input[name="part[title][text]"]');
    var usesParts = styleParts.length > 0;
    var selectedPart = scoreParts ? 'score' : (kind === 'lineup' ? 'name' : '');
    var lines = JSON.parse(canvas.getAttribute('data-lines') || '[]');
    var subLines = JSON.parse(canvas.getAttribute('data-subs') || '[]');
    var customFamily = canvas.getAttribute('data-font-family') || 'MCM Club';
    var customLabel = canvas.getAttribute('data-custom-label') || 'Eigene Schrift';
    var numberBox = form.querySelector('#lineup-number');
    var hashBox = form.querySelector('#lineup-hash');
    var subsBox = form.querySelector('#lineup-subs');
    var subParts = form.querySelector('#lineup-sub-parts');
    var sampleNumbers = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11'];
    var sampleSubNumbers = ['12', '13', '14', '15', '16', '17', '18', '19', '20'];
    var previewSubsBox = form.querySelector('#lineup-preview-subs');
    var liveStarterCount = 11;
    var subShiftLocked = false;
    var ctx = canvas.getContext('2d');
    var img = new Image();
    var captainMarkTools = form.querySelector('.template-captain-mark');
    var captainMarkFile = form.querySelector('.template-captain-file');
    var captainMarkBtn = form.querySelector('.template-captain-btn');
    var captainMark = null;
    var captainMarkUrl = canvas.getAttribute('data-captain-mark') || '';
    var numberMarkTools = form.querySelector('#lineup-number-mark');
    var numberMarkFile = form.querySelector('.template-number-file');
    var numberMarkBtn = form.querySelector('.template-number-btn');
    var numberMark = null;
    var numberMarkUrl = canvas.getAttribute('data-number-mark') || '';
    var formatSelect = form.querySelector('.template-format-select');
    var baseline = '';
    var touched = false;
    function markTouched() {
        touched = true;
    }
    function templateSnapshot() {
        if (img.naturalWidth) {
            syncImageFields();
        }
        var parts = [];
        Array.prototype.forEach.call(form.elements, function (el) {
            if (!el.name || el.disabled || el.type === 'file' || el.type === 'submit' || el.type === 'button') {
                return;
            }
            if (el.name === 'csrf' || el.name === 'kind' || el.name === 'style_part' || el.name === 'goal_part' || el.name === 'font' || el.name === 'size' || el.name === 'color' || el.name === 'x' || el.name === 'y' || el.name === 'bold' || el.name === 'italic' || el.name === 'underline' || el.name === 'align' || el.name === 'uppercase') {
                return;
            }
            if ((el.type === 'checkbox' || el.type === 'radio') && !el.checked) {
                return;
            }
            parts.push(el.name + '=' + el.value);
        });
        parts.push('preview=' + (previewUrl ? '1' : '0'));
        parts.push('fontfile=' + (fontFile && fontFile.files && fontFile.files.length ? '1' : '0'));
        return parts.join('\n');
    }
    function rememberBaseline() {
        if (!touched) {
            baseline = templateSnapshot();
        }
    }
    window.mcmTemplateLeave = window.mcmTemplateLeave || [];
    window.mcmTemplateLeave.push({
        form: form,
        dirty: function () {
            return templateSnapshot() !== baseline;
        },
        sync: function () {
            syncSelectedPart();
            if (img.naturalWidth) {
                syncImageFields();
            }
        }
    });
    form.addEventListener('mcm-saved', function () {
        if (previewUrl || saved) {
            saved = canvas.getAttribute('data-src') || saved || '1';
            canvas.setAttribute('data-own-src', saved);
            canvas.removeAttribute('data-default-src');
            setTestState(true);
        }
        baseline = templateSnapshot();
        touched = false;
    });
    var markCheckIcon = '<svg class="shot-check" viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><circle cx="16" cy="16" r="13"></circle><path d="M9.5 16.5l4.2 4.2 8.8-9.2"></path></svg>';
    var markFailIcon = '<svg class="shot-fail" viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><circle cx="16" cy="16" r="13"></circle><path d="M11 11l10 10"></path><path d="M21 11L11 21"></path></svg>';

    function setMarkButton(button, hasMark) {
        if (!button) {
            return;
        }
        button.classList.remove('is-saved', 'is-failed');
        button.classList.toggle('is-remove', !!hasMark);
        button.disabled = false;
        button.textContent = hasMark ? (button.getAttribute('data-remove') || '') : (button.getAttribute('data-upload') || '');
    }

    function showMarkResult(button, ok, hasMark) {
        if (!button) {
            return;
        }
        button.classList.remove('is-saved', 'is-failed');
        void button.offsetWidth;
        button.classList.add(ok ? 'is-saved' : 'is-failed');
        button.innerHTML = ok ? markCheckIcon : markFailIcon;
        button.disabled = true;
        window.setTimeout(function () {
            setMarkButton(button, ok ? hasMark : button.getAttribute('data-mode') === 'remove');
        }, 4000);
    }

    function setCaptainMark(url) {
        captainMarkUrl = url || '';
        setMarkButton(captainMarkBtn, captainMarkUrl !== '');
        if (captainMarkBtn) {
            captainMarkBtn.setAttribute('data-mode', captainMarkUrl !== '' ? 'remove' : 'upload');
        }
        if (!captainMarkUrl) {
            captainMark = null;
            canvas.removeAttribute('data-captain-mark');
            draw();
            return;
        }
        canvas.setAttribute('data-captain-mark', captainMarkUrl);
        captainMark = new Image();
        captainMark.onload = function () {
            draw();
        };
        captainMark.src = captainMarkUrl;
    }

    function setNumberMark(url) {
        numberMarkUrl = url || '';
        setMarkButton(numberMarkBtn, numberMarkUrl !== '');
        if (numberMarkBtn) {
            numberMarkBtn.setAttribute('data-mode', numberMarkUrl !== '' ? 'remove' : 'upload');
        }
        if (!numberMarkUrl) {
            numberMark = null;
            canvas.removeAttribute('data-number-mark');
            draw();
            return;
        }
        canvas.setAttribute('data-number-mark', numberMarkUrl);
        numberMark = new Image();
        numberMark.onload = function () {
            draw();
        };
        numberMark.src = numberMarkUrl;
    }

    function syncNumberMarkTools() {
        if (!numberMarkTools) {
            return;
        }
        var hashField = form.querySelector('input[name="show_hash"]:checked');
        var on = !!(numberBox && numberBox.checked && hashField && hashField.value === 'custom');
        numberMarkTools.hidden = !on;
    }

    function syncCaptainMarkTools() {
        if (!captainMarkTools) {
            return;
        }
        var on = selectedPart === 'captain' || selectedPart === 'subCaptain';
        captainMarkTools.hidden = !on;
    }
    var frames = {
        '9:16': [1080, 1920],
        '3:4': [1080, 1440],
        '1:1': [1080, 1080]
    };
    var zoom = Number(canvas.getAttribute('data-zoom')) || 1;
    var zoomDefault = Math.abs(zoom - 2.1) < 0.001 || Math.abs(zoom - 1) < 0.001;
    var imageX = canvas.getAttribute('data-image-x') === '' ? null : Number(canvas.getAttribute('data-image-x'));
    var imageY = canvas.getAttribute('data-image-y') === '' ? null : Number(canvas.getAttribute('data-image-y'));
    var textBox = null;
    var textBoxes = {};
    var pointers = {};
    var drag = null;
    var pinch = null;
    var textApi = window.mcmGraphicText;

    function partField(part, name) {
        return form.querySelector('input[name="part[' + part + '][' + name + ']"]');
    }

    function readPart(part) {
        var fontValue = partField(part, 'font');
        return {
            font: fontValue && fontValue.value === 'custom' ? customFamily : (fontValue ? fontValue.value : font.value),
            fontKey: fontValue ? fontValue.value : font.value,
            bold: partField(part, 'bold') && partField(part, 'bold').value === '1',
            italic: partField(part, 'italic') && partField(part, 'italic').value === '1',
            underline: partField(part, 'underline') && partField(part, 'underline').value === '1',
            uppercase: partField(part, 'uppercase') && partField(part, 'uppercase').value === '1',
            align: partField(part, 'align') ? partField(part, 'align').value : 'left',
            color: partField(part, 'color') ? partField(part, 'color').value : color.value,
            size: partField(part, 'size') ? Number(partField(part, 'size').value) : Number(size.value),
            x: partField(part, 'x') ? Number(partField(part, 'x').value) : Number(xField.value),
            y: partField(part, 'y') ? Number(partField(part, 'y').value) : Number(yField.value)
        };
    }

    function writeToolbarToPart(part) {
        if (!partField(part, 'font')) {
            return;
        }
        partField(part, 'font').value = font.value;
        partField(part, 'color').value = color.value;
        partField(part, 'size').value = size.value;
        partField(part, 'bold').value = boldField.value;
        partField(part, 'italic').value = italicField.value;
        partField(part, 'underline').value = underlineField.value;
        partField(part, 'align').value = alignField.value;
        partField(part, 'uppercase').value = uppercaseField.value;
        xField.value = partField(part, 'x').value;
        yField.value = partField(part, 'y').value;
    }

    function loadPartToToolbar(part) {
        var style = readPart(part);
        selectedPart = part;
        if (stylePartField) {
            stylePartField.value = part;
        }
        if (goalPartField) {
            goalPartField.value = part;
        }
        if (kind === 'lineup' && (part === 'number' || part === 'subNumber') && numberBox && !numberBox.checked) {
            numberBox.checked = true;
            if (hashBox) {
                hashBox.hidden = false;
            }
            separateLineupNumber();
        }
        font.value = style.fontKey;
        color.value = style.color;
        size.value = String(style.size);
        boldField.value = style.bold ? '1' : '0';
        italicField.value = style.italic ? '1' : '0';
        underlineField.value = style.underline ? '1' : '0';
        alignField.value = style.align;
        uppercaseField.value = style.uppercase ? '1' : '0';
        xField.value = String(Math.round(style.x));
        yField.value = String(Math.round(style.y));
        form.querySelectorAll('[data-flag]').forEach(function (button) {
            var name = button.getAttribute('data-flag');
            var field = form.querySelector('input[name="' + name + '"]');
            var on = field && field.value === '1';
            button.classList.toggle('is-on', on);
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        form.querySelectorAll('[data-align]').forEach(function (button) {
            var on = button.getAttribute('data-align') === style.align;
            button.classList.toggle('is-on', on);
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        form.querySelectorAll('[data-part]').forEach(function (button) {
            var on = button.getAttribute('data-part') === part;
            button.classList.toggle('is-on', on);
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        syncCaptainMarkTools();
        syncTitleTextTools();
    }

    function titlePreviewText() {
        var value = titleHidden ? String(titleHidden.value || '').trim() : '';
        return value !== '' ? value : (titleTextField ? titleTextField.getAttribute('aria-label') || 'Text' : 'Text');
    }

    function scorePartLine(part) {
        if (part === 'title') {
            return titlePreviewText();
        }
        if (part === 'score') {
            return lines[0] || '';
        }
        if (part === 'scorer') {
            return lines[1] || '';
        }
        if (part === 'minute') {
            return lines[2] || '';
        }
        return '';
    }

    function syncTitleTextTools() {
        if (!titleTextWrap) {
            return;
        }
        titleTextWrap.hidden = selectedPart !== 'title';
    }

    function syncSelectedPart() {
        if (usesParts && selectedPart) {
            writeToolbarToPart(selectedPart);
        }
    }

    function clearPartSelection() {
        if (!usesParts || !selectedPart) {
            return;
        }
        writeToolbarToPart(selectedPart);
        selectedPart = '';
        form.querySelectorAll('[data-part]').forEach(function (button) {
            button.classList.remove('is-on');
            button.setAttribute('aria-pressed', 'false');
        });
        syncCaptainMarkTools();
        syncTitleTextTools();
    }

    function frameBox() {
        return frames[ratioField.value] || frames['9:16'];
    }

    function setTestState(on) {
        if (testPick) {
            var label = testPick.querySelector('.file-pick-btn');
            var text = on ? (testPick.getAttribute('data-remove') || '') : (testPick.getAttribute('data-upload') || '');
            testPick.classList.toggle('is-remove', on);
            if (label) {
                label.textContent = text;
            }
            if (testFile) {
                testFile.disabled = on;
                testFile.setAttribute('aria-label', text);
            }
        }
        if (zoomSlider) {
            zoomSlider.disabled = !on;
            var zoomWrap = zoomSlider.closest('.template-slider');
            var zoomCaption = zoomWrap ? zoomWrap.previousElementSibling : null;
            if (zoomWrap) {
                zoomWrap.classList.toggle('is-disabled', !on);
            }
            if (zoomCaption && zoomCaption.classList.contains('template-slider-caption')) {
                zoomCaption.classList.toggle('is-disabled', !on);
            }
        }
    }

    function loadPreviewImage(chosen) {
        if (!chosen) {
            return;
        }
        zoom = 1;
        zoomDefault = true;
        imageX = null;
        imageY = null;
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }
        previewUrl = URL.createObjectURL(chosen);
        img = new Image();
        img.onload = function () {
            document.fonts.ready.then(showImage);
        };
        img.src = previewUrl;
        setTestState(true);
    }

    function restoreDefaultPreview() {
        if (!defaultSrc) {
            img = new Image();
            canvas.removeAttribute('data-src');
            setTestState(false);
            draw();
            return;
        }
        canvas.setAttribute('data-src', defaultSrc);
        img = new Image();
        img.onload = function () {
            document.fonts.ready.then(function () {
                canvas.hidden = false;
                tools.hidden = false;
                setTestState(false);
                draw();
            });
        };
        img.src = defaultSrc;
        setTestState(false);
    }

    function clearTestImage() {
        if (testFile) {
            testFile.value = '';
        }
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = '';
        }
        zoom = Number(canvas.getAttribute('data-zoom')) || 1;
        zoomDefault = Math.abs(zoom - 2.1) < 0.001 || Math.abs(zoom - 1) < 0.001;
        imageX = canvas.getAttribute('data-image-x') === '' ? null : Number(canvas.getAttribute('data-image-x'));
        imageY = canvas.getAttribute('data-image-y') === '' ? null : Number(canvas.getAttribute('data-image-y'));
        saved = '';
        canvas.removeAttribute('data-own-src');
        restoreDefaultPreview();
    }

    function removeSavedTestImage() {
        if (!saved) {
            clearTestImage();
            return;
        }
        var data = new FormData();
        data.append('csrf', form.querySelector('input[name="csrf"]').value);
        data.append('kind', form.querySelector('input[name="kind"]').value);
        data.append('action', 'clear_test');
        fetch('/templates.php', {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'fetch' }
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (body) {
                if (!response.ok || !body.ok) {
                    throw new Error('clear failed');
                }
                clearTestImage();
            });
        }).catch(function () {
        });
    }

    function coverScale() {
        var box = frameBox();
        return Math.max(box[0] / img.naturalWidth, box[1] / img.naturalHeight);
    }

    function zoomMin() {
        var box = frameBox();
        var cover = coverScale();
        var contain = Math.min(box[0] / img.naturalWidth, box[1] / img.naturalHeight);
        return cover > 0 ? contain / cover : 1;
    }

    function applyDefaultZoom() {
        if (!zoomDefault || !img.naturalWidth) {
            return;
        }
        zoom = zoomMin();
    }

    function clampImage() {
        if (!img.naturalWidth) {
            return;
        }
        var box = frameBox();
        applyDefaultZoom();
        zoom = Math.max(zoomMin(), Math.min(4, zoom));
        var scale = coverScale() * zoom;
        var width = img.naturalWidth * scale;
        var height = img.naturalHeight * scale;
        if (imageX === null || imageY === null) {
            imageX = (box[0] - width) / 2;
            imageY = (box[1] - height) / 2;
        }
        if (width >= box[0]) {
            imageX = Math.max(box[0] - width, Math.min(0, imageX));
        } else {
            imageX = Math.max(0, Math.min(box[0] - width, imageX));
        }
        if (height >= box[1]) {
            imageY = Math.max(box[1] - height, Math.min(0, imageY));
        } else {
            imageY = Math.max(0, Math.min(box[1] - height, imageY));
        }
    }

    function syncImageFields() {
        zoomField.value = String(Math.round(zoom * 1000) / 1000);
        imageXField.value = String(Math.round(imageX));
        imageYField.value = String(Math.round(imageY));
        if (zoomSlider) {
            zoomSlider.min = String(Math.round(zoomMin() * 1000) / 1000);
            if (document.activeElement !== zoomSlider) {
                zoomSlider.value = String(zoom);
            }
        }
    }

    function currentStyle() {
        return {
            font: font.value === 'custom' ? customFamily : font.value,
            bold: boldField.value === '1',
            italic: italicField.value === '1',
            underline: underlineField.value === '1',
            uppercase: uppercaseField.value === '1',
            align: alignField.value,
            color: color.value,
            size: Number(size.value)
        };
    }

    function showImage() {
        canvas.hidden = false;
        tools.hidden = false;
        setTestState(!!saved || !!previewUrl);
        draw();
    }

    function textPlace() {
        var box = frameBox();
        var x = Number(xField.value);
        var y = Number(yField.value);
        if (x > box[0]) {
            x = box[0];
            xField.value = String(box[0]);
        }
        if (y > box[1]) {
            y = box[1];
            yField.value = String(box[1]);
        }
        return {
            x: x >= 0 ? x : 0,
            y: y >= 0 ? y : 0,
            width: box[0],
            height: box[1]
        };
    }

    function draw() {
        var spot = textPlace();
        canvas.hidden = false;
        canvas.width = spot.width;
        canvas.height = spot.height;
        ctx.fillStyle = '#161616';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        if (img.complete && img.naturalWidth) {
            clampImage();
            syncImageFields();
            var scale = coverScale() * zoom;
            ctx.drawImage(img, imageX, imageY, img.naturalWidth * scale, img.naturalHeight * scale);
        }
        var scaleText = canvas.width / 1080;
        if (usesParts) {
            syncSelectedPart();
            textBoxes = {};
            if (scoreParts) {
                styleParts.forEach(function (part) {
                    if ((kind === 'pause' || kind === 'final') && (part === 'scorer' || part === 'minute')) {
                        return;
                    }
                    var style = readPart(part);
                    var paintSize = Math.max(16, Math.min(style.size || 108, 200)) * scaleText;
                    var line = scorePartLine(part);
                    if (part === 'title') {
                        var drawnTitle = textApi.drawTitle
                            ? textApi.drawTitle(ctx, line, style, paintSize)
                            : textApi.drawLines(ctx, [line], style.x, style.y, style, paintSize);
                        var titleLeft = textApi.titleLeftX
                            ? textApi.titleLeftX(ctx, line, style, paintSize, style.x)
                            : style.x;
                        textBoxes[part] = {
                            x: titleLeft - 18,
                            y: style.y - 18,
                            width: drawnTitle.widest + 36,
                            height: drawnTitle.height + 36
                        };
                        return;
                    }
                    var drawn = textApi.drawLines(ctx, [line], style.x, style.y, style, paintSize);
                    textBoxes[part] = {
                        x: style.x - 18,
                        y: style.y - 18,
                        width: drawn.widest + 36,
                        height: drawn.height + 36
                    };
                });
                if (kind === 'pause' || kind === 'final') {
                    var scorerStyle = readPart('scorer');
                    var minuteStyle = readPart('minute');
                    var scorerSize = Math.max(16, Math.min(scorerStyle.size || 108, 200)) * scaleText;
                    var minuteSize = Math.max(16, Math.min(minuteStyle.size || 108, 200)) * scaleText;
                    var scorerText = scorePartLine('scorer');
                    var minuteText = scorePartLine('minute');
                    var nameX = scorerStyle.x;
                    var drawMinuteX = minuteStyle.x;
                    var rowY = scorerStyle.y;
                    if (minuteText !== '') {
                        var minuteWidth = textApi.textWidth(ctx, minuteText, minuteStyle, minuteSize);
                        var minuteGap = Math.round(minuteSize * 0.4);
                        if (drawMinuteX >= nameX - 4) {
                            drawMinuteX = Math.min(minuteStyle.x, scorerStyle.x);
                            nameX = drawMinuteX + minuteWidth + minuteGap;
                        } else if (drawMinuteX + minuteWidth + minuteGap > nameX) {
                            nameX = drawMinuteX + minuteWidth + minuteGap;
                        }
                        var drawnMinute = textApi.drawLines(ctx, [minuteText], drawMinuteX, rowY, minuteStyle, minuteSize);
                        textBoxes.minute = {
                            x: drawMinuteX - 18,
                            y: rowY - 18,
                            width: drawnMinute.widest + 36,
                            height: drawnMinute.height + 36
                        };
                    }
                    if (scorerText !== '') {
                        var drawnScorer = textApi.drawLines(ctx, [scorerText], nameX, rowY, scorerStyle, scorerSize);
                        textBoxes.scorer = {
                            x: nameX - 18,
                            y: rowY - 18,
                            width: drawnScorer.widest + 36,
                            height: drawnScorer.height + 36
                        };
                    }
                }
            } else {
                var showNumbers = !!(numberBox && numberBox.checked);
                var hashField = form.querySelector('input[name="show_hash"]:checked');
                var hashMode = hashField ? hashField.value : '1';
                var customNumberMark = hashMode === 'custom' ? numberMark : null;
                var withHash = hashMode === '1' || (hashMode === 'custom' && !(customNumberMark && customNumberMark.complete && customNumberMark.naturalWidth > 0));
                var differentSubs = !!(subsBox && subsBox.checked);
                var previewSubs = !!(previewSubsBox && previewSubsBox.checked) || differentSubs;
                var inlineLayout = !!(form.querySelector('input[name="lineup_layout"]:checked') && form.querySelector('input[name="lineup_layout"]:checked').value === 'inline');
                var subInlineLayout = !!(form.querySelector('input[name="sub_lineup_layout"]:checked') && form.querySelector('input[name="sub_lineup_layout"]:checked').value === 'inline');
                function lineupRows(groupLines, numbers, captainIndex) {
                    return groupLines.map(function (line, index) {
                        return {
                            name: line,
                            number: numbers[index] || String(index + 1),
                            captain: index === captainIndex
                        };
                    });
                }
                function drawLineupInlineGroup(groupLines, numbers, numberKey, nameKey, captainKey, captainIndex, yShift) {
                    var numberStyle = readPart(numberKey);
                    var nameStyle = readPart(nameKey);
                    var captainStyle = readPart(captainKey);
                    var numberSize = Math.max(16, Math.min(numberStyle.size || 108, 200)) * scaleText;
                    var nameSize = Math.max(16, Math.min(nameStyle.size || 108, 200)) * scaleText;
                    var captainSize = Math.max(16, Math.min(captainStyle.size || 108, 200)) * scaleText;
                    var shift = yShift || 0;
                    var startX = showNumbers ? Math.min(numberStyle.x, nameStyle.x) : nameStyle.x;
                    var startY = nameStyle.y - shift;
                    var drawn = textApi.drawLineupInline(ctx, {
                        rows: lineupRows(groupLines, numbers, captainIndex),
                        nameStyle: nameStyle,
                        numberStyle: numberStyle,
                        captainStyle: captainStyle,
                        nameSize: nameSize,
                        numberSize: numberSize,
                        captainSize: captainSize,
                        showNumbers: showNumbers,
                        withHash: withHash,
                        numberMark: customNumberMark,
                        captainMark: captainMark,
                        x: startX,
                        y: startY,
                        maxX: canvas.width - 24
                    });
                    var box = {
                        x: drawn.x - 18,
                        y: drawn.y - 18,
                        width: drawn.width + 36,
                        height: drawn.height + 36
                    };
                    textBoxes[nameKey] = box;
                    if (showNumbers) {
                        textBoxes[numberKey] = box;
                    }
                    textBoxes[captainKey] = box;
                    return drawn;
                }
                function drawLineupGroup(groupLines, numbers, numberKey, nameKey, captainKey, captainIndex, yShift) {
                    var numberStyle = readPart(numberKey);
                    var nameStyle = readPart(nameKey);
                    var captainStyle = readPart(captainKey);
                    var numberSize = Math.max(16, Math.min(numberStyle.size || 108, 200)) * scaleText;
                    var nameSize = Math.max(16, Math.min(nameStyle.size || 108, 200)) * scaleText;
                    var captainSize = Math.max(16, Math.min(captainStyle.size || 108, 200)) * scaleText;
                    var gap = Math.max(nameSize, showNumbers ? numberSize : 0, captainSize) * 1.15;
                    var shift = yShift || 0;
                    var numberY = numberStyle.y - shift;
                    var nameY = nameStyle.y - shift;
                    var captainY = captainStyle.y - shift;
                    var numberBoxDrawn = null;
                    var nameBoxDrawn = null;
                    var captainBoxDrawn = null;
                    var numberColumn = 0;
                    if (showNumbers && textApi.numberColumnWidth) {
                        numberColumn = textApi.numberColumnWidth(ctx, numbers, numberStyle, numberSize, withHash, customNumberMark);
                    }
                    groupLines.forEach(function (line, index) {
                        var row = index * gap;
                        if (showNumbers) {
                            var drawnNumber = textApi.drawNumber
                                ? textApi.drawNumber(ctx, numbers[index] || String(index + 1), numberStyle.x, numberY + row, numberStyle, numberSize, withHash, customNumberMark, numberColumn)
                                : textApi.drawLines(ctx, [(withHash ? '#' : '') + (numbers[index] || String(index + 1))], numberStyle.x, numberY + row, numberStyle, numberSize);
                            if (!numberBoxDrawn) {
                                numberBoxDrawn = {
                                    x: numberStyle.x - 18,
                                    y: numberY - 18,
                                    width: drawnNumber.widest + 36,
                                    height: drawnNumber.height + 36
                                };
                            } else {
                                numberBoxDrawn.width = Math.max(numberBoxDrawn.width, drawnNumber.widest + 36);
                                numberBoxDrawn.height = (numberY + row + drawnNumber.height + 18) - numberBoxDrawn.y;
                            }
                        }
                        var drawnName = textApi.drawLines(ctx, [line], nameStyle.x, nameY + row, nameStyle, nameSize);
                        if (!nameBoxDrawn) {
                            nameBoxDrawn = {
                                x: nameStyle.x - 18,
                                y: nameY - 18,
                                width: drawnName.widest + 36,
                                height: drawnName.height + 36
                            };
                        } else {
                            nameBoxDrawn.width = Math.max(nameBoxDrawn.width, drawnName.widest + 36);
                            nameBoxDrawn.height = (nameY + row + drawnName.height + 18) - nameBoxDrawn.y;
                        }
                        if (index === captainIndex) {
                            var drawnCaptain = textApi.drawCaptain(ctx, captainStyle.x, captainY + row, captainStyle, captainSize, captainMark);
                            captainBoxDrawn = {
                                x: captainStyle.x - 18,
                                y: captainY - 18,
                                width: drawnCaptain.width + 36,
                                height: drawnCaptain.height + 36
                            };
                        }
                    });
                    if (numberBoxDrawn) {
                        textBoxes[numberKey] = numberBoxDrawn;
                    }
                    if (nameBoxDrawn) {
                        textBoxes[nameKey] = nameBoxDrawn;
                    }
                    if (captainBoxDrawn) {
                        textBoxes[captainKey] = captainBoxDrawn;
                    }
                }
                var titleStyle = readPart('title');
                var titleSize = Math.max(16, Math.min(titleStyle.size || 108, 200)) * scaleText;
                var titleText = titlePreviewText();
                if (titleText !== '') {
                    var drawnTitle = textApi.drawTitle
                        ? textApi.drawTitle(ctx, titleText, titleStyle, titleSize)
                        : textApi.drawLines(ctx, [titleText], titleStyle.x, titleStyle.y, titleStyle, titleSize);
                    var titleLeft = textApi.titleLeftX
                        ? textApi.titleLeftX(ctx, titleText, titleStyle, titleSize, titleStyle.x)
                        : titleStyle.x;
                    textBoxes.title = {
                        x: titleLeft - 18,
                        y: titleStyle.y - 18,
                        width: drawnTitle.widest + 36,
                        height: drawnTitle.height + 36
                    };
                }
                function drawStarterBlock() {
                    if (inlineLayout) {
                        return drawLineupInlineGroup(lines, sampleNumbers, 'number', 'name', 'captain', 0, 0);
                    }
                    drawLineupGroup(lines, sampleNumbers, 'number', 'name', 'captain', 0, 0);
                    return null;
                }
                function drawSubBlock(useSubStyles, yShift) {
                    var numberKey = useSubStyles ? 'subNumber' : 'number';
                    var nameKey = useSubStyles ? 'subName' : 'name';
                    var captainKey = useSubStyles ? 'subCaptain' : 'captain';
                    if (subInlineLayout) {
                        drawLineupInlineGroup(subLines, sampleSubNumbers, numberKey, nameKey, captainKey, -1, yShift);
                        return;
                    }
                    drawLineupGroup(subLines, sampleSubNumbers, numberKey, nameKey, captainKey, -1, yShift);
                }
                if (differentSubs) {
                    drawStarterBlock();
                    if (previewSubs) {
                        drawSubBlock(true, subPreviewShift());
                    }
                } else if (previewSubs && subInlineLayout) {
                    var starterDrawn = drawStarterBlock();
                    var nameStyle = readPart('name');
                    var nameSize = Math.max(16, Math.min(nameStyle.size || 108, 200)) * scaleText;
                    var numberStyle = readPart('number');
                    var numberSize = Math.max(16, Math.min(numberStyle.size || 108, 200)) * scaleText;
                    var captainStyle = readPart('captain');
                    var captainSize = Math.max(16, Math.min(captainStyle.size || 108, 200)) * scaleText;
                    var gap = Math.max(nameSize, showNumbers ? numberSize : 0, captainSize) * 1.15;
                    var starterBottom = starterDrawn
                        ? starterDrawn.y + starterDrawn.height
                        : nameStyle.y + Math.max(0, lines.length - 1) * gap + nameSize;
                    var subShift = nameStyle.y - (starterBottom + gap);
                    drawSubBlock(false, subShift);
                } else if (previewSubs) {
                    if (inlineLayout) {
                        drawLineupInlineGroup(lines.concat(subLines), sampleNumbers.concat(sampleSubNumbers), 'number', 'name', 'captain', 0, 0);
                    } else {
                        drawLineupGroup(lines.concat(subLines), sampleNumbers.concat(sampleSubNumbers), 'number', 'name', 'captain', 0, 0);
                    }
                } else {
                    drawStarterBlock();
                }
            }
            var selectedBox = textBoxes[selectedPart];
            if (selectedBox) {
                ctx.strokeStyle = 'rgba(245, 196, 0, 0.95)';
                ctx.lineWidth = Math.max(3, canvas.width / 280);
                ctx.setLineDash([Math.max(10, canvas.width / 54), Math.max(8, canvas.width / 72)]);
                ctx.strokeRect(selectedBox.x, selectedBox.y, selectedBox.width, selectedBox.height);
                ctx.setLineDash([]);
            }
            textBox = selectedBox || null;
            return;
        }
        var style = currentStyle();
        var chosen = Math.max(16, Math.min(Number(size.value) || 108, 200));
        var paintSize = chosen * scaleText;
        var drawn = textApi.drawLines(ctx, lines, spot.x, spot.y, style, paintSize);
        textBox = {
            x: spot.x - 18,
            y: spot.y - 18,
            width: drawn.widest + 36,
            height: drawn.height + 36
        };
    }

    function framePoint(event) {
        var rect = canvas.getBoundingClientRect();
        var box = frameBox();
        return {
            x: (event.clientX - rect.left) / rect.width * box[0],
            y: (event.clientY - rect.top) / rect.height * box[1]
        };
    }

    function boxHit(box, point) {
        return box && point.x >= box.x && point.x <= box.x + box.width && point.y >= box.y && point.y <= box.y + box.height;
    }

    function hitPart(point) {
        if (!usesParts) {
            return boxHit(textBox, point) ? 'text' : '';
        }
        var parts = styleParts;
        if (kind === 'lineup' && !(subsBox && subsBox.checked)) {
            parts = ['title', 'number', 'name', 'captain'];
        }
        for (var i = parts.length - 1; i >= 0; i -= 1) {
            if (boxHit(textBoxes[parts[i]], point)) {
                return parts[i];
            }
        }
        return '';
    }

    function zoomAt(clientX, clientY, nextZoom) {
        zoomDefault = false;
        var rect = canvas.getBoundingClientRect();
        var box = frameBox();
        var px = (clientX - rect.left) / rect.width * box[0];
        var py = (clientY - rect.top) / rect.height * box[1];
        clampImage();
        var scale = coverScale() * zoom;
        var relX = (px - imageX) / (img.naturalWidth * scale);
        var relY = (py - imageY) / (img.naturalHeight * scale);
        zoom = nextZoom;
        clampImage();
        scale = coverScale() * zoom;
        imageX = px - relX * img.naturalWidth * scale;
        imageY = py - relY * img.naturalHeight * scale;
        clampImage();
        draw();
    }

    function pointerList() {
        return Object.keys(pointers).map(function (id) {
            return pointers[id];
        });
    }

    canvas.addEventListener('pointerdown', function (event) {
        if (canvas.hidden) {
            return;
        }
        try {
            canvas.setPointerCapture(event.pointerId);
        } catch (err) {
        }
        pointers[event.pointerId] = { x: event.clientX, y: event.clientY };
        var active = pointerList();
        if (active.length === 2) {
            drag = null;
            var dx = active[0].x - active[1].x;
            var dy = active[0].y - active[1].y;
            pinch = {
                distance: Math.hypot(dx, dy),
                zoom: zoom,
                x: (active[0].x + active[1].x) / 2,
                y: (active[0].y + active[1].y) / 2
            };
            return;
        }
        var point = framePoint(event);
        var hit = hitPart(point);
        if (usesParts && hit !== '') {
            loadPartToToolbar(hit);
        } else if (usesParts) {
            clearPartSelection();
        }
        var spot = usesParts && selectedPart ? readPart(selectedPart) : textPlace();
        drag = {
            mode: hit !== '' ? 'text' : 'image',
            part: usesParts ? selectedPart : '',
            x: event.clientX,
            y: event.clientY,
            textX: spot.x,
            textY: spot.y,
            imageX: imageX,
            imageY: imageY
        };
    });
    canvas.addEventListener('pointermove', function (event) {
        if (!pointers[event.pointerId]) {
            return;
        }
        pointers[event.pointerId] = { x: event.clientX, y: event.clientY };
        var active = pointerList();
        if (pinch && active.length === 2) {
            var dx = active[0].x - active[1].x;
            var dy = active[0].y - active[1].y;
            var distance = Math.hypot(dx, dy);
            if (pinch.distance > 0) {
                zoomAt(pinch.x, pinch.y, pinch.zoom * (distance / pinch.distance));
            }
            return;
        }
        if (!drag) {
            return;
        }
        var rect = canvas.getBoundingClientRect();
        var box = frameBox();
        var moveX = (event.clientX - drag.x) / rect.width * box[0];
        var moveY = (event.clientY - drag.y) / rect.height * box[1];
        if (drag.mode === 'text') {
            var nextX = String(Math.round(Math.max(0, Math.min(box[0], drag.textX + moveX))));
            var nextY = String(Math.round(Math.max(0, Math.min(box[1], drag.textY + moveY))));
            xField.value = nextX;
            yField.value = nextY;
            if (usesParts && partField(drag.part || selectedPart, 'x')) {
                partField(drag.part || selectedPart, 'x').value = nextX;
                partField(drag.part || selectedPart, 'y').value = nextY;
            }
        } else {
            imageX = drag.imageX + moveX;
            imageY = drag.imageY + moveY;
            clampImage();
        }
        draw();
    });
    function endPointer(event) {
        delete pointers[event.pointerId];
        if (pointerList().length < 2) {
            pinch = null;
        }
        if (pointerList().length === 0) {
            drag = null;
        }
    }
    canvas.addEventListener('pointerup', endPointer);
    canvas.addEventListener('pointercancel', endPointer);
    canvas.addEventListener('wheel', function (event) {
        if (canvas.hidden || !img.naturalWidth) {
            return;
        }
        event.preventDefault();
        var factor = event.deltaY < 0 ? 1.08 : 1 / 1.08;
        zoomAt(event.clientX, event.clientY, zoom * factor);
    }, { passive: false });

    if (zoomSlider) {
        zoomSlider.addEventListener('input', function () {
            var rect = canvas.getBoundingClientRect();
            zoomDefault = false;
            zoomAt(rect.left + rect.width / 2, rect.top + rect.height / 2, Number(zoomSlider.value) || 1);
        });
    }

    function partSize(part, fallback) {
        var field = partField(part, 'size');
        var value = field ? Number(field.value) : fallback;
        return Math.max(16, Math.min(value || fallback, 200));
    }

    function lineupStarterGap() {
        var showNumbers = !!(numberBox && numberBox.checked);
        var nameSize = partSize('name', 48);
        var numberSize = partSize('number', nameSize);
        var captainSize = partSize('captain', nameSize);
        return Math.max(nameSize, showNumbers ? numberSize : 0, captainSize) * 1.15;
    }

    function subPreviewShift() {
        if (kind !== 'lineup' || !(subsBox && subsBox.checked) || !partField('subName', 'y') || !partField('name', 'y')) {
            return 0;
        }
        var gap = lineupStarterGap();
        var starterY = Number(partField('name', 'y').value) || 0;
        var storedY = Number(partField('subName', 'y').value) || 0;
        if (subShiftLocked) {
            return (liveStarterCount - lines.length) * gap;
        }
        var previewY = starterY + lines.length * gap;
        if (storedY < previewY + gap * 1.5) {
            return 0;
        }
        subShiftLocked = true;
        return (liveStarterCount - lines.length) * gap;
    }

    function placeDifferentSubs() {
        if (kind !== 'lineup' || !(subsBox && subsBox.checked)) {
            return;
        }
        var gap = lineupStarterGap();
        var starterY = Number(partField('name', 'y').value) || 0;
        var subY = Math.round(starterY + liveStarterCount * gap);
        var box = frameBox();
        var subSize = partSize('subName', partSize('name', 48));
        var subBlock = Math.max(subSize, (Math.max(subLines.length, 1) - 1) * gap + subSize);
        var previewY = starterY + lines.length * gap;
        if (previewY + subBlock > box[1] - 8) {
            var starterBlock = Math.max(partSize('name', 48), (Math.max(lines.length, 1) - 1) * gap + partSize('name', 48));
            var startY = centeredStart(box[1], starterBlock + gap + subBlock);
            var delta = startY - starterY;
            ['number', 'name', 'captain'].forEach(function (part) {
                var yFieldPart = partField(part, 'y');
                if (yFieldPart) {
                    yFieldPart.value = String(Math.round((Number(yFieldPart.value) || 0) + delta));
                }
            });
            starterY = startY;
            subY = Math.round(starterY + liveStarterCount * gap);
        }
        ['subNumber', 'subName', 'subCaptain'].forEach(function (part) {
            var yFieldPart = partField(part, 'y');
            if (yFieldPart) {
                yFieldPart.value = String(subY);
            }
        });
        subShiftLocked = true;
        if (selectedPart && selectedPart.indexOf('sub') === 0) {
            loadPartToToolbar(selectedPart);
        }
    }

    function setPartPlace(part, x, y) {
        var xPart = partField(part, 'x');
        var yPart = partField(part, 'y');
        var alignPart = partField(part, 'align');
        if (xPart) {
            xPart.value = String(Math.round(x));
        }
        if (yPart) {
            yPart.value = String(Math.round(y));
        }
        if (alignPart) {
            alignPart.value = 'left';
        }
    }

    function centeredStart(frameHeight, blockHeight) {
        var y = Math.round((frameHeight - blockHeight) / 2);
        if (y < 8) {
            y = 8;
        }
        if (y + blockHeight > frameHeight - 8) {
            y = Math.max(0, Math.round(frameHeight - blockHeight - 8));
        }
        return y;
    }

    function resetTextForFormat() {
        var box = frameBox();
        var left = Math.max(24, Math.round(box[0] * 0.06));
        alignField.value = 'left';
        if (scoreParts) {
            var sizes = styleParts.map(function (part) {
                return partSize(part, 108);
            });
            var blockParts = styleParts.filter(function (part) {
                return !((kind === 'pause' || kind === 'final') && part === 'minute');
            });
            var block = 0;
            blockParts.forEach(function (part, index) {
                var sizeValue = partSize(part, 108);
                block += index === blockParts.length - 1 ? sizeValue : sizeValue * 1.2;
            });
            var y = centeredStart(box[1], block);
            styleParts.forEach(function (part, index) {
                if (part === 'title') {
                    setPartPlace(part, Math.round(box[0] / 2), 56);
                    var titleAlign = partField('title', 'align');
                    if (titleAlign) {
                        titleAlign.value = 'center';
                    }
                    return;
                }
                if ((kind === 'pause' || kind === 'final') && part === 'minute') {
                    setPartPlace(part, left, y - Math.round(partSize('scorer', 108) * 1.2));
                    return;
                }
                if ((kind === 'pause' || kind === 'final') && part === 'scorer') {
                    setPartPlace(part, left + Math.round(partSize('minute', 108) * 2.4), y);
                    y += Math.round(sizes[index] * 1.2);
                    return;
                }
                setPartPlace(part, left, y);
                y += Math.round(sizes[index] * 1.2);
            });
        } else if (kind === 'lineup') {
            var showNumbers = !!(numberBox && numberBox.checked);
            var differentSubs = !!(subsBox && subsBox.checked);
            var nameSize = partSize('name', 108);
            var numberSize = partSize('number', nameSize);
            var captainSize = partSize('captain', nameSize);
            var subNameSize = partSize('subName', nameSize);
            var subNumberSize = partSize('subNumber', numberSize);
            var subCaptainSize = partSize('subCaptain', captainSize);
            var gap = Math.max(nameSize, showNumbers ? numberSize : 0, captainSize) * 1.15;
            var subGap = Math.max(subNameSize, showNumbers ? subNumberSize : 0, subCaptainSize) * 1.15;
            var nameX = showNumbers ? left + Math.round(nameSize * 1.7) : left;
            var captainX = left + Math.round(nameSize * 8.2);
            var subNameX = showNumbers ? left + Math.round(subNameSize * 1.7) : left;
            var subCaptainX = left + Math.round(subNameSize * 8.2);
            var startY;
            var subY;
            if (differentSubs) {
                var starterBlock = Math.max(nameSize, (Math.max(lines.length, 1) - 1) * gap + nameSize);
                var subBlock = Math.max(subNameSize, (Math.max(subLines.length, 1) - 1) * subGap + subNameSize);
                startY = centeredStart(box[1], starterBlock + gap + subBlock);
                subY = Math.round(startY + liveStarterCount * gap);
            } else {
                var previewSubs = !!(previewSubsBox && previewSubsBox.checked);
                var rows = Math.max(1, lines.length + (previewSubs ? subLines.length : 0));
                startY = centeredStart(box[1], (rows - 1) * gap + nameSize);
                subY = Math.round(startY + lines.length * gap);
            }
            setPartPlace('title', Math.round(box[0] / 2), 56);
            var titleAlign = partField('title', 'align');
            if (titleAlign) {
                titleAlign.value = 'center';
            }
            setPartPlace('number', left, startY);
            setPartPlace('name', nameX, startY);
            setPartPlace('captain', captainX, startY);
            setPartPlace('subNumber', left, subY);
            setPartPlace('subName', subNameX, subY);
            setPartPlace('subCaptain', subCaptainX, subY);
        } else {
            var chosen = Math.max(16, Math.min(Number(size.value) || 108, 200));
            xField.value = String(left);
            yField.value = String(centeredStart(box[1], Math.max(chosen, lines.length * chosen * 1.15)));
        }
        if (usesParts && selectedPart) {
            loadPartToToolbar(selectedPart);
        } else if (usesParts) {
            var lead = scoreParts ? 'score' : 'name';
            if (partField(lead, 'x')) {
                xField.value = partField(lead, 'x').value;
                yField.value = partField(lead, 'y').value;
            }
        }
    }

    if (formatSelect) {
        formatSelect.addEventListener('change', function () {
            var nextRatio = formatSelect.value || '9:16';
            if (nextRatio === ratioField.value) {
                return;
            }
            ratioField.value = nextRatio;
            resetTextForFormat();
            imageX = null;
            imageY = null;
            draw();
        });
    }

    form.querySelectorAll('[data-flag]').forEach(function (button) {
        button.addEventListener('click', function () {
            var name = button.getAttribute('data-flag');
            var field = form.querySelector('input[name="' + name + '"]');
            var on = field.value !== '1';
            field.value = on ? '1' : '0';
            button.classList.toggle('is-on', on);
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
            syncSelectedPart();
            draw();
        });
    });

    form.querySelectorAll('[data-align]').forEach(function (button) {
        button.addEventListener('click', function () {
            var nextAlign = button.getAttribute('data-align') || 'left';
            if (selectedPart === 'title' && textApi.titleLeftX && textApi.textWidth) {
                var titleStyle = readPart('title');
                var titleText = titlePreviewText();
                var titleSize = Math.max(16, Math.min(titleStyle.size || 108, 200)) * (canvas.width / 1080);
                var titleWidth = textApi.textWidth(ctx, titleText, titleStyle, titleSize);
                var titleLeft = textApi.titleLeftX(ctx, titleText, titleStyle, titleSize, titleStyle.x);
                var nextX = titleLeft;
                if (nextAlign === 'center') {
                    nextX = titleLeft + titleWidth / 2;
                } else if (nextAlign === 'right') {
                    nextX = titleLeft + titleWidth;
                }
                var xPart = partField('title', 'x');
                if (xPart) {
                    xPart.value = String(Math.round(nextX));
                }
                xField.value = String(Math.round(nextX));
            }
            alignField.value = nextAlign;
            form.querySelectorAll('[data-align]').forEach(function (other) {
                var on = other === button;
                other.classList.toggle('is-on', on);
                other.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            syncSelectedPart();
            draw();
        });
    });

    form.querySelectorAll('[data-part]').forEach(function (button) {
        button.addEventListener('click', function () {
            var part = button.getAttribute('data-part') || (kind === 'lineup' ? 'name' : 'score');
            if (selectedPart === part) {
                clearPartSelection();
            } else {
                loadPartToToolbar(part);
            }
            draw();
        });
    });

    if (titleTextField && titleHidden) {
        titleTextField.addEventListener('input', function () {
            titleHidden.value = titleTextField.value;
            draw();
        });
    }

    if (captainMarkBtn && captainMarkFile) {
        captainMarkBtn.addEventListener('click', function () {
            if (captainMarkUrl) {
                var data = new FormData();
                data.append('csrf', form.querySelector('input[name="csrf"]').value);
                data.append('kind', 'lineup');
                data.append('action', 'clear_captain_mark');
                fetch('/templates.php', {
                    method: 'POST',
                    body: data,
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'fetch' }
                }).then(function (response) {
                    return response.json().catch(function () {
                        return {};
                    }).then(function (body) {
                        if (!response.ok || !body.ok) {
                            throw new Error('captain mark clear failed');
                        }
                        setCaptainMark('');
                    });
                }).catch(function () {
                    showMarkResult(captainMarkBtn, false, true);
                });
                return;
            }
            captainMarkFile.click();
        });
        captainMarkFile.addEventListener('change', function () {
            var chosen = captainMarkFile.files && captainMarkFile.files[0];
            captainMarkFile.value = '';
            if (!chosen) {
                return;
            }
            var data = new FormData();
            data.append('csrf', form.querySelector('input[name="csrf"]').value);
            data.append('kind', 'lineup');
            data.append('action', 'save_captain_mark');
            data.append('captain_mark', chosen);
            fetch('/templates.php', {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'fetch' }
            }).then(function (response) {
                return response.json().catch(function () {
                    return {};
                }).then(function (body) {
                    if (!response.ok || !body.ok || !body.url) {
                        throw new Error('captain mark failed');
                    }
                    setCaptainMark(body.url);
                    showMarkResult(captainMarkBtn, true, true);
                });
            }).catch(function () {
                showMarkResult(captainMarkBtn, false, false);
            });
        });
    }

    if (fontFile) {
        fontFile.addEventListener('change', function () {
            var chosen = fontFile.files && fontFile.files[0];
            if (!chosen) {
                return;
            }
            var url = URL.createObjectURL(chosen);
            var face = new FontFace(customFamily, 'url("' + url + '")');
            face.load().then(function (loaded) {
                document.fonts.add(loaded);
                var option = font.querySelector('option[value="custom"]');
                if (!option) {
                    option = document.createElement('option');
                    option.value = 'custom';
                    option.textContent = customLabel;
                    font.appendChild(option);
                }
                font.value = 'custom';
                syncSelectedPart();
                draw();
            }).catch(function () {
            });
        });
    }

    if (testFile) {
        testFile.addEventListener('change', function () {
            loadPreviewImage(testFile.files && testFile.files[0]);
        });
    }
    if (testPick) {
        testPick.addEventListener('click', function (event) {
            if (!testPick.classList.contains('is-remove')) {
                return;
            }
            event.preventDefault();
            removeSavedTestImage();
        });
    }
    form.addEventListener('input', function (event) {
        markTouched();
        if (event.target === zoomSlider) {
            return;
        }
        syncSelectedPart();
        draw();
    });
    form.addEventListener('change', function (event) {
        markTouched();
        if (event.target === testFile || event.target === fontFile || event.target === zoomSlider) {
            return;
        }
        syncSelectedPart();
        syncNumberMarkTools();
        if (event.target === font && font.value !== 'custom') {
            document.fonts.load('48px "' + font.value + '"').then(draw).catch(draw);
            return;
        }
        draw();
    });
    form.addEventListener('submit', function () {
        syncSelectedPart();
    });
    function separateLineupNumber() {
        if (kind !== 'lineup' || !numberBox || !numberBox.checked) {
            return;
        }
        var numberX = Number(partField('number', 'x').value);
        var nameX = Number(partField('name', 'x').value);
        var numberSize = Number(partField('number', 'size').value) || 108;
        if (Math.abs(nameX - numberX) < 8) {
            partField('name', 'x').value = String(Math.round(numberX + numberSize * 1.7));
            if (selectedPart === 'name') {
                xField.value = partField('name', 'x').value;
            }
        }
        var subNumberField = partField('subNumber', 'x');
        var subNameField = partField('subName', 'x');
        if (subNumberField && subNameField) {
            var subNumberX = Number(subNumberField.value);
            var subNameX = Number(subNameField.value);
            var subNumberSize = Number(partField('subNumber', 'size').value) || numberSize;
            if (Math.abs(subNameX - subNumberX) < 8) {
                subNameField.value = String(Math.round(subNumberX + subNumberSize * 1.7));
                if (selectedPart === 'subName') {
                    xField.value = subNameField.value;
                }
            }
        }
    }

    if (subsBox && subParts) {
        subsBox.addEventListener('change', function () {
            subParts.hidden = !subsBox.checked;
            if (!subsBox.checked && selectedPart.indexOf('sub') === 0) {
                loadPartToToolbar('name');
            }
            if (subsBox.checked) {
                if (previewSubsBox) {
                    previewSubsBox.checked = true;
                }
                placeDifferentSubs();
            }
            draw();
            window.requestAnimationFrame(fitTemplatePartLabels);
        });
    }

    if (numberBox && hashBox) {
        numberBox.addEventListener('change', function () {
            hashBox.hidden = !numberBox.checked;
            syncNumberMarkTools();
            separateLineupNumber();
            draw();
        });
    }

    if (numberMarkBtn && numberMarkFile) {
        numberMarkBtn.addEventListener('click', function () {
            if (numberMarkUrl) {
                var data = new FormData();
                data.append('csrf', form.querySelector('input[name="csrf"]').value);
                data.append('kind', 'lineup');
                data.append('action', 'clear_number_mark');
                fetch('/templates.php', {
                    method: 'POST',
                    body: data,
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'fetch' }
                }).then(function (response) {
                    return response.json().catch(function () {
                        return {};
                    }).then(function (body) {
                        if (!response.ok || !body.ok) {
                            throw new Error('number mark clear failed');
                        }
                        setNumberMark('');
                    });
                }).catch(function () {
                    showMarkResult(numberMarkBtn, false, true);
                });
                return;
            }
            numberMarkFile.click();
        });
        numberMarkFile.addEventListener('change', function () {
            var chosen = numberMarkFile.files && numberMarkFile.files[0];
            numberMarkFile.value = '';
            if (!chosen) {
                return;
            }
            var data = new FormData();
            data.append('csrf', form.querySelector('input[name="csrf"]').value);
            data.append('kind', 'lineup');
            data.append('action', 'save_number_mark');
            data.append('number_mark', chosen);
            fetch('/templates.php', {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'fetch' }
            }).then(function (response) {
                return response.json().catch(function () {
                    return {};
                }).then(function (body) {
                    if (!response.ok || !body.ok || !body.url) {
                        throw new Error('number mark failed');
                    }
                    setNumberMark(body.url);
                    showMarkResult(numberMarkBtn, true, true);
                });
            }).catch(function () {
                showMarkResult(numberMarkBtn, false, false);
            });
        });
    }

    setTestState(!!saved);
    if (kind === 'lineup' && subsBox && subsBox.checked) {
        var storedSubY = Number(partField('subName', 'y') && partField('subName', 'y').value) || 0;
        if (storedSubY >= frameBox()[1] - 8 || (subPreviewShift() > 0 && storedSubY + partSize('subName', 48) > frameBox()[1])) {
            placeDifferentSubs();
        }
    }
    if (captainMarkUrl) {
        setCaptainMark(captainMarkUrl);
    }
    syncNumberMarkTools();
    if (numberMarkUrl) {
        setNumberMark(numberMarkUrl);
    }
    rememberBaseline();
    var previewSrc = canvas.getAttribute('data-src');
    if (previewSrc) {
        img.onload = function () {
            document.fonts.ready.then(function () {
                showImage();
                rememberBaseline();
            });
        };
        img.src = previewSrc;
    } else {
        document.fonts.ready.then(function () {
            draw();
            rememberBaseline();
        }).catch(function () {
            draw();
            rememberBaseline();
        });
    }
    form.querySelectorAll('.template-parts button').forEach(function (button) {
        button.addEventListener('click', function () {
            window.requestAnimationFrame(fitTemplatePartLabels);
        });
    });
});
fitTemplatePartLabels();
window.addEventListener('resize', fitTemplatePartLabels);
if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(fitTemplatePartLabels);
}
var templateBack = document.querySelector('.templates-page .text-back');
if (templateBack) {
    templateBack.addEventListener('click', function (event) {
        var dirty = (window.mcmTemplateLeave || []).filter(function (entry) {
            return entry.dirty();
        });
        if (!dirty.length) {
            return;
        }
        event.preventDefault();
        var i18n = window.MCM_I18N || {};
        window.mcmConfirmChoice(
            i18n.confirm_save_changes || 'Möchtest du die gemachten Änderungen speichern?',
            i18n.discard || 'Verwerfen',
            i18n.save || 'Speichern',
            function () {
                window.location.href = templateBack.getAttribute('href') || '/';
            },
            function () {
                function saveNext(index) {
                    if (index >= dirty.length) {
                        window.location.href = templateBack.getAttribute('href') || '/';
                        return;
                    }
                    dirty[index].sync();
                    var data = new FormData(dirty[index].form);
                    fetch('/templates.php', {
                        method: 'POST',
                        body: data,
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'fetch' }
                    }).then(function (response) {
                        return response.json().catch(function () {
                            return {};
                        }).then(function (body) {
                            if (!response.ok || !body.ok) {
                                throw new Error('save failed');
                            }
                            saveNext(index + 1);
                        });
                    }).catch(function () {
                    });
                }
                saveNext(0);
            },
            { save: true }
        );
    });
}
</script>
<?php
page_end('calendar');
