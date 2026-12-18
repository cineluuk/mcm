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
    if (!csrf_ok()) {
        $error = 'Bitte die Grafik erneut senden.';
    } elseif (!isset($kinds[$kind])) {
        $error = 'Diese Vorlage gibt es nicht.';
    } else {
        $style = save_graphic_text_style($slug, $kind);
        $image = save_graphic_template($slug, $kind);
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

page_start('Grafikvorlagen', false);
render_brand_head($user);
?>
<h1 class="gallery-title">Grafikvorlagen</h1>
<p class="lead">Lade das Bild hoch und wähle 9:16, 4:3 oder 1:1. Es wird darauf zugeschnitten. Schrift, Farbe, Grösse und die Position in Pixeln stellst du direkt darauf ein.</p>
<?php if ($error !== ''): ?>
    <p class="form-error"><?= h($error) ?></p>
<?php endif; ?>
<?php
$samples = [
    'lineup' => ['SPIELER EINS', 'SPIELER ZWEI', 'SPIELER DREI'],
    'goal' => ['2 : 1', 'SPIELER', "23'"],
    'pause' => ['1 : 0'],
    'final' => ['2 : 1'],
];
?>
<?php foreach ($kinds as $kind => $label): ?>
    <?php
    $url = graphic_template_url($slug, $kind);
    $style = graphic_text_style($slug, $kind);
    $hasImage = $url !== null;
    ?>
    <section class="template-card">
        <h2><?= h($label) ?></h2>
        <form class="template-style" method="post" action="/templates.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="kind" value="<?= h($kind) ?>">
            <label for="template-<?= h($kind) ?>">Grafik</label>
            <input id="template-<?= h($kind) ?>" name="template" type="file" accept="image/jpeg,image/png">
            <label for="ratio-<?= h($kind) ?>">Format</label>
            <select id="ratio-<?= h($kind) ?>" name="ratio">
                <?php foreach (graphic_template_ratios() as $ratioKey => $ratioBox): ?>
                    <option value="<?= h($ratioKey) ?>"<?= $style['ratio'] === $ratioKey ? ' selected' : '' ?>><?= h($ratioKey) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="muted template-empty"<?= $hasImage ? ' hidden' : '' ?>>Noch keine Vorlage.</p>
            <div class="template-layout">
            <canvas class="template-stage" data-lines="<?= h(json_encode($samples[$kind], JSON_UNESCAPED_UNICODE)) ?>"<?= $hasImage ? ' data-src="' . h($url) . '"' : ' hidden' ?>></canvas>
            <div class="template-tools"<?= $hasImage ? '' : ' hidden' ?>>
                <label for="font-<?= h($kind) ?>">Schrift</label>
                <select id="font-<?= h($kind) ?>" name="font">
                    <?php foreach (graphic_text_fonts() as $fontValue => $fontLabel): ?>
                        <option value="<?= h($fontValue) ?>"<?= $style['font'] === $fontValue ? ' selected' : '' ?>><?= h($fontLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="template-pair">
                    <div>
                        <label for="color-<?= h($kind) ?>">Farbe</label>
                        <input id="color-<?= h($kind) ?>" name="color" type="color" value="<?= h($style['color']) ?>">
                    </div>
                    <div>
                        <label for="size-<?= h($kind) ?>">Grösse</label>
                        <input id="size-<?= h($kind) ?>" name="size" type="number" min="16" max="200" value="<?= (int) $style['size'] ?>">
                    </div>
                </div>
                <div class="template-pair">
                    <div>
                        <label for="x-<?= h($kind) ?>">Breite</label>
                        <input id="x-<?= h($kind) ?>" name="x" type="number" min="0" max="<?= (int) graphic_frame($style['ratio'])['width'] ?>" step="1" value="<?= (int) $style['x'] ?>">
                    </div>
                    <div>
                        <label for="y-<?= h($kind) ?>">Höhe</label>
                        <input id="y-<?= h($kind) ?>" name="y" type="number" min="0" max="<?= (int) graphic_frame($style['ratio'])['height'] ?>" step="1" value="<?= (int) $style['y'] ?>">
                    </div>
                </div>
                <p class="muted">Ziehen verschiebt den Text. Breite und Höhe sind die Pixel vom linken oberen Bildrand bis zum ersten Namen. Die Zeilen bleiben untereinander.</p>
            </div>
            </div>
            <button class="btn" type="submit">Speichern</button>
            <?php if ($savedKind === $kind): ?>
                <p class="form-note">Gespeichert.</p>
            <?php endif; ?>
        </form>
    </section>
<?php endforeach; ?>
<script>
document.querySelectorAll('.template-style').forEach(function (form) {
    var canvas = form.querySelector('.template-stage');
    var empty = form.querySelector('.template-empty');
    var tools = form.querySelector('.template-tools');
    var file = form.querySelector('input[type="file"]');
    var ratioField = form.querySelector('select[name="ratio"]');
    var font = form.querySelector('select[name="font"]');
    var color = form.querySelector('input[type="color"]');
    var size = form.querySelector('input[name="size"]');
    var xField = form.querySelector('input[name="x"]');
    var yField = form.querySelector('input[name="y"]');
    var lines = JSON.parse(canvas.getAttribute('data-lines') || '[]');
    var ctx = canvas.getContext('2d');
    var img = new Image();
    var frames = {
        '9:16': [1080, 1920],
        '4:3': [1440, 1080],
        '1:1': [1080, 1080]
    };

    function cropOf() {
        var box = frames[ratioField.value] || frames['9:16'];
        var target = box[0] / box[1];
        var iw = img.naturalWidth;
        var ih = img.naturalHeight;
        var imageRatio = iw / ih;
        var sx = 0;
        var sy = 0;
        var sw = iw;
        var sh = ih;
        if (imageRatio > target) {
            sh = ih;
            sw = ih * target;
            sx = (iw - sw) / 2;
        } else {
            sw = iw;
            sh = iw / target;
            sy = (ih - sh) / 2;
        }
        return { sx: sx, sy: sy, sw: sw, sh: sh, width: box[0], height: box[1] };
    }

    function showImage() {
        canvas.hidden = false;
        empty.hidden = true;
        tools.hidden = false;
        draw();
    }

    function draw() {
        if (!img.complete || !img.naturalWidth) {
            return;
        }
        var crop = cropOf();
        var spot = place();
        canvas.width = spot.width;
        canvas.height = spot.height;
        ctx.drawImage(img, crop.sx, crop.sy, crop.sw, crop.sh, 0, 0, canvas.width, canvas.height);
        var chosen = Math.max(16, Math.min(Number(size.value) || 48, 200));
        var paintSize = chosen * (canvas.width / 1080);
        ctx.fillStyle = color.value;
        ctx.textAlign = 'left';
        ctx.textBaseline = 'top';
        ctx.font = paintSize + 'px "' + font.value + '", Arial, sans-serif';
        var x = spot.x;
        var y = spot.y;
        lines.forEach(function (line) {
            ctx.fillText(line, x, y);
            y += paintSize * 1.15;
        });
    }

    function place() {
        var box = frames[ratioField.value] || frames['9:16'];
        xField.max = String(box[0]);
        yField.max = String(box[1]);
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

    var drag = null;
    canvas.addEventListener('pointerdown', function (event) {
        if (canvas.hidden) {
            return;
        }
        var spot = place();
        drag = { x: event.clientX, y: event.clientY, px: spot.x, py: spot.y };
        canvas.setPointerCapture(event.pointerId);
    });
    canvas.addEventListener('pointermove', function (event) {
        if (!drag) {
            return;
        }
        var rect = canvas.getBoundingClientRect();
        var box = frames[ratioField.value] || frames['9:16'];
        var nextX = drag.px + (event.clientX - drag.x) / rect.width * box[0];
        var nextY = drag.py + (event.clientY - drag.y) / rect.height * box[1];
        xField.value = String(Math.round(Math.max(0, Math.min(box[0], nextX))));
        yField.value = String(Math.round(Math.max(0, Math.min(box[1], nextY))));
        draw();
    });
    canvas.addEventListener('pointerup', function () {
        drag = null;
    });
    canvas.addEventListener('pointercancel', function () {
        drag = null;
    });

    file.addEventListener('change', function () {
        var chosen = file.files && file.files[0];
        if (!chosen) {
            return;
        }
        img = new Image();
        img.onload = showImage;
        img.src = URL.createObjectURL(chosen);
    });
    form.addEventListener('input', draw);

    var saved = canvas.getAttribute('data-src');
    if (saved) {
        img.onload = showImage;
        img.src = saved;
    }
});
</script>
<?php
page_end('calendar');
