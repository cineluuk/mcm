<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';

$user = require_login();
$slug = club_slug((string) $user['club']);
$kinds = graphic_template_kinds();
$error = '';
$shownKind = (string) ($_GET['kind'] ?? '');
$shownFormat = graphic_format_key((string) ($_GET['format'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kind = (string) ($_POST['kind'] ?? '');
    if (isset($kinds[$kind])) {
        $shownKind = $kind;
        $shownFormat = graphic_format_key((string) ($_POST['ratio'] ?? '')) ?? graphic_active_format($slug, $kind);
        $_POST['ratio'] = $shownFormat;
        $storageSlug = graphic_format_storage_slug($slug, $kind, $shownFormat);
    }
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
    } elseif (in_array($_POST['action'] ?? '', ['clear_test', 'reset_template'], true)) {
        $cleared = $_POST['action'] === 'reset_template'
            ? reset_graphic_template($storageSlug, $kind, $shownFormat)
            : delete_graphic_template($storageSlug, $kind);
        if ($wantsJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(isset($cleared['error']) ? ['ok' => false, 'error' => $cleared['error']] : ['ok' => true], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (isset($cleared['error'])) {
            $error = (string) $cleared['error'];
        } else {
            header('Location: /templates.php?' . http_build_query(['kind' => $kind, 'format' => $shownFormat]), true, 302);
            exit;
        }
    } elseif (in_array($_POST['action'] ?? '', ['save_custom_font', 'clear_custom_font'], true)) {
        if ($_POST['action'] === 'save_custom_font') {
            $result = save_graphic_custom_font($storageSlug, $kind);
            if (!empty($result['saved'])) {
                $result['url'] = graphic_custom_font_url($storageSlug, $kind);
            }
        } else {
            $file = graphic_custom_font_file($storageSlug, $kind);
            $result = $file === null || @unlink($file) ? ['ok' => true] : ['error' => t('font_save_fail')];
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;
    } elseif (in_array((string) ($_POST['action'] ?? ''), ['save_captain_mark', 'save_sub_captain_mark'], true)) {
        $savedMark = $kind === 'lineup' ? save_graphic_captain_mark($storageSlug, $_POST['action'] === 'save_sub_captain_mark') : ['error' => t('captain_mark_fail')];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(isset($savedMark['error']) ? ['ok' => false, 'error' => $savedMark['error']] : ['ok' => true, 'url' => $savedMark['url']], JSON_UNESCAPED_UNICODE);
        exit;
    } elseif (in_array((string) ($_POST['action'] ?? ''), ['clear_captain_mark', 'clear_sub_captain_mark'], true)) {
        $clearedMark = $kind === 'lineup' ? delete_graphic_captain_mark($storageSlug, $_POST['action'] === 'clear_sub_captain_mark') : ['error' => t('captain_mark_fail')];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(isset($clearedMark['error']) ? ['ok' => false, 'error' => $clearedMark['error']] : ['ok' => true], JSON_UNESCAPED_UNICODE);
        exit;
    } elseif ((string) ($_POST['action'] ?? '') === 'save_number_mark') {
        $savedMark = $kind === 'lineup' ? save_graphic_number_mark($storageSlug) : ['error' => t('number_mark_fail')];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(isset($savedMark['error']) ? ['ok' => false, 'error' => $savedMark['error']] : ['ok' => true, 'url' => $savedMark['url']], JSON_UNESCAPED_UNICODE);
        exit;
    } elseif ((string) ($_POST['action'] ?? '') === 'clear_number_mark') {
        $clearedMark = $kind === 'lineup' ? delete_graphic_number_mark($storageSlug) : ['error' => t('number_mark_fail')];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(isset($clearedMark['error']) ? ['ok' => false, 'error' => $clearedMark['error']] : ['ok' => true], JSON_UNESCAPED_UNICODE);
        exit;
    } else {
        $previousStyle = graphic_text_style($slug, $kind, $shownFormat);
        $fontFile = save_graphic_custom_font($storageSlug, $kind);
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
        $style = isset($fontFile['error']) ? $fontFile : save_graphic_text_style($storageSlug, $kind, $previousStyle);
        if (!isset($style['error']) && !graphic_set_active_format($slug, $kind, $shownFormat)) {
            $style = ['error' => t('template_format_save_fail')];
        }
        if (isset($style['error'])) {
            $error = (string) $style['error'];
        } elseif ($wantsJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
            exit;
        } else {
            header('Location: /templates.php?' . http_build_query(['kind' => $kind, 'format' => $shownFormat, 'saved' => $kind]), true, 302);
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
    $format = ($shownKind === $kind ? $shownFormat : null) ?? graphic_active_format($slug, $kind);
    $storageSlug = graphic_format_storage_slug($slug, $kind, $format);
    $ownUrl = graphic_template_own_source_url($storageSlug, $kind);
    $url = graphic_template_source_url($storageSlug, $kind);
    $style = graphic_text_style($slug, $kind, $format);
    $frame = graphic_frame($style['ratio']);
    $hasOwnImage = $ownUrl !== null;
    $hasImage = $url !== null;
    $hasCustom = graphic_custom_font_file($storageSlug, $kind) !== null;
    $fontKey = (string) ($style['fontKey'] ?? $style['font']);
    ?>
    <section class="template-card">
        <h2><?= h($label) ?></h2>
        <?= graphic_font_face_css($storageSlug, $kind) ?>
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
                <input type="hidden" name="part[<?= h($partKey) ?>][outlineColor]" value="<?= h($partStyle['outlineColor'] ?? '') ?>">
                <input type="hidden" name="part[<?= h($partKey) ?>][outlineWidth]" value="<?= (int) ($partStyle['outlineWidth'] ?? 0) ?>">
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
            <div class="template-preview-zoom" hidden>
                <p class="template-slider-caption<?= $hasOwnImage ? '' : ' is-disabled' ?>"><?= h(t('preview_image_size')) ?></p>
                <label class="template-slider<?= $hasOwnImage ? '' : ' is-disabled' ?>">
                    <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><rect x="4" y="6" width="16" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"></rect><circle cx="9" cy="11" r="1.4" fill="currentColor"></circle><path d="M7 16l3.2-3.2 2.2 2.2L16 11l3 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                    <input class="template-zoom" type="range" min="0" max="100" step="1" value="50" aria-label="<?= h(t('preview_image_size')) ?>"<?= $hasOwnImage ? '' : ' disabled' ?>>
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="11" cy="11" r="6" fill="none" stroke="currentColor" stroke-width="1.8"></circle><path d="M16 16l4 4M11 8v6M8 11h6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"></path></svg>
                </label>
            </div>
            </div>
            <div class="template-preview">
            <div class="template-preview-frame" style="--template-width:<?= (int) $frame['width'] ?>;--template-height:<?= (int) $frame['height'] ?>">
            <canvas class="template-stage" width="<?= (int) $frame['width'] ?>" height="<?= (int) $frame['height'] ?>" data-kind="<?= h($kind) ?>" data-lines="<?= h(json_encode($samples[$kind], JSON_UNESCAPED_UNICODE)) ?>"<?= $kind === 'lineup' ? ' data-subs="' . h(json_encode([t('sample_sub_1'), t('sample_sub_2'), t('sample_sub_3'), t('sample_sub_4'), t('sample_sub_5'), t('sample_sub_6'), t('sample_sub_7'), t('sample_sub_8'), t('sample_sub_9')], JSON_UNESCAPED_UNICODE)) . '"' : '' ?><?= $kind === 'lineup' && !empty($style['captainMarkUrl']) ? ' data-captain-mark="' . h((string) $style['captainMarkUrl']) . '"' : '' ?><?= $kind === 'lineup' && !empty($style['subCaptainMarkUrl']) ? ' data-sub-captain-mark="' . h((string) $style['subCaptainMarkUrl']) . '"' : '' ?><?= $kind === 'lineup' && !empty($style['numberMarkUrl']) ? ' data-number-mark="' . h((string) $style['numberMarkUrl']) . '"' : '' ?> data-zoom="<?= h((string) $style['imageZoom']) ?>" data-image-x="<?= $style['imageX'] === null ? '' : h((string) $style['imageX']) ?>" data-image-y="<?= $style['imageY'] === null ? '' : h((string) $style['imageY']) ?>" data-font-family="<?= h(graphic_custom_font_family($storageSlug, $kind)) ?>" data-custom-label="<?= h(t('custom_font')) ?>"<?= $hasImage ? ' data-src="' . h($url) . '"' : '' ?><?= $hasOwnImage ? ' data-own-src="' . h((string) $ownUrl) . '"' : '' ?><?= (!$hasOwnImage && $hasImage) ? ' data-default-src="' . h($url) . '"' : '' ?>></canvas>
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
                    <textarea rows="2" maxlength="40" aria-label="<?= h(t('score_part_title')) ?>"><?= h((string) ($style['parts']['title']['text'] ?? '')) ?></textarea>
                </label>
                <?php elseif ($kind === 'pause' || $kind === 'final'): ?>
                <div class="template-parts is-scoreboard" role="group">
                    <button type="button" data-part="title" aria-pressed="false"><?= h(t('score_part_title')) ?></button>
                    <button type="button" class="is-on" data-part="score" aria-pressed="true"><?= h($kind === 'pause' ? t('halftime_score') : t('fulltime')) ?></button>
                    <button type="button" data-part="scorer" aria-pressed="false"><?= h(t('score_part_scorers')) ?></button>
                    <button type="button" data-part="minute" aria-pressed="false"><?= h(t('goal_part_minute')) ?></button>
                </div>
                <label class="template-title-text" hidden>
                    <textarea rows="2" maxlength="40" aria-label="<?= h(t('score_part_title')) ?>"><?= h((string) ($style['parts']['title']['text'] ?? '')) ?></textarea>
                </label>
                <?php elseif ($kind === 'lineup'): ?>
                <div class="template-parts is-scoreboard" role="group">
                    <button type="button" data-part="title" aria-pressed="false"><?= h(t('score_part_title')) ?></button>
                    <button type="button" data-part="number" aria-pressed="false"><?= h(t('lineup_part_number')) ?></button>
                    <button type="button" class="is-on" data-part="name" aria-pressed="true"><?= h(t('lineup_part_name')) ?></button>
                    <button type="button" data-part="captain" aria-pressed="false"><?= h(t('lineup_part_captain')) ?></button>
                </div>
                <label class="template-title-text" hidden>
                    <textarea rows="2" maxlength="40" aria-label="<?= h(t('score_part_title')) ?>"><?= h((string) ($style['parts']['title']['text'] ?? '')) ?></textarea>
                </label>
                <label class="lineup-check">
                    <input id="lineup-subs" name="different_subs" type="checkbox" value="1" aria-controls="lineup-sub-parts lineup-sub-layout"<?= !empty($style['differentSubs']) ? ' checked' : '' ?>>
                    <span><?= h(t('different_subs')) ?></span>
                </label>
                <div class="template-parts is-scoreboard" id="lineup-sub-parts" role="group" aria-label="<?= h(t('lineup_bench')) ?>"<?= empty($style['differentSubs']) ? ' hidden' : '' ?>>
                    <button type="button" data-part="subName" aria-pressed="false"><?= h(t('lineup_part_sub_name')) ?></button>
                    <button type="button" data-part="subNumber" aria-pressed="false"><?= h(t('lineup_part_sub_number')) ?></button>
                </div>
                <?php endif; ?>
                <p class="template-field-label"<?= $kind === 'lineup' ? ' data-lineup-style-label' : '' ?>><?= h($kind === 'lineup' ? t('lineup_part_name') : t('template_text')) ?></p>
                <div class="template-bar">
                    <select name="font" aria-label="<?= h(t('font')) ?>">
                        <?php foreach (graphic_text_fonts() as $fontValue => $fontLabel): ?>
                            <option value="<?= h($fontValue) ?>"<?= $fontKey === $fontValue ? ' selected' : '' ?>><?= h($fontLabel) ?></option>
                        <?php endforeach; ?>
                        <?php if ($hasCustom): ?>
                            <option value="custom"<?= $fontKey === 'custom' ? ' selected' : '' ?>><?= h(t('custom_font')) ?></option>
                        <?php endif; ?>
                    </select>
                    <label class="template-icon-btn template-font-picker" aria-label="<?= h(t('upload_font')) ?>">
                        <input class="template-font-file" name="custom_font" type="file" accept=".ttf,.otf,.woff,.woff2,font/ttf,font/otf,font/woff,font/woff2">
                        <span aria-hidden="true" data-font-feedback>Aa+</span>
                    </label>
                    <button class="template-icon-btn template-font-remove" type="button"<?= $hasCustom ? '' : ' hidden' ?>><?= h(t('remove_custom_font')) ?></button>
                    <input name="color" type="color" value="<?= h($style['color']) ?>" aria-label="<?= h(t('color')) ?>">
                    <input data-outline-color type="color" value="#000000" aria-label="<?= h(t('text_outline_color')) ?>" title="<?= h(t('text_outline_color')) ?>" hidden>
                </div>
                <div class="template-bar template-marks">
                    <button type="button" class="template-icon-btn<?= !empty($style['bold']) ? ' is-on' : '' ?>" data-flag="bold" aria-label="<?= h(t('bold')) ?>" aria-pressed="<?= !empty($style['bold']) ? 'true' : 'false' ?>">B</button>
                    <button type="button" class="template-icon-btn<?= !empty($style['italic']) ? ' is-on' : '' ?>" data-flag="italic" aria-label="<?= h(t('italic')) ?>" aria-pressed="<?= !empty($style['italic']) ? 'true' : 'false' ?>"><i>I</i></button>
                    <button type="button" class="template-icon-btn<?= !empty($style['underline']) ? ' is-on' : '' ?>" data-flag="underline" aria-label="<?= h(t('underline')) ?>" aria-pressed="<?= !empty($style['underline']) ? 'true' : 'false' ?>"><u>U</u></button>
                    <button type="button" class="template-icon-btn<?= !empty($style['uppercase']) ? ' is-on' : '' ?>" data-flag="uppercase" aria-label="<?= h(t('uppercase')) ?>" aria-pressed="<?= !empty($style['uppercase']) ? 'true' : 'false' ?>">AA</button>
                    <button type="button" class="template-icon-btn" data-outline-toggle aria-label="<?= h(t('text_outline')) ?>" title="<?= h(t('text_outline')) ?>" aria-pressed="false"><span class="template-outline-icon" aria-hidden="true">A</span></button>
                    <button type="button" class="template-icon-btn<?= $style['align'] === 'left' ? ' is-on' : '' ?>" data-align="left" aria-label="<?= h(t('align_left')) ?>" aria-pressed="<?= $style['align'] === 'left' ? 'true' : 'false' ?>">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M4 6h16M4 12h10M4 18h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path></svg>
                    </button>
                    <button type="button" class="template-icon-btn<?= $style['align'] === 'right' ? ' is-on' : '' ?>" data-align="right" aria-label="<?= h(t('align_right')) ?>" aria-pressed="<?= $style['align'] === 'right' ? 'true' : 'false' ?>">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M4 6h16M10 12h10M6 18h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path></svg>
                    </button>
                </div>
                <label class="template-slider">
                    <span aria-hidden="true">A</span>
                    <input name="size" type="range" min="16" max="<?= graphic_text_max_size('score', $kind) ?>" step="1" data-title-max="<?= graphic_text_max_size('title') ?>" data-score-max="<?= graphic_text_max_size('score', $kind) ?>" value="<?= (int) $style['size'] ?>" aria-label="<?= h(t('size')) ?>">
                    <span class="template-size-lg" aria-hidden="true">A</span>
                </label>
                <label class="template-slider template-outline-width" hidden>
                    <span><?= h(t('text_outline_width')) ?></span>
                    <input data-outline-width type="range" min="1" max="32" step="1">
                    <output data-outline-value></output>
                </label>
                <?php if ($kind === 'lineup'): ?>
                <div class="template-captain-mark" data-captain-tools="starter" hidden>
                    <button class="template-mark-btn template-captain-btn<?= empty($style['captainMarkUrl']) ? '' : ' is-remove' ?>" type="button" data-upload="<?= h(t('captain_mark_upload')) ?>" data-remove="<?= h(t('mark_remove')) ?>"><?= h(empty($style['captainMarkUrl']) ? t('captain_mark_upload') : t('mark_remove')) ?></button>
                    <input class="template-captain-file" type="file" accept="image/jpeg,image/png,image/webp" hidden aria-label="<?= h(t('captain_mark_upload')) ?>">
                    <p class="template-captain-hint"><?= h(t('captain_mark_size')) ?></p>
                </div>
                <div class="lineup-options">
                    <section class="lineup-settings">
                        <p class="lineup-settings-heading"><?= h(t('lineup_starters')) ?></p>
                        <p class="template-field-label"><?= h(t('lineup_arrangement')) ?></p>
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
                        <label class="template-lineup-control">
                            <span><?= h(t('lineup_list_spacing')) ?></span>
                            <input type="range" name="lineupSpacing" min="65" max="200" value="<?= (int) $style['lineupSpacing'] ?>">
                        </label>
                        <details class="lineup-number-options" id="lineup-number-options">
                            <summary><?= h(t('lineup_number_settings')) ?></summary>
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
                                <button class="template-mark-btn template-number-btn<?= empty($style['numberMarkUrl']) ? '' : ' is-remove' ?>" type="button" data-upload="<?= h(t('number_mark_upload')) ?>" data-remove="<?= h(t('number_mark_reset')) ?>"><?= h(empty($style['numberMarkUrl']) ? t('number_mark_upload') : t('number_mark_reset')) ?></button>
                                <input class="template-number-file" type="file" accept="image/jpeg,image/png,image/webp" hidden aria-label="<?= h(t('mark_upload')) ?>">
                                <p class="template-captain-hint"><?= h(t('number_mark_size')) ?></p>
                            </div>
                            <input type="hidden" name="lineupNumberOffset" value="<?= (int) $style['lineupNumberOffset'] ?>">
                        </details>
                    </section>
                    <section class="lineup-settings" id="lineup-sub-layout"<?= empty($style['differentSubs']) ? ' hidden' : '' ?>>
                        <input type="hidden" name="subLineupInlineEndX" value="<?= (int) $style['subLineupInlineEndX'] ?>">
                        <p class="lineup-settings-heading"><?= h(t('lineup_bench')) ?></p>
                        <p class="template-field-label"><?= h(t('lineup_arrangement')) ?></p>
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
                        <label class="template-lineup-control">
                            <span><?= h(t('lineup_list_spacing')) ?></span>
                            <input type="range" name="subLineupSpacing" min="65" max="200" value="<?= (int) $style['subLineupSpacing'] ?>">
                        </label>
                        <label class="template-lineup-control">
                            <span><?= h(t('lineup_part_number')) ?></span>
                            <select name="subNumberMode">
                                <option value="inherit"<?= $style['subNumberMode'] === 'inherit' ? ' selected' : '' ?>><?= h(t('sub_numbers_inherit')) ?></option>
                                <option value="show"<?= $style['subNumberMode'] === 'show' ? ' selected' : '' ?>><?= h(t('show_number')) ?></option>
                                <option value="hide"<?= $style['subNumberMode'] === 'hide' ? ' selected' : '' ?>><?= h(t('sub_numbers_hide')) ?></option>
                            </select>
                        </label>
                        <input type="hidden" name="subLineupNumberOffset" value="<?= (int) $style['subLineupNumberOffset'] ?>">
                        <div class="template-captain-mark" data-captain-tools="sub">
                            <button class="template-mark-btn template-captain-btn<?= empty($style['subCaptainMarkUrl']) ? '' : ' is-remove' ?>" type="button" data-upload="<?= h(t('sub_captain_mark_upload')) ?>" data-remove="<?= h(t('mark_remove')) ?>"><?= h(empty($style['subCaptainMarkUrl']) ? t('sub_captain_mark_upload') : t('mark_remove')) ?></button>
                            <input class="template-captain-file" type="file" accept="image/jpeg,image/png,image/webp" hidden aria-label="<?= h(t('sub_captain_mark_upload')) ?>">
                        </div>
                        <label class="template-lineup-control">
                            <span><?= h(t('sub_captain_mark_scale')) ?> <output id="lineup-sub-captain-scale"><?= (int) round(max(16, $style['parts']['subName']['size'] * $style['subCaptainScale'] / 100 * 1.04)) ?> px</output></span>
                            <input type="range" name="subCaptainScale" min="50" max="200" step="5" value="<?= (int) $style['subCaptainScale'] ?>">
                        </label>
                        <label class="lineup-check lineup-preview-subs-control">
                            <input id="lineup-preview-subs" type="checkbox" checked>
                            <span><?= h(t('preview_subs')) ?></span>
                        </label>
                    </section>
                </div>
                <?php endif; ?>
                <details class="template-sponsors">
                    <summary><?= h(t('sponsor_logos')) ?></summary>
                    <div class="template-sponsor-tabs" role="group" aria-label="<?= h(t('sponsor_logos')) ?>">
                        <?php for ($slot = 1; $slot <= 4; $slot++): ?>
                            <button type="button" class="template-icon-btn" data-sponsor-tab="<?= $slot ?>" aria-pressed="false"><?= h(t('sponsor_slot', ['n' => $slot])) ?></button>
                        <?php endfor; ?>
                    </div>
                    <?php for ($slot = 1; $slot <= 4; $slot++):
                        $logo = $style['sponsors'][$slot] ?? [];
                        $height = graphic_frame($format)['height'];
                    ?>
                    <div class="template-sponsor-panel" data-sponsor-slot="<?= $slot ?>" data-logo-url="<?= h($logo['url'] ?? '') ?>" hidden>
                        <input type="hidden" name="sponsor[<?= $slot ?>][x]" value="<?= (int) ($logo['x'] ?? 72 + ($slot - 1) * 210) ?>" data-logo-x>
                        <input type="hidden" name="sponsor[<?= $slot ?>][y]" value="<?= (int) ($logo['y'] ?? $height - 170) ?>" data-logo-y>
                        <input type="hidden" name="sponsor[<?= $slot ?>][remove]" value="0" data-logo-remove-value>
                        <div class="template-sponsor-actions">
                            <label class="file-pick">
                                <span class="file-pick-btn"><?= h(t('upload')) ?></span>
                                <input type="file" name="sponsor_file[<?= $slot ?>]" accept="image/png,image/jpeg,image/webp" aria-label="<?= h(t('sponsor_slot', ['n' => $slot]) . ' · ' . t('upload')) ?>">
                            </label>
                            <button type="button" class="template-icon-btn btn-danger" data-logo-remove<?= empty($logo['url']) ? ' hidden' : '' ?>><?= h(t('delete')) ?></button>
                        </div>
                        <label class="template-lineup-control">
                            <span><?= h(t('sponsor_width')) ?> <output data-logo-size-output></output></span>
                            <input type="range" name="sponsor[<?= $slot ?>][size]" min="24" max="480" step="1" value="<?= (int) ($logo['size'] ?? 144) ?>">
                        </label>
                    </div>
                    <?php endfor; ?>
                </details>
            </div>
            <div class="template-actions">
                <button class="btn" type="submit"><?= h(t('save')) ?></button>
                <button class="btn btn-quiet" type="button" data-reset-template data-confirm="<?= h(t('template_reset_confirm')) ?>"><?= h(t('template_reset')) ?></button>
            </div>
        </form>
    </section>
<?php endforeach; ?>
</div>
</div>
<script src="/js/graphic-text.js?v=23"></script>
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

var templateDrafts = new Map();

function initTemplateForm(form) {
    var canvas = form.querySelector('.template-stage');
    var tools = form.querySelector('.template-tools');
    var testFile = form.querySelector('.template-test-file');
    var testPick = form.querySelector('.template-test-pick');
    var previewUrl = '';
    var saved = canvas.getAttribute('data-own-src') || '';
    var defaultSrc = canvas.getAttribute('data-default-src') || '';
    var fontFile = form.querySelector('.template-font-file');
    var previewFontFace = null;
    var ratioField = form.querySelector('input[name="ratio"]');
    var font = form.querySelector('select[name="font"]');
    var color = form.elements.namedItem('color');
    var outlineColor = form.querySelector('[data-outline-color]');
    var outlineToggle = form.querySelector('[data-outline-toggle]');
    var outlineWidth = form.querySelector('[data-outline-width]');
    var outlineWidthRow = outlineWidth.closest('label');
    var outlineValue = form.querySelector('[data-outline-value]');
    var customOutlineWidth = 0;

    function syncOutlineWidth() {
        if (outlineWidthRow.hidden) {
            return;
        }
        var automaticWidth = Math.round(textApi.outlineWidth({}, Number(size.value)));
        outlineWidth.value = String(customOutlineWidth || automaticWidth);
        outlineValue.value = outlineWidth.value + ' px';
    }

    function setOutline(on) {
        outlineToggle.setAttribute('aria-pressed', on ? 'true' : 'false');
        outlineToggle.classList.toggle('is-on', on);
        outlineColor.hidden = !on;
        outlineWidthRow.hidden = !on;
        syncOutlineWidth();
    }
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
    function loadFormat(ratio, reset) {
        var currentKey = kind + ':' + ratioField.value;
        var nextKey = kind + ':' + ratio;
        var oldCard = form.closest('.template-card');

        function replaceCard(nextForm) {
            if (reset) {
                if (previewFontFace) {
                    document.fonts.delete(previewFontFace);
                }
                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                }
                sponsors.forEach(function (logo) {
                    if (logo.objectUrl) {
                        URL.revokeObjectURL(logo.objectUrl);
                    }
                });
                window.mcmTemplateLeave = window.mcmTemplateLeave.filter(function (entry) { return entry.form !== form; });
            } else {
                templateDrafts.set(currentKey, form);
            }
            oldCard.replaceWith(nextForm.closest('.template-card'));
            fitTemplatePartLabels();
        }

        var cached = !reset && templateDrafts.get(nextKey);
        if (cached) {
            templateDrafts.delete(nextKey);
            replaceCard(cached);
            window.mcmTemplateLeave.find(function (entry) { return entry.form === cached; }).redraw();
            return Promise.resolve();
        }

        var params = new URLSearchParams({ kind: kind, format: ratio });
        return fetch('/templates.php?' + params, { cache: 'no-store', credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('template request failed');
                }
                return response.text();
            }).then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var next = doc.querySelector('canvas[data-kind="' + kind + '"]');
                var nextForm = next && next.closest('.template-style');
                if (!nextForm || nextForm.elements.namedItem('ratio').value !== ratio) {
                    throw new Error('template format missing');
                }
                formatSelect.disabled = false;
                replaceCard(nextForm);
                initTemplateForm(nextForm);
                fitTemplatePartLabels();
            });
    }

    var resetButton = form.querySelector('[data-reset-template]');
    resetButton.addEventListener('click', function () {
        var i18n = window.MCM_I18N || {};
        window.mcmConfirmChoice(resetButton.dataset.confirm, i18n.cancel, resetButton.textContent.trim(), null, function () {
            var data = new FormData();
            data.append('csrf', form.elements.namedItem('csrf').value);
            data.append('kind', kind);
            data.append('ratio', ratioField.value);
            data.append('action', 'reset_template');
            window.mcmSaveProgress(resetButton, 0.08);
            fetch('/templates.php', {
                method: 'POST', body: data, credentials: 'same-origin',
                headers: { 'X-Requested-With': 'fetch' }
            }).then(function (response) {
                return response.json();
            }).then(function (body) {
                if (!body.ok) {
                    throw new Error('reset failed');
                }
                return loadFormat(ratioField.value, true);
            }).catch(function () {
                window.mcmSaveResult(resetButton, false);
            });
        });
    });
    var scoreParts = kind === 'goal' || kind === 'pause' || kind === 'final';
    var styleParts = (kind === 'pause' || kind === 'final' || kind === 'goal') ? ['title', 'score', 'scorer', 'minute'] : (kind === 'lineup' ? ['title', 'number', 'name', 'captain', 'subNumber', 'subName'] : []);
    var titleTextField = form.querySelector('.template-title-text textarea');
    var titleTextWrap = form.querySelector('.template-title-text');
    var titleHidden = form.querySelector('input[name="part[title][text]"]');
    var usesParts = styleParts.length > 0;
    var selectedPart = scoreParts ? 'score' : (kind === 'lineup' ? 'name' : '');
    var lines = JSON.parse(canvas.getAttribute('data-lines') || '[]');
    var subLines = JSON.parse(canvas.getAttribute('data-subs') || '[]');
    function loadPreviewFonts() {
        var sample = lines.concat(subLines, titlePreviewText(), '0123456789').join(' ');
        return Promise.all(styleParts.map(function (part) {
            return textApi.load(readPart(part), sample);
        }));
    }
    var customFamily = canvas.getAttribute('data-font-family') || 'MCM Club';
    var customLabel = canvas.getAttribute('data-custom-label') || 'Eigene Schrift';
    var numberBox = form.querySelector('#lineup-number');
    var hashBox = form.querySelector('#lineup-hash');
    var subsBox = form.querySelector('#lineup-subs');
    var subParts = form.querySelector('#lineup-sub-parts');
    var subLayoutPanel = form.querySelector('#lineup-sub-layout');
    var subInlineEnd = form.elements.namedItem('subLineupInlineEndX');
    var styleLabel = form.querySelector('[data-lineup-style-label]');
    var styleLabelDefault = styleLabel ? styleLabel.textContent : '';
    var numberOptions = form.querySelector('#lineup-number-options');
    var sampleNumbers = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11'];
    var sampleSubNumbers = ['12', '13', '14', '15', '16', '17', '18', '19', '20'];
    var previewSubsBox = form.querySelector('#lineup-preview-subs');
    var liveStarterCount = 11;
    var subShiftLocked = false;
    var ctx = canvas.getContext('2d');
    var img = new Image();
    var captainMarkTools = form.querySelector('[data-captain-tools="starter"]');
    var captainMark = null;
    var subCaptainMark = null;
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
        sponsors.forEach(function (logo) {
            var file = logo.file.files[0];
            parts.push(file ? file.name + ':' + file.lastModified + ':' + file.size : '');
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
        redraw: function () {
            loadPreviewFonts().then(draw);
        },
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
        sponsors.forEach(function (logo) {
            logo.file.value = '';
            logo.panel.dataset.logoUrl = logo.image ? logo.image.src : '';
            logo.removeValue.value = '0';
        });
        baseline = templateSnapshot();
        touched = false;
    });
    var markCheckIcon = '<svg class="shot-check" viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><circle cx="16" cy="16" r="13"></circle><path d="M9.5 16.5l4.2 4.2 8.8-9.2"></path></svg>';
    var markFailIcon = '<svg class="shot-fail" viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><circle cx="16" cy="16" r="13"></circle><path d="M11 11l10 10"></path><path d="M21 11L11 21"></path></svg>';

    function markError(button, message) {
        var note = button.parentNode.querySelector('.template-mark-error');
        if (!note) {
            note = document.createElement('p');
            note.className = 'form-error template-mark-error';
            note.setAttribute('role', 'alert');
            button.parentNode.appendChild(note);
        }
        note.textContent = message || '';
        note.hidden = !message;
    }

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
        if (hashBox) {
            hashBox.hidden = !numberBox.checked && !lineupNumbers(true);
        }
        var on = !!(numberBox && (numberBox.checked || lineupNumbers(true)) && hashField && hashField.value === 'custom');
        numberMarkTools.hidden = !on;
    }

    function syncCaptainMarkTools() {
        if (!captainMarkTools) {
            return;
        }
        captainMarkTools.hidden = selectedPart !== 'captain';
        var selectedButton = form.querySelector('[data-part="' + selectedPart + '"]');
        styleLabel.textContent = selectedButton ? selectedButton.textContent : styleLabelDefault;
    }
    var frames = {
        '9:16': [1080, 1920],
        '3:4': [1080, 1440],
        '1:1': [1080, 1080]
    };
    var zoom = Number(canvas.getAttribute('data-zoom')) || 1;
    var zoomDefault = canvas.getAttribute('data-image-x') === '' && canvas.getAttribute('data-image-y') === '';
    var imageX = canvas.getAttribute('data-image-x') === '' ? null : Number(canvas.getAttribute('data-image-x'));
    var imageY = canvas.getAttribute('data-image-y') === '' ? null : Number(canvas.getAttribute('data-image-y'));
    var textBox = null;
    var textBoxes = {};
    var pointers = {};
    var drag = null;
    var pinch = null;
    var textApi = window.mcmGraphicText;
    var sponsorPanel = form.querySelector('.template-sponsors');
    var selectedSponsor = null;
    var sponsors = Array.from(form.querySelectorAll('[data-sponsor-slot]')).map(function (panel) {
        return {
            panel: panel,
            tab: form.querySelector('[data-sponsor-tab="' + panel.dataset.sponsorSlot + '"]'),
            file: panel.querySelector('input[type="file"]'),
            x: panel.querySelector('[data-logo-x]'),
            y: panel.querySelector('[data-logo-y]'),
            size: panel.querySelector('input[type="range"]'),
            remove: panel.querySelector('[data-logo-remove]'),
            removeValue: panel.querySelector('[data-logo-remove-value]'),
            output: panel.querySelector('[data-logo-size-output]'),
            image: null,
            objectUrl: '',
            bounds: null
        };
    });

    function selectSponsor(logo) {
        selectedSponsor = logo;
        if (logo) {
            clearPartSelection();
            sponsorPanel.open = true;
        }
        sponsors.forEach(function (item) {
            var active = item === logo;
            item.panel.hidden = !active;
            item.tab.classList.toggle('is-on', active);
            item.tab.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    function drawSponsorPreview() {
        sponsors.forEach(function (logo) {
            logo.output.value = logo.size.value + ' px';
            logo.bounds = textApi.drawSponsor(ctx, logo.image, {
                x: logo.x.value,
                y: logo.y.value,
                size: logo.size.value
            });
        });
        if (selectedSponsor && selectedSponsor.bounds) {
            var box = selectedSponsor.bounds;
            ctx.strokeStyle = '#f5c400';
            ctx.lineWidth = 3;
            ctx.setLineDash([12, 8]);
            ctx.strokeRect(box.x, box.y, box.width, box.height);
            ctx.setLineDash([]);
        }
    }

    function setSponsorImage(logo, url) {
        logo.image = url ? new Image() : null;
        logo.size.disabled = !logo.image;
        logo.remove.hidden = !logo.image;
        logo.tab.classList.toggle('has-logo', !!logo.image);
        if (logo.image) {
            logo.image.onload = draw;
            logo.image.src = url;
        }
    }

    sponsors.forEach(function (logo) {
        setSponsorImage(logo, logo.panel.dataset.logoUrl);
        logo.tab.addEventListener('click', function () {
            selectSponsor(logo);
            draw();
        });
        logo.file.addEventListener('change', function () {
            if (!logo.file.files.length) {
                return;
            }
            if (logo.objectUrl) {
                URL.revokeObjectURL(logo.objectUrl);
            }
            logo.objectUrl = URL.createObjectURL(logo.file.files[0]);
            logo.removeValue.value = '0';
            setSponsorImage(logo, logo.objectUrl);
            markTouched();
            draw();
        });
        logo.remove.addEventListener('click', function () {
            if (logo.objectUrl) {
                URL.revokeObjectURL(logo.objectUrl);
                logo.objectUrl = '';
            }
            logo.file.value = '';
            logo.removeValue.value = logo.panel.dataset.logoUrl ? '1' : '0';
            setSponsorImage(logo, '');
            markTouched();
            draw();
        });
    });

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
            outlineColor: partField(part, 'outlineColor') ? partField(part, 'outlineColor').value : '',
            outlineWidth: Number(partField(part, 'outlineWidth')?.value) || 0,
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
        partField(part, 'outlineColor').value = outlineColor.hidden ? '' : outlineColor.value;
        partField(part, 'outlineWidth').value = customOutlineWidth;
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
        selectSponsor(null);
        selectedPart = part;
        size.disabled = false;
        if (stylePartField) {
            stylePartField.value = part;
        }
        if (goalPartField) {
            goalPartField.value = part;
        }
        if (kind === 'lineup' && part === 'subNumber' && !lineupNumbers(true)) {
            form.elements.namedItem('subNumberMode').value = 'show';
        }
        if (kind === 'lineup' && part === 'number') {
            numberOptions.open = true;
        }
        if (kind === 'lineup' && part === 'number' && numberBox && !numberBox.checked) {
            numberBox.checked = true;
            if (hashBox) {
                hashBox.hidden = false;
            }
            separateLineupNumber();
        }
        font.value = style.fontKey;
        color.value = style.color;
        outlineColor.value = style.outlineColor || '#000000';
        size.max = textSizeMax(part);
        size.value = String(style.size);
        customOutlineWidth = style.outlineWidth;
        setOutline(!!style.outlineColor);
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
        syncLineupOptions();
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
        size.disabled = true;
        outlineWidthRow.hidden = true;
        form.querySelectorAll('[data-part]').forEach(function (button) {
            button.classList.remove('is-on');
            button.setAttribute('aria-pressed', 'false');
        });
        syncCaptainMarkTools();
        syncTitleTextTools();
        syncLineupOptions();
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
                testFile.disabled = on && !!saved;
                testFile.setAttribute('aria-label', text);
            }
        }
        if (zoomSlider) {
            var zoomReady = on && img.naturalWidth > 0;
            zoomSlider.disabled = !zoomReady;
            zoomSlider.closest('.template-preview-zoom').hidden = !zoomReady;
            if (!zoomReady) {
                zoomSlider.value = '50';
            }
            var zoomWrap = zoomSlider.closest('.template-slider');
            var zoomCaption = zoomWrap ? zoomWrap.previousElementSibling : null;
            if (zoomWrap) {
                zoomWrap.classList.toggle('is-disabled', !zoomReady);
            }
            if (zoomCaption && zoomCaption.classList.contains('template-slider-caption')) {
                zoomCaption.classList.toggle('is-disabled', !zoomReady);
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
        zoomDefault = true;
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
        data.append('ratio', ratioField.value);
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

    function fitZoom() {
        var box = frameBox();
        var cover = coverScale();
        var contain = Math.min(box[0] / img.naturalWidth, box[1] / img.naturalHeight);
        return cover > 0 ? contain / cover : 1;
    }

    function applyDefaultZoom() {
        if (!zoomDefault || !img.naturalWidth) {
            return;
        }
        zoom = fitZoom();
    }

    function clampImage() {
        if (!img.naturalWidth) {
            return;
        }
        var box = frameBox();
        applyDefaultZoom();
        zoom = Math.max(0.05, fitZoom() / 2, Math.min(4, zoom));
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
            if (!zoomSlider.disabled && document.activeElement !== zoomSlider) {
                var fit = fitZoom();
                var min = Math.max(0.05, fit / 2);
                zoomSlider.value = String(zoom < fit
                    ? 50 * (zoom - min) / Math.max(0.001, fit - min)
                    : 50 + 50 * (zoom - fit) / (4 - fit));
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
        syncOutlineWidth();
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
                    var paintSize = Math.max(16, Math.min(style.size || 108, textSizeMax(part))) * scaleText;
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
                var captainPixels = Math.round(Math.max(16, partSize('subName', 48) * lineupSubCaptainScale() * 1.04)) + ' px';
                form.querySelector('#lineup-sub-captain-scale').value = captainPixels;
                form.elements.namedItem('subCaptainScale').setAttribute('aria-valuetext', captainPixels);
                var starterSpacing = lineupSpacing(false);
                var subSpacing = lineupSpacing(true);
                var starterOffset = lineupNumberOffset(false);
                var subOffset = lineupNumberOffset(true);
                var subNumbers = lineupNumbers(true);
                var previewSubs = differentSubs ? previewSubsBox.checked : previewSharedSubs();
                var inlineLayout = lineupIsInline(false);
                var subInlineLayout = lineupIsInline(true);
                function lineupRows(groupLines, numbers, captainIndex) {
                    return groupLines.map(function (line, index) {
                        return {
                            name: line,
                            number: numbers[index] || String(index + 1),
                            captain: index === captainIndex
                        };
                    });
                }
                function drawLineupInlineGroup(groupLines, numbers, numberKey, nameKey, captainIndex, yShift, showNumbers, spacing) {
                    var numberStyle = readPart(numberKey);
                    var nameStyle = readPart(nameKey);
                    var benchStyle = nameKey === 'subName';
                    var captainStyle = benchStyle ? nameStyle : readPart('captain');
                    var mark = benchStyle && subCaptainMark ? subCaptainMark : captainMark;
                    var numberSize = Math.max(16, Math.min(numberStyle.size || 108, 200)) * scaleText;
                    var nameSize = Math.max(16, Math.min(nameStyle.size || 108, 200)) * scaleText;
                    var captainSize = benchStyle ? nameSize * lineupSubCaptainScale() : Math.max(16, Math.min(captainStyle.size || 108, 200)) * scaleText;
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
                        spacing: spacing,
                        withHash: withHash,
                        numberMark: customNumberMark,
                        captainMark: mark,
                        x: startX,
                        y: startY,
                        maxX: benchStyle && nameStyle.align !== 'left' ? Number(subInlineEnd.value) : canvas.width - 24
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
                    if (!benchStyle && captainIndex >= 0) {
                        textBoxes.captain = box;
                    }
                    return drawn;
                }
                function drawLineupGroup(groupLines, numbers, numberKey, nameKey, captainIndex, yShift, showNumbers, spacing, numberOffset) {
                    var numberStyle = readPart(numberKey);
                    var nameStyle = readPart(nameKey);
                    var benchStyle = nameKey === 'subName';
                    var captainStyle = benchStyle ? nameStyle : readPart('captain');
                    var mark = benchStyle && subCaptainMark ? subCaptainMark : captainMark;
                    var numberSize = Math.max(16, Math.min(numberStyle.size || 108, 200)) * scaleText;
                    var nameSize = Math.max(16, Math.min(nameStyle.size || 108, 200)) * scaleText;
                    var captainSize = benchStyle ? nameSize * lineupSubCaptainScale() : Math.max(16, Math.min(captainStyle.size || 108, 200)) * scaleText;
                    var gap = textApi.lineupRowStep(nameSize, numberSize, captainSize, showNumbers, spacing);
                    var shift = yShift || 0;
                    var numberY = numberStyle.y - shift;
                    var numberX = textApi.lineupNumberX(numberStyle.x, nameStyle.x, numberOffset, canvas.width);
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
                                ? textApi.drawNumber(ctx, numbers[index] || String(index + 1), numberX, numberY + row, numberStyle, numberSize, withHash, customNumberMark, numberColumn)
                                : textApi.drawLines(ctx, [(withHash ? '#' : '') + (numbers[index] || String(index + 1))], numberX, numberY + row, numberStyle, numberSize);
                            if (!numberBoxDrawn) {
                                numberBoxDrawn = {
                                    x: numberX - 18,
                                    y: numberY - 18,
                                    width: drawnNumber.widest + 36,
                                    height: drawnNumber.height + 36
                                };
                            } else {
                                numberBoxDrawn.width = Math.max(numberBoxDrawn.width, drawnNumber.widest + 36);
                                numberBoxDrawn.height = (numberY + row + drawnNumber.height + 18) - numberBoxDrawn.y;
                            }
                        }
                        var drawnName = textApi.drawLineupName(ctx, line, nameStyle.x, nameY + row, nameStyle, nameSize);
                        if (!nameBoxDrawn) {
                            nameBoxDrawn = {
                                x: drawnName.x - 18,
                                y: nameY - 18,
                                width: drawnName.widest + 36,
                                height: drawnName.height + 36
                            };
                        } else {
                            var right = Math.max(nameBoxDrawn.x + nameBoxDrawn.width, drawnName.x + drawnName.widest + 18);
                            nameBoxDrawn.x = Math.min(nameBoxDrawn.x, drawnName.x - 18);
                            nameBoxDrawn.width = right - nameBoxDrawn.x;
                            nameBoxDrawn.height = (nameY + row + drawnName.height + 18) - nameBoxDrawn.y;
                        }
                        if (index === captainIndex) {
                            if (benchStyle) {
                                textApi.drawLineupAttachedCaptain(ctx, drawnName, nameY + row, nameStyle, captainSize, mark);
                            } else {
                                var captainX = textApi.captainDrawX(ctx, {
                                    name: line,
                                    nameStyle: nameStyle,
                                    nameSize: nameSize,
                                    nameX: drawnName.x,
                                    captainX: captainStyle.x,
                                    sampleName: lines[0],
                                    showNumbers: showNumbers,
                                    number: numbers[index],
                                    numberStyle: numberStyle,
                                    numberSize: numberSize,
                                    numberX: numberX,
                                    sampleNumber: '1',
                                    withHash: withHash,
                                    numberMark: customNumberMark,
                                    numberColumnWidth: numberColumn
                                });
                                var markSize = Math.max(16, captainSize * 1.04);
                                captainX = Math.max(0, Math.min(canvas.width - markSize, captainX));
                                var drawnCaptain = textApi.drawCaptain(ctx, captainX, captainY + row, captainStyle, captainSize, mark);
                                captainBoxDrawn = {
                                    x: captainX - 18,
                                    y: captainY + row - 18,
                                    width: drawnCaptain.width + 36,
                                    height: drawnCaptain.height + 36
                                };
                            }
                        }
                    });
                    if (numberBoxDrawn) {
                        textBoxes[numberKey] = numberBoxDrawn;
                    }
                    if (nameBoxDrawn) {
                        textBoxes[nameKey] = nameBoxDrawn;
                    }
                    if (captainBoxDrawn) {
                        textBoxes.captain = captainBoxDrawn;
                    }
                    return {
                        y: nameY,
                        height: Math.max(nameSize, showNumbers ? numberSize : 0, captainSize) + Math.max(0, groupLines.length - 1) * gap
                    };
                }
                var titleStyle = readPart('title');
                var titleSize = Math.max(16, Math.min(titleStyle.size || 108, Number(size.dataset.titleMax))) * scaleText;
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
                var previewBenchCaptain = differentSubs && selectedPart.indexOf('sub') === 0;
                function drawStarterBlock() {
                    var captainIndex = previewBenchCaptain ? -1 : 0;
                    return inlineLayout
                        ? drawLineupInlineGroup(lines, sampleNumbers, 'number', 'name', captainIndex, 0, showNumbers, starterSpacing)
                        : drawLineupGroup(lines, sampleNumbers, 'number', 'name', captainIndex, 0, showNumbers, starterSpacing, starterOffset);
                }
                function drawSubBlock(useSubStyles, yShift) {
                    var numberKey = useSubStyles ? 'subNumber' : 'number';
                    var nameKey = useSubStyles ? 'subName' : 'name';
                    var captainIndex = previewBenchCaptain ? 0 : -1;
                    if (subInlineLayout) {
                        drawLineupInlineGroup(subLines, sampleSubNumbers, numberKey, nameKey, captainIndex, yShift, subNumbers, subSpacing);
                    } else {
                        drawLineupGroup(subLines, sampleSubNumbers, numberKey, nameKey, captainIndex, yShift, subNumbers, subSpacing, subOffset);
                    }
                }
                if (!previewSubs) {
                    drawStarterBlock();
                } else if (differentSubs) {
                    drawStarterBlock();
                    drawSubBlock(true, subPreviewShift());
                } else if (subInlineLayout || inlineLayout !== subInlineLayout || showNumbers !== subNumbers
                    || starterSpacing !== subSpacing || starterOffset !== subOffset) {
                    var starter = drawStarterBlock();
                    var subY = starter.y + (lines.length ? starter.height + partSize('name', 48) * (subInlineLayout ? 1.15 : 0.15) : 0);
                    drawSubBlock(false, readPart('name').y - subY);
                } else {
                    drawLineupGroup(lines.concat(subLines), sampleNumbers.concat(sampleSubNumbers), 'number', 'name', 0, 0, showNumbers, starterSpacing, starterOffset);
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
            drawSponsorPreview();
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
        var sponsor = sponsors.slice().reverse().find(function (logo) {
            return boxHit(logo.bounds, point);
        });
        if (sponsor) {
            selectSponsor(sponsor);
            drag = { mode: 'sponsor', logo: sponsor, x: event.clientX, y: event.clientY, textX: Number(sponsor.x.value), textY: Number(sponsor.y.value) };
            draw();
            return;
        }
        selectSponsor(null);
        var hit = hitPart(point);
        if (usesParts && hit !== '') {
            loadPartToToolbar(hit);
        } else if (usesParts) {
            clearPartSelection();
        }
        var spot = usesParts && selectedPart ? readPart(selectedPart) : textPlace();
        var inlineSubNumber = hit === 'subName' && lineupIsInline(true) ? partField('subNumber', 'x') : null;
        drag = {
            mode: hit !== '' ? 'text' : 'image',
            part: usesParts ? selectedPart : '',
            x: event.clientX,
            y: event.clientY,
            textX: spot.x,
            textY: spot.y,
            inlineSubNumberX: inlineSubNumber ? Number(inlineSubNumber.value) : null,
            inlineSubEndX: inlineSubNumber && spot.align !== 'left' ? Number(subInlineEnd.value) : null,
            imageX: imageX,
            imageY: imageY
        };
        draw();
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
        if (drag.mode === 'sponsor') {
            var logo = drag.logo;
            logo.x.value = String(Math.round(Math.max(0, Math.min(box[0] - logo.bounds.width, drag.textX + moveX))));
            logo.y.value = String(Math.round(Math.max(0, Math.min(box[1] - logo.bounds.height, drag.textY + moveY))));
            markTouched();
        } else if (drag.mode === 'text') {
            if (drag.part === 'subName') {
                markTouched();
            }
            if (drag.inlineSubEndX !== null) {
                moveX = Math.min(moveX, box[0] - drag.inlineSubEndX);
                subInlineEnd.value = String(Math.round(Math.max(24, drag.inlineSubEndX + moveX)));
            }
            var nextX = String(Math.round(Math.max(0, Math.min(box[0], drag.textX + moveX))));
            var nextY = String(Math.round(Math.max(0, Math.min(box[1], drag.textY + moveY))));
            xField.value = nextX;
            yField.value = nextY;
            if (usesParts && partField(drag.part || selectedPart, 'x')) {
                partField(drag.part || selectedPart, 'x').value = nextX;
                partField(drag.part || selectedPart, 'y').value = nextY;
            }
            if (drag.inlineSubNumberX !== null) {
                var shiftX = Number(nextX) - drag.textX;
                partField('subNumber', 'x').value = String(Math.max(0, Math.min(box[0], drag.inlineSubNumberX + shiftX)));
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
            var value = Number(zoomSlider.value);
            var fit = fitZoom();
            var min = Math.max(0.05, fit / 2);
            var next = value <= 50 ? min + (fit - min) * value / 50 : fit + (4 - fit) * (value - 50) / 50;
            zoomAt(rect.left + rect.width / 2, rect.top + rect.height / 2, next);
        });
    }

    function textSizeMax(part) {
        if (part === 'title') {
            return Number(size.dataset.titleMax);
        }
        return part === 'score' ? Number(size.dataset.scoreMax) : 200;
    }

    function partSize(part, fallback) {
        var field = partField(part, 'size');
        var value = field ? Number(field.value) : fallback;
        return Math.max(16, Math.min(value || fallback, textSizeMax(part)));
    }

    function lineupIsInline(subs) {
        return form.elements.namedItem(subs ? 'sub_lineup_layout' : 'lineup_layout').value === 'inline';
    }

    function syncLineupOptions() {
        if (!subsBox) {
            return;
        }
        var separate = subsBox.checked;
        subParts.hidden = !separate;
        subLayoutPanel.hidden = !separate;
    }

    function lineupSubCaptainScale() {
        return Number(form.elements.namedItem('subCaptainScale').value) / 100;
    }

    function lineupSpacing(subs) {
        return Number(form.elements.namedItem(subs ? 'subLineupSpacing' : 'lineupSpacing').value) || 100;
    }

    function lineupNumberOffset(subs) {
        return Number(form.elements.namedItem(subs ? 'subLineupNumberOffset' : 'lineupNumberOffset').value) || 0;
    }

    function lineupNumbers(subs) {
        var mode = subs ? form.elements.namedItem('subNumberMode').value : 'inherit';
        return mode === 'show' || (mode !== 'hide' && numberBox.checked);
    }

    function previewSharedSubs() {
        return lineupIsInline(true) || lineupNumbers(false) !== lineupNumbers(true)
            || lineupSpacing(false) !== lineupSpacing(true) || lineupNumberOffset(false) !== lineupNumberOffset(true);
    }

    function lineupStarterGap() {
        var showNumbers = !!(numberBox && numberBox.checked);
        var nameSize = partSize('name', 48);
        var numberSize = partSize('number', nameSize);
        var captainSize = partSize('captain', nameSize);
        return textApi.lineupRowStep(nameSize, numberSize, captainSize, showNumbers, lineupSpacing(false));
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
        ['subNumber', 'subName'].forEach(function (part) {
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

    formatSelect.addEventListener('change', function () {
        var nextRatio = formatSelect.value;
        if (nextRatio === ratioField.value) {
            return;
        }
        formatSelect.value = ratioField.value;
        if (resetButton.disabled || form.querySelector('button[type="submit"].is-saving')) {
            return;
        }
        formatSelect.disabled = true;
        loadFormat(nextRatio).catch(function () {
            window.mcmSaveResult(form.querySelector('button[type="submit"]'), false);
        }).finally(function () {
            formatSelect.disabled = false;
        });
    });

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

    outlineToggle.addEventListener('click', function () {
        if (!selectedPart) {
            loadPartToToolbar(stylePartField.value);
        }
        setOutline(outlineColor.hidden);
        markTouched();
        draw();
    });

    outlineWidth.addEventListener('input', function () {
        customOutlineWidth = Number(outlineWidth.value);
    });

    form.querySelectorAll('[data-align]').forEach(function (button) {
        button.addEventListener('click', function () {
            var nextAlign = button.getAttribute('data-align') || 'left';
            if (selectedPart === 'title' && textApi.titleLeftX && textApi.textWidth) {
                var titleStyle = readPart('title');
                var titleText = titlePreviewText();
                var titleSize = Math.max(16, Math.min(titleStyle.size || 108, Number(size.dataset.titleMax))) * (canvas.width / 1080);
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
            if (selectedPart === part && kind !== 'lineup') {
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

    function initCaptainUpload(container, substitute) {
        var button = container.querySelector('.template-captain-btn');
        var field = container.querySelector('.template-captain-file');
        var attribute = substitute ? 'data-sub-captain-mark' : 'data-captain-mark';
        var url = canvas.getAttribute(attribute) || '';
        var actionSuffix = substitute ? 'sub_captain_mark' : 'captain_mark';

        function loadMark(nextUrl) {
            url = nextUrl;
            setMarkButton(button, !!url);
            button.setAttribute('data-mode', url ? 'remove' : 'upload');
            var image = url ? new Image() : null;
            if (substitute) {
                subCaptainMark = image;
            } else {
                captainMark = image;
            }
            if (image) {
                canvas.setAttribute(attribute, url);
                image.onload = draw;
                image.src = url;
            } else {
                canvas.removeAttribute(attribute);
                draw();
            }
        }

        function updateMark(file) {
            var data = new FormData();
            data.append('csrf', form.elements.namedItem('csrf').value);
            data.append('kind', 'lineup');
            data.append('ratio', ratioField.value);
            data.append('action', (file ? 'save_' : 'clear_') + actionSuffix);
            if (file) {
                data.append('captain_mark', file);
            }
            button.disabled = true;
            fetch('/templates.php', {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'fetch' }
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('captain mark request failed');
                }
                return response.json();
            }).then(function (body) {
                if (!body.ok || (file && !body.url)) {
                    throw new Error(body.error || '');
                }
                markError(button, '');
                loadMark(body.url || '');
                showMarkResult(button, true, !!url);
            }).catch(function (error) {
                markError(button, error.message);
                showMarkResult(button, false, !!url);
            });
        }

        button.addEventListener('click', function () {
            if (url) {
                updateMark(null);
            } else {
                field.click();
            }
        });
        field.addEventListener('change', function () {
            var file = field.files[0];
            if (file) {
                updateMark(file);
                field.value = '';
            }
        });
        if (url) {
            loadMark(url);
        }
    }
    if (captainMarkTools) {
        initCaptainUpload(captainMarkTools, false);
        initCaptainUpload(form.querySelector('[data-captain-tools="sub"]'), true);
    }

    var fontPicker = form.querySelector('.template-font-picker');
    var fontFeedback = fontPicker.querySelector('[data-font-feedback]');
    var fontRemove = form.querySelector('.template-font-remove');
    var fontTimer = 0;

    function fontResult(ok) {
        clearTimeout(fontTimer);
        fontPicker.classList.remove('is-saving', 'is-saved', 'is-failed');
        fontPicker.classList.add(ok ? 'is-saved' : 'is-failed');
        fontFeedback.innerHTML = ok ? markCheckIcon : markFailIcon;
        fontTimer = setTimeout(function () {
            fontPicker.classList.remove('is-saved', 'is-failed');
            fontFeedback.textContent = 'Aa+';
        }, 4000);
    }

    async function updateCustomFont(file) {
        var body = new FormData();
        body.set('csrf', form.elements.namedItem('csrf').value);
        body.set('kind', kind);
        body.set('ratio', ratioField.value);
        body.set('action', file ? 'save_custom_font' : 'clear_custom_font');
        if (file) {
            body.set('custom_font', file);
        }
        var save = form.querySelector('button[type="submit"]');
        fontPicker.classList.add('is-saving');
        fontRemove.disabled = true;
        formatSelect.disabled = true;
        fontFile.disabled = true;
        save.disabled = true;
        try {
            var loaded = null;
            if (file) {
                loaded = await new FontFace(customFamily, await file.arrayBuffer()).load();
            }
            var response = await fetch('/templates.php', {
                method: 'POST', body: body, headers: { 'X-Requested-With': 'fetch' }
            });
            var result = await response.json();
            if (!response.ok || !result.ok || (file && !result.url)) {
                throw new Error(result.error || 'font');
            }
            if (previewFontFace) {
                document.fonts.delete(previewFontFace);
            }
            previewFontFace = loaded;
            var option = font.querySelector('option[value="custom"]');
            if (loaded) {
                document.fonts.add(loaded);
                if (!option) {
                    font.add(new Option(customLabel, 'custom'));
                }
                if (!selectedPart && stylePartField) {
                    loadPartToToolbar(stylePartField.value);
                }
                font.value = 'custom';
                syncSelectedPart();
            } else if (option) {
                option.remove();
                var fallback = font.options[0].value;
                styleParts.forEach(function (part) {
                    var field = partField(part, 'font');
                    if (field.value === 'custom') {
                        field.value = fallback;
                    }
                });
                if (selectedPart) {
                    font.value = partField(selectedPart, 'font').value;
                }
            }
            fontRemove.hidden = !loaded;
            markTouched();
            draw();
            fontResult(true);
        } catch (error) {
            fontResult(false);
        } finally {
            fontRemove.disabled = false;
            formatSelect.disabled = false;
            fontFile.disabled = false;
            save.disabled = false;
        }
    }

    fontFile.addEventListener('change', function () {
        var chosen = fontFile.files[0];
        fontFile.value = '';
        if (chosen) {
            updateCustomFont(chosen);
        }
    });
    fontRemove.addEventListener('click', function () { updateCustomFont(null); });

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
        if (previewSubsBox && /^(sub_lineup_layout|subLineupSpacing|subLineupNumberOffset|subNumberMode)$/.test(event.target.name)) {
            previewSubsBox.checked = true;
        }
        if (event.target.name === 'subCaptainScale') {
            previewSubsBox.checked = true;
            if (selectedPart.indexOf('sub') !== 0) {
                loadPartToToolbar('subName');
            }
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
        syncLineupOptions();
        if (event.target === font) {
            loadPreviewFonts().then(draw);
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

    if (subsBox) {
        var benchPlaced = subsBox.checked;
        subsBox.addEventListener('change', function () {
            if (subsBox.checked) {
                previewSubsBox.checked = true;
                if (!benchPlaced) {
                    placeDifferentSubs();
                    benchPlaced = true;
                }
                loadPartToToolbar('subName');
            } else if (selectedPart.indexOf('sub') === 0) {
                loadPartToToolbar('name');
            }
            syncLineupOptions();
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
                numberMarkBtn.disabled = true;
                var data = new FormData();
                data.append('csrf', form.querySelector('input[name="csrf"]').value);
                data.append('kind', 'lineup');
                data.append('ratio', ratioField.value);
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
                        showMarkResult(numberMarkBtn, true, false);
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
            if (!chosen) {
                return;
            }
            var data = new FormData();
            data.append('csrf', form.querySelector('input[name="csrf"]').value);
            data.append('kind', 'lineup');
            data.append('ratio', ratioField.value);
            data.append('action', 'save_number_mark');
            data.append('number_mark', chosen);
            numberMarkFile.value = '';
            numberMarkBtn.disabled = true;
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
                    markError(numberMarkBtn, '');
                    setNumberMark(body.url);
                    showMarkResult(numberMarkBtn, true, true);
                });
            }).catch(function (error) {
                markError(numberMarkBtn, error.message);
                showMarkResult(numberMarkBtn, false, !!numberMarkUrl);
            });
        });
    }

    var initialStyle = readPart(selectedPart);
    customOutlineWidth = initialStyle.outlineWidth;
    outlineColor.value = initialStyle.outlineColor || '#000000';
    setOutline(!!initialStyle.outlineColor);
    setTestState(!!saved);
    if (kind === 'lineup' && subsBox && subsBox.checked) {
        var storedSubY = Number(partField('subName', 'y') && partField('subName', 'y').value) || 0;
        if (storedSubY >= frameBox()[1] - 8 || (subPreviewShift() > 0 && storedSubY + partSize('subName', 48) > frameBox()[1])) {
            placeDifferentSubs();
        }
    }
    syncLineupOptions();
    syncNumberMarkTools();
    if (numberMarkUrl) {
        setNumberMark(numberMarkUrl);
    }
    rememberBaseline();
    var previewSrc = canvas.getAttribute('data-src');
    if (previewSrc) {
        img.onload = function () {
            loadPreviewFonts().then(function () {
                showImage();
                rememberBaseline();
            });
        };
        img.src = previewSrc;
    } else {
        loadPreviewFonts().then(function () {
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
}
document.querySelectorAll('.template-style').forEach(initTemplateForm);
fitTemplatePartLabels();
window.addEventListener('resize', fitTemplatePartLabels);
if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(fitTemplatePartLabels);
}
var templateBack = document.querySelector('.templates-page .text-back');
if (templateBack) {
    templateBack.addEventListener('click', function (event) {
        if (templateBack.getAttribute('aria-busy') === 'true') {
            event.preventDefault();
            return;
        }
        var dirty = (window.mcmTemplateLeave || []).filter(function (entry) {
            return entry.dirty();
        });
        // Persist hidden format drafts first so the visible format is saved last.
        dirty.sort(function (a, b) { return Number(a.form.isConnected) - Number(b.form.isConnected); });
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
            async function () {
                var errors = [];
                var href = templateBack.href;
                var feedback = document.getElementById('template-batch-error');
                if (!feedback) {
                    feedback = document.createElement('p');
                    feedback.id = 'template-batch-error';
                    feedback.className = 'form-error';
                    feedback.setAttribute('role', 'alert');
                    document.querySelector('.template-grid').before(feedback);
                }
                feedback.hidden = true;
                templateBack.setAttribute('aria-busy', 'true');
                var cards = Array.from(document.querySelectorAll('.template-card'));
                cards.forEach(function (card) { card.inert = true; });
                for (var entry of dirty) {
                    var pendingForm = entry.form;
                    var submit = pendingForm.querySelector('button[type="submit"]');
                    try {
                        entry.sync();
                        var data = new FormData(pendingForm);
                        window.mcmSaveProgress(submit, 0.08);
                        var response = await fetch('/templates.php', {
                            method: 'POST',
                            body: data,
                            credentials: 'same-origin',
                            headers: { 'X-Requested-With': 'fetch' }
                        });
                        var body = await response.json();
                        if (!response.ok || !body.ok) {
                            throw new Error(body.error || i18n.not_saved);
                        }
                        pendingForm.dispatchEvent(new CustomEvent('mcm-saved'));
                        window.mcmSaveResult(submit, true);
                    } catch (error) {
                        var title = pendingForm.closest('.template-card').querySelector('h2').textContent.trim();
                        var ratio = pendingForm.elements.namedItem('ratio').value;
                        errors.push(title + ' (' + ratio + ') · ' + (error.message || i18n.not_saved));
                        window.mcmSaveResult(submit, false);
                    }
                }
                templateBack.removeAttribute('aria-busy');
                if (errors.length) {
                    cards.forEach(function (card) { card.inert = false; });
                    feedback.textContent = errors.join(' / ');
                    feedback.hidden = false;
                    feedback.scrollIntoView({ block: 'nearest' });
                } else {
                    window.location.href = href;
                }
            },
            { save: true }
        );
    });
}
</script>
<?php
page_end('calendar');
