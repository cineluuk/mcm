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
                    action(id, '/score.php?id=' + id + '&kind=pause', i18n.halftime || 'Halbzeit', '<span class="orb-num">45</span>', onDay) +
                    action(id, '/score.php?id=' + id + '&kind=final', i18n.fulltime || 'Endstand', '<span class="orb-num">90</span>', onDay) +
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
        var mobile = window.matchMedia('(max-width: 1100px)').matches;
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
            var targetCenter = (gapTop + nameTop) / 2 + (mobile ? 2 * scale : 0);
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
    requestAnimationFrame(settleCards);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(settleCards);
    }
    calendar.querySelectorAll('.match .side img').forEach(function (logo) {
        if (!logo.complete) {
            logo.addEventListener('load', settleCards);
            logo.addEventListener('error', settleCards);
        }
    });
    window.addEventListener('resize', settleCards);
    setInterval(function () {
        refreshLive();
        placeLive();
    }, 20000);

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

    function finishShot(shot, caption, text, failed) {
        if (failed) {
            markFailed(shot);
            return;
        }
        shot.classList.remove('is-uploading');
        if (caption) {
            caption.textContent = i18n.photo || 'Foto';
        }
        var input = shot.querySelector('input');
        if (input) {
            input.value = '';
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
        preparePhoto(file).then(function (ready) {
            var data = new FormData();
            data.append('csrf', window.MCM_CSRF || '');
            data.append('match', id);
            data.append('photo', ready, 'photo.jpg');
            var xhr = new XMLHttpRequest();
            xhr.open('POST', '/photos.php?match=' + encodeURIComponent(id));
            xhr.withCredentials = true;
            xhr.timeout = 120000;
            xhr.setRequestHeader('X-Requested-With', 'fetch');
            xhr.upload.addEventListener('progress', function (progressEvent) {
                if (!progressEvent.lengthComputable || progressEvent.total <= 0) {
                    return;
                }
                setShotProgress(shot, Math.min(0.92, progressEvent.loaded / progressEvent.total));
            });
            xhr.addEventListener('load', function () {
                var body = {};
                try {
                    body = JSON.parse(xhr.responseText || '{}');
                } catch (err) {
                    body = {};
                }
                if (xhr.status < 200 || xhr.status >= 300 || !body.ok) {
                    markFailed(shot);
                    return;
                }
                setShotProgress(shot, 1);
                rememberSaved(id);
                window.setTimeout(function () {
                    markSaved(shot, true);
                }, 180);
            });
            xhr.addEventListener('error', function () {
                markFailed(shot);
            });
            xhr.addEventListener('abort', function () {
                markFailed(shot);
            });
            xhr.addEventListener('timeout', function () {
                markFailed(shot);
            });
            xhr.send(data);
        }).catch(function () {
            markFailed(shot);
        });
    });

    var desktopQuery = window.matchMedia('(min-width: 1101px)');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var slides = Array.prototype.slice.call(calendar.querySelectorAll('.day'));
    var slideIndex = -1;
    var frozenShift = null;
    var drag = null;
    var suppressClick = false;
    var wheelLock = 0;
    var jumpTimer = 0;
    var jumpingHome = false;
    var openTimer = 0;
    var cardShut = false;
    var slideTimer = 0;
    var sliding = false;
    var slideTarget = -1;
    var dragFrame = 0;
    var motionOffset = 0;
    var collapseAnim = null;
    var flowStep = 0;
    var shutTravel = false;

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
            slide.classList.remove('is-current', 'is-prev', 'is-next', 'is-near', 'is-far', 'is-away', 'is-open');
            slide.removeAttribute('aria-hidden');
            slide.removeAttribute('data-offset');
            slide.style.removeProperty('transform');
            slide.style.removeProperty('opacity');
            slide.style.removeProperty('z-index');
            slide.style.removeProperty('pointer-events');
        });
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
        slides.forEach(function (slide, i) {
            var delta = i - slideIndex;
            var abs = Math.abs(delta);
            slide.classList.toggle('is-current', delta === 0);
            slide.classList.toggle('is-prev', delta === -1);
            slide.classList.toggle('is-next', delta === 1);
            slide.classList.toggle('is-near', abs === 1);
            slide.classList.toggle('is-far', abs === 2);
            slide.classList.toggle('is-away', abs > 2);
            slide.setAttribute('data-offset', String(delta));
            if (delta === 0) {
                slide.removeAttribute('aria-hidden');
            } else {
                slide.setAttribute('aria-hidden', 'true');
            }
            if (vertical && !calendar.classList.contains('is-flow') && (!calendar.classList.contains('is-unfolding') || delta !== 0)) {
                slide.classList.remove('is-open');
            }
        });
        if (vertical) {
            removeNav();
        } else {
            ensureNav();
        }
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

    function easeInOutCubic(t) {
        return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
    }

    function currentMatchNode() {
        var day = slides[slideIndex];
        return day ? (day.querySelector('.match') || day) : null;
    }

    function clearUnfoldInline(day) {
        if (!day) {
            return;
        }
        day.querySelectorAll('.day-label, .meta-row, .match-actions, .meta, .edit-match').forEach(function (node) {
            node.style.removeProperty('max-height');
            node.style.removeProperty('min-height');
            node.style.removeProperty('opacity');
            node.style.removeProperty('margin-top');
            node.style.removeProperty('margin-bottom');
            node.style.removeProperty('overflow');
            node.style.removeProperty('padding-top');
            node.style.removeProperty('padding-bottom');
        });
    }

    function currentMotionOffset() {
        if (drag && drag.moved) {
            return drag.offset;
        }
        return motionOffset;
    }

    function matchCenterY(match) {
        if (!match) {
            return 0;
        }
        var box = match.getBoundingClientRect();
        return box.top + box.height / 2;
    }

    function slideCenterValue() {
        var center = parseFloat(calendar.style.getPropertyValue('--slide-center'));
        return center || (calendar.clientHeight / 2);
    }

    function pinMatchCenter(beforeCenter) {
        var match = currentMatchNode();
        if (!match) {
            return;
        }
        var afterCenter = matchCenterY(match);
        calendar.style.setProperty('--slide-center', (slideCenterValue() + (beforeCenter - afterCenter)).toFixed(2) + 'px');
    }

    function captureShiftMap() {
        frozenShift = null;
        var next = {};
        for (var delta = -slides.length; delta <= slides.length; delta += 1) {
            next[delta] = restingShift(delta);
        }
        return next;
    }

    function freezeCollapsedShifts() {
        frozenShift = captureShiftMap();
    }

    function lerpShiftMaps(fromMap, toMap, amount) {
        var next = {};
        for (var delta = -slides.length; delta <= slides.length; delta += 1) {
            var from = fromMap && Object.prototype.hasOwnProperty.call(fromMap, delta) ? fromMap[delta] : 0;
            var to = toMap && Object.prototype.hasOwnProperty.call(toMap, delta) ? toMap[delta] : from;
            next[delta] = from + (to - from) * amount;
        }
        frozenShift = next;
    }

    function endUnfold() {
        if (openTimer) {
            window.cancelAnimationFrame(openTimer);
        }
        openTimer = 0;
        collapseAnim = null;
        cardShut = false;
        frozenShift = null;
        motionOffset = 0;
        calendar.classList.remove('is-unfolding', 'is-shut', 'is-measuring');
        slides.forEach(function (slide) {
            slide.classList.remove('is-open');
            clearUnfoldInline(slide);
        });
        window.requestAnimationFrame(function () {
            if (!calendar.classList.contains('is-dragging') && !calendar.classList.contains('is-unfolding') && !openTimer) {
                calendar.classList.remove('is-animating');
            }
        });
    }

    function measureFoldSizes(day) {
        var sizes = { label: 36, meta: 48, actions: 120 };
        if (!day) {
            return sizes;
        }
        var label = day.querySelector('.day-label');
        var metaRow = day.querySelector('.meta-row');
        var actions = day.querySelector('.match-actions');
        sizes.label = label ? label.offsetHeight : 36;
        sizes.meta = metaRow ? metaRow.offsetHeight : 48;
        sizes.actions = actions ? actions.offsetHeight : 120;
        function pad(node) {
            if (!node) {
                return { top: 0, bottom: 0, mt: 0, mb: 0 };
            }
            var style = window.getComputedStyle(node);
            return {
                top: parseFloat(style.paddingTop) || 0,
                bottom: parseFloat(style.paddingBottom) || 0,
                mt: parseFloat(style.marginTop) || 0,
                mb: parseFloat(style.marginBottom) || 0
            };
        }
        sizes.labelPad = pad(label);
        sizes.metaPad = pad(metaRow);
        sizes.actionsPad = pad(actions);
        return sizes;
    }

    function finishCollapseNow() {
        if (!calendar.classList.contains('is-vertical')) {
            collapseAnim = null;
            return;
        }
        var match = currentMatchNode();
        var beforeCenter = match ? matchCenterY(match) : 0;
        collapseAnim = null;
        cardShut = true;
        calendar.classList.add('is-unfolding', 'is-shut', 'is-animating');
        slides.forEach(function (slide) {
            slide.classList.remove('is-open');
            clearUnfoldInline(slide);
        });
        if (match) {
            pinMatchCenter(beforeCenter);
        }
        freezeCollapsedShifts();
        placeStack(currentMotionOffset());
    }

    function collapseForMotion() {
        if (!calendar.classList.contains('is-vertical') || reduceMotion) {
            return;
        }
        if (cardShut && calendar.classList.contains('is-shut') && !collapseAnim) {
            calendar.classList.add('is-animating');
            return;
        }
        if (openTimer) {
            window.cancelAnimationFrame(openTimer);
            openTimer = 0;
        }
        finishCollapseNow();
    }

    function startCollapseMotion() {
        if (!calendar.classList.contains('is-vertical') || reduceMotion) {
            return;
        }
        if (collapseAnim || (cardShut && calendar.classList.contains('is-shut'))) {
            calendar.classList.add('is-animating');
            return;
        }
        var day = slides[slideIndex];
        if (openTimer) {
            window.cancelAnimationFrame(openTimer);
            openTimer = 0;
        }
        var match = currentMatchNode();
        var beforeCenter = match ? matchCenterY(match) : 0;
        var sizes = measureFoldSizes(day);
        var openShifts = captureShiftMap();
        cardShut = true;
        calendar.classList.add('is-unfolding', 'is-animating');
        calendar.classList.remove('is-shut');
        if (day) {
            day.classList.add('is-open');
            clearUnfoldInline(day);
        }
        calendar.style.setProperty('--unfold-label', sizes.label + 'px');
        calendar.style.setProperty('--unfold-meta', sizes.meta + 'px');
        calendar.style.setProperty('--unfold-actions', sizes.actions + 'px');
        calendar.classList.add('is-shut');
        slides.forEach(function (slide) {
            slide.classList.remove('is-open');
            clearUnfoldInline(slide);
        });
        if (match) {
            pinMatchCenter(beforeCenter);
        }
        var collapsedShifts = captureShiftMap();
        calendar.classList.remove('is-shut');
        if (day) {
            day.classList.add('is-open');
            clearUnfoldInline(day);
        }
        if (match) {
            pinMatchCenter(beforeCenter);
        }
        frozenShift = openShifts;
        collapseAnim = {
            day: day,
            sizes: sizes,
            openShifts: openShifts,
            collapsedShifts: collapsedShifts,
            started: 0,
            duration: 110
        };
        placeStack(currentMotionOffset());
    }

    function tickCollapse(now) {
        if (!collapseAnim) {
            return;
        }
        if (!collapseAnim.started) {
            collapseAnim.started = now;
        }
        var t = Math.min(1, (now - collapseAnim.started) / collapseAnim.duration);
        var p = easeInOutCubic(t);
        var match = currentMatchNode();
        var beforeCenter = match ? matchCenterY(match) : 0;
        if (collapseAnim.day) {
            applyUnfoldProgress(collapseAnim.day, 1 - p, collapseAnim.sizes);
        }
        if (collapseAnim.openShifts && collapseAnim.collapsedShifts) {
            lerpShiftMaps(collapseAnim.openShifts, collapseAnim.collapsedShifts, p);
        }
        if (match) {
            pinMatchCenter(beforeCenter);
        }
        if (t >= 1) {
            finishCollapseNow();
        }
    }

    function driveMotion(now) {
        dragFrame = 0;
        tickCollapse(now || performance.now());
        if (drag || collapseAnim || motionOffset) {
            placeStack(currentMotionOffset());
        }
        if (drag || collapseAnim) {
            dragFrame = window.requestAnimationFrame(driveMotion);
        }
    }

    function queueMotionFrame() {
        if (!dragFrame) {
            dragFrame = window.requestAnimationFrame(driveMotion);
        }
    }

    function markCardOpen(animate) {
        calendar.classList.remove('is-shut');
        cardShut = false;
        slides.forEach(function (slide, i) {
            slide.classList.toggle('is-open', i === slideIndex);
        });
        if (!animate || reduceMotion || !calendar.classList.contains('is-vertical')) {
            centerSlides();
            placeStack(0);
            settleCards();
            placeStack(0);
        }
    }

    function shutCards() {
        collapseForMotion();
    }

    function staggerProgress(progress, start, end) {
        if (progress <= start) {
            return 0;
        }
        if (progress >= end) {
            return 1;
        }
        return easeOutCubic((progress - start) / (end - start));
    }

    function unfoldFromDistance(dist) {
        if (dist >= 0.92) {
            return 0;
        }
        if (dist <= 0.04) {
            return 1;
        }
        var t = (0.92 - dist) / 0.88;
        return t * t * (3 - 2 * t);
    }

    function foldSizesReady(sizes) {
        return !!(sizes && sizes.label > 0 && sizes.meta > 0 && sizes.actions > 0);
    }

    function cacheFoldSizes(slide) {
        var fallback = { label: 36, meta: 48, actions: 120 };
        if (!slide) {
            return fallback;
        }
        if (foldSizesReady(slide._foldSizes)) {
            return slide._foldSizes;
        }
        var measuring = calendar.classList.contains('is-measuring');
        var folds = slide.querySelectorAll('.day-label, .meta-row, .match-actions, .meta, .edit-match');
        var label = slide.querySelector('.day-label');
        clearUnfoldInline(slide);
        if (slide.classList.contains('is-current') && label && label.offsetHeight > 0) {
            slide._foldSizes = measureFoldSizes(slide);
            if (foldSizesReady(slide._foldSizes)) {
                return slide._foldSizes;
            }
        }
        calendar.classList.add('is-measuring', 'is-flow');
        calendar.classList.remove('is-unfolding', 'is-shut');
        slide.classList.add('is-measure', 'is-open');
        folds.forEach(function (node) {
            node.style.setProperty('max-height', 'none', 'important');
            node.style.setProperty('opacity', '1', 'important');
            node.style.removeProperty('min-height');
            node.style.removeProperty('padding-top');
            node.style.removeProperty('padding-bottom');
            node.style.removeProperty('margin-top');
            node.style.removeProperty('margin-bottom');
        });
        slide._foldSizes = measureFoldSizes(slide);
        folds.forEach(function (node) {
            node.style.removeProperty('max-height');
            node.style.removeProperty('opacity');
            node.style.removeProperty('margin-top');
        });
        if (!foldSizesReady(slide._foldSizes)) {
            slide._foldSizes.label = slide._foldSizes.label || fallback.label;
            slide._foldSizes.meta = slide._foldSizes.meta || fallback.meta;
            slide._foldSizes.actions = slide._foldSizes.actions || fallback.actions;
        }
        slide.classList.remove('is-measure');
        calendar.classList.add('is-unfolding');
        if (!measuring) {
            calendar.classList.remove('is-measuring');
        }
        return slide._foldSizes;
    }

    function applyFlowProgress(day, progress) {
        var sizes = cacheFoldSizes(day);
        var fade = Math.max(0, Math.min(1, progress));
        day.classList.toggle('is-open', fade > 0.02);
        if (fade >= 0.999) {
            clearUnfoldInline(day);
            day.classList.add('is-open');
            return;
        }
        applyUnfoldProgress(day, fade, sizes);
        var label = day.querySelector('.day-label');
        var metaRow = day.querySelector('.meta-row');
        var actions = day.querySelector('.match-actions');
        var meta = day.querySelector('.meta');
        var edit = day.querySelector('.edit-match');
        var labelP = staggerProgress(fade, 0.04, 0.46);
        var metaP = staggerProgress(fade, 0.2, 0.74);
        var actionP = staggerProgress(fade, 0.38, 1);
        function paint(node, amount) {
            if (!node) {
                return;
            }
            node.style.opacity = String(amount);
        }
        if (label) {
            label.style.maxHeight = (sizes.label * labelP).toFixed(2) + 'px';
            paint(label, labelP);
        }
        if (metaRow) {
            metaRow.style.maxHeight = (sizes.meta * metaP).toFixed(2) + 'px';
            paint(metaRow, metaP);
        }
        if (actions) {
            actions.style.maxHeight = (sizes.actions * actionP).toFixed(2) + 'px';
            actions.style.marginTop = (((sizes.actionsPad && sizes.actionsPad.mt) || 14) * actionP).toFixed(2) + 'px';
            paint(actions, actionP);
        }
        paint(meta, metaP);
        paint(edit, actionP);
    }

    function beginFlowUnfold() {
        if (!calendar.classList.contains('is-vertical') || reduceMotion) {
            return;
        }
        if (openTimer) {
            window.cancelAnimationFrame(openTimer);
            openTimer = 0;
        }
        var starting = !calendar.classList.contains('is-flow');
        collapseAnim = null;
        cardShut = false;
        frozenShift = null;
        calendar.classList.remove('is-shut');
        calendar.classList.add('is-flow', 'is-unfolding', 'is-animating');
        slides.forEach(function (slide, i) {
            if (Math.abs(i - slideIndex) <= 2) {
                if (starting) {
                    slide._foldSizes = null;
                }
                cacheFoldSizes(slide);
            }
        });
        if (!flowStep) {
            flowStep = Math.max(48, Math.abs(restingShift(1) - restingShift(0)) || stackStep());
        }
    }

    function syncFlowUnfold(visualIndex) {
        if (!calendar.classList.contains('is-flow')) {
            return;
        }
        slides.forEach(function (slide, i) {
            var dist = Math.abs(i - visualIndex);
            applyFlowProgress(slide, dist > 1.4 ? 0 : unfoldFromDistance(dist));
        });
    }

    function endFlowUnfold() {
        if (openTimer) {
            window.cancelAnimationFrame(openTimer);
            openTimer = 0;
        }
        collapseAnim = null;
        cardShut = false;
        frozenShift = null;
        flowStep = 0;
        motionOffset = 0;
        calendar.classList.add('is-animating');
        calendar.classList.remove('is-flow', 'is-unfolding', 'is-shut', 'is-measuring');
        slides.forEach(function (slide) {
            slide.classList.remove('is-open', 'is-measure');
            clearUnfoldInline(slide);
        });
        centerSlides();
        placeStack(0);
        settleCards();
        placeStack(0);
        calendar.classList.remove('is-animating');
    }

    function applyUnfoldProgress(day, progress, sizes) {
        var label = day.querySelector('.day-label');
        var metaRow = day.querySelector('.meta-row');
        var actions = day.querySelector('.match-actions');
        var meta = day.querySelector('.meta');
        var edit = day.querySelector('.edit-match');
        var fade = Math.max(0, Math.min(1, progress));
        if (progress >= 1) {
            clearUnfoldInline(day);
            return;
        }
        function fold(node, height, pad, marginTop) {
            if (!node) {
                return;
            }
            var box = pad || { top: 0, bottom: 0, mt: 0, mb: 0 };
            node.style.maxHeight = (height * progress).toFixed(2) + 'px';
            node.style.minHeight = (height * progress).toFixed(2) + 'px';
            node.style.paddingTop = (box.top * progress).toFixed(2) + 'px';
            node.style.paddingBottom = (box.bottom * progress).toFixed(2) + 'px';
            node.style.marginTop = ((marginTop == null ? box.mt : marginTop) * progress).toFixed(2) + 'px';
            node.style.marginBottom = (box.mb * progress).toFixed(2) + 'px';
            node.style.opacity = String(fade);
            node.style.overflow = 'hidden';
        }
        fold(label, sizes.label, sizes.labelPad);
        fold(metaRow, sizes.meta, sizes.metaPad);
        fold(actions, sizes.actions, sizes.actionsPad, sizes.actionsPad ? sizes.actionsPad.mt : 14);
        if (meta) {
            meta.style.opacity = String(fade);
        }
        if (edit) {
            edit.style.opacity = String(fade);
        }
    }

    function openSettledCard() {
        if (!calendar.classList.contains('is-vertical')) {
            return;
        }
        if (openTimer) {
            window.cancelAnimationFrame(openTimer);
            openTimer = 0;
        }
        if (reduceMotion) {
            endUnfold();
            centerSlides();
            placeStack(0);
            settleCards();
            placeStack(0);
            return;
        }
        var day = slides[slideIndex];
        var match = day ? day.querySelector('.match') : null;
        if (!day || !match) {
            endUnfold();
            centerSlides();
            placeStack(0);
            return;
        }
        collapseForMotion();
        motionOffset = 0;
        frozenShift = null;
        var fromCenter = slideCenterValue();
        var folds = day.querySelectorAll('.day-label, .meta-row, .match-actions, .meta, .edit-match');
        calendar.classList.add('is-measuring', 'is-animating');
        calendar.classList.remove('is-unfolding', 'is-shut');
        day.classList.add('is-open');
        folds.forEach(function (node) {
            node.style.setProperty('max-height', 'none', 'important');
            node.style.setProperty('opacity', '1', 'important');
            node.style.removeProperty('min-height');
            node.style.removeProperty('padding-top');
            node.style.removeProperty('padding-bottom');
            node.style.removeProperty('margin-top');
            node.style.removeProperty('margin-bottom');
        });
        void match.offsetHeight;
        var sizes = measureFoldSizes(day);
        calendar.style.setProperty('--unfold-label', sizes.label + 'px');
        calendar.style.setProperty('--unfold-meta', sizes.meta + 'px');
        calendar.style.setProperty('--unfold-actions', sizes.actions + 'px');
        folds.forEach(function (node) {
            node.style.removeProperty('max-height');
            node.style.removeProperty('opacity');
            node.style.removeProperty('margin-top');
        });
        calendar.classList.add('is-unfolding', 'is-shut', 'is-measuring');
        markCardOpen(true);
        clearUnfoldInline(day);
        settleCards();
        centerSlides();
        placeStack(0);
        var toCenter = slideCenterValue() || fromCenter;
        calendar.classList.add('is-shut');
        calendar.classList.remove('is-measuring');
        slides.forEach(function (slide) {
            slide.classList.remove('is-open');
        });
        applyUnfoldProgress(day, 0, sizes);
        calendar.style.setProperty('--slide-center', fromCenter.toFixed(2) + 'px');
        placeStack(0);
        markCardOpen(true);
        applyUnfoldProgress(day, 0, sizes);
        var started = 0;
        var duration = 460;
        function follow(now) {
            if (!started) {
                started = now;
            }
            var t = Math.min(1, (now - started) / duration);
            var p = easeOutCubic(t);
            applyUnfoldProgress(day, p, sizes);
            calendar.style.setProperty('--slide-center', (fromCenter + (toCenter - fromCenter) * p).toFixed(2) + 'px');
            placeStack(0);
            if (t < 1) {
                openTimer = window.requestAnimationFrame(follow);
                return;
            }
            openTimer = 0;
            applyUnfoldProgress(day, 1, sizes);
            calendar.classList.remove('is-unfolding', 'is-shut', 'is-measuring');
            settleCards();
            centerSlides();
            placeStack(0);
            endUnfold();
            centerSlides();
            placeStack(0);
        }
        openTimer = window.requestAnimationFrame(follow);
    }

    function recenterOpenedCard() {
        var from = parseFloat(calendar.style.getPropertyValue('--slide-center'));
        centerSlides();
        var to = parseFloat(calendar.style.getPropertyValue('--slide-center'));
        if (!from || !to || Math.abs(to - from) < 0.6 || reduceMotion) {
            endUnfold();
            centerSlides();
            placeStack(0);
            settleCards();
            placeStack(0);
            return;
        }
        calendar.classList.add('is-animating');
        calendar.style.setProperty('--slide-center', from.toFixed(2) + 'px');
        placeStack(0);
        var started = 0;
        function frame(now) {
            if (!started) {
                started = now;
            }
            var t = Math.min(1, (now - started) / 280);
            calendar.style.setProperty('--slide-center', (from + (to - from) * easeOutCubic(t)).toFixed(2) + 'px');
            placeStack(0);
            if (t < 1) {
                openTimer = window.requestAnimationFrame(frame);
                return;
            }
            openTimer = 0;
            endUnfold();
            centerSlides();
            placeStack(0);
            settleCards();
            placeStack(0);
        }
        openTimer = window.requestAnimationFrame(frame);
    }

    function lerp(from, to, amount) {
        return from + (to - from) * amount;
    }

    function stackStep() {
        var current = calendar.querySelector('.day.is-current');
        var vertical = calendar.classList.contains('is-vertical');
        if (!current) {
            return vertical ? 72 : 180;
        }
        return vertical
            ? Math.max(86, Math.round(current.offsetHeight * 0.46))
            : Math.max(168, Math.round(current.offsetWidth * 0.62));
    }

    function stackPose(visual, vertical, step1, step2) {
        var abs = Math.abs(visual);
        var sign = visual < 0 ? -1 : (visual > 0 ? 1 : 0);
        var scale;
        var shift;
        var opacity;
        var z;
        if (abs <= 1) {
            scale = lerp(1, vertical ? 0.94 : 0.7, abs);
            shift = lerp(0, step1, abs);
            opacity = lerp(1, vertical ? 0.46 : 0.5, abs);
            z = 30 - Math.round(abs * 8);
        } else if (vertical && abs <= 2.45) {
            scale = lerp(0.94, 0.88, Math.min(1, abs - 1));
            shift = lerp(step1, step2, Math.min(1, abs - 1));
            opacity = lerp(0.46, 0.22, Math.min(1, (abs - 1) / 1.45));
            z = 22 - Math.round((abs - 1) * 8);
        } else if (abs < 2) {
            scale = lerp(0.7, 0.7, abs - 1);
            shift = lerp(step1, step2, abs - 1);
            opacity = lerp(0.5, 0, abs - 1);
            z = 22 - Math.round((abs - 1) * 8);
        } else {
            return null;
        }
        return {
            scale: scale,
            shift: shift * sign,
            opacity: opacity,
            z: z
        };
    }

    function cardHalf(slide, scale, vertical) {
        return ((vertical ? slide.offsetHeight : slide.offsetWidth) * scale) / 2;
    }

    function matchBottomFromCenter(slide, scale) {
        var match = slide.querySelector('.match');
        var bottom = match ? (match.offsetTop + match.offsetHeight) : slide.offsetHeight;
        return (bottom - (slide.offsetHeight / 2)) * scale;
    }

    function desktopSideShift() {
        var current = slides[slideIndex];
        var dayWidth = current ? current.offsetWidth : 660;
        return Math.max(96, (calendar.clientWidth - 32 - (dayWidth * 0.7)) / 2);
    }

    function restingShift(delta, originIndex) {
        var origin = originIndex == null ? slideIndex : originIndex;
        if (originIndex == null && frozenShift && Object.prototype.hasOwnProperty.call(frozenShift, delta)) {
            return frozenShift[delta];
        }
        if (delta === 0) {
            return 0;
        }
        var vertical = calendar.classList.contains('is-vertical');
        var current = slides[origin];
        if (!current) {
            return 0;
        }
        if (!vertical) {
            return delta * desktopSideShift();
        }
        var sign = delta < 0 ? -1 : 1;
        var abs = Math.abs(delta);
        var peekNear = vertical ? 58 : Math.round(current.offsetWidth * 0.74);
        var peekFar = vertical ? 20 : Math.round(current.offsetWidth * 0.22);
        var edge = cardHalf(current, 1, vertical);
        var shift = 0;
        for (var step = 1; step <= abs; step += 1) {
            var card = slides[origin + (sign * step)];
            if (!card) {
                break;
            }
            var scale = step === 1 ? (vertical ? 0.94 : 0.7) : (vertical ? (step === 2 ? 0.9 : 0.86) : 0.7);
            if (vertical && sign < 0) {
                if (step === 1) {
                    shift = -(current.offsetHeight / 2) - 5 - matchBottomFromCenter(card, scale);
                } else {
                    var previous = slides[origin - (step - 1)];
                    var previousScale = step === 2 ? 0.94 : (step === 3 ? 0.9 : 0.86);
                    var previousTop = restingShift(-(step - 1), originIndex) - cardHalf(previous, previousScale, true);
                    var gap = step === 2 ? peekFar : 22;
                    shift = previousTop - gap + cardHalf(card, scale, true);
                }
                continue;
            }
            edge += step === 1 ? peekNear : (step === 2 ? peekFar : (vertical ? 22 : peekFar));
            shift = sign < 0
                ? -edge + cardHalf(card, scale, vertical)
                : edge - cardHalf(card, scale, vertical);
            edge = Math.abs(shift) + cardHalf(card, scale, vertical);
        }
        return shift;
    }

    function shiftFor(visual) {
        var low = Math.floor(visual);
        var high = Math.ceil(visual);
        if (low === high) {
            return restingShift(low);
        }
        return lerp(restingShift(low), restingShift(high), visual - low);
    }

    function flowOriginShift(cardIndex, visualIndex) {
        var low = Math.max(0, Math.min(slides.length - 1, Math.floor(visualIndex)));
        var high = Math.max(0, Math.min(slides.length - 1, Math.ceil(visualIndex)));
        if (low === high) {
            return restingShift(cardIndex - low, low);
        }
        return lerp(
            restingShift(cardIndex - low, low),
            restingShift(cardIndex - high, high),
            visualIndex - Math.floor(visualIndex)
        );
    }

    function flowScale(cardIndex, visualIndex, step1) {
        var pose = stackPose(cardIndex - visualIndex, true, step1, step1);
        return pose ? pose.scale : 0.88;
    }

    function separateFlowShifts(shifts, visualIndex, step1) {
        var focus = Math.max(0, Math.min(slides.length - 1, Math.round(visualIndex)));
        var focusSlide = slides[focus];
        if (!focusSlide) {
            return;
        }
        var focusScale = flowScale(focus, visualIndex, step1);
        var focusTop = shifts[focus] - cardHalf(focusSlide, focusScale, true);
        var focusBottom = shifts[focus] + cardHalf(focusSlide, focusScale, true);
        var i;
        for (i = focus - 1; i >= 0; i -= 1) {
            var above = slides[i];
            if (!above) {
                break;
            }
            var aboveScale = flowScale(i, visualIndex, step1);
            var matchBottom = shifts[i] + matchBottomFromCenter(above, aboveScale);
            var limit = focusTop - 12;
            if (matchBottom > limit) {
                shifts[i] -= matchBottom - limit;
            }
            focusTop = shifts[i] - cardHalf(above, aboveScale, true);
        }
        for (i = focus + 1; i < slides.length; i += 1) {
            var below = slides[i];
            if (!below) {
                break;
            }
            var belowScale = flowScale(i, visualIndex, step1);
            var belowOpen = unfoldFromDistance(Math.abs(i - visualIndex));
            var belowTop = shifts[i] - cardHalf(below, belowScale, true);
            var peek = belowOpen < 0.28 ? (1 - (belowOpen / 0.28)) * 46 : 0;
            var minTop = focusBottom + 12 - peek;
            if (belowTop < minTop) {
                shifts[i] += minTop - belowTop;
            }
            focusBottom = shifts[i] + cardHalf(below, belowScale, true);
        }
    }

    function flowShiftMap(visualIndex, step1) {
        var shifts = [];
        slides.forEach(function (_slide, i) {
            shifts[i] = flowOriginShift(i, visualIndex);
        });
        separateFlowShifts(shifts, visualIndex, step1);
        return shifts;
    }

    function parkHidden(slide, visual, vertical) {
        var edge = vertical ? 2.45 : 1.35;
        var parked = visual < 0 ? -edge : edge;
        var shift = shiftFor(parked).toFixed(2) + 'px';
        var scale = vertical ? '0.880' : '0.700';
        slide.style.opacity = '0';
        slide.style.pointerEvents = 'none';
        slide.style.zIndex = '0';
        slide.style.transform = vertical
            ? 'translate3d(-50%, calc(-50% + ' + shift + '), 0) scale(' + scale + ')'
            : 'translate3d(calc(-50% + ' + shift + '), -50%, 0) scale(' + scale + ')';
    }

    function placeStackVisual(visualIndex, settleIndex, settleAmount) {
        if (!calendar.classList.contains('is-carousel')) {
            return;
        }
        var current = slides[slideIndex];
        if (!current) {
            return;
        }
        var vertical = calendar.classList.contains('is-vertical');
        if (vertical && calendar.classList.contains('is-flow')) {
            syncFlowUnfold(visualIndex);
        }
        var step1 = Math.max(48, Math.abs(restingShift(1) - restingShift(0)) || stackStep());
        var flowShifts = vertical && calendar.classList.contains('is-flow') ? flowShiftMap(visualIndex, step1) : null;
        var blend = settleAmount == null ? 0 : Math.max(0, Math.min(1, settleAmount));
        slides.forEach(function (slide, i) {
            var visual = i - visualIndex;
            var pose = stackPose(visual, vertical, step1, step1);
            if (!pose || (!vertical && Math.abs(visual) > 1.35) || (vertical && Math.abs(visual) > 2.45)) {
                parkHidden(slide, visual, vertical);
                return;
            }
            var shiftValue = flowShifts ? flowShifts[i] : shiftFor(visual);
            if (blend > 0 && settleIndex != null) {
                shiftValue = lerp(shiftValue, restingShift(i - settleIndex, settleIndex), blend);
            }
            var shift = shiftValue.toFixed(2) + 'px';
            var scale = vertical ? pose.scale : lerp(1.04, 0.7, Math.min(1, Math.abs(visual)));
            slide.style.opacity = pose.opacity.toFixed(3);
            slide.style.zIndex = String(pose.z);
            slide.style.pointerEvents = Math.abs(visual) <= 1.05 ? 'auto' : 'none';
            slide.style.transform = vertical
                ? 'translate3d(-50%, calc(-50% + ' + shift + '), 0) scale(' + scale.toFixed(3) + ')'
                : 'translate3d(calc(-50% + ' + shift + '), -50%, 0) scale(' + scale.toFixed(3) + ')';
        });
    }

    function placeStack(dragPx) {
        if (!calendar.classList.contains('is-carousel')) {
            return;
        }
        var current = calendar.querySelector('.day.is-current');
        if (!current) {
            return;
        }
        var vertical = calendar.classList.contains('is-vertical');
        var step1 = Math.max(48, Math.abs(restingShift(1) - restingShift(0)) || stackStep());
        if (drag && drag.step) {
            step1 = drag.step;
        }
        var progress = dragPx / step1;
        var visualIndex = slideIndex - progress;
        if (vertical && calendar.classList.contains('is-flow')) {
            syncFlowUnfold(visualIndex);
        }
        var flowShifts = vertical && calendar.classList.contains('is-flow') ? flowShiftMap(visualIndex, step1) : null;
        slides.forEach(function (slide, i) {
            var visual = i - visualIndex;
            var pose = stackPose(visual, vertical, step1, step1);
            if (!pose || (!vertical && Math.abs(visual) > 1.35) || (vertical && Math.abs(visual) > 2.45)) {
                parkHidden(slide, visual, vertical);
                return;
            }
            var shift = (flowShifts ? flowShifts[i] : shiftFor(visual)).toFixed(2) + 'px';
            var scale = vertical ? pose.scale : lerp(1.04, 0.7, Math.min(1, Math.abs(visual)));
            slide.style.opacity = pose.opacity.toFixed(3);
            slide.style.zIndex = String(pose.z);
            slide.style.pointerEvents = Math.abs(visual) <= 1.05 ? 'auto' : 'none';
            slide.style.transform = vertical
                ? 'translate3d(-50%, calc(-50% + ' + shift + '), 0) scale(' + scale.toFixed(3) + ')'
                : 'translate3d(calc(-50% + ' + shift + '), -50%, 0) scale(' + scale.toFixed(3) + ')';
        });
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
            if (cardShut || openTimer || calendar.classList.contains('is-dragging') || calendar.classList.contains('is-rewinding') || calendar.classList.contains('is-unfolding')) {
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
        var index = sliding && slideTarget >= 0 ? slideTarget : slideIndex;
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
        if (jumpTimer) {
            window.cancelAnimationFrame(jumpTimer);
            window.clearTimeout(jumpTimer);
            jumpTimer = 0;
        }
        if (slideTimer) {
            window.cancelAnimationFrame(slideTimer);
            slideTimer = 0;
        }
        if (dragFrame) {
            window.cancelAnimationFrame(dragFrame);
            dragFrame = 0;
        }
        if (openTimer) {
            window.cancelAnimationFrame(openTimer);
            openTimer = 0;
        }
        sliding = false;
        slideTarget = -1;
        calendar.classList.remove('is-rewinding');
        calendar.classList.remove('is-dragging');
        jumpingHome = false;
    }

    function stackStepSize() {
        if (calendar.classList.contains('is-flow') && flowStep) {
            return flowStep;
        }
        return Math.max(48, Math.abs(restingShift(1) - restingShift(0)) || stackStep());
    }

    function visualFromDrag(offset) {
        var step = drag && drag.step ? drag.step : stackStepSize();
        return slideIndex - (offset / step);
    }

    function finishSlide(target) {
        var day = slides[target];
        var match = day ? (day.querySelector('.match') || day) : null;
        var before = match ? match.getBoundingClientRect() : null;
        slideIndex = target;
        sliding = false;
        slideTarget = -1;
        motionOffset = 0;
        if (calendar.classList.contains('is-vertical') && !shutTravel) {
            beginFlowUnfold();
        }
        calendar.classList.add('is-dragging', 'is-animating');
        layoutCarousel(true);
        placeNav();
        updateTodayJump();
        if (!before || !match || reduceMotion) {
            calendar.classList.remove('is-dragging');
            placeStack(0);
            settleVerticalTravel();
            return;
        }
        var after = match.getBoundingClientRect();
        var dx = before.left - after.left;
        var dy = before.top - after.top;
        if (Math.abs(dx) < 0.6 && Math.abs(dy) < 0.6) {
            calendar.classList.remove('is-dragging');
            placeStack(0);
            settleVerticalTravel();
            return;
        }
        var base = day.style.transform;
        var started = 0;
        function settle(now) {
            if (!started) {
                started = now;
            }
            var t = Math.min(1, (now - started) / 160);
            var ease = 1 - Math.pow(1 - t, 3);
            day.style.transform = 'translate3d(' + (dx * (1 - ease)).toFixed(2) + 'px, ' + (dy * (1 - ease)).toFixed(2) + 'px, 0) ' + base;
            if (t < 1) {
                slideTimer = window.requestAnimationFrame(settle);
                return;
            }
            slideTimer = 0;
            calendar.classList.remove('is-dragging');
            placeStack(0);
            placeNav();
            settleVerticalTravel();
        }
        day.style.transform = 'translate3d(' + dx.toFixed(2) + 'px, ' + dy.toFixed(2) + 'px, 0) ' + base;
        slideTimer = window.requestAnimationFrame(settle);
    }

    function settleVerticalTravel() {
        if (!calendar.classList.contains('is-vertical')) {
            shutTravel = false;
            return;
        }
        if (shutTravel) {
            shutTravel = false;
            openSettledCard();
            return;
        }
        endFlowUnfold();
    }

    function animateToSlide(index, startVisual) {
        if (!calendar.classList.contains('is-carousel')) {
            return;
        }
        if (index < 0 || index >= slides.length) {
            placeStack(0);
            updateTodayJump();
            return;
        }
        if (index === slideIndex && (startVisual == null || Math.abs(startVisual - slideIndex) < 0.01)) {
            motionOffset = 0;
            calendar.classList.add('is-dragging');
            placeStack(0);
            calendar.classList.remove('is-dragging');
            updateTodayJump();
            if (calendar.classList.contains('is-vertical')) {
                endFlowUnfold();
            }
            return;
        }
        cancelJump();
        var from = startVisual == null ? slideIndex : startVisual;
        var distance = Math.abs(index - from);
        var farScroll = shutTravel;
        shutTravel = calendar.classList.contains('is-vertical') && (farScroll || Math.round(distance) > 1);
        if (calendar.classList.contains('is-vertical')) {
            if (shutTravel) {
                calendar.classList.remove('is-flow');
                collapseForMotion();
            } else {
                beginFlowUnfold();
            }
        }
        if (reduceMotion) {
            shutTravel = false;
            goToSlide(index, true);
            return;
        }
        var duration = shutTravel
            ? Math.max(300, Math.min(560, 220 + distance * 110))
            : Math.max(280, Math.min(460, 220 + distance * 180));
        var fromCenter = slideCenterValue();
        var toCenter = fromCenter;
        if (calendar.classList.contains('is-vertical')) {
            centerSlides();
            toCenter = slideCenterValue();
            calendar.style.setProperty('--slide-center', fromCenter.toFixed(2) + 'px');
            placeStackVisual(from);
        }
        sliding = true;
        slideTarget = index;
        updateTodayJump();
        calendar.classList.add('is-dragging', 'is-animating');
        var started = 0;
        function ease(t) {
            return 1 - Math.pow(1 - t, 3);
        }
        function frame(now) {
            if (!started) {
                started = now;
            }
            tickCollapse(now);
            var t = Math.min(1, (now - started) / duration);
            var p = ease(t);
            if (calendar.classList.contains('is-vertical')) {
                calendar.style.setProperty('--slide-center', (fromCenter + (toCenter - fromCenter) * p).toFixed(2) + 'px');
            }
            if (calendar.classList.contains('is-vertical') && !shutTravel) {
                placeStackVisual(from + (index - from) * p, index, p);
            } else {
                placeStackVisual(from + (index - from) * p);
            }
            if (t < 1) {
                slideTimer = window.requestAnimationFrame(frame);
                return;
            }
            slideTimer = 0;
            motionOffset = 0;
            if (collapseAnim) {
                finishCollapseNow();
            }
            if (index === slideIndex) {
                sliding = false;
                slideTarget = -1;
                calendar.classList.remove('is-dragging');
                placeStack(0);
                updateTodayJump();
                settleVerticalTravel();
                return;
            }
            finishSlide(index);
        }
        slideTimer = window.requestAnimationFrame(frame);
    }

    function goToSlide(index, keepJump) {
        if (!keepJump) {
            cancelJump();
        }
        frozenShift = null;
        if (!calendar.classList.contains('is-carousel')) {
            return;
        }
        if (index < 0 || index >= slides.length || index === slideIndex) {
            placeStack(0);
            updateTodayJump();
            return;
        }
        slideIndex = index;
        layoutCarousel();
        settleCards();
        centerSlides();
        placeNav();
        updateTodayJump();
        if (calendar.classList.contains('is-vertical')) {
            endFlowUnfold();
        }
    }

    function moveSlide(step, keepJump) {
        if (keepJump || reduceMotion) {
            goToSlide(slideIndex + step, keepJump);
            return;
        }
        if (sliding) {
            return;
        }
        animateToSlide(slideIndex + step, slideIndex);
    }

    function jumpToCurrent() {
        cancelJump();
        var target = currentMatchIndex();
        jumpingHome = true;
        updateTodayJump();
        if (calendar.classList.contains('is-vertical')) {
            shutCards();
        }
        if (reduceMotion || Math.abs(target - slideIndex) <= 1) {
            jumpingHome = false;
            goToSlide(target, true);
            if (calendar.classList.contains('is-vertical')) {
                endFlowUnfold();
            }
            return;
        }
        frozenShift = {};
        for (var freeze = -slides.length; freeze <= slides.length; freeze += 1) {
            frozenShift[freeze] = restingShift(freeze);
        }
        calendar.classList.add('is-rewinding');
        slides.forEach(function (slide) {
            slide.classList.remove('is-current');
        });
        var from = slideIndex;
        var distance = target - from;
        var duration = Math.min(740, 210 + Math.abs(distance) * 105);
        var started = 0;
        function ease(t) {
            return 1 - Math.pow(1 - t, 3);
        }
        function frame(now) {
            if (!started) {
                started = now;
            }
            var t = Math.min(1, (now - started) / duration);
            placeStackVisual(from + distance * ease(t));
            if (t < 1) {
                jumpTimer = window.requestAnimationFrame(frame);
                return;
            }
            jumpTimer = 0;
            jumpingHome = false;
            finishRewind(target);
        }
        jumpTimer = window.requestAnimationFrame(frame);
    }

    function finishRewind(target) {
        var day = slides[target];
        var match = day ? (day.querySelector('.match') || day) : null;
        var before = match ? match.getBoundingClientRect() : null;
        frozenShift = null;
        slideIndex = target;
        calendar.classList.remove('is-rewinding');
        calendar.classList.add('is-dragging', 'is-animating');
        collapseForMotion();
        layoutCarousel(true);
        if (!before || !match || reduceMotion) {
            calendar.classList.remove('is-dragging');
            placeStack(0);
            openSettledCard();
            return;
        }
        var after = match.getBoundingClientRect();
        var dx = before.left - after.left;
        var dy = before.top - after.top;
        if (Math.abs(dx) < 0.6 && Math.abs(dy) < 0.6) {
            calendar.classList.remove('is-dragging');
            openSettledCard();
            return;
        }
        var base = day.style.transform;
        var started = 0;
        var duration = 140;
        function settle(now) {
            if (!started) {
                started = now;
            }
            var t = Math.min(1, (now - started) / duration);
            var ease = 1 - Math.pow(1 - t, 3);
            var x = (dx * (1 - ease)).toFixed(2);
            var y = (dy * (1 - ease)).toFixed(2);
            day.style.transform = 'translate3d(' + x + 'px, ' + y + 'px, 0) ' + base;
            if (t < 1) {
                jumpTimer = window.requestAnimationFrame(settle);
                return;
            }
            jumpTimer = 0;
            calendar.classList.remove('is-dragging');
            placeStack(0);
            placeNav();
            openSettledCard();
        }
        day.style.transform = 'translate3d(' + dx.toFixed(2) + 'px, ' + dy.toFixed(2) + 'px, 0) ' + base;
        jumpTimer = window.requestAnimationFrame(settle);
    }

    function showNext() {
        layoutCarousel();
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
    window.addEventListener('resize', function () {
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
            showNext();
            updateFade();
            settleCards();
        });
    }

    calendar.addEventListener('pointerdown', function (event) {
        if (!calendar.classList.contains('is-carousel') || event.button !== 0) {
            return;
        }
        if (event.target.closest('.cal-nav, a, button, input, label')) {
            return;
        }
        if (sliding && slideTarget >= 0) {
            var pending = slideTarget;
            cancelJump();
            if (pending !== slideIndex) {
                slideIndex = pending;
                layoutCarousel();
            } else {
                placeStack(0);
            }
        }
        if (calendar.classList.contains('is-vertical') && (calendar.classList.contains('is-unfolding') || calendar.classList.contains('is-flow') || cardShut || collapseAnim || openTimer)) {
            beginFlowUnfold();
        } else if (calendar.classList.contains('is-unfolding') || cardShut || collapseAnim) {
            collapseForMotion();
        }
        motionOffset = 0;
        drag = {
            id: event.pointerId,
            x: event.clientX,
            y: event.clientY,
            moved: false,
            offset: 0,
            raw: 0,
            far: false,
            step: 0,
            openStep: 0,
            rawAtFar: 0,
            visualAtFar: 0,
            last: calendar.classList.contains('is-vertical') ? event.clientY : event.clientX,
            lastTime: performance.now(),
            started: performance.now(),
            velocity: 0
        };
        try {
            calendar.setPointerCapture(event.pointerId);
        } catch (err) {
        }
    });

    calendar.addEventListener('pointermove', function (event) {
        if (!drag || drag.id !== event.pointerId) {
            return;
        }
        var dx = event.clientX - drag.x;
        var dy = event.clientY - drag.y;
        var vertical = calendar.classList.contains('is-vertical');
        var primary = vertical ? dy : dx;
        var secondary = vertical ? dx : dy;
        if (Math.abs(primary) > 8 && Math.abs(primary) > Math.abs(secondary)) {
            var now = performance.now();
            var point = vertical ? event.clientY : event.clientX;
            var dt = Math.max(8, now - drag.lastTime);
            drag.velocity = (point - drag.last) / dt;
            drag.last = point;
            drag.lastTime = now;
            drag.moved = true;
            drag.raw = primary > 0 ? primary - 8 : primary + 8;
            drag.offset = drag.raw;
            if (vertical) {
                event.preventDefault();
                if (!drag.step) {
                    if (!calendar.classList.contains('is-flow')) {
                        beginFlowUnfold();
                    }
                    drag.step = Math.max(108, stackStepSize());
                    drag.openStep = drag.step;
                }
                var step = drag.step;
                var held = now - drag.started > 280;
                var stillDragging = Math.abs(drag.velocity) < 0.35;
                if (!drag.far && Math.abs(drag.raw) > drag.openStep * 1.08 && (held || (stillDragging && Math.abs(drag.raw) > drag.openStep * 1.2))) {
                    drag.visualAtFar = slideIndex - (drag.raw / drag.openStep);
                    drag.rawAtFar = drag.raw;
                    drag.far = true;
                    shutTravel = true;
                    calendar.classList.remove('is-flow');
                    collapseForMotion();
                    drag.step = stackStepSize();
                    step = drag.step;
                }
                if (drag.far) {
                    drag.offset = (slideIndex - drag.visualAtFar) * drag.step + (drag.raw - drag.rawAtFar);
                }
                if (!drag.far) {
                    beginFlowUnfold();
                }
                var maxSteps = drag.offset < 0
                    ? Math.max(0, slides.length - 1 - slideIndex)
                    : Math.max(0, slideIndex);
                var maxDrag = step * (drag.far ? maxSteps + 0.28 : 1.08);
                if (!drag.far) {
                    maxDrag = step * 1.08;
                }
                if (drag.offset > maxDrag) {
                    drag.offset = maxDrag;
                } else if (drag.offset < -maxDrag) {
                    drag.offset = -maxDrag;
                }
            }
            motionOffset = drag.offset;
            calendar.classList.add('is-dragging', 'is-animating');
            placeStack(drag.offset);
            queueMotionFrame();
        }
    }, { passive: false });

    calendar.addEventListener('pointerup', function (event) {
        if (!drag || drag.id !== event.pointerId) {
            return;
        }
        var dx = event.clientX - drag.x;
        var dy = event.clientY - drag.y;
        var moved = drag.moved;
        var offset = drag.offset;
        var velocity = drag.velocity || 0;
        var vertical = calendar.classList.contains('is-vertical');
        var far = !!drag.far;
        var step = drag.step || stackStepSize();
        drag = null;
        if (dragFrame) {
            window.cancelAnimationFrame(dragFrame);
            dragFrame = 0;
        }
        motionOffset = offset;
        if (vertical && moved && !far) {
            beginFlowUnfold();
        }
        var delta = vertical ? dy : dx;
        var threshold = Math.max(36, step * 0.28);
        if (moved) {
            placeStack(offset);
        }
        var flung = Math.abs(velocity) > 0.45 && Math.abs(delta) > 16 && Math.sign(velocity) === Math.sign(delta);
        var visual = slideIndex - (offset / step);
        if (!moved || (!far && Math.abs(delta) < threshold && !flung)) {
            shutTravel = far;
            animateToSlide(far ? Math.max(0, Math.min(slides.length - 1, Math.round(visual))) : slideIndex, visual);
            return;
        }
        suppressClick = true;
        var target = slideIndex + (delta < 0 ? 1 : -1);
        if (vertical && far) {
            target = Math.round(visual);
            if (flung && target === slideIndex) {
                target = slideIndex + (delta < 0 ? 1 : -1);
            }
            target = Math.max(0, Math.min(slides.length - 1, target));
            shutTravel = true;
        } else if (vertical) {
            target = Math.max(slideIndex - 1, Math.min(slideIndex + 1, Math.round(visual)));
            if (flung && target === slideIndex) {
                target = slideIndex + (delta < 0 ? 1 : -1);
            }
            target = Math.max(0, Math.min(slides.length - 1, target));
            shutTravel = false;
        }
        animateToSlide(target, visual);
    });

    calendar.addEventListener('pointercancel', function () {
        var offset = drag ? drag.offset : 0;
        var far = !!(drag && drag.far);
        var step = drag && drag.step ? drag.step : stackStepSize();
        drag = null;
        if (dragFrame) {
            window.cancelAnimationFrame(dragFrame);
            dragFrame = 0;
        }
        motionOffset = offset;
        if (calendar.classList.contains('is-vertical') && offset && !far) {
            beginFlowUnfold();
        }
        shutTravel = far;
        animateToSlide(far ? Math.max(0, Math.min(slides.length - 1, Math.round(slideIndex - (offset / step)))) : slideIndex, slideIndex - (offset / step));
    });

    calendar.addEventListener('click', function (event) {
        if (suppressClick) {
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
        var jump = index - slideIndex;
        var reach = calendar.classList.contains('is-vertical') ? 3 : 1;
        if (index < 0 || Math.abs(jump) < 1 || Math.abs(jump) > reach) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        animateToSlide(index, slideIndex);
    }, true);

    calendar.addEventListener('wheel', function (event) {
        if (!calendar.classList.contains('is-carousel') || slides.length < 2) {
            return;
        }
        var vertical = calendar.classList.contains('is-vertical');
        var delta = vertical
            ? event.deltaY
            : (Math.abs(event.deltaX) > Math.abs(event.deltaY) ? event.deltaX : 0);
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
