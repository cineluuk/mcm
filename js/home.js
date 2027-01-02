(function () {
    var calendar = document.getElementById('calendar');
    var matches = window.MCM_CALENDAR || [];
    if (!calendar) {
        return;
    }

    var today = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Europe/Zurich',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
    }).format(new Date());

    var now = Date.now();
    var LIVE_MS = 2 * 60 * 60 * 1000;

    var i18n = window.MCM_I18N || {};
    var locales = { de: 'de-CH', fr: 'fr-CH', it: 'it-CH', en: 'en-GB' };
    var labelFormat = new Intl.DateTimeFormat(locales[window.MCM_LANG] || 'de-CH', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'Europe/Zurich'
    });

    function dateAt(iso) {
        var parts = iso.split('-');
        return new Date(Date.UTC(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]), 10, 0, 0));
    }

    function esc(value) {
        return String(value).replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }

    function action(id, href, label, icon, open) {
        if (!open) {
            return '<span class="is-idle" aria-disabled="true"><span class="orb">' + icon + '</span><span>' + label + '</span></span>';
        }
        return '<a href="' + href + '"><span class="orb">' + icon + '</span><span>' + label + '</span></a>';
    }

    function photoAction(id, open) {
        return '<label class="shot' + (open ? '' : ' is-idle') + '"' + (open ? '' : ' aria-disabled="true"') + '>' +
            '<input type="file" accept="image/*" data-match="' + id + '"' + (open ? '' : ' disabled') + '>' +
            '<span class="orb">' + cameraIcon() + '</span><span>' + esc(i18n.photo || 'Foto') + '</span></label>';
    }

    function actionIcon(src, wide) {
        return '<span class="action-icon' + (wide ? ' action-icon-wide' : '') + '" style="--action-icon:url(' + src + ')" aria-hidden="true"></span>';
    }

    function cameraIcon() {
        return actionIcon('/assets/icon-camera.png', false);
    }

    function checkIcon() {
        return '<svg class="shot-check" viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><path d="M9.5 16.5l4.2 4.2 8.8-9.2"></path></svg>';
    }

    function failIcon() {
        return '<svg class="shot-fail" viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><circle cx="16" cy="16" r="14.2"></circle><path d="M11 11l10 10"></path><path d="M21 11L11 21"></path></svg>';
    }

    function progressRing() {
        return '<svg class="shot-progress" viewBox="0 0 36 36" aria-hidden="true"><circle cx="18" cy="18" r="16"></circle></svg>';
    }

    function shotCaption(shot) {
        if (!shot) {
            return null;
        }
        var spans = shot.querySelectorAll(':scope > span');
        for (var i = 0; i < spans.length; i++) {
            if (!spans[i].classList.contains('orb')) {
                return spans[i];
            }
        }
        return null;
    }

    function setShotProgress(shot, ratio) {
        if (!shot) {
            return;
        }
        var ring = shot.querySelector('.shot-progress');
        if (!ring) {
            shot.insertAdjacentHTML('beforeend', progressRing());
            ring = shot.querySelector('.shot-progress');
        }
        var circle = ring ? ring.querySelector('circle') : null;
        if (!circle) {
            return;
        }
        var length = 2 * Math.PI * 16;
        var value = Math.max(0, Math.min(1, ratio));
        circle.style.strokeDasharray = String(length);
        circle.style.strokeDashoffset = String(length * (1 - value));
    }

    function clearShotProgress(shot) {
        if (!shot) {
            return;
        }
        var ring = shot.querySelector('.shot-progress');
        if (ring) {
            ring.remove();
        }
    }

    function savedMatches() {
        try {
            var raw = sessionStorage.getItem('mcm-photo-saved');
            var list = raw ? JSON.parse(raw) : [];
            return Array.isArray(list) ? list.map(String) : [];
        } catch (err) {
            return [];
        }
    }

    function rememberSaved(id) {
        var list = savedMatches();
        if (list.indexOf(String(id)) === -1) {
            list.push(String(id));
        }
        try {
            sessionStorage.setItem('mcm-photo-saved', JSON.stringify(list));
        } catch (err) {
        }
    }

    function markSaved(shot, animate) {
        if (!shot) {
            return;
        }
        shot.classList.remove('is-uploading', 'is-failed');
        shot.classList.add('is-saved');
        if (!animate) {
            shot.classList.add('is-saved-still');
        }
        setShotProgress(shot, 1);
        var orb = shot.querySelector('.orb');
        if (orb) {
            orb.innerHTML = checkIcon();
        }
        var caption = shotCaption(shot);
        if (caption) {
            caption.textContent = i18n.photo || 'Foto';
        }
        var input = shot.querySelector('input');
        if (input) {
            input.value = '';
        }
        var note = shot.querySelector('.form-note, .form-error');
        if (note) {
            note.remove();
        }
    }

    function restoreShot(shot) {
        if (!shot) {
            return;
        }
        shot.classList.remove('is-saved', 'is-saved-still', 'is-uploading', 'is-failed');
        clearShotProgress(shot);
        var orb = shot.querySelector('.orb');
        if (orb) {
            orb.innerHTML = cameraIcon();
        }
        var caption = shotCaption(shot);
        if (caption) {
            caption.textContent = i18n.photo || 'Foto';
        }
        var input = shot.querySelector('input');
        if (input) {
            input.value = '';
        }
    }

    function clearSaved() {
        try {
            sessionStorage.removeItem('mcm-photo-saved');
        } catch (err) {
        }
        calendar.querySelectorAll('.shot.is-saved').forEach(restoreShot);
    }

    function peopleIcon() {
        return actionIcon('/assets/icon-lineup.png', true);
    }

    function ballIcon() {
        return actionIcon('/assets/icon-goal.png', false);
    }

    function liveBadge(match) {
        if (!match.kickoff) {
            return '';
        }
        return '<div class="live" data-start="' + Number(match.kickoff) + '" hidden><span>LIVE</span><i class="live-dot" aria-hidden="true"></i></div>';
    }

    var byDay = {};
    matches.forEach(function (match) {
        if (!match.day) {
            return;
        }
        if (!byDay[match.day]) {
            byDay[match.day] = [];
        }
        byDay[match.day].push(match);
    });
    Object.keys(byDay).forEach(function (iso) {
        byDay[iso].sort(function (left, right) {
            var byKickoff = Number(left.kickoff || 0) - Number(right.kickoff || 0);
            return byKickoff !== 0 ? byKickoff : Number(left.id || 0) - Number(right.id || 0);
        });
    });

    var days = Object.keys(byDay).sort();
    var nextDay = '';
    for (var i = 0; i < days.length; i += 1) {
        if (days[i] >= today) {
            nextDay = days[i];
            break;
        }
    }
    if (!nextDay && days.length) {
        nextDay = days[days.length - 1];
    }

    var holdMs = 2.5 * 60 * 60 * 1000;
    var focusMatchId = 0;
    var nextGames = byDay[nextDay] || [];
    if (nextGames.length) {
        focusMatchId = Number(nextGames[nextGames.length - 1].id || 0);
        for (var f = 0; f < nextGames.length; f += 1) {
            var start = Number(nextGames[f].kickoff || 0);
            if (!start || now < start + holdMs) {
                focusMatchId = Number(nextGames[f].id || 0);
                break;
            }
        }
    }

    function matchHtml(iso, match, firstOnDay) {
        var html = '<section class="day has-match' + (iso === today ? ' is-today' : '') + (iso === nextDay && Number(match.id) === focusMatchId ? ' is-next' : '') + '" data-date="' + iso + '" data-match="' + Number(match.id) + '" data-kickoff="' + Number(match.kickoff || 0) + '" id="day-' + iso + '-' + Number(match.id) + '">';
        html += '<div class="day-label">' + esc(labelFormat.format(dateAt(iso))) + '</div>';
        (function () {
            var home = '<span class="side">';
            if (match.homeLogo) {
                home += '<img src="' + esc(match.homeLogo) + '" alt="">';
            }
            home += '<span>' + esc(match.homeLabel || match.home || match.title) + '</span></span>';
            var fixture = home;
            if (match.away) {
                var away = '<span class="side side-away"><span>' + esc(match.awayLabel || match.away) + '</span>';
                if (match.awayLogo) {
                    away += '<img src="' + esc(match.awayLogo) + '" alt="">';
                }
                away += '</span>';
                fixture += '<span class="versus">–</span>' + away;
            }
            var body = liveBadge(match) + '<strong class="fixture">' + fixture + '</strong>';
            var detail = '';
            if (match.venue) {
                detail = esc(match.venue);
                if (match.time) {
                    detail += ', ' + esc(match.time);
                }
            } else if (match.time) {
                detail = esc(match.time);
            }
            var pencil = '<button class="edit-match" type="button" data-id="' + Number(match.id) + '" aria-label="' + esc(i18n.edit_match || 'Spiel ändern') + '"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M4 20h4l10.5-10.5a1.5 1.5 0 0 0 0-2.1L16.6 5.5a1.5 1.5 0 0 0-2.1 0L4 16v4z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M13.5 6.5l4 4" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></button>';
            var lock = '<span class="lock" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="11" width="14" height="10" rx="1"></rect><path d="M8 11V8a4 4 0 0 1 8 0v3"></path></svg></span>';
            if (match.open) {
                body += '<div class="meta-row"><span class="meta">' + detail + pencil + '</span></div>';
            } else {
                body = lock + body + '<div class="meta-row"><span class="meta">' + detail + '</span></div>';
            }
            if (match.open) {
                var id = Number(match.id);
                var onDay = iso === today;
                body += '<div class="match-actions' + (onDay ? '' : ' is-idle') + '">' +
                    photoAction(id, onDay) +
                    action(id, '/lineup.php?id=' + id, i18n.lineup || 'Aufstellung', peopleIcon(), onDay) +
                    action(id, '/goal.php?id=' + id, i18n.goal || 'Tor', ballIcon(), onDay) +
                    action(id, '/score.php?id=' + id + '&kind=pause', i18n.calendar_halftime || 'Halbzeit', '<span class="orb-num">45</span>', onDay) +
                    action(id, '/score.php?id=' + id + '&kind=final', i18n.calendar_fulltime || 'Endstand', '<span class="orb-num">90</span>', onDay) +
                    '</div>';
                html += '<div class="match">' + body + '</div>';
            } else {
                html += '<div class="match is-locked">' + body + '</div>';
            }
        })();
        html += '</section>';
        return html;
    }

    var html = '';
    if (!days.length) {
        html = '<p class="empty">' + esc(i18n.no_match || 'Noch kein Spiel. Trag eines mit dem Plus ein.') + '</p>';
    } else {
        days.forEach(function (iso) {
            (byDay[iso] || []).forEach(function (match, index) {
                html += matchHtml(iso, match, index === 0);
            });
        });
    }

    function fitTeamNames() {
        calendar.querySelectorAll('.match .fixture').forEach(function (fixture) {
            var names = fixture.querySelectorAll('.side span');
            if (!names.length || fixture.clientWidth < 40) {
                return;
            }
            var dash = fixture.querySelector('.versus');
            function apply(next) {
                fixture.style.setProperty('--team-name-size', next + 'px');
                for (var i = 0; i < names.length; i += 1) {
                    names[i].style.fontSize = next + 'px';
                }
                if (dash) {
                    dash.style.fontSize = next + 'px';
                }
            }
            function fits() {
                if (fixture.scrollWidth > fixture.clientWidth + 1) {
                    return false;
                }
                for (var i = 0; i < names.length; i += 1) {
                    if (names[i].scrollWidth > names[i].clientWidth + 1) {
                        return false;
                    }
                }
                return true;
            }
            var low = 12;
            var high = Math.max(28, Math.floor(fixture.clientWidth * 0.16));
            if (window.matchMedia('(min-width: 1101px)').matches) {
                high = Math.min(high, 53);
            } else {
                high = Math.min(high, 34);
            }
            var best = low;
            while (low <= high) {
                var mid = Math.floor((low + high) / 2);
                apply(mid);
                if (fits()) {
                    best = mid;
                    low = mid + 1;
                } else {
                    high = mid - 1;
                }
            }
            apply(best);
        });
    }

    function refreshLive() {
        var current = Date.now();
        calendar.querySelectorAll('.live').forEach(function (badge) {
            var start = Number(badge.getAttribute('data-start'));
            badge.hidden = !(start && current >= start && current < start + LIVE_MS);
        });
    }

    function visualTextBounds(node) {
        var style = window.getComputedStyle(node);
        var rect = node.getBoundingClientRect();
        var canvas = visualTextBounds.canvas || (visualTextBounds.canvas = document.createElement('canvas'));
        var context = canvas.getContext('2d');
        var fontSize = parseFloat(style.fontSize) || rect.height;
        var scale = 2;
        canvas.width = Math.max(2, Math.ceil(Math.max(rect.width, fontSize) * scale));
        canvas.height = Math.max(2, Math.ceil((rect.height + fontSize) * scale));
        context.setTransform(scale, 0, 0, scale, 0, 0);
        context.clearRect(0, 0, canvas.width, canvas.height);
        context.font = style.fontStyle + ' ' + style.fontWeight + ' ' + style.fontSize + ' ' + style.fontFamily;
        context.textBaseline = 'alphabetic';
        context.fillStyle = '#fff';
        var metrics = context.measureText(node.textContent || 'H');
        var ascent = metrics.fontBoundingBoxAscent || fontSize * 0.8;
        var descent = metrics.fontBoundingBoxDescent || fontSize * 0.2;
        var baseline = (rect.height - (ascent + descent)) / 2 + ascent;
        context.fillText(node.textContent || '', 0, baseline);
        var pixels = context.getImageData(0, 0, canvas.width, canvas.height).data;
        var top = null;
        var bottom = null;
        for (var y = 0; y < canvas.height; y += 1) {
            for (var x = 0; x < canvas.width; x += 1) {
                if (pixels[(y * canvas.width + x) * 4 + 3] > 20) {
                    if (top === null) {
                        top = y;
                    }
                    bottom = y;
                    break;
                }
            }
        }
        if (top === null) {
            return { top: rect.top, bottom: rect.bottom };
        }
        return {
            top: rect.top + top / scale,
            bottom: rect.top + (bottom + 1) / scale
        };
    }

    function placeLive() {
        if (!calendar.getClientRects().length) {
            return;
        }
        if (window.matchMedia('(max-width: 1100px)').matches) {
            calendar.querySelectorAll('.match .live[style]').forEach(function (live) {
                live.style.removeProperty('top');
            });
            return;
        }
        calendar.querySelectorAll('.match .live').forEach(function (live) {
            var match = live.parentElement;
            var names = match ? match.querySelectorAll('.fixture .side span') : [];
            if (!match || !names.length) {
                return;
            }
            var hidden = live.hidden;
            live.hidden = false;
            var matchRect = match.getBoundingClientRect();
            var scale = match.offsetHeight ? matchRect.height / match.offsetHeight : 1;
            if (!scale) {
                scale = 1;
            }
            var nameTop = visualTextBounds(names[0]).top;
            for (var i = 1; i < names.length; i += 1) {
                nameTop = Math.min(nameTop, visualTextBounds(names[i]).top);
            }
            var liveText = live.querySelector('span') || live;
            var liveBounds = visualTextBounds(liveText);
            var borderTop = (parseFloat(window.getComputedStyle(match).borderTopWidth) || 0) * scale;
            var gapTop = matchRect.top + borderTop;
            var targetCenter = (gapTop + nameTop) / 2;
            var liveCenter = (liveBounds.top + liveBounds.bottom) / 2;
            live.style.top = (live.offsetTop + (targetCenter - liveCenter) / scale) + 'px';
            live.hidden = hidden;
        });
    }

    function settleCards() {
        fitTeamNames();
        refreshLive();
        placeLive();
    }

    var cardFitFrame = 0;
    var cardFitPending = false;
    function queueCardFit() {
        cardFitPending = true;
        if (!cardFitFrame && !mobileCompact) {
            cardFitFrame = window.requestAnimationFrame(function () {
                cardFitFrame = 0;
                if (!mobileCompact) {
                    cardFitPending = false;
                    settleCards();
                    if (calendar.classList.contains('is-vertical')) {
                        centerSlides();
                        placeStack(0);
                    }
                }
            });
        }
    }

    if (!calendar.querySelector('.day, .empty')) {
        calendar.innerHTML = html;
    } else {
        calendar.querySelectorAll('.day').forEach(function (slide) {
            var iso = slide.getAttribute('data-date') || '';
            var label = slide.querySelector('.day-label');
            if (label && iso) {
                label.textContent = labelFormat.format(dateAt(iso));
            }
        });
    }
    var savedNow = String(window.MCM_PHOTO_SAVED || '');
    if (savedNow) {
        rememberSaved(savedNow);
    }
    savedMatches().forEach(function (id) {
        var input = calendar.querySelector('input[data-match="' + id + '"]');
        markSaved(input ? input.closest('.shot') : null, id === savedNow);
    });
    if (savedNow && window.history.replaceState) {
        window.history.replaceState(null, '', '/');
    }
    settleCards();
    queueCardFit();
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(queueCardFit);
    }
    calendar.querySelectorAll('.match .side img').forEach(function (logo) {
        if (!logo.complete) {
            logo.addEventListener('load', queueCardFit);
            logo.addEventListener('error', queueCardFit);
        }
    });
    setInterval(function () {
        refreshLive();
        placeLive();
    }, 20000);
    calendar.addEventListener('mcm:calendar-shown', function () {
        window.requestAnimationFrame(function () {
            refreshLive();
            placeLive();
        });
    });

    function markFailed(shot) {
        if (!shot) {
            return;
        }
        shot.classList.remove('is-uploading', 'is-saved', 'is-saved-still');
        shot.classList.add('is-failed');
        clearShotProgress(shot);
        var orb = shot.querySelector('.orb');
        if (orb) {
            orb.innerHTML = failIcon();
        }
        var caption = shotCaption(shot);
        if (caption) {
            caption.textContent = i18n.photo || 'Foto';
        }
        var input = shot.querySelector('input');
        if (input) {
            input.value = '';
        }
        var note = shot.querySelector('.form-note, .form-error');
        if (note) {
            note.remove();
        }
    }

    calendar.addEventListener('click', function (event) {
        if (typeof suppressClick !== 'undefined' && suppressClick) {
            return;
        }
        var link = event.target.closest('.match-actions a');
        if (!link || !calendar.contains(link)) {
            return;
        }
        clearSaved();
    });

    window.addEventListener('pageshow', function () {
        if (savedMatches().length === 0) {
            calendar.querySelectorAll('.shot.is-saved').forEach(restoreShot);
        }
    });

    function preparePhoto(file) {
        return new Promise(function (resolve) {
            var maxEdge = 2048;

            function finish(blob) {
                resolve(blob || file);
            }

            function draw(source, width, height) {
                var scale = Math.min(1, maxEdge / Math.max(width || 1, height || 1));
                var canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round((width || 1) * scale));
                canvas.height = Math.max(1, Math.round((height || 1) * scale));
                var ctx = canvas.getContext('2d');
                if (!ctx) {
                    finish(file);
                    return;
                }
                ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
                if (!canvas.toBlob) {
                    finish(file);
                    return;
                }
                canvas.toBlob(function (blob) {
                    finish(blob);
                }, 'image/jpeg', 0.86);
            }

            function fromImage() {
                var url = URL.createObjectURL(file);
                var img = new Image();
                img.onload = function () {
                    draw(img, img.naturalWidth, img.naturalHeight);
                    URL.revokeObjectURL(url);
                };
                img.onerror = function () {
                    URL.revokeObjectURL(url);
                    finish(file);
                };
                img.src = url;
            }

            if (window.createImageBitmap) {
                createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (bitmap) {
                    draw(bitmap, bitmap.width, bitmap.height);
                    if (bitmap.close) {
                        bitmap.close();
                    }
                }).catch(fromImage);
                return;
            }
            fromImage();
        });
    }

    var pendingUploads = new Map();
    var retryDelays = [1500, 3000, 6000, 12000, 24000];

    function showPhotoUploading(shot) {
        var caption = shotCaption(shot);
        shot.classList.remove('is-saved', 'is-saved-still', 'is-failed');
        shot.classList.add('is-uploading');
        var orb = shot.querySelector('.orb');
        if (orb) {
            orb.innerHTML = cameraIcon();
        }
        if (caption) {
            caption.textContent = i18n.loading || 'Lädt';
        }
        setShotProgress(shot, 0.04);
    }

    function sendPhotoUpload(job) {
        if (pendingUploads.get(job.matchId) !== job || !job.photo || job.xhr) {
            return;
        }
        window.clearTimeout(job.timer);
        if (navigator.onLine === false) {
            markFailed(job.shot);
            return;
        }
        showPhotoUploading(job.shot);
        var data = new FormData();
        data.append('csrf', window.MCM_CSRF || '');
        data.append('match', job.matchId);
        data.append('upload_id', job.uploadId);
        data.append('photo', job.photo, 'photo.jpg');
        var xhr = new XMLHttpRequest();
        job.xhr = xhr;
        xhr.open('POST', '/photos.php?match=' + encodeURIComponent(job.matchId));
        xhr.withCredentials = true;
        xhr.timeout = 120000;
        xhr.setRequestHeader('X-Requested-With', 'fetch');

        function failed(retry) {
            job.xhr = null;
            markFailed(job.shot);
            if (!retry) {
                pendingUploads.delete(job.matchId);
            } else if (navigator.onLine !== false && job.retries < retryDelays.length) {
                job.timer = window.setTimeout(function () {
                    sendPhotoUpload(job);
                }, retryDelays[job.retries]);
                job.retries += 1;
            }
        }

        xhr.upload.addEventListener('progress', function (progressEvent) {
            if (progressEvent.lengthComputable && progressEvent.total > 0) {
                setShotProgress(job.shot, Math.min(0.92, progressEvent.loaded / progressEvent.total));
            }
        });
        xhr.addEventListener('load', function () {
            var body = {};
            try {
                body = JSON.parse(xhr.responseText || '{}') || {};
            } catch (err) {
                body = {};
            }
            if (xhr.status < 200 || xhr.status >= 300 || !body.ok) {
                failed(xhr.status === 408 || xhr.status === 429 || xhr.status >= 500);
                return;
            }
            pendingUploads.delete(job.matchId);
            setShotProgress(job.shot, 1);
            rememberSaved(job.matchId);
            window.setTimeout(function () {
                markSaved(job.shot, true);
            }, 180);
        });
        ['error', 'abort', 'timeout'].forEach(function (event) {
            xhr.addEventListener(event, function () { failed(true); });
        });
        xhr.send(data);
    }

    window.addEventListener('online', function () {
        pendingUploads.forEach(function (job) {
            job.retries = 0;
            sendPhotoUpload(job);
        });
    });
    window.addEventListener('offline', function () {
        pendingUploads.forEach(function (job) {
            window.clearTimeout(job.timer);
            if (job.xhr) {
                job.xhr.abort();
            }
        });
    });

    calendar.addEventListener('change', function (event) {
        var input = event.target;
        if (!input.matches || !input.matches('input[data-match]')) {
            return;
        }
        var file = input.files && input.files[0];
        var shot = input.closest('.shot');
        if (!file || !shot || shot.classList.contains('is-uploading')) {
            return;
        }
        var id = input.getAttribute('data-match');
        var previous = pendingUploads.get(id);
        if (previous) {
            window.clearTimeout(previous.timer);
        }
        var bytes = window.crypto.getRandomValues(new Uint8Array(16));
        var job = {
            matchId: id,
            uploadId: Array.from(bytes, function (byte) { return byte.toString(16).padStart(2, '0'); }).join(''),
            shot: shot,
            retries: 0,
            timer: 0,
            photo: null,
            xhr: null
        };
        pendingUploads.set(id, job);
        showPhotoUploading(shot);
        preparePhoto(file).then(function (ready) {
            job.photo = ready;
            sendPhotoUpload(job);
        }).catch(function () {
            pendingUploads.delete(id);
            markFailed(shot);
        });
    });

    var desktopQuery = window.matchMedia('(min-width: 1101px)');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var slides = Array.prototype.slice.call(calendar.querySelectorAll('.day'));
    var slideIndex = -1;
    var drag = null;
    var suppressClick = false;
    var wheelLock = 0;
    var jumpTimer = 0;
    var jumpingHome = false;
    var slideTimer = 0;
    var sliding = false;
    var slideTarget = -1;
    var mobileVisible = [];
    var mobileFocus = -1;
    var mobileSelection = -1;
    var mobileVisual = 0;
    var mobileStep = 92;
    var mobileCompact = false;
    var mobileTravel = null;
    var mobileFrame = 0;
    var mobileOpening = [];
    var mobileWheel = { last: 0, direction: 0, distance: 0, consumed: false };

    function navButton(direction) {
        var button = document.createElement('button');
        button.className = 'cal-nav cal-nav-' + (direction < 0 ? 'prev' : 'next');
        button.type = 'button';
        button.setAttribute('aria-label', direction < 0 ? (i18n.prev_match || 'Vorheriges Spiel') : (i18n.next_match || 'Nächstes Spiel'));
        button.innerHTML = direction < 0
            ? '<svg viewBox="0 0 24 24" width="34" height="34" aria-hidden="true"><path d="M14.5 6L8.5 12l6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>'
            : '<svg viewBox="0 0 24 24" width="34" height="34" aria-hidden="true"><path d="M9.5 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>';
        button.addEventListener('click', function () {
            moveSlide(direction);
        });
        return button;
    }

    function ensureNav() {
        if (!calendar.querySelector('.cal-nav-prev')) {
            calendar.appendChild(navButton(-1));
            calendar.appendChild(navButton(1));
        }
        var prev = calendar.querySelector('.cal-nav-prev');
        var next = calendar.querySelector('.cal-nav-next');
        var atStart = slideIndex <= 0;
        var atEnd = slideIndex >= slides.length - 1;
        prev.hidden = slides.length < 2;
        next.hidden = slides.length < 2;
        prev.disabled = atStart;
        next.disabled = atEnd;
    }

    function removeNav() {
        calendar.querySelectorAll('.cal-nav').forEach(function (button) {
            button.remove();
        });
    }

    function clearSlides() {
        slides.forEach(function (slide) {
            slide.classList.remove('is-current', 'is-prev', 'is-next', 'is-near', 'is-far', 'is-away', 'is-visible');
            slide.removeAttribute('aria-hidden');
            slide.removeAttribute('data-offset');
            slide.style.removeProperty('transform');
            slide.style.removeProperty('opacity');
            slide.style.removeProperty('z-index');
            slide.style.removeProperty('pointer-events');
        });
    }

    function markSlide(slide, index) {
        var delta = index - slideIndex;
        var distance = Math.abs(delta);
        slide.classList.toggle('is-current', delta === 0);
        slide.classList.toggle('is-prev', delta === -1);
        slide.classList.toggle('is-next', delta === 1);
        slide.classList.toggle('is-near', distance === 1);
        slide.classList.toggle('is-far', distance === 2);
        slide.classList.toggle('is-away', distance > 2);
        slide.setAttribute('data-offset', String(delta));
        if (delta === 0) {
            slide.removeAttribute('aria-hidden');
        } else {
            slide.setAttribute('aria-hidden', 'true');
        }
    }

    function markMobileSelection() {
        if (mobileSelection < 0) {
            slides.forEach(markSlide);
        } else if (mobileSelection !== slideIndex) {
            for (var offset = -2; offset <= 2; offset += 1) {
                var previous = mobileSelection + offset;
                if (slides[previous]) {
                    markSlide(slides[previous], previous);
                }
                var next = slideIndex + offset;
                if (slides[next] && Math.abs(next - mobileSelection) > 2) {
                    markSlide(slides[next], next);
                }
            }
        }
        mobileSelection = slideIndex;
    }

    function layoutCarousel(keepCenter) {
        var on = slides.length > 0;
        var vertical = on && !desktopQuery.matches;
        calendar.classList.toggle('is-carousel', on);
        calendar.classList.toggle('is-vertical', vertical);
        if (!on) {
            clearSlides();
            removeNav();
            return;
        }
        if (slideIndex < 0) {
            slideIndex = currentMatchIndex();
        }
        if (slideIndex > slides.length - 1) {
            slideIndex = slides.length - 1;
        }
        if (slideIndex < 0) {
            slideIndex = 0;
        }
        if (vertical) {
            markMobileSelection();
            removeNav();
            centerSlides();
            paintMobileStack(slideIndex, false);
            updateTodayJump();
            return;
        }
        slides.forEach(markSlide);
        ensureNav();
        if (!keepCenter) {
            centerSlides();
        }
        placeStack(0);
        placeNav();
        if (!keepCenter) {
            settleCards();
            placeStack(0);
        }
        updateTodayJump();
        recenterSoon();
    }

    function easeOutCubic(t) {
        return 1 - Math.pow(1 - t, 3);
    }

    function lerp(from, to, amount) {
        return from + (to - from) * amount;
    }

    function desktopSideShift() {
        var current = slides[slideIndex];
        var dayWidth = current ? current.offsetWidth : 660;
        return Math.max(96, (calendar.clientWidth - 32 - (dayWidth * 0.7)) / 2);
    }

    function placeStackVisual(visualIndex) {
        var step = desktopSideShift();
        slides.forEach(function (slide, i) {
            var delta = i - visualIndex;
            var distance = Math.abs(delta);
            var visible = distance <= 1.35;
            var shift = Math.max(-1.35, Math.min(1.35, delta)) * step;
            var scale = lerp(1.04, 0.7, Math.min(1, distance));
            var opacity = distance <= 1 ? lerp(1, 0.5, distance) : lerp(0.5, 0, distance - 1);
            slide.style.opacity = visible ? opacity.toFixed(3) : '0';
            slide.style.zIndex = visible ? String(30 - Math.round(distance * 8)) : '0';
            slide.style.pointerEvents = distance <= 1.05 ? 'auto' : 'none';
            slide.style.transform = 'translate3d(calc(-50% + ' + shift.toFixed(2) + 'px), -50%, 0) scale(' + scale.toFixed(3) + ')';
        });
    }

    function mobileIndex(index) {
        return Math.max(0, Math.min(slides.length - 1, index));
    }

    function mobileDestination() {
        return mobileTravel ? mobileTravel.target : slideIndex;
    }

    function mobileTransform(shift, scale) {
        return 'translate3d(-50%, calc(-50% + ' + shift.toFixed(2) + 'px), 0) scale(' + scale.toFixed(3) + ')';
    }

    function mobileRestShift(index) {
        var delta = index - slideIndex;
        if (delta === 0) {
            return 0;
        }
        var currentHalf = slides[slideIndex].offsetHeight / 2;
        var neighbor = slides[slideIndex + Math.sign(delta)];
        var half = neighbor.offsetHeight / 2;
        if (delta === 1) {
            return currentHalf + 58 - half * 0.94;
        }
        if (delta === 2) {
            return currentHalf + 78 - slides[index].offsetHeight * 0.45;
        }
        var match = neighbor.querySelector('.match');
        var bottom = match ? match.offsetTop + match.offsetHeight : neighbor.offsetHeight;
        var above = -currentHalf - 5 - (bottom - half) * 0.94;
        if (delta === -1) {
            return above;
        }
        return above - half * 0.94 - 20 + slides[index].offsetHeight * 0.45;
    }

    function paintMobileStack(visual, compact) {
        var focus = compact ? Math.round(visual) : -1;
        if (focus !== mobileFocus) {
            if (slides[mobileFocus]) {
                slides[mobileFocus].classList.remove('is-travel-focus');
            }
            if (slides[focus]) {
                slides[focus].classList.add('is-travel-focus');
            }
            mobileFocus = focus;
        }
        var visible = [];
        for (var i = Math.max(0, Math.ceil(visual - 2.45)); i <= Math.min(slides.length - 1, Math.floor(visual + 2.45)); i += 1) {
            var delta = i - visual;
            var distance = Math.abs(delta);
            var slide = slides[i];
            var scale = distance <= 1 ? lerp(1, 0.94, distance) : lerp(0.94, 0.88, Math.min(1, distance - 1));
            var opacity = distance <= 1 ? lerp(1, 0.46, distance) : lerp(0.46, compact ? 0 : 0.22, (distance - 1) / 1.45);
            var shift = compact ? delta * mobileStep : mobileRestShift(i);
            visible.push(i);
            if (mobileVisible.indexOf(i) === -1) {
                slide.classList.add('is-visible');
            }
            slide.style.transform = mobileTransform(shift, scale);
            slide.style.opacity = opacity.toFixed(3);
            slide.style.zIndex = String(30 - Math.round(distance * 8));
            slide.style.pointerEvents = !compact && distance <= 1.05 ? 'auto' : 'none';
        }
        mobileVisible.forEach(function (index) {
            if (visible.indexOf(index) === -1) {
                slides[index].classList.remove('is-visible');
                slides[index].style.opacity = '0';
                slides[index].style.pointerEvents = 'none';
                // Park near the stage so distant matches do not grow its scrollable area.
                slides[index].style.transform = '';
                slides[index].style.zIndex = '0';
            }
        });
        mobileVisible = visible;
    }

    function placeStack(dragPx) {
        if (slideIndex < 0 || !calendar.classList.contains('is-carousel')) {
            return;
        }
        if (calendar.classList.contains('is-vertical')) {
            if (mobileCompact) {
                queueMobileFrame();
            } else {
                paintMobileStack(slideIndex, false);
            }
            return;
        }
        var step = desktopSideShift();
        placeStackVisual(slideIndex - dragPx / step);
    }

    function centerSlides() {
        if (!calendar.classList.contains('is-carousel')) {
            calendar.style.removeProperty('--slide-center');
            return;
        }
        var stage = calendar.getBoundingClientRect();
        var vertical = calendar.classList.contains('is-vertical');
        var center = (window.innerHeight / 2) - stage.top + (vertical ? 20 : 0);
        var current = calendar.querySelector('.day.is-current');
        var scale = vertical ? 1 : 1.04;
        var half = current ? ((current.offsetHeight * scale) / 2) + 12 : 180;
        var min = half;
        var max = Math.max(min, calendar.clientHeight - half);
        calendar.style.setProperty('--slide-center', Math.max(min, Math.min(max, center)) + 'px');
        calendar.classList.remove('is-fade-top', 'is-fade-bottom');
        layoutDesktopJumpGap();
    }

    function clearDesktopJumpGap() {
        var jump = document.getElementById('today-jump');
        var actions = document.querySelector('.home-actions');
        if (jump) {
            jump.style.removeProperty('bottom');
        }
        if (actions) {
            actions.style.removeProperty('transform');
        }
    }

    function layoutDesktopJumpGap(prepareAway) {
        var jump = document.getElementById('today-jump');
        var actions = document.querySelector('.home-actions');
        var home = document.querySelector('.home');
        if (!jump || !actions || !home || home.classList.contains('is-editing')) {
            clearDesktopJumpGap();
            return;
        }
        if (window.innerWidth < 1101 || calendar.classList.contains('is-vertical') || !calendar.classList.contains('is-carousel')) {
            clearDesktopJumpGap();
            return;
        }
        var away = prepareAway || jump.classList.contains('is-on');
        if (away && jump.classList.contains('is-on') && jump.style.bottom && !prepareAway) {
            return;
        }
        var jumpTransition = jump.style.transition;
        var actionsTransition = actions.style.transition;
        jump.style.transition = 'none';
        actions.style.transition = 'none';
        if (away) {
            home.classList.add('is-away');
        }
        clearDesktopJumpGap();
        var stage = calendar.getBoundingClientRect();
        var current = calendar.querySelector('.day.is-current');
        var half = current ? ((current.offsetHeight * 1.04) / 2) + 12 : 180;
        var min = half;
        var max = Math.max(min, calendar.clientHeight - half);
        var natural = Math.max(min, Math.min(max, (window.innerHeight / 2) - stage.top));
        calendar.style.setProperty('--slide-center', natural + 'px');
        if (!away) {
            jump.style.transition = jumpTransition;
            actions.style.transition = actionsTransition;
            return;
        }
        var match = current ? (current.querySelector('.match') || current) : null;
        var label = current ? current.querySelector('.day-label') : null;
        var title = document.querySelector('.home h1');
        if (!match || !title) {
            jump.style.transition = jumpTransition;
            actions.style.transition = actionsTransition;
            return;
        }
        var gap = jump.getBoundingClientRect().top - match.getBoundingClientRect().bottom;
        if (gap <= 0) {
            jump.style.transition = jumpTransition;
            actions.style.transition = actionsTransition;
            return;
        }
        var need = gap;
        var labelTop = (label || match).getBoundingClientRect().top;
        var titleRoom = Math.max(0, labelTop - title.getBoundingClientRect().bottom - 16);
        var bottomRoom = Math.max(0, window.innerHeight - actions.getBoundingClientRect().bottom - 16);
        var drop = Math.min(need, bottomRoom);
        var raise = Math.min(need - drop, titleRoom);
        if (raise > 0) {
            calendar.style.setProperty('--slide-center', (natural - raise).toFixed(2) + 'px');
            placeStack(0);
            placeNav();
        }
        var baseBottom = parseFloat(window.getComputedStyle(jump).bottom) || 76;
        if (drop > 0) {
            jump.style.bottom = (baseBottom - drop) + 'px';
        }
        void jump.offsetHeight;
        jump.style.transition = jumpTransition;
        actions.style.transition = actionsTransition;
        if (drop > 0) {
            actions.style.transform = 'translateY(' + drop.toFixed(2) + 'px)';
        }
    }

    function recenterSoon() {
        window.clearTimeout(recenterSoon.timer);
        recenterSoon.timer = window.setTimeout(function () {
            if (slideTimer || drag || calendar.classList.contains('is-dragging') || calendar.classList.contains('is-rewinding')) {
                return;
            }
            centerSlides();
            placeStack(0);
            placeNav();
        }, 520);
    }

    function offsetWithin(node, ancestor) {
        var left = 0;
        var top = 0;
        var el = node;
        while (el && el !== ancestor) {
            left += el.offsetLeft;
            top += el.offsetTop;
            el = el.offsetParent;
        }
        return { left: left, top: top };
    }

    function placeNav() {
        if (!calendar.classList.contains('is-carousel') || calendar.classList.contains('is-vertical')) {
            return;
        }
        var current = calendar.querySelector('.day.is-current');
        var prev = calendar.querySelector('.cal-nav-prev');
        var next = calendar.querySelector('.cal-nav-next');
        if (!current || !prev || !next) {
            return;
        }
        var match = current.querySelector('.match') || current;
        var scale = 1.04;
        var dayWidth = current.offsetWidth;
        var dayHeight = current.offsetHeight;
        var matchOffset = offsetWithin(match, current);
        var centerX = calendar.clientWidth / 2;
        var slideCenter = parseFloat(calendar.style.getPropertyValue('--slide-center'));
        if (!slideCenter) {
            slideCenter = calendar.clientHeight / 2;
        }
        var boxLeft = centerX + (matchOffset.left - (dayWidth / 2)) * scale;
        var boxRight = centerX + (matchOffset.left + match.offsetWidth - (dayWidth / 2)) * scale;
        var boxTop = slideCenter + (matchOffset.top - (dayHeight / 2)) * scale;
        var boxHeight = match.offsetHeight * scale;
        var size = prev.offsetWidth || 72;
        var gap = 18;
        var top = boxTop + (boxHeight / 2) - (size / 2);
        var prevLeft = boxLeft - gap - size;
        var nextLeft = boxRight + gap;
        var maxLeft = Math.max(8, calendar.clientWidth - size - 8);
        prev.style.top = top + 'px';
        next.style.top = top + 'px';
        prev.style.left = Math.max(8, Math.min(maxLeft, prevLeft)) + 'px';
        next.style.left = Math.max(8, Math.min(maxLeft, nextLeft)) + 'px';
    }

    function currentMatchIndex() {
        var holdMs = 2.5 * 60 * 60 * 1000;
        var nowMs = Date.now();
        var lastOnDay = -1;
        for (var i = 0; i < slides.length; i += 1) {
            if (slides[i].getAttribute('data-date') !== nextDay) {
                continue;
            }
            lastOnDay = i;
            var start = Number(slides[i].getAttribute('data-kickoff') || 0);
            if (!start || nowMs < start + holdMs) {
                return i;
            }
        }
        return lastOnDay >= 0 ? lastOnDay : 0;
    }

    function updateTodayJump() {
        var button = document.getElementById('today-jump');
        if (!button) {
            return;
        }
        var index = mobileTravel ? mobileTravel.target : (sliding && slideTarget >= 0 ? slideTarget : slideIndex);
        var current = slides[index];
        var away = !!current && current.getAttribute('data-date') !== nextDay;
        if (jumpingHome) {
            away = false;
        }
        var home = document.querySelector('.home');
        button.hidden = false;
        if (home) {
            home.classList.toggle('is-away', away);
        }
        if (away && (!button.classList.contains('is-on') || !button.style.bottom)) {
            layoutDesktopJumpGap(true);
        }
        button.classList.toggle('is-on', away);
        button.setAttribute('aria-hidden', away ? 'false' : 'true');
        if (!away) {
            layoutDesktopJumpGap();
        }
    }

    function cancelJump() {
        window.cancelAnimationFrame(jumpTimer);
        window.cancelAnimationFrame(slideTimer);
        jumpTimer = 0;
        slideTimer = 0;
        sliding = false;
        slideTarget = -1;
        calendar.classList.remove('is-rewinding', 'is-dragging');
        jumpingHome = false;
    }

    function cancelMobileOpening() {
        mobileOpening.forEach(function (animation) {
            animation.cancel();
        });
        mobileOpening = [];
    }

    function resetMobileMotion() {
        window.cancelAnimationFrame(mobileFrame);
        mobileFrame = 0;
        mobileTravel = null;
        mobileCompact = false;
        if (slides[mobileFocus]) {
            slides[mobileFocus].classList.remove('is-travel-focus');
        }
        mobileFocus = -1;
        cancelMobileOpening();
        calendar.classList.remove('is-shut');
    }

    function fixtureBounds(slide) {
        return (slide.querySelector('.fixture') || slide).getBoundingClientRect();
    }

    function startMobileTravel() {
        if (mobileCompact) {
            return;
        }
        var slide = slides[slideIndex];
        var before = fixtureBounds(slide);
        cancelMobileOpening();
        mobileVisual = slideIndex;
        mobileCompact = true;
        calendar.classList.add('is-shut');
        var match = slide.querySelector('.match') || slide;
        mobileStep = Math.max(78, Math.min(116, Math.round(match.offsetHeight * 0.78)));
        paintMobileStack(mobileVisual, true);

        // Keep the fixture under the finger when the detail rows close.
        var after = fixtureBounds(slide);
        var center = parseFloat(calendar.style.getPropertyValue('--slide-center')) || calendar.clientHeight / 2;
        calendar.style.setProperty('--slide-center', (center + before.top + before.height / 2 - after.top - after.height / 2) + 'px');
    }

    function finishMobileTravel(index, animate) {
        var before = new Map();
        if (animate && mobileCompact && typeof slides[index].animate === 'function') {
            mobileVisible.forEach(function (visibleIndex) {
                var slide = slides[visibleIndex];
                var match = slide.querySelector('.match') || slide;
                before.set(visibleIndex, {
                    fixture: fixtureBounds(slide),
                    height: match.getBoundingClientRect().height
                });
            });
        }
        resetMobileMotion();
        jumpingHome = false;
        slideIndex = index;
        mobileVisual = index;
        if (cardFitPending) {
            queueCardFit();
        }
        layoutCarousel();
        // Reveal only the selected box. Its final layout is measured once, outside the travel loop.
        mobileVisible.forEach(function (visibleIndex) {
            var start = before.get(visibleIndex);
            if (!start) {
                return;
            }
            var slide = slides[visibleIndex];
            var fixture = fixtureBounds(slide);
            var dy = start.fixture.top + start.fixture.height / 2 - fixture.top - fixture.height / 2;
            var transform = slide.style.transform;
            var from = { transform: 'translateY(' + dy.toFixed(2) + 'px) ' + transform };
            var to = { transform: transform };
            if (visibleIndex === index) {
                var bounds = slide.getBoundingClientRect();
                var half = start.height / 2;
                var mid = fixture.top + fixture.height / 2;
                var top = Math.max(0, mid - bounds.top - half);
                var bottom = Math.max(0, bounds.bottom - mid - half);
                from.clipPath = 'inset(' + top + 'px 0px ' + bottom + 'px 0px round 16px)';
                to.clipPath = 'inset(0px 0px 0px 0px round 0px)';
            }
            var animation = slide.animate([from, to], { duration: 165, easing: 'cubic-bezier(0.2, 0.8, 0.25, 1)' });
            mobileOpening.push(animation);
            animation.onfinish = function () {
                mobileOpening = mobileOpening.filter(function (item) { return item !== animation; });
            };
        });
    }

    function renderMobileFrame(now) {
        mobileFrame = 0;
        if (!mobileCompact) {
            return;
        }
        if (mobileTravel) {
            var progress = Math.min(1, (now - mobileTravel.started) / mobileTravel.duration);
            mobileVisual = lerp(mobileTravel.from, mobileTravel.target, easeOutCubic(Math.max(0, progress)));
            if (progress >= 1) {
                var target = mobileTravel.target;
                paintMobileStack(target, true);
                finishMobileTravel(target, true);
                return;
            }
        }
        paintMobileStack(mobileVisual, true);
        if (mobileTravel) {
            queueMobileFrame();
        }
    }

    function queueMobileFrame() {
        if (!mobileFrame) {
            mobileFrame = window.requestAnimationFrame(renderMobileFrame);
        }
    }

    function animateMobileTo(index) {
        var target = mobileIndex(index);
        if (reduceMotion) {
            finishMobileTravel(target, false);
            return;
        }
        if (!mobileCompact && target === slideIndex) {
            jumpingHome = false;
            return;
        }
        startMobileTravel();
        mobileTravel = {
            from: mobileVisual,
            target: target,
            started: performance.now(),
            duration: Math.max(95, Math.min(360, 100 + Math.abs(target - mobileVisual) * 84))
        };
        updateTodayJump();
        queueMobileFrame();
    }

    function finishSlide(target) {
        var day = slides[target];
        var match = day.querySelector('.match') || day;
        var before = match.getBoundingClientRect();
        slideIndex = target;
        sliding = false;
        slideTarget = -1;
        calendar.classList.add('is-dragging');
        layoutCarousel(true);
        var after = match.getBoundingClientRect();
        var dx = before.left - after.left;
        var dy = before.top - after.top;
        if ((Math.abs(dx) < 0.6 && Math.abs(dy) < 0.6) || reduceMotion) {
            calendar.classList.remove('is-dragging');
            return;
        }
        var base = day.style.transform;
        var started = performance.now();
        function settle(now) {
            var t = Math.min(1, Math.max(0, (now - started) / 160));
            var remaining = 1 - easeOutCubic(t);
            day.style.transform = 'translate3d(' + (dx * remaining).toFixed(2) + 'px, ' + (dy * remaining).toFixed(2) + 'px, 0) ' + base;
            if (t < 1) {
                slideTimer = window.requestAnimationFrame(settle);
                return;
            }
            slideTimer = 0;
            calendar.classList.remove('is-dragging');
            placeStack(0);
            placeNav();
        }
        day.style.transform = 'translate3d(' + dx.toFixed(2) + 'px, ' + dy.toFixed(2) + 'px, 0) ' + base;
        slideTimer = window.requestAnimationFrame(settle);
    }

    function animateToSlide(index, startVisual) {
        if (!calendar.classList.contains('is-carousel')) {
            return;
        }
        if (calendar.classList.contains('is-vertical')) {
            animateMobileTo(index);
            return;
        }
        if (index < 0 || index >= slides.length || (index === slideIndex && (startVisual == null || Math.abs(startVisual - slideIndex) < 0.01))) {
            placeStack(0);
            updateTodayJump();
            return;
        }
        cancelJump();
        if (reduceMotion) {
            goToSlide(index, true);
            return;
        }
        var from = startVisual == null ? slideIndex : startVisual;
        var duration = Math.max(280, Math.min(460, 220 + Math.abs(index - from) * 180));
        sliding = true;
        slideTarget = index;
        updateTodayJump();
        calendar.classList.add('is-dragging');
        var started = 0;
        function frame(now) {
            if (!started) {
                started = now;
            }
            var t = Math.min(1, (now - started) / duration);
            placeStackVisual(lerp(from, index, easeOutCubic(t)));
            if (t < 1) {
                slideTimer = window.requestAnimationFrame(frame);
                return;
            }
            slideTimer = 0;
            finishSlide(index);
        }
        slideTimer = window.requestAnimationFrame(frame);
    }

    function goToSlide(index, keepJump) {
        if (!keepJump) {
            cancelJump();
        }
        if (index >= 0 && index < slides.length) {
            slideIndex = index;
            layoutCarousel();
        } else {
            placeStack(0);
            updateTodayJump();
        }
    }

    function moveSlide(step) {
        if (calendar.classList.contains('is-vertical')) {
            animateMobileTo(mobileDestination() + step);
        } else if (reduceMotion) {
            goToSlide(slideIndex + step);
        } else if (!sliding) {
            animateToSlide(slideIndex + step, slideIndex);
        }
    }

    function jumpToCurrent() {
        var target = currentMatchIndex();
        if (calendar.classList.contains('is-vertical')) {
            jumpingHome = true;
            animateMobileTo(target);
            return;
        }
        cancelJump();
        jumpingHome = true;
        updateTodayJump();
        if (reduceMotion || Math.abs(target - slideIndex) <= 1) {
            jumpingHome = false;
            goToSlide(target, true);
            return;
        }
        calendar.classList.add('is-rewinding');
        slides.forEach(function (slide) {
            slide.classList.remove('is-current');
        });
        var from = slideIndex;
        var distance = target - from;
        var duration = Math.min(740, 210 + Math.abs(distance) * 105);
        var started = 0;
        function frame(now) {
            if (!started) {
                started = now;
            }
            var t = Math.min(1, (now - started) / duration);
            placeStackVisual(lerp(from, target, easeOutCubic(t)));
            if (t < 1) {
                jumpTimer = window.requestAnimationFrame(frame);
                return;
            }
            jumpTimer = 0;
            jumpingHome = false;
            calendar.classList.remove('is-rewinding');
            finishSlide(target);
        }
        jumpTimer = window.requestAnimationFrame(frame);
    }

    function showNext() {
        if (!mobileCompact && !drag && !sliding) {
            layoutCarousel();
        }
    }
    if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
    }
    function updateFade() {
        var overflow = calendar.scrollHeight - calendar.clientHeight;
        calendar.classList.toggle('is-fade-top', overflow > 8 && calendar.scrollTop > 4);
        calendar.classList.toggle('is-fade-bottom', overflow > 8 && calendar.scrollHeight - calendar.scrollTop - calendar.clientHeight > 4);
    }

    function revealHome() {
        var home = document.querySelector('.home');
        if (!home || home.classList.contains('is-ready')) {
            return;
        }
        home.classList.remove('is-booting');
        home.classList.add('is-ready');
    }

    function waitForHomeReady() {
        var home = document.querySelector('.home');
        if (!home || !home.classList.contains('is-booting')) {
            return;
        }
        var pending = 0;
        var fontsDone = !(document.fonts && document.fonts.ready);
        var revealed = false;
        function maybeReveal() {
            if (!revealed && pending <= 0 && fontsDone) {
                revealed = true;
                revealHome();
            }
        }
        function track(img) {
            if (!img || img.complete) {
                return;
            }
            pending += 1;
            function done() {
                pending -= 1;
                maybeReveal();
            }
            img.addEventListener('load', done);
            img.addEventListener('error', done);
        }
        document.querySelectorAll('.brand-lockup img, #calendar .day.is-current img, #calendar .day.is-near img, #calendar .day.is-prev img, #calendar .day.is-next img').forEach(track);
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(function () {
                fontsDone = true;
                maybeReveal();
            }).catch(function () {
                fontsDone = true;
                maybeReveal();
            });
        }
        maybeReveal();
        window.setTimeout(revealHome, 1100);
    }

    showNext();
    updateFade();
    waitForHomeReady();
    requestAnimationFrame(function () {
        showNext();
        updateFade();
    });
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(function () {
            showNext();
            updateFade();
        });
    }
    window.addEventListener('pageshow', function () {
        showNext();
        updateFade();
    });
    var calendarWidth = window.innerWidth;
    window.addEventListener('resize', function () {
        var widthChanged = window.innerWidth !== calendarWidth;
        calendarWidth = window.innerWidth;
        if (widthChanged) {
            queueCardFit();
        }
        if (mobileCompact || drag) {
            return;
        }
        updateFade();
        clearDesktopJumpGap();
        centerSlides();
        if (document.getElementById('today-jump') && document.getElementById('today-jump').classList.contains('is-on')) {
            layoutDesktopJumpGap(true);
        }
        placeStack(0);
        placeNav();
    });
    calendar.addEventListener('scroll', updateFade, { passive: true });

    if (desktopQuery.addEventListener) {
        desktopQuery.addEventListener('change', function () {
            if (mobileTravel) {
                slideIndex = mobileTravel.target;
            } else if (mobileCompact) {
                slideIndex = Math.round(mobileVisual);
            }
            drag = null;
            cancelJump();
            resetMobileMotion();
            mobileVisible = [];
            mobileSelection = -1;
            clearSlides();
            showNext();
            updateFade();
            queueCardFit();
        });
    }

    calendar.addEventListener('pointerdown', function (event) {
        if (!calendar.classList.contains('is-carousel') || slides.length < 2 || drag || !event.isPrimary || event.button !== 0) {
            return;
        }
        suppressClick = false;
        var vertical = calendar.classList.contains('is-vertical');
        if ((!vertical || event.pointerType !== 'touch') && event.target.closest('.cal-nav, a, button, input, label')) {
            return;
        }
        if (!vertical && sliding && slideTarget >= 0) {
            goToSlide(slideTarget);
        }
        drag = {
            id: event.pointerId,
            vertical: vertical,
            x: event.clientX,
            y: event.clientY,
            started: event.timeStamp,
            lastPoint: vertical ? event.clientY : event.clientX,
            lastTime: event.timeStamp,
            moved: false,
            far: false,
            offset: 0,
            velocity: 0
        };
        if (!vertical) {
            drag.step = desktopSideShift();
        }
    });

    function updateDrag(event) {
        var dx = event.clientX - drag.x;
        var dy = event.clientY - drag.y;
        var primary = drag.vertical ? dy : dx;
        var secondary = drag.vertical ? dx : dy;
        if (!drag.moved) {
            if (Math.abs(primary) <= 8 || Math.abs(primary) <= Math.abs(secondary)) {
                return;
            }
            drag.moved = true;
            if (event.type === 'pointermove') {
                try {
                    calendar.setPointerCapture(event.pointerId);
                } catch (err) {
                    // The browser can end a pointer before a queued move is delivered.
                }
            }
            if (drag.vertical) {
                drag.base = mobileDestination();
                startMobileTravel();
                drag.startVisual = mobileVisual;
                mobileTravel = null;
                jumpingHome = false;
            } else {
                cancelJump();
                calendar.classList.add('is-dragging');
            }
        }
        var point = drag.vertical ? event.clientY : event.clientX;
        if (point !== drag.lastPoint) {
            drag.velocity = (point - drag.lastPoint) / Math.max(8, event.timeStamp - drag.lastTime);
            drag.lastPoint = point;
            drag.lastTime = event.timeStamp;
        }
        var previousOffset = drag.offset;
        drag.offset = Math.sign(primary) * Math.max(0, Math.abs(primary) - 8);
        if (!drag.vertical) {
            placeStack(drag.offset);
            return;
        }
        if (!drag.far && event.timeStamp - drag.started >= 220 && Math.abs(primary) >= 54) {
            drag.far = true;
        }
        if (drag.far) {
            // Use each movement increment so reversing at either end responds immediately.
            var previousVisual = drag.visual === undefined ? drag.startVisual : drag.visual;
            drag.visual = mobileIndex(previousVisual - (drag.offset - previousOffset) / mobileStep);
        } else {
            var distance = Math.max(-1, Math.min(1, drag.offset / mobileStep));
            drag.visual = mobileIndex(drag.startVisual - distance);
        }
        mobileVisual = drag.visual;
        queueMobileFrame();
    }

    calendar.addEventListener('pointermove', function (event) {
        if (drag && drag.id === event.pointerId) {
            updateDrag(event);
        }
    });

    window.addEventListener('pointerup', function (event) {
        if (!drag || drag.id !== event.pointerId) {
            return;
        }
        if ((drag.vertical ? event.clientY : event.clientX) !== drag.lastPoint) {
            updateDrag(event);
        }
        var released = drag;
        drag = null;
        if (!released.moved) {
            return;
        }

        suppressClick = true;
        var distance = Math.abs(released.offset);
        var flick = event.timeStamp - released.lastTime < 90
            && Math.abs(released.velocity) > 0.45
            && Math.sign(released.velocity) === Math.sign(released.offset)
            && distance >= 12;
        var direction = released.offset < 0 ? 1 : -1;
        if (released.vertical) {
            var target = released.base;
            if (released.far) {
                target = Math.round(released.visual);
            } else if (distance >= 25 || flick) {
                target += direction;
            }
            animateMobileTo(target);
            return;
        }
        var threshold = Math.max(36, released.step * 0.28);
        var target = slideIndex + (distance >= threshold || flick ? direction : 0);
        animateToSlide(mobileIndex(target), slideIndex - released.offset / released.step);
    });

    function cancelPointer(event) {
        if (!drag || drag.id !== event.pointerId) {
            return;
        }
        var cancelled = drag;
        drag = null;
        if (!cancelled.moved) {
            return;
        }
        suppressClick = true;
        if (cancelled.vertical) {
            animateMobileTo(cancelled.far ? Math.round(cancelled.visual) : cancelled.base);
        } else {
            animateToSlide(slideIndex, slideIndex - cancelled.offset / cancelled.step);
        }
    }

    calendar.addEventListener('pointercancel', cancelPointer);
    calendar.addEventListener('lostpointercapture', function (event) {
        // Touch initially captures on the tapped child. Its capture is released when the calendar takes over.
        if (event.target === calendar) {
            cancelPointer(event);
        }
    });

    calendar.addEventListener('click', function (event) {
        if (suppressClick && event.detail !== 0) {
            suppressClick = false;
            event.preventDefault();
            event.stopPropagation();
            return;
        }
        if (!calendar.classList.contains('is-carousel')) {
            return;
        }
        var slide = event.target.closest('.day');
        if (!slide || slide.classList.contains('is-current')) {
            return;
        }
        var index = slides.indexOf(slide);
        var jump = Math.abs(index - slideIndex);
        var reach = calendar.classList.contains('is-vertical') ? 3 : 1;
        if (index < 0 || jump < 1 || jump > reach) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        animateToSlide(index, slideIndex);
    }, true);

    function scrollMobile(event) {
        var delta = event.deltaY;
        if (!delta || Math.abs(delta) <= Math.abs(event.deltaX) || event.ctrlKey) {
            return;
        }
        event.preventDefault();
        if (drag) {
            return;
        }
        var direction = Math.sign(delta);
        var discrete = event.deltaMode !== 0 || Math.abs(delta) === 100 || Math.abs(delta) === 120;
        if (discrete) {
            moveSlide(direction);
            return;
        }
        // A trackpad sends a burst of events for one swipe, including momentum.
        if (event.timeStamp - mobileWheel.last > 140 || direction !== mobileWheel.direction) {
            mobileWheel.direction = direction;
            mobileWheel.distance = 0;
            mobileWheel.consumed = false;
        }
        mobileWheel.last = event.timeStamp;
        mobileWheel.distance += Math.abs(delta);
        if (!mobileWheel.consumed && mobileWheel.distance >= 26) {
            mobileWheel.consumed = true;
            moveSlide(direction);
        }
    }

    calendar.addEventListener('wheel', function (event) {
        if (!calendar.classList.contains('is-carousel') || slides.length < 2) {
            return;
        }
        if (calendar.classList.contains('is-vertical')) {
            scrollMobile(event);
            return;
        }
        var delta = Math.abs(event.deltaX) > Math.abs(event.deltaY) ? event.deltaX : 0;
        if (Math.abs(delta) < 16 || Date.now() < wheelLock) {
            return;
        }
        event.preventDefault();
        wheelLock = Date.now() + (reduceMotion ? 0 : 480);
        moveSlide(delta > 0 ? 1 : -1);
    }, { passive: false });

    var todayJump = document.getElementById('today-jump');
    if (todayJump) {
        todayJump.addEventListener('click', function () {
            jumpToCurrent();
        });
    }

    var navFlashTimer = 0;

    function flashNav(direction) {
        if (calendar.classList.contains('is-vertical')) {
            return;
        }
        var prev = calendar.querySelector('.cal-nav-prev');
        var next = calendar.querySelector('.cal-nav-next');
        var button = direction < 0 ? prev : next;
        if (prev) {
            prev.classList.remove('is-key');
        }
        if (next) {
            next.classList.remove('is-key');
        }
        if (!button || button.hidden || button.disabled) {
            return;
        }
        void button.offsetWidth;
        button.classList.add('is-key');
        window.clearTimeout(navFlashTimer);
        navFlashTimer = window.setTimeout(function () {
            if (prev) {
                prev.classList.remove('is-key');
            }
            if (next) {
                next.classList.remove('is-key');
            }
        }, 220);
    }

    document.addEventListener('keydown', function (event) {
        if (!calendar.classList.contains('is-carousel')) {
            return;
        }
        var tag = document.activeElement ? document.activeElement.tagName : '';
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
            return;
        }
        var vertical = calendar.classList.contains('is-vertical');
        if (event.key === (vertical ? 'ArrowDown' : 'ArrowRight')) {
            event.preventDefault();
            flashNav(1);
            moveSlide(1);
        } else if (event.key === (vertical ? 'ArrowUp' : 'ArrowLeft')) {
            event.preventDefault();
            flashNav(-1);
            moveSlide(-1);
        }
    });
})();
