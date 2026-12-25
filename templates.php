<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';

$user = require_login();
$slug = club_slug((string) $user['club']);
$kinds = graphic_template_kinds();
$error = '';
$savedKind = (string) ($_GET['saved'] ?? '');
if (!isset($kinds[$savedKind])) {
    $savedKind = '';
}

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
        } else {
            header('Location: /templates.php?saved=' . rawurlencode($kind), true, 302);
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
    'lineup' => [t('sample_player_1'), t('sample_player_2'), t('sample_player_3')],
    'goal' => ['2 : 1', t('sample_player'), "23'"],
    'pause' => ['1 : 0', t('sample_player_1'), "45'"],
    'final' => ['2 : 1', t('sample_player_1'), "90'"],
];
?>
<div class="template-grid">
<?php foreach ($kinds as $kind => $label): ?>
    <?php
    $url = graphic_template_source_url($slug, $kind);
    $style = graphic_text_style($slug, $kind);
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
            <?php endforeach; ?>
            <?php endif; ?>
            <div class="template-upload">
            <div class="template-formats" role="group" aria-label="<?= h(t('format')) ?>">
                <?php foreach (graphic_template_ratios() as $ratioKey => $ratioBox): ?>
                    <button type="button" data-ratio="<?= h($ratioKey) ?>"<?= $style['ratio'] === $ratioKey ? ' class="is-on"' : '' ?>><?= h($ratioKey) ?></button>
                <?php endforeach; ?>
            </div>
            </div>
            <div class="template-preview">
            <div class="template-preview-frame">
            <canvas class="template-stage" data-kind="<?= h($kind) ?>" data-lines="<?= h(json_encode($samples[$kind], JSON_UNESCAPED_UNICODE)) ?>"<?= $kind === 'lineup' ? ' data-subs="' . h(json_encode([t('sample_sub_1'), t('sample_sub_2')], JSON_UNESCAPED_UNICODE)) . '"' : '' ?> data-zoom="<?= h((string) $style['imageZoom']) ?>" data-image-x="<?= $style['imageX'] === null ? '' : h((string) $style['imageX']) ?>" data-image-y="<?= $style['imageY'] === null ? '' : h((string) $style['imageY']) ?>" data-font-family="<?= h(graphic_custom_font_family($kind)) ?>" data-custom-label="<?= h(t('custom_font')) ?>"<?= $hasImage ? ' data-src="' . h($url) . '"' : '' ?>></canvas>
            <label class="file-pick template-test-pick">
                <span class="file-pick-btn"><?= h(t('test_image')) ?></span>
                <input class="template-test-file" type="file" accept="image/jpeg,image/png,image/webp" aria-label="<?= h(t('test_image')) ?>">
            </label>
            <button class="template-test-clear" type="button" hidden aria-label="<?= h(t('test_image_remove')) ?>">×</button>
            </div>
            </div>
            <div class="template-tools">
                <input type="hidden" name="image_zoom" value="<?= h((string) $style['imageZoom']) ?>">
                <input type="hidden" name="image_x" value="<?= $style['imageX'] === null ? '' : h((string) $style['imageX']) ?>">
                <input type="hidden" name="image_y" value="<?= $style['imageY'] === null ? '' : h((string) $style['imageY']) ?>">
                <?php if ($kind === 'goal'): ?>
                <div class="template-parts" role="group">
                    <button type="button" class="is-on" data-part="score" aria-pressed="true"><?= h(t('goal_part_score')) ?></button>
                    <button type="button" data-part="scorer" aria-pressed="false"><?= h(t('goal_part_player')) ?></button>
                    <button type="button" data-part="minute" aria-pressed="false"><?= h(t('goal_part_minute')) ?></button>
                </div>
                <?php elseif ($kind === 'pause' || $kind === 'final'): ?>
                <div class="template-parts" role="group">
                    <button type="button" class="is-on" data-part="score" aria-pressed="true"><?= h($kind === 'pause' ? t('halftime_score') : t('fulltime')) ?></button>
                    <button type="button" data-part="scorer" aria-pressed="false"><?= h(t('score_part_scorers')) ?></button>
                    <button type="button" data-part="minute" aria-pressed="false"><?= h(t('goal_part_minute')) ?></button>
                </div>
                <?php elseif ($kind === 'lineup'): ?>
                <div class="template-parts" role="group">
                    <button type="button" data-part="number" aria-pressed="false"><?= h(t('lineup_part_number')) ?></button>
                    <button type="button" class="is-on" data-part="name" aria-pressed="true"><?= h(t('lineup_part_name')) ?></button>
                    <button type="button" data-part="captain" aria-pressed="false"><?= h(t('lineup_part_captain')) ?></button>
                </div>
                <div class="template-parts" id="lineup-sub-parts" role="group"<?= empty($style['differentSubs']) ? ' hidden' : '' ?>>
                    <button type="button" data-part="subNumber" aria-pressed="false"><?= h(t('lineup_part_sub_number')) ?></button>
                    <button type="button" data-part="subName" aria-pressed="false"><?= h(t('lineup_part_sub_name')) ?></button>
                    <button type="button" data-part="subCaptain" aria-pressed="false"><?= h(t('lineup_part_sub_captain')) ?></button>
                </div>
                <?php endif; ?>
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
                    <button type="button" class="template-icon-btn<?= $style['align'] === 'center' ? ' is-on' : '' ?>" data-align="center" aria-label="<?= h(t('align_center')) ?>" aria-pressed="<?= $style['align'] === 'center' ? 'true' : 'false' ?>">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M4 6h16M7 12h10M5 18h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path></svg>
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
                <label class="template-slider">
                    <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><rect x="4" y="6" width="16" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"></rect><circle cx="9" cy="11" r="1.4" fill="currentColor"></circle><path d="M7 16l3.2-3.2 2.2 2.2L16 11l3 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                    <input class="template-zoom" type="range" min="0.2" max="4" step="0.01" value="<?= h((string) $style['imageZoom']) ?>" aria-label="<?= h(t('image')) ?>">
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
                            <input type="radio" name="show_hash" value="1"<?= !empty($style['showHash']) ? ' checked' : '' ?>>
                            <span><?= h(t('with_hash')) ?></span>
                        </label>
                        <label class="lineup-check">
                            <input type="radio" name="show_hash" value="0"<?= empty($style['showHash']) ? ' checked' : '' ?>>
                            <span><?= h(t('without_hash')) ?></span>
                        </label>
                    </div>
                    <label class="lineup-check">
                        <input id="lineup-subs" name="different_subs" type="checkbox" value="1"<?= !empty($style['differentSubs']) ? ' checked' : '' ?>>
                        <span><?= h(t('different_subs')) ?></span>
                    </label>
                </div>
                <?php endif; ?>
            </div>
            <button class="btn" type="submit"><?= h(t('save')) ?></button>
            <?php if ($savedKind === $kind): ?>
                <p class="form-note"><?= h(t('saved')) ?></p>
            <?php endif; ?>
        </form>
    </section>
