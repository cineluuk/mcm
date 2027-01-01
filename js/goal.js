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
    var scoreEntered = false;
    var textApi = window.mcmGraphicText;
    var drawSponsors = textApi.loadSponsors(config.style && config.style.sponsors, draw);

    function text(id) {
        var el = document.getElementById(id);
        return el ? el.value.trim() : '';
    }

    function minuteValue(raw) {
        return String(raw || '').trim().replace(/['′’]+$/g, '');
    }

    function minuteChoices() {
        var options = [];
        var minute;
        for (minute = 1; minute <= 45; minute += 1) {
            options.push(String(minute));
        }
        for (minute = 1; minute <= 15; minute += 1) {
            options.push('45+' + minute);
        }
        for (minute = 46; minute <= 90; minute += 1) {
            options.push(String(minute));
        }
        for (minute = 1; minute <= 15; minute += 1) {
            options.push('90+' + minute);
        }
        return options;
    }

    var openMinute = null;

    function closeMinute(picker) {
        if (!picker) {
            return;
        }
        picker.classList.remove('is-open');
        var query = picker.querySelector('.minute-query');
        var menu = picker.querySelector('.minute-menu');
        if (query) {
            query.setAttribute('aria-expanded', 'false');
            query.value = minuteValue(query.value);
        }
        if (menu) {
            menu.hidden = true;
        }
        if (openMinute === picker) {
            openMinute = null;
        }
    }

    function renderMinutes(picker, query) {
        var menu = picker.querySelector('.minute-menu');
        var input = picker.querySelector('.minute-query');
        if (!menu || !input) {
            return;
        }
        var needle = minuteValue(query).toLowerCase();
        menu.replaceChildren();
        minuteChoices().forEach(function (value) {
            if (needle !== '' && value.toLowerCase().indexOf(needle) !== 0) {
                return;
            }
            var option = document.createElement('button');
            option.className = 'club-option';
            option.type = 'button';
            option.setAttribute('role', 'option');
            option.textContent = value + "'";
            option.addEventListener('click', function () {
                input.value = value;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                closeMinute(picker);
            });
            menu.appendChild(option);
        });
    }

    function openMinutePicker(picker) {
        if (openMinute && openMinute !== picker) {
            closeMinute(openMinute);
        }
        var query = picker.querySelector('.minute-query');
        var menu = picker.querySelector('.minute-menu');
        picker.classList.add('is-open');
        openMinute = picker;
        if (menu) {
            menu.hidden = false;
            renderMinutes(picker, query ? query.value : '');
        }
        if (query) {
            query.setAttribute('aria-expanded', 'true');
        }
    }

    function bindMinutePicker(picker) {
        if (!picker || picker.dataset.bound === '1') {
            return;
        }
        var query = picker.querySelector('.minute-query');
        var trigger = picker.querySelector('.club-trigger');
        if (!query || !trigger) {
            return;
        }
        picker.dataset.bound = '1';
        trigger.addEventListener('click', function () {
            if (!picker.classList.contains('is-open')) {
                openMinutePicker(picker);
            }
            query.focus();
        });
        query.addEventListener('focus', function () {
            if (!picker.classList.contains('is-open')) {
                openMinutePicker(picker);
            }
        });
        query.addEventListener('input', function () {
            if (!picker.classList.contains('is-open')) {
                openMinutePicker(picker);
            } else {
                renderMinutes(picker, query.value);
            }
        });
        query.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeMinute(picker);
                query.blur();
            }
        });
        query.addEventListener('blur', function () {
            query.value = minuteValue(query.value);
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

        window.mcmDrawPhoto(ctx, img, canvas, config, coverSize);

        var parts = config.style && config.style.parts ? config.style.parts : {};
        function paint(line, part, fallbackSize) {
            if (line === '') {
                return;
            }
            var style = parts[part] || config.style || {};
            var placeX = Number(style.x);
            var placeY = Number(style.y);
            var x = Math.max(0, Math.min(canvas.width, placeX >= 0 ? placeX : 65));
            var y = Math.max(0, Math.min(canvas.height, placeY >= 0 ? placeY : 1114));
            textApi.drawLines(ctx, [line], x, y, style, textApi.size(style, fallbackSize));
        }
        var titleStyle = parts.title || {};
        var titleText = String(titleStyle.text || '').trim();
        if (titleText !== '') {
            var titleSize = textApi.size(titleStyle, 72, 320);
            var titleX = Number(titleStyle.x);
            var titleY = Number(titleStyle.y);
            var drawTitleStyle = {};
            Object.keys(titleStyle).forEach(function (key) {
                drawTitleStyle[key] = titleStyle[key];
            });
            drawTitleStyle.x = Math.max(0, Math.min(canvas.width, titleX >= 0 ? titleX : canvas.width / 2));
            drawTitleStyle.y = Math.max(0, Math.min(canvas.height, titleY >= 0 ? titleY : 56));
            if (textApi.drawTitle) {
                textApi.drawTitle(ctx, titleText, drawTitleStyle, titleSize);
            } else {
                textApi.drawLines(ctx, [titleText], drawTitleStyle.x, drawTitleStyle.y, drawTitleStyle, titleSize);
            }
        }
        if (scoreEntered && (text('home') !== '' || text('away') !== '')) {
            paint((text('home') || '0') + ' : ' + (text('away') || '0'), 'score', 72);
        }
        var scorer = document.getElementById('scorer');
        var picker = scorer ? scorer.closest('[data-player-picker]') : null;
        var scorerName = picker ? String(picker.dataset.name || '').trim() : text('scorer');
        var minuteText = minuteValue(text('minute')) !== '' ? minuteValue(text('minute')) + "'" : '';
        var scorerStyle = parts.scorer || config.style || {};
        var minuteStyle = parts.minute || config.style || {};
        var scorerSize = textApi.size(scorerStyle, 48);
        var minuteSize = textApi.size(minuteStyle, 48);
        var scorerX = Math.max(0, Math.min(canvas.width, Number(scorerStyle.x) >= 0 ? Number(scorerStyle.x) : 65));
        var scorerY = Math.max(0, Math.min(canvas.height, Number(scorerStyle.y) >= 0 ? Number(scorerStyle.y) : 1114));
        var minuteX = Math.max(0, Math.min(canvas.width, Number(minuteStyle.x) >= 0 ? Number(minuteStyle.x) : 65));
        var minuteY = Math.max(0, Math.min(canvas.height, Number(minuteStyle.y) >= 0 ? Number(minuteStyle.y) : 1114));
        var sameRow = Math.abs(minuteY - scorerY) <= Math.max(scorerSize, minuteSize) * 0.7;
        if (minuteText !== '') {
            textApi.drawLines(ctx, [minuteText], minuteX, minuteY, minuteStyle, minuteSize);
        }
        if (scorerName !== '') {
            var nameX = scorerX;
            if (minuteText !== '' && sameRow && minuteX <= scorerX) {
                var minuteWidth = textApi.textWidth(ctx, minuteText, minuteStyle, minuteSize);
                var gap = Math.round(minuteSize * 0.4);
                if (minuteX + minuteWidth + gap > nameX) {
                    nameX = minuteX + minuteWidth + gap;
                }
            }
            textApi.drawLines(ctx, [scorerName], nameX, scorerY, scorerStyle, scorerSize);
        }
        drawSponsors(ctx);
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

    bindMinutePicker(document.querySelector('[data-minute-picker]'));

    ['scorer', 'minute'].forEach(function (id) {
        document.getElementById(id).addEventListener('input', draw);
    });
    ['home', 'away'].forEach(function (id) {
        document.getElementById(id).addEventListener('input', function () {
            scoreEntered = true;
            draw();
        });
    });

    document.addEventListener('click', function (event) {
        if (openMinute && !openMinute.contains(event.target)) {
            closeMinute(openMinute);
        }
    });

    var saveButton = document.getElementById('save');
    saveButton.disabled = true;
    drawSponsors.ready.then(function () {
        saveButton.disabled = false;
    });
    saveButton.addEventListener('click', function () {
        saveGraphic(canvas, 'tor.jpg');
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
            textApi.load(parts.score),
            textApi.load(parts.scorer),
            textApi.load(parts.minute)
        ]).then(draw);
    };
    img.src = config.photo;
})();
