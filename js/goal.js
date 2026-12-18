(function () {
    var config = window.MCM_GOAL;
    var canvas = document.getElementById('preview');
    if (!canvas || !config) {
        return;
    }

    var ctx = canvas.getContext('2d');
    var img = new Image();
    var scale = 1;
    var panX = 0;
    var panY = 0;

    function text(id) {
        var el = document.getElementById(id);
        return el ? el.value.trim() : '';
    }

    function styleFont() {
        var name = (config.style && config.style.font) || 'Bebas Neue';
        return '"' + String(name).replace(/"/g, '') + '", Arial, sans-serif';
    }

    function styleSize() {
        var size = Number(config.style && config.style.size);
        return size >= 16 && size <= 200 ? size : 72;
    }

    function styleColor() {
        var color = config.style && config.style.color;
        return /^#[0-9a-fA-F]{6}$/.test(color) ? color : '#f5c400';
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

        var placeX = Number(config.style && config.style.x);
        var placeY = Number(config.style && config.style.y);
        var x = Math.max(0, Math.min(canvas.width, placeX >= 0 ? placeX : 65));
        var y = Math.max(0, Math.min(canvas.height, placeY >= 0 ? placeY : 1114));
        var lines = [(text('home') || '0') + ' : ' + (text('away') || '0')];
        var scorer = text('scorer');
        var minute = text('minute');
        if (scorer !== '') {
            lines.push(scorer.toUpperCase());
        }
        if (minute !== '') {
            lines.push(minute + "'");
        }
        ctx.textAlign = 'left';
        ctx.textBaseline = 'top';
        ctx.fillStyle = styleColor();
        ctx.font = styleSize() + 'px ' + styleFont();
        lines.forEach(function (line) {
            ctx.fillText(line, x, y);
            y += styleSize() * 1.15;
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
            setPan: function (x, y) { panX = x; panY = y; }
        });
        zoom.addEventListener('input', function (event) {
            scale = Number(event.target.value) / 100;
            draw();
        });
    }

    ['scorer', 'minute', 'home', 'away'].forEach(function (id) {
        document.getElementById(id).addEventListener('input', draw);
    });

    document.getElementById('save').addEventListener('click', function () {
        saveGraphic(canvas, 'tor.jpg');
    });

    img.onload = function () {
        document.fonts.ready.then(draw);
    };
    img.src = config.photo;
})();
