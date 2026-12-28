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
    var captainMark = null;
    if (config.style && config.style.captainMarkUrl) {
        captainMark = new Image();
        captainMark.onload = function () {
            draw();
        };
        captainMark.src = config.style.captainMarkUrl;
    }
    var numberMark = null;
    if (config.style && config.style.numberMark === 'custom' && config.style.numberMarkUrl) {
        numberMark = new Image();
        numberMark.onload = function () {
            draw();
        };
        numberMark.src = config.style.numberMarkUrl;
    }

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

    function playerName(input) {
        var picker = input ? input.closest('[data-player-picker]') : null;
        return picker ? String(picker.dataset.name || '').trim() : (input ? input.value.trim() : '');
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
            var value = playerName(input);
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
        var subs = filled('s', 9);
        var inlineLayout = !!(config.style && config.style.lineupLayout === 'inline');
        var subInlineLayout = !!(config.style && config.style.subLineupLayout === 'inline');
        window.mcmDrawPhoto(ctx, img, canvas, config, coverSize);

        var titleStyle = partStyle('title');
        var titleText = String(titleStyle.text || '').trim();
        if (titleText !== '') {
            var titleSize = textApi.size(titleStyle, 72);
            var titleSpot = place(titleStyle, canvas.width / 2, 56);
            var drawTitleStyle = {};
            Object.keys(titleStyle).forEach(function (key) {
                drawTitleStyle[key] = titleStyle[key];
            });
            drawTitleStyle.x = titleSpot.x;
            drawTitleStyle.y = titleSpot.y;
            if (textApi.drawTitle) {
                textApi.drawTitle(ctx, titleText, drawTitleStyle, titleSize);
            } else {
                textApi.drawLines(ctx, [titleText], titleSpot.x, titleSpot.y, drawTitleStyle, titleSize);
            }
        }

        function drawGroup(rows, numberKey, nameKey, captainKey, sampleName, sampleNumber, inline, yOverride) {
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
            if (typeof yOverride === 'number') {
                nameSpot.y = yOverride;
                numberSpot.y = yOverride;
                captainSpot.y = yOverride;
            }
            var customMark = config.style && config.style.numberMark === 'custom' ? numberMark : null;
            var withHash = showHash() || (customMark && !(customMark.complete && customMark.naturalWidth > 0));
            var numberColumn = 0;
            if (showNumbers() && textApi.numberColumnWidth) {
                numberColumn = textApi.numberColumnWidth(
                    ctx,
                    rows.map(function (row) { return row.number; }),
                    numberStyle,
                    numberSize,
                    withHash,
                    customMark
                );
            }
            if (inline && textApi.drawLineupInline) {
                return textApi.drawLineupInline(ctx, {
                    rows: rows,
                    nameStyle: nameStyle,
                    numberStyle: numberStyle,
                    captainStyle: captainStyle,
                    nameSize: nameSize,
                    numberSize: numberSize,
                    captainSize: captainSize,
                    showNumbers: showNumbers(),
                    withHash: withHash,
                    numberMark: customMark,
                    captainMark: captainMark,
                    x: showNumbers() ? Math.min(numberSpot.x, nameSpot.x) : nameSpot.x,
                    y: nameSpot.y,
                    maxX: canvas.width - 24
                });
            }
            rows.forEach(function (row, index) {
                var rowOffset = index * gap;
                if (showNumbers() && row.number !== '') {
                    if (textApi.drawNumber) {
                        textApi.drawNumber(ctx, row.number, numberSpot.x, numberSpot.y + rowOffset, numberStyle, numberSize, withHash, customMark, numberColumn);
                    } else {
                        var number = (showHash() ? '#' : '') + row.number;
                        textApi.drawLines(ctx, [number], numberSpot.x, numberSpot.y + rowOffset, numberStyle, numberSize);
                    }
                }
                textApi.drawLines(ctx, [row.name], nameSpot.x, nameSpot.y + rowOffset, nameStyle, nameSize);
                if (row.captain && textApi.drawCaptain) {
                    var captainX = captainSpot.x;
                    if (typeof textApi.captainDrawX === 'function') {
                        captainX = textApi.captainDrawX(ctx, {
                            name: row.name,
                            nameStyle: nameStyle,
                            nameSize: nameSize,
                            nameX: nameSpot.x,
                            captainX: captainSpot.x,
                            sampleName: sampleName,
                            showNumbers: showNumbers(),
                            number: row.number,
                            numberStyle: numberStyle,
                            numberSize: numberSize,
                            numberX: numberSpot.x,
                            sampleNumber: sampleNumber,
                            withHash: withHash,
                            numberMark: customMark,
                            numberColumnWidth: numberColumn
                        });
                    } else if (typeof textApi.captainXAfterName === 'function') {
                        captainX = textApi.captainXAfterName(
                            ctx,
                            row.name,
                            nameStyle,
                            nameSize,
                            nameSpot.x,
                            captainSpot.x,
                            sampleName
                        );
                    }
                    var markSize = Math.max(20, captainSize * 1.04);
                    captainX = Math.max(0, Math.min(canvas.width - markSize, captainX));
                    textApi.drawCaptain(ctx, captainX, captainSpot.y + rowOffset, captainStyle, captainSize, captainMark);
                }
            });
            return {
                y: nameSpot.y,
                height: Math.max(nameSize, Math.max(0, rows.length - 1) * gap + nameSize)
            };
        }

        var samples = config.samples || {};
        if (differentSubs()) {
            drawGroup(starters, 'number', 'name', 'captain', samples.captain || '', samples.captainNumber || '9', inlineLayout);
            drawGroup(subs, 'subNumber', 'subName', 'subCaptain', samples.subCaptain || samples.captain || '', samples.subCaptainNumber || '12', subInlineLayout);
        } else if (subs.length && subInlineLayout) {
            var starterDrawn = drawGroup(starters, 'number', 'name', 'captain', samples.captain || '', samples.captainNumber || '9', inlineLayout);
            var nameStyle = partStyle('name');
            var numberStyle = partStyle('number');
            var captainStyle = partStyle('captain');
            var nameSize = textApi.size(nameStyle, 48);
            var numberSize = textApi.size(numberStyle, 48);
            var captainSize = textApi.size(captainStyle, 48);
            var gap = Math.max(nameSize, showNumbers() ? numberSize : 0, captainSize) * 1.15;
            var starterBottom = starterDrawn ? starterDrawn.y + starterDrawn.height : place(nameStyle, 86, 384).y;
            drawGroup(subs, 'number', 'name', 'captain', samples.captain || '', samples.captainNumber || '9', true, starterBottom + gap);
        } else {
            drawGroup(starters.concat(subs), 'number', 'name', 'captain', samples.captain || '', samples.captainNumber || '9', inlineLayout);
        }
    }

    function setCaptain(id) {
        var input = id ? document.getElementById(id) : null;
        if (!id) {
            captainId = '';
        } else if (!input || playerName(input) === '') {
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

    var photoStart = null;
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
    if (typeof window.mcmBindPhotoBrightness === 'function') {
        window.mcmBindPhotoBrightness(draw);
    }

    function watch(prefix, count) {
        for (var i = 0; i < count; i += 1) {
            var input = document.getElementById(prefix + i);
            if (!input) {
                continue;
            }
            input.addEventListener('input', function (event) {
                if (captainId === event.target.id && playerName(event.target) === '') {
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

    function photoState() {
        var brightness = document.getElementById('brightness');
        var saturation = document.getElementById('saturation');
        return {
            zoom: zoom ? String(zoom.value) : '',
            brightness: brightness ? String(brightness.value) : '100',
            saturation: saturation ? String(saturation.value) : '100',
            panX: panX,
            panY: panY,
            scale: scale
        };
    }

    function photoChanged() {
        if (!photoStart) {
            return false;
        }
        var now = photoState();
        return now.zoom !== photoStart.zoom
            || now.brightness !== photoStart.brightness
            || now.saturation !== photoStart.saturation
            || Math.abs(now.panX - photoStart.panX) > 0.5
            || Math.abs(now.panY - photoStart.panY) > 0.5
            || Math.abs(now.scale - photoStart.scale) > 0.001;
    }

    function playersSelected() {
        return filled('p', 11).length > 0 || filled('s', 9).length > 0 || captainId !== '';
    }

    var back = document.querySelector('.graphic-page .text-back');
    if (back) {
        back.addEventListener('click', function (event) {
            if (!playersSelected() && !photoChanged()) {
                return;
            }
            event.preventDefault();
            var href = back.getAttribute('href') || '/';
            var i18n = window.MCM_I18N || {};
            var message = i18n.confirm_discard_lineup || 'Willst du deine Änderungen löschen?';
            if (typeof window.mcmConfirmDelete === 'function') {
                window.mcmConfirmDelete(message, function () {
                    window.location.href = href;
                });
                return;
            }
            if (window.confirm(message)) {
                window.location.href = href;
            }
        });
    }

    img.onload = function () {
        if (typeof window.mcmFitPhotoContain === 'function') {
            window.mcmFitPhotoContain(img, canvas, zoom, function (value) { scale = value; });
        }
        photoStart = photoState();
        var parts = config.style && config.style.parts ? config.style.parts : {};
        Promise.all([
            textApi.load(config.style),
            textApi.load(parts.title),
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
