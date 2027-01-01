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
    var drawSponsors = textApi.loadSponsors(config.style && config.style.sponsors, draw);
    var captainId = '';
    var captainMark = null;
    if (config.style && config.style.captainMarkUrl) {
        captainMark = new Image();
        captainMark.onload = function () {
            draw();
        };
        captainMark.src = config.style.captainMarkUrl;
    }
    var subCaptainMark = null;
    if (config.style && config.style.subCaptainMarkUrl) {
        subCaptainMark = new Image();
        subCaptainMark.onload = draw;
        subCaptainMark.src = config.style.subCaptainMarkUrl;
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
        var style = config.style || {};
        var subInlineLayout = style.subLineupLayout === 'inline';
        var starterSpacing = Number(style.lineupSpacing) || 100;
        var subSpacing = Number(style.subLineupSpacing) || 100;
        var starterOffset = Number(style.lineupNumberOffset) || 0;
        var subOffset = Number(style.subLineupNumberOffset) || 0;
        var starterNumbers = showNumbers();
        var subNumbers = style.subNumberMode === 'show' || (style.subNumberMode !== 'hide' && starterNumbers);
        window.mcmDrawPhoto(ctx, img, canvas, config, coverSize);

        var titleStyle = partStyle('title');
        var titleText = String(titleStyle.text || '').trim();
        if (titleText !== '') {
            var titleSize = textApi.size(titleStyle, 72, 320);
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

        function drawGroup(rows, numberKey, nameKey, sampleName, sampleNumber, inline, numbersOn, spacing, numberOffset, yOverride) {
            var nameStyle = partStyle(nameKey);
            var numberStyle = partStyle(numberKey);
            var benchStyle = nameKey === 'subName';
            var captainStyle = benchStyle ? nameStyle : partStyle('captain');
            var mark = benchStyle && subCaptainMark ? subCaptainMark : captainMark;
            var nameSize = textApi.size(nameStyle, 48);
            var numberSize = textApi.size(numberStyle, 48);
            var captainSize = benchStyle ? nameSize * (Number(style.subCaptainScale) || 100) / 100 : textApi.size(captainStyle, 48);
            var gap = textApi.lineupRowStep(nameSize, numberSize, captainSize, numbersOn, spacing);
            var nameSpot = place(nameStyle, 86, 384);
            var numberSpot = place(numberStyle, 86, 384);
            var captainSpot = place(captainStyle, 480, 384);
            if (typeof yOverride === 'number') {
                var shift = yOverride - nameSpot.y;
                nameSpot.y += shift;
                numberSpot.y += shift;
                captainSpot.y += shift;
            }
            var customMark = config.style && config.style.numberMark === 'custom' ? numberMark : null;
            var withHash = showHash() || (customMark && !(customMark.complete && customMark.naturalWidth > 0));
            var numberColumn = 0;
            if (numbersOn && textApi.numberColumnWidth) {
                numberColumn = textApi.numberColumnWidth(
                    ctx,
                    rows.map(function (row) { return row.number; }),
                    numberStyle,
                    numberSize,
                    withHash,
                    customMark
                );
            }
            if (!inline && numbersOn) {
                numberSpot.x = textApi.lineupNumberX(numberSpot.x, nameSpot.x, numberOffset, canvas.width);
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
                    showNumbers: numbersOn,
                    spacing: spacing,
                    withHash: withHash,
                    numberMark: customMark,
                    captainMark: mark,
                    x: numbersOn ? Math.min(numberSpot.x, nameSpot.x) : nameSpot.x,
                    y: nameSpot.y,
                    maxX: benchStyle && nameStyle.align !== 'left' ? Number(style.subLineupInlineEndX) || canvas.width - 24 : canvas.width - 24
                });
            }
            rows.forEach(function (row, index) {
                var rowOffset = index * gap;
                if (numbersOn && row.number !== '') {
                    if (textApi.drawNumber) {
                        textApi.drawNumber(ctx, row.number, numberSpot.x, numberSpot.y + rowOffset, numberStyle, numberSize, withHash, customMark, numberColumn);
                    } else {
                        var number = (showHash() ? '#' : '') + row.number;
                        textApi.drawLines(ctx, [number], numberSpot.x, numberSpot.y + rowOffset, numberStyle, numberSize);
                    }
                }
                var drawnName = textApi.drawLineupName(ctx, row.name, nameSpot.x, nameSpot.y + rowOffset, nameStyle, nameSize);
                if (row.captain && benchStyle) {
                    textApi.drawLineupAttachedCaptain(ctx, drawnName, nameSpot.y + rowOffset, nameStyle, captainSize, mark);
                } else if (row.captain && textApi.drawCaptain) {
                    var captainX = captainSpot.x;
                    if (typeof textApi.captainDrawX === 'function') {
                        captainX = textApi.captainDrawX(ctx, {
                            name: row.name,
                            nameStyle: nameStyle,
                            nameSize: nameSize,
                            nameX: drawnName.x,
                            captainX: captainSpot.x,
                            sampleName: sampleName,
                            showNumbers: numbersOn,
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
                            drawnName.x,
                            captainSpot.x,
                            sampleName
                        );
                    }
                    var markSize = Math.max(16, captainSize * 1.04);
                    captainX = Math.max(0, Math.min(canvas.width - markSize, captainX));
                    textApi.drawCaptain(ctx, captainX, captainSpot.y + rowOffset, captainStyle, captainSize, mark);
                }
            });
            return {
                y: nameSpot.y,
                height: Math.max(nameSize, numbersOn ? numberSize : 0, captainSize) + Math.max(0, rows.length - 1) * gap
            };
        }

        var samples = config.samples || {};
        if (differentSubs() || (subs.length && (subInlineLayout || inlineLayout !== subInlineLayout
            || starterNumbers !== subNumbers || starterSpacing !== subSpacing || starterOffset !== subOffset))) {
            var starter = drawGroup(starters, 'number', 'name', samples.captain || '', samples.captainNumber || '9', inlineLayout, starterNumbers, starterSpacing, starterOffset);
            if (differentSubs()) {
                drawGroup(subs, 'subNumber', 'subName', '', '', subInlineLayout, subNumbers, subSpacing, subOffset);
            } else {
                var start = starter.y + (starters.length ? starter.height + textApi.size(partStyle('name'), 48) * (subInlineLayout ? 1.15 : 0.15) : 0);
                drawGroup(subs, 'number', 'name', samples.captain || '', samples.captainNumber || '9', subInlineLayout, subNumbers, subSpacing, subOffset, start);
            }
        } else {
            drawGroup(starters.concat(subs), 'number', 'name', samples.captain || '', samples.captainNumber || '9', inlineLayout, starterNumbers, starterSpacing, starterOffset);
        }
        drawSponsors(ctx);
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

    var saveButton = document.getElementById('save');
    saveButton.disabled = true;
    drawSponsors.ready.then(function () {
        saveButton.disabled = false;
    });
    saveButton.addEventListener('click', function () {
        saveGraphic(canvas, 'aufstellung.jpg');
    });

    var rememberPhotoPosition = window.mcmGuardGraphicBack(function () {
        return [scale, panX, panY];
    });

    img.onload = function () {
        if (typeof window.mcmFitPhotoContain === 'function') {
            window.mcmFitPhotoContain(img, canvas, zoom, function (value) { scale = value; });
        }
        rememberPhotoPosition();
        var parts = config.style && config.style.parts ? config.style.parts : {};
        Promise.all([
            textApi.load(config.style),
            textApi.load(parts.title),
            textApi.load(parts.number),
            textApi.load(parts.name),
            textApi.load(parts.captain),
            textApi.load(parts.subNumber),
            textApi.load(parts.subName)
        ]).then(draw);
    };
    img.src = config.photo;
})();
