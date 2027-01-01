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
    var drawSponsors = textApi.loadSponsors(config.style && config.style.sponsors, draw);
    var goalsHost = document.getElementById('score-goals');
    var maxGoals = 20;
    var labels = config.labels || {};

    function text(id) {
        var el = document.getElementById(id);
        return el ? el.value.trim() : '';
    }

    function parseScore(id) {
        var value = parseInt(text(id), 10);
        if (isNaN(value) || value < 0) {
            return 0;
        }
        return value;
    }

    function goalCount() {
        return Math.min(maxGoals, parseScore('home') + parseScore('away'));
    }

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function (ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    function goalLabel(index) {
        return String(labels.goal || 'Tor {n}').replace('{n}', String(index + 1));
    }

    function minuteChoices() {
        var last = config.kind === 'final' ? 90 : 45;
        var options = [''];
        var minute;
        for (minute = 1; minute <= 45 && minute <= last; minute += 1) {
            options.push(String(minute));
        }
        if (config.kind === 'final') {
            for (minute = 1; minute <= 15; minute += 1) {
                options.push('45+' + minute);
            }
            for (minute = 46; minute <= 90; minute += 1) {
                options.push(String(minute));
            }
        }
        for (minute = 1; minute <= 15; minute += 1) {
            options.push(last + '+' + minute);
        }
        return options;
    }

    function ownSide() {
        return config.ownSide === 'away' ? 'away' : 'home';
    }

    function scoringSide(index) {
        return index < parseScore('home') ? 'home' : 'away';
    }

    function squadPlayers(key) {
        var squads = window.MCM_PLAYER_SQUADS;
        if (key && squads && Array.isArray(squads[key])) {
            return squads[key];
        }
        return Array.isArray(window.MCM_PLAYERS) ? window.MCM_PLAYERS : [];
    }

    function squadKey(side) {
        if (squadPlayers(side).length > 0) {
            return side;
        }
        var fallback = ownSide();
        if (squadPlayers(fallback).length > 0) {
            return fallback;
        }
        return '';
    }

    function pickerMarkup(id) {
        var placeholder = escapeHtml(labels.name || 'Name');
        return '<div class="club-picker player-picker" data-player-picker data-allow-manual data-squad="" data-placeholder="' + placeholder + '">' +
            '<div class="club-trigger">' +
            '<span class="player-face-slot" hidden></span>' +
            '<input class="club-query" id="' + id + '" type="text" maxlength="40" value="" placeholder="' + placeholder + '" autocomplete="off" spellcheck="false" enterkeyhint="done" aria-label="' + placeholder + '" aria-autocomplete="list" aria-expanded="false" aria-haspopup="listbox" readonly>' +
            '<span class="player-chosen-name" hidden></span>' +
            '<span class="player-number"></span>' +
            '<button class="player-clear" type="button" hidden aria-label="' + escapeHtml((window.MCM_I18N && window.MCM_I18N.clear_player) || 'Spieler entfernen') + '"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"></path></svg></button>' +
            '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2"></path></svg>' +
            '</div>' +
            '<div class="club-menu" role="listbox" hidden></div>' +
            '</div>';
    }

    function minuteValue(raw) {
        return String(raw || '').trim().replace(/['′’]+$/g, '');
    }

    function minuteMarkup(id) {
        var label = escapeHtml(labels.minute || 'Spielminute');
        return '<div class="club-picker minute-picker" data-minute-picker>' +
            '<div class="club-trigger">' +
            '<input class="club-query minute-query" id="' + id + '" type="text" maxlength="7" value="" placeholder="" autocomplete="off" spellcheck="false" inputmode="text" aria-label="' + label + '" aria-autocomplete="list" aria-expanded="false" aria-haspopup="listbox">' +
            '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2"></path></svg>' +
            '</div>' +
            '<div class="club-menu minute-menu" role="listbox" hidden></div>' +
            '</div>';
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
            if (value === '') {
                return;
            }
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

    function bindMinutePickers() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-minute-picker]'), bindMinutePicker);
    }

    function ensureGoalRow(index) {
        var row = document.getElementById('score-goal-' + index);
        if (row) {
            return row;
        }
        row = document.createElement('div');
        row.className = 'score-goal';
        row.id = 'score-goal-' + index;
        row.innerHTML =
            '<p class="score-goal-title">' + escapeHtml(goalLabel(index)) + '</p>' +
            '<label for="scorer-' + index + '">' + escapeHtml(labels.scorer || 'Torschütze') + '</label>' +
            pickerMarkup('scorer-' + index) +
            '<label for="minute-' + index + '">' + escapeHtml(labels.minute || 'Spielminute') + '</label>' +
            minuteMarkup('minute-' + index);
        goalsHost.appendChild(row);
        return row;
    }

    function clearPicker(picker) {
        if (typeof window.mcmClearPlayerPicker === 'function') {
            window.mcmClearPlayerPicker(picker);
            return;
        }
        var query = picker.querySelector('.club-query');
        var faceHost = picker.querySelector('.player-face-slot');
        var number = picker.querySelector('.player-number');
        var chosen = picker.querySelector('.player-chosen-name');
        var clear = picker.querySelector('.player-clear');
        picker.dataset.name = '';
        picker.classList.remove('is-filled');
        if (query) {
            query.value = '';
        }
        if (faceHost) {
            faceHost.replaceChildren();
            faceHost.hidden = true;
        }
        if (number) {
            number.textContent = '';
        }
        if (chosen) {
            chosen.textContent = '';
            chosen.hidden = true;
        }
        if (clear) {
            clear.hidden = true;
        }
    }

    function applyGoalSquad(row, index) {
        var picker = row.querySelector('[data-player-picker]');
        var title = row.querySelector('.score-goal-title');
        var side = scoringSide(index);
        var key = squadKey(side);
        if (title) {
            var sideLabel = side === 'home' ? (labels.home || 'Heim') : (labels.away || 'Gast');
            title.textContent = goalLabel(index) + ' · ' + sideLabel;
        }
        if (!picker) {
            return;
        }
        var previous = picker.dataset.squad || '';
        picker.dataset.squad = key;
        if (previous !== '' && previous !== key) {
            var name = picker.dataset.name || '';
            var stillThere = squadPlayers(key).some(function (player) {
                return player && player.name === name;
            });
            if (name !== '' && !stillThere) {
                clearPicker(picker);
            }
        }
    }

    function syncGoals() {
        if (!goalsHost) {
            return;
        }
        var count = goalCount();
        var index;
        goalsHost.hidden = count === 0;
        for (index = 0; index < Math.max(count, goalsHost.children.length); index += 1) {
            var row = index < count ? ensureGoalRow(index) : document.getElementById('score-goal-' + index);
            if (row) {
                row.hidden = index >= count;
                if (index < count) {
                    applyGoalSquad(row, index);
                }
            }
        }
        if (typeof window.mcmBindPlayerPickers === 'function') {
            window.mcmBindPlayerPickers();
        }
        bindMinutePickers();
    }

    function goalRows() {
        var rows = [];
        var count = goalCount();
        var index;
        for (index = 0; index < count; index += 1) {
            var scorer = document.getElementById('scorer-' + index);
            var picker = scorer ? scorer.closest('[data-player-picker]') : null;
            rows.push({
                name: picker ? String(picker.dataset.name || '').trim() : text('scorer-' + index),
                minute: minuteValue(text('minute-' + index))
            });
        }
        return rows;
    }

    function minuteSortValue(raw) {
        var match = String(raw || '').match(/^(\d+)(?:\+(\d+))?$/);
        if (!match) {
            return 9999;
        }
        return Number(match[1]) * 100 + Number(match[2] || 0);
    }

    function scorerGroups() {
        var groups = [];
        var indexByName = {};
        goalRows().forEach(function (row) {
            if (row.name === '' && row.minute === '') {
                return;
            }
            var key = row.name !== '' ? row.name : ('minute:' + row.minute + ':' + groups.length);
            if (indexByName[key] === undefined) {
                indexByName[key] = groups.length;
                groups.push({
                    name: row.name,
                    minutes: []
                });
            }
            if (row.minute !== '') {
                groups[indexByName[key]].minutes.push(row.minute);
            }
        });
        groups.forEach(function (group) {
            group.minutes.sort(function (left, right) {
                return minuteSortValue(left) - minuteSortValue(right);
            });
        });
        return groups;
    }

    function minuteLabel(minutes) {
        return minutes.map(function (minute) {
            return minute + "'";
        }).join(', ');
    }

    function placeCoord(style, axis, fallback) {
        var value = Number(style && style[axis]);
        var limit = axis === 'x' ? canvas.width : canvas.height;
        return Math.max(0, Math.min(limit, value >= 0 ? value : fallback));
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
        function paint(lines, part, fallbackSize) {
            if (!lines.length) {
                return;
            }
            var style = parts[part] || config.style || {};
            var placeX = Number(style.x);
            var placeY = Number(style.y);
            var x = Math.max(0, Math.min(canvas.width, placeX >= 0 ? placeX : 65));
            var y = Math.max(0, Math.min(canvas.height, placeY >= 0 ? placeY : 1306));
            textApi.drawLines(ctx, lines, x, y, style, textApi.size(style, fallbackSize, part === 'score' ? 320 : 200));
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
                paint([titleText], 'title', 72);
            }
        }
        paint([(text('home') || '0') + ' : ' + (text('away') || '0')], 'score', 96);
        paintScorerRows(parts);
        drawSponsors(ctx);
    }

    function paintScorerRows(parts) {
        var scorerStyle = parts.scorer || config.style || {};
        var minuteStyle = parts.minute || config.style || {};
        var scorerSize = textApi.size(scorerStyle, 48);
        var minuteSize = textApi.size(minuteStyle, 48);
        var rowGap = Math.max(scorerSize, minuteSize) * 1.15;
        var scorerX = placeCoord(scorerStyle, 'x', 65);
        var scorerY = placeCoord(scorerStyle, 'y', 1306);
        var minuteX = placeCoord(minuteStyle, 'x', 65);
        var minuteY = placeCoord(minuteStyle, 'y', 1306);
        var groups = scorerGroups();
        if (!groups.length) {
            if (config.defaultMinute) {
                textApi.drawLines(ctx, [config.defaultMinute + "'"], minuteX, minuteY, minuteStyle, minuteSize);
            }
            return;
        }
        groups.forEach(function (group, index) {
            var y = scorerY + index * rowGap;
            var minutes = minuteLabel(group.minutes);
            var nameX = scorerX;
            var drawMinuteX = minuteX;
            if (minutes !== '') {
                var minuteWidth = textApi.textWidth(ctx, minutes, minuteStyle, minuteSize);
                var gap = Math.round(minuteSize * 0.4);
                if (drawMinuteX >= nameX - 4) {
                    drawMinuteX = Math.min(minuteX, scorerX);
                    nameX = drawMinuteX + minuteWidth + gap;
                } else if (drawMinuteX + minuteWidth + gap > nameX) {
                    nameX = drawMinuteX + minuteWidth + gap;
                }
                textApi.drawLines(ctx, [minutes], drawMinuteX, y, minuteStyle, minuteSize);
            }
            if (group.name !== '') {
                textApi.drawLines(ctx, [group.name], nameX, y, scorerStyle, scorerSize);
            }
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
    if (typeof window.mcmBindPhotoBrightness === 'function') {
        window.mcmBindPhotoBrightness(draw);
    }

    ['home', 'away'].forEach(function (id) {
        var field = document.getElementById(id);
        if (field) {
            field.addEventListener('input', function () {
                syncGoals();
                draw();
            });
        }
    });
    if (goalsHost) {
        goalsHost.addEventListener('input', draw);
        goalsHost.addEventListener('change', draw);
    }
    var saveButton = document.getElementById('save');
    saveButton.disabled = true;
    drawSponsors.ready.then(function () {
        saveButton.disabled = false;
    });
    saveButton.addEventListener('click', function () {
        saveGraphic(canvas, config.file);
    });

    document.addEventListener('click', function (event) {
        if (openMinute && !openMinute.contains(event.target)) {
            closeMinute(openMinute);
        }
    });

    syncGoals();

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
