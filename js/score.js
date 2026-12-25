(function () {
    var config = window.MCM_SCORE;
    var canvas = document.getElementById('preview');
    if (!canvas || !config) {
        return;
    }

    var ctx = canvas.getContext('2d');
    var img = new Image();
    var scale = 1;
    var panX = 0;
    var panY = 0;
    var textApi = window.mcmGraphicText;

    function text(id) {
        var el = document.getElementById(id);
        return el ? el.value.trim() : '';
    }

    function scorerLines() {
        return text('scorers').split(/\n+/).map(function (line) {
            return line.trim();
        }).filter(function (line) {
            return line !== '';
        });
    }

    function coverSize() {
        var canvasRatio = canvas.width / canvas.height;
        var imageRatio = img.width / img.height;
        var width;
        var height;
        if (imageRatio > canvasRatio) {
            height = canvas.height * scale;
            width = height * imageRatio;
        } else {
            width = canvas.width * scale;
            height = width / imageRatio;
        }
        return {
            width: width,
            height: height,
            x: (canvas.width - width) / 2 + panX,
            y: (canvas.height - height) / 2 + panY
        };
    }

    function draw() {
        if (!img.complete || img.naturalWidth === 0) {
            return;
        }

        ctx.fillStyle = '#111111';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        if (config.fixed) {
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
        } else {
            var frame = coverSize();
            ctx.drawImage(img, frame.x, frame.y, frame.width, frame.height);
        }

        var parts = config.style && config.style.parts ? config.style.parts : {};
        function paint(lines, part, fallbackSize) {
            if (!lines.length) {
                return;
            }
            var style = parts[part] || config.style || {};
            var placeX = Number(style.x);
            var placeY = Number(style.y);
            var x = Math.max(0, Math.min(canvas.width, placeX >= 0 ? placeX : 65));
            var y = Math.max(0, Math.min(canvas.height, placeY >= 0 ? placeY : 1306));
            textApi.drawLines(ctx, lines, x, y, style, textApi.size(style, fallbackSize));
        }
        paint([(text('home') || '0') + ' : ' + (text('away') || '0')], 'score', 96);
        paint(scorerLines(), 'scorer', 48);
        paint(text('minute') !== '' ? [text('minute') + "'"] : [], 'minute', 48);
    }

    var zoom = document.getElementById('zoom');
    if (!config.fixed && zoom) {
        window.mcmPhotoGesture(canvas, {
            zoom: zoom,
            cover: coverSize,
            draw: draw,
            getScale: function () { return scale; },
            setScale: function (value) { scale = value; },
            getPan: function () { return { x: panX, y: panY }; },
            setPan: function (x, y) { panX = x; panY = y; }
        });
        zoom.addEventListener('input', function (event) {
            scale = Number(event.target.value) / 100;
            draw();
        });
    }

    ['home', 'away', 'scorers', 'minute'].forEach(function (id) {
        var field = document.getElementById(id);
        if (field) {
            field.addEventListener('input', draw);
        }
    });
    document.getElementById('save').addEventListener('click', function () {
        saveGraphic(canvas, config.file);
    });

    img.onload = function () {
        var parts = config.style && config.style.parts ? config.style.parts : {};
        Promise.all([
            textApi.load(config.style),
            textApi.load(parts.score),
            textApi.load(parts.scorer),
            textApi.load(parts.minute)
        ]).then(draw);
    };
    img.src = config.photo;
})();
