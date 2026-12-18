(function () {
    var config = window.MCM_LINEUP;
    var canvas = document.getElementById('preview');
    if (!canvas || !config) {
        return;
    }

    var ctx = canvas.getContext('2d');
    var img = new Image();
    var scale = 1;
    var panX = 0;
    var panY = 0;

    function filled(prefix, count) {
        var names = [];
        for (var i = 0; i < count; i += 1) {
            var value = document.getElementById(prefix + i).value.trim();
            if (value) {
                names.push(value.toUpperCase());
            }
        }
        return names;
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

    function styleFont() {
        var name = (config.style && config.style.font) || 'Bebas Neue';
        return '"' + String(name).replace(/"/g, '') + '", Arial, sans-serif';
    }

    function styleSize() {
        var size = Number(config.style && config.style.size);
        return size >= 16 && size <= 200 ? size : 48;
    }

    function styleColor() {
        var color = config.style && config.style.color;
        return /^#[0-9a-fA-F]{6}$/.test(color) ? color : '#f5c400';
    }

    function fitFont(text, size, maxWidth, minSize) {
        ctx.font = size + 'px ' + styleFont();
        while (size > minSize && ctx.measureText(text).width > maxWidth) {
            size -= 2;
            ctx.font = size + 'px ' + styleFont();
        }
        return size;
    }

    function draw() {
        if (!img.complete || img.naturalWidth === 0) {
            return;
        }

        var starters = filled('p', 11);
        var subs = filled('s', 7);
        ctx.fillStyle = '#111111';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        if (config.fixed) {
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
        } else {
            var frame = coverSize();
            ctx.drawImage(img, frame.x, frame.y, frame.width, frame.height);
        }

        var names = starters.concat(subs);
        var placeX = Number(config.style && config.style.x);
        var placeY = Number(config.style && config.style.y);
        var x = Math.max(0, Math.min(canvas.width, placeX >= 0 ? placeX : 86));
        var y = Math.max(0, Math.min(canvas.height, placeY >= 0 ? placeY : 384));
        var maxWidth = Math.max(canvas.width - x - 24, 40);
        ctx.textAlign = 'left';
        ctx.textBaseline = 'top';
        ctx.fillStyle = styleColor();
        names.forEach(function (name) {
            var used = fitFont(name, styleSize(), maxWidth, 16);
            ctx.fillText(name, x, y);
            y += used * 1.15;
        });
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
            setPan: function (x, y) { panX = x; panY = y; },
            onStart: function () { hideMoveHint(); }
        });
        zoom.addEventListener('input', function (event) {
            hideMoveHint();
            scale = Number(event.target.value) / 100;
            draw();
        });
    }

    function watch(prefix, count) {
        for (var i = 0; i < count; i += 1) {
            document.getElementById(prefix + i).addEventListener('input', draw);
        }
    }
    watch('p', 11);
    watch('s', 7);

    document.getElementById('save').addEventListener('click', function () {
        saveGraphic(canvas, 'aufstellung.jpg');
    });

    var hint = document.getElementById('move-hint');
    var hintTimer = null;
    var hintGone = false;

    function hideMoveHint() {
        if (!hint || hintGone) {
            return;
        }
        hintGone = true;
        clearTimeout(hintTimer);
        hint.classList.remove('is-on');
        setTimeout(function () {
            hint.hidden = true;
        }, 450);
    }

    function showMoveHint() {
        if (!hint) {
            return;
        }
        hint.hidden = false;
        requestAnimationFrame(function () {
            hint.classList.add('is-on');
        });
        hintTimer = setTimeout(hideMoveHint, 1700);
    }

    img.onload = function () {
        document.fonts.ready.then(function () {
            draw();
            if (!config.fixed) {
                setTimeout(showMoveHint, 350);
            }
        });
    };
    img.src = config.photo;
})();