<?php endforeach; ?>
</div>
</div>
<script src="/js/graphic-text.js?v=4"></script>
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
    var testClear = form.querySelector('.template-test-clear');
    var previewUrl = '';
    var saved = canvas.getAttribute('data-src');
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
    var styleParts = scoreParts ? ['score', 'scorer', 'minute'] : (kind === 'lineup' ? ['number', 'name', 'captain', 'subNumber', 'subName', 'subCaptain'] : []);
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
    var sampleNumbers = ['9', '10', '7'];
    var sampleSubNumbers = ['12', '14'];
    var ctx = canvas.getContext('2d');
    var img = new Image();
    var frames = {
        '9:16': [1080, 1920],
        '3:4': [1080, 1440],
        '1:1': [1080, 1080]
    };
    var zoom = Number(canvas.getAttribute('data-zoom')) || 1;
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
    }

    function frameBox() {
        return frames[ratioField.value] || frames['9:16'];
    }

    function setTestState(on) {
        if (testPick) {
            testPick.hidden = on;
        }
        if (testClear) {
            testClear.hidden = !on;
        }
    }

    function loadPreviewImage(chosen) {
        if (!chosen) {
            return;
        }
        zoom = 1;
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

    function clearTestImage() {
        if (testFile) {
            testFile.value = '';
        }
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = '';
        }
        zoom = Number(canvas.getAttribute('data-zoom')) || 1;
        imageX = canvas.getAttribute('data-image-x') === '' ? null : Number(canvas.getAttribute('data-image-x'));
        imageY = canvas.getAttribute('data-image-y') === '' ? null : Number(canvas.getAttribute('data-image-y'));
        img = new Image();
        saved = '';
        canvas.removeAttribute('data-src');
        setTestState(false);
        draw();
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

    function clampImage() {
        if (!img.naturalWidth) {
            return;
        }
        var box = frameBox();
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
        setTestState(true);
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
                styleParts.forEach(function (part, index) {
                    var style = readPart(part);
                    var paintSize = Math.max(16, Math.min(style.size || 48, 200)) * scaleText;
                    var drawn = textApi.drawLines(ctx, [lines[index] || ''], style.x, style.y, style, paintSize);
                    textBoxes[part] = {
                        x: style.x - 18,
                        y: style.y - 18,
                        width: drawn.widest + 36,
                        height: drawn.height + 36
                    };
                });
            } else {
                var showNumbers = !!(numberBox && numberBox.checked);
                var hashField = form.querySelector('input[name="show_hash"]:checked');
                var withHash = !hashField || hashField.value === '1';
                var differentSubs = !!(subsBox && subsBox.checked);
                function drawLineupGroup(groupLines, numbers, numberKey, nameKey, captainKey, captainIndex) {
                    var numberStyle = readPart(numberKey);
                    var nameStyle = readPart(nameKey);
                    var captainStyle = readPart(captainKey);
                    var numberSize = Math.max(16, Math.min(numberStyle.size || 48, 200)) * scaleText;
                    var nameSize = Math.max(16, Math.min(nameStyle.size || 48, 200)) * scaleText;
                    var captainSize = Math.max(16, Math.min(captainStyle.size || 48, 200)) * scaleText;
                    var gap = Math.max(nameSize, showNumbers ? numberSize : 0, captainSize) * 1.15;
                    var numberBoxDrawn = null;
                    var nameBoxDrawn = null;
                    var captainBoxDrawn = null;
                    groupLines.forEach(function (line, index) {
                        var row = index * gap;
                        if (showNumbers) {
                            var number = (withHash ? '#' : '') + (numbers[index] || String(index + 1));
                            var drawnNumber = textApi.drawLines(ctx, [number], numberStyle.x, numberStyle.y + row, numberStyle, numberSize);
                            if (!numberBoxDrawn) {
                                numberBoxDrawn = {
                                    x: numberStyle.x - 18,
                                    y: numberStyle.y - 18,
                                    width: drawnNumber.widest + 36,
                                    height: drawnNumber.height + 36
                                };
                            } else {
                                numberBoxDrawn.width = Math.max(numberBoxDrawn.width, drawnNumber.widest + 36);
                                numberBoxDrawn.height = (numberStyle.y + row + drawnNumber.height + 18) - numberBoxDrawn.y;
                            }
                        }
                        var drawnName = textApi.drawLines(ctx, [line], nameStyle.x, nameStyle.y + row, nameStyle, nameSize);
                        if (!nameBoxDrawn) {
                            nameBoxDrawn = {
                                x: nameStyle.x - 18,
                                y: nameStyle.y - 18,
                                width: drawnName.widest + 36,
                                height: drawnName.height + 36
                            };
                        } else {
                            nameBoxDrawn.width = Math.max(nameBoxDrawn.width, drawnName.widest + 36);
                            nameBoxDrawn.height = (nameStyle.y + row + drawnName.height + 18) - nameBoxDrawn.y;
                        }
                        if (index === captainIndex) {
                            var drawnCaptain = textApi.drawCaptain(ctx, captainStyle.x, captainStyle.y + row, captainStyle, captainSize);
                            captainBoxDrawn = {
                                x: captainStyle.x - 18,
                                y: captainStyle.y - 18,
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
                if (differentSubs) {
                    drawLineupGroup(lines, sampleNumbers, 'number', 'name', 'captain', 0);
                    drawLineupGroup(subLines, sampleSubNumbers, 'subNumber', 'subName', 'subCaptain', -1);
                } else {
                    drawLineupGroup(lines.concat(subLines), sampleNumbers.concat(sampleSubNumbers), 'number', 'name', 'captain', 0);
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
        var chosen = Math.max(16, Math.min(Number(size.value) || 48, 200));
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
            parts = ['number', 'name', 'captain'];
        }
        for (var i = parts.length - 1; i >= 0; i -= 1) {
            if (boxHit(textBoxes[parts[i]], point)) {
                return parts[i];
            }
        }
        return '';
    }

    function zoomAt(clientX, clientY, nextZoom) {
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
            zoomAt(rect.left + rect.width / 2, rect.top + rect.height / 2, Number(zoomSlider.value) || 1);
        });
    }

    form.querySelectorAll('[data-ratio]').forEach(function (button) {
        button.addEventListener('click', function () {
            ratioField.value = button.getAttribute('data-ratio') || '9:16';
            form.querySelectorAll('[data-ratio]').forEach(function (other) {
                other.classList.toggle('is-on', other === button);
            });
            imageX = null;
            imageY = null;
            draw();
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

    form.querySelectorAll('[data-align]').forEach(function (button) {
        button.addEventListener('click', function () {
            alignField.value = button.getAttribute('data-align') || 'left';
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
    if (testClear) {
        testClear.addEventListener('click', function () {
            removeSavedTestImage();
        });
    }
    form.addEventListener('input', function (event) {
        if (event.target === zoomSlider) {
            return;
        }
        syncSelectedPart();
        draw();
    });
    form.addEventListener('change', function (event) {
        if (event.target === testFile || event.target === fontFile || event.target === zoomSlider) {
            return;
        }
        syncSelectedPart();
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
        var numberSize = Number(partField('number', 'size').value) || 48;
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
            draw();
            window.requestAnimationFrame(fitTemplatePartLabels);
        });
    }

    if (numberBox && hashBox) {
        numberBox.addEventListener('change', function () {
            hashBox.hidden = !numberBox.checked;
            separateLineupNumber();
            draw();
        });
    }

    setTestState(!!saved);
    if (saved) {
        img.onload = function () {
            document.fonts.ready.then(showImage);
        };
        img.src = saved;
    } else {
        document.fonts.ready.then(draw).catch(draw);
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
</script>
<?php
page_end('calendar');
