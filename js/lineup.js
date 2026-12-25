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
    var textApi = window.mcmGraphicText;
    var captainId = '';

    function showNumbers() {
        return !!(config.style && config.style.showNumber);
    }

    function showHash() {
        return !(config.style && config.style.showHash === false);
    }

    function partStyle(name) {
        var parts = config.style && config.style.parts ? config.style.parts : {};
        return parts[name] || config.style || {};
    }

    function differentSubs() {
        return !!(config.style && config.style.differentSubs);
    }

    function playerNumber(input) {
        var picker = input.closest('[data-player-picker]');
        var label = picker ? picker.querySelector('.player-number') : null;
        var raw = label ? label.textContent.replace('#', '').trim() : '';
        return /^\d+$/.test(raw) ? raw : '';
    }

    function filled(prefix, count) {
        var rows = [];
        for (var i = 0; i < count; i += 1) {
            var input = document.getElementById(prefix + i);
            if (!input) {
                continue;
            }
            var value = input.value.trim();
            if (!value) {
                continue;
            }
            rows.push({
                id: prefix + i,
                name: value,
                number: playerNumber(input),
                captain: captainId === prefix + i
            });
        }
        return rows;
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

    function place(style, fallbackX, fallbackY) {
        var placeX = Number(style && style.x);
        var placeY = Number(style && style.y);
        return {
            x: Math.max(0, Math.min(canvas.width, placeX >= 0 ? placeX : fallbackX)),
            y: Math.max(0, Math.min(canvas.height, placeY >= 0 ? placeY : fallbackY))
        };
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

        function drawGroup(rows, numberKey, nameKey, captainKey) {
            var nameStyle = partStyle(nameKey);
            var numberStyle = partStyle(numberKey);
            var captainStyle = partStyle(captainKey);
            var nameSize = textApi.size(nameStyle, 48);
            var numberSize = textApi.size(numberStyle, 48);
            var captainSize = textApi.size(captainStyle, 48);
            var gap = Math.max(nameSize, showNumbers() ? numberSize : 0, captainSize) * 1.15;
            var nameSpot = place(nameStyle, 86, 384);
            var numberSpot = place(numberStyle, 86, 384);
            var captainSpot = place(captainStyle, 480, 384);
            rows.forEach(function (row, index) {
                var rowOffset = index * gap;
                if (showNumbers() && row.number !== '') {
                    var number = (showHash() ? '#' : '') + row.number;
                    textApi.drawLines(ctx, [number], numberSpot.x, numberSpot.y + rowOffset, numberStyle, numberSize);
                }
                textApi.drawLines(ctx, [row.name], nameSpot.x, nameSpot.y + rowOffset, nameStyle, nameSize);
                if (row.captain && textApi.drawCaptain) {
                    textApi.drawCaptain(ctx, captainSpot.x, captainSpot.y + rowOffset, captainStyle, captainSize);
                }
            });
        }

        if (differentSubs()) {
            drawGroup(starters, 'number', 'name', 'captain');
            drawGroup(subs, 'subNumber', 'subName', 'subCaptain');
        } else {
            drawGroup(starters.concat(subs), 'number', 'name', 'captain');
        }
    }

    function setCaptain(id) {
        var input = id ? document.getElementById(id) : null;
        if (!id) {
            captainId = '';
        } else if (!input || input.value.trim() === '') {
            return;
        } else {
            captainId = captainId === id ? '' : id;
        }
        document.querySelectorAll('[data-captain-btn]').forEach(function (button) {
            var on = button.getAttribute('data-player') === captainId;
            button.classList.toggle('is-on', on);
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        draw();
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

    function watch(prefix, count) {
        for (var i = 0; i < count; i += 1) {
            var input = document.getElementById(prefix + i);
            if (!input) {
                continue;
            }
            input.addEventListener('input', function (event) {
                if (captainId === event.target.id && event.target.value.trim() === '') {
                    setCaptain('');
                    return;
                }
                draw();
            });
        }
    }
    watch('p', 11);
    watch('s', 7);

    document.querySelectorAll('[data-captain-btn]').forEach(function (button) {
        button.addEventListener('click', function () {
            setCaptain(button.getAttribute('data-player') || '');
        });
    });

    document.getElementById('save').addEventListener('click', function () {
        saveGraphic(canvas, 'aufstellung.jpg');
    });

    img.onload = function () {
        var parts = config.style && config.style.parts ? config.style.parts : {};
        Promise.all([
            textApi.load(config.style),
            textApi.load(parts.number),
            textApi.load(parts.name),
            textApi.load(parts.captain),
            textApi.load(parts.subNumber),
            textApi.load(parts.subName),
            textApi.load(parts.subCaptain)
        ]).then(draw);
    };
    img.src = config.photo;
})();
