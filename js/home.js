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
            '<input type="file" accept="image/jpeg,image/png" capture="environment" data-match="' + id + '"' + (open ? '' : ' disabled') + '>' +
            '<span class="orb">' + cameraIcon() + '</span><span>' + esc(i18n.photo || 'Foto') + '</span></label>';
    }

    function actionIcon(src, wide) {
        return '<span class="action-icon' + (wide ? ' action-icon-wide' : '') + '" style="--action-icon:url(' + src + ')" aria-hidden="true"></span>';
    }

    function cameraIcon() {
        return actionIcon('/assets/icon-camera.png', false);
    }

    function checkIcon() {
        return '<svg class="shot-check" viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><circle cx="16" cy="16" r="13"></circle><path d="M9.5 16.5l4.2 4.2 8.8-9.2"></path></svg>';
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
        shot.classList.remove('is-uploading');
        shot.classList.add('is-saved');
        if (!animate) {
            shot.classList.add('is-saved-still');
        }
        var orb = shot.querySelector('.orb');
        if (orb) {
            orb.innerHTML = checkIcon();
        }
        var caption = shot.querySelector('span:last-child');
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
        shot.classList.remove('is-saved', 'is-saved-still', 'is-uploading');
        var orb = shot.querySelector('.orb');
        if (orb) {
            orb.innerHTML = cameraIcon();
        }
        var caption = shot.querySelector('span:last-child');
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

    function dayHtml(iso) {
        var games = byDay[iso] || [];
        var html = '<section class="day has-match' + (iso === today ? ' is-today' : '') + (iso === nextDay ? ' is-next' : '') + '" data-date="' + iso + '" id="day-' + iso + '">';
        html += '<div class="day-label">' + esc(labelFormat.format(dateAt(iso))) + '</div>';
        games.forEach(function (match) {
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
        });
        html += '</section>';
        return html;
    }

    var html = '';
    if (!days.length) {
        html = '<p class="empty">' + esc(i18n.no_match || 'Noch kein Spiel. Trag eines mit dem Plus ein.') + '</p>';
    } else {
        days.forEach(function (iso) {
            html += dayHtml(iso);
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

    calendar.innerHTML = html;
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

    function finishShot(shot, caption, text, failed) {
        shot.classList.remove('is-uploading');
        if (caption) {
            caption.textContent = i18n.photo || 'Foto';
        }
        var note = shot.querySelector('.form-note, .form-error');
        if (!note) {
            note = document.createElement('p');
            shot.appendChild(note);
        }
        note.className = failed ? 'form-error' : 'form-note';
        note.textContent = text;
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
        var caption = shot.querySelector('span:last-child');
        shot.classList.remove('is-saved', 'is-saved-still');
        shot.classList.add('is-uploading');
        var orb = shot.querySelector('.orb');
        if (orb) {
            orb.innerHTML = cameraIcon();
        }
        if (caption) {
            caption.textContent = i18n.loading || 'Lädt';
        }
        var data = new FormData();
        data.append('csrf', window.MCM_CSRF || '');
        data.append('match', id);
        data.append('photo', file, file.name || 'photo.jpg');
        fetch('/photos.php?match=' + encodeURIComponent(id), {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'fetch' }
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (body) {
                if (!response.ok || !body.ok) {
                    throw new Error(body.error || i18n.upload_fail || 'Upload hat nicht geklappt.');
                }
                rememberSaved(id);
                markSaved(shot, true);
            });
        }).catch(function () {
            finishShot(shot, caption, i18n.not_saved || 'Nicht gespeichert.', true);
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

    function layoutCarousel() {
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
            slideIndex = 0;
            slides.forEach(function (slide, i) {
                if (slide.getAttribute('data-date') === nextDay) {
                    slideIndex = i;
                }
            });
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
            if (vertical && (!calendar.classList.contains('is-unfolding') || delta !== 0)) {
                slide.classList.remove('is-open');
            }
        });
        if (vertical) {
            removeNav();
        } else {
            ensureNav();
        }
        centerSlides();
        placeStack(0);
        placeNav();
        settleCards();
        placeStack(0);
        updateTodayJump();
        recenterSoon();
    }

    function endUnfold() {
        if (openTimer) {
            window.cancelAnimationFrame(openTimer);
        }
        openTimer = 0;
        cardShut = false;
        calendar.classList.remove('is-unfolding', 'is-shut', 'is-measuring');
        slides.forEach(function (slide) {
            slide.classList.remove('is-open');
        });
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
        if (!calendar.classList.contains('is-vertical') || reduceMotion) {
            return;
        }
        if (openTimer) {
            window.cancelAnimationFrame(openTimer);
        }
        openTimer = 0;
        cardShut = true;
        calendar.classList.add('is-unfolding', 'is-shut');
        slides.forEach(function (slide) {
            slide.classList.remove('is-open');
        });
        centerSlides();
        placeStack(0);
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
            return;
        }
        var day = slides[slideIndex];
        var match = day ? day.querySelector('.match') : null;
        var targetTop = 0;
        if (match) {
            var folds = day.querySelectorAll('.day-label, .meta-row, .match-actions, .meta, .edit-match');
            calendar.classList.add('is-measuring');
            folds.forEach(function (node) {
                node.style.setProperty('max-height', 'none', 'important');
                node.style.setProperty('opacity', '1', 'important');
                if (node.classList.contains('match-actions')) {
                    node.style.setProperty('margin-top', '18px', 'important');
                }
            });
            calendar.classList.remove('is-shut');
            void match.offsetHeight;
            centerSlides();
            placeStack(0);
            targetTop = match.getBoundingClientRect().top;
            folds.forEach(function (node) {
                node.style.removeProperty('max-height');
                node.style.removeProperty('opacity');
                node.style.removeProperty('margin-top');
            });
            calendar.classList.add('is-shut');
            void match.offsetHeight;
            centerSlides();
            placeStack(0);
            calendar.classList.remove('is-measuring');
            var collapsedTop = match.getBoundingClientRect().top;
            var center = parseFloat(calendar.style.getPropertyValue('--slide-center')) || (calendar.clientHeight / 2);
            calendar.style.setProperty('--slide-center', (center + (targetTop - collapsedTop)).toFixed(2) + 'px');
            placeStack(0);
        }
        var pinTop = match ? match.getBoundingClientRect().top : 0;
        markCardOpen(true);
        var started = 0;
        function follow(now) {
            if (!started) {
                started = now;
            }
            if (match) {
                var center = parseFloat(calendar.style.getPropertyValue('--slide-center'));
                if (!center) {
                    center = calendar.clientHeight / 2;
                }
                placeStack(0);
                var drift = pinTop - match.getBoundingClientRect().top;
                if (Math.abs(drift) > 0.2) {
                    calendar.style.setProperty('--slide-center', (center + drift).toFixed(2) + 'px');
                    placeStack(0);
                }
            }
            if (now - started < 560) {
                openTimer = window.requestAnimationFrame(follow);
                return;
            }
            openTimer = 0;
            recenterOpenedCard();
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
        calendar.style.setProperty('--slide-center', from.toFixed(2) + 'px');
        placeStack(0);
        var started = 0;
        function frame(now) {
            if (!started) {
                started = now;
            }
            var t = Math.min(1, (now - started) / 280);
            var ease = 1 - Math.pow(1 - t, 3);
            calendar.style.setProperty('--slide-center', (from + (to - from) * ease).toFixed(2) + 'px');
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
        } else if (vertical && abs <= 2) {
            scale = lerp(0.94, 0.88, abs - 1);
            shift = lerp(step1, step2, abs - 1);
            opacity = lerp(0.46, 0.28, abs - 1);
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

    function restingShift(delta) {
        if (frozenShift && Object.prototype.hasOwnProperty.call(frozenShift, delta)) {
            return frozenShift[delta];
        }
        if (delta === 0) {
            return 0;
        }
        var vertical = calendar.classList.contains('is-vertical');
        var current = slides[slideIndex];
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
            var card = slides[slideIndex + (sign * step)];
            if (!card) {
                break;
            }
            var scale = step === 1 ? (vertical ? 0.94 : 0.7) : (vertical ? (step === 2 ? 0.9 : 0.86) : 0.7);
            if (vertical && sign < 0) {
                if (step === 1) {
                    shift = -(current.offsetHeight / 2) - 5 - matchBottomFromCenter(card, scale);
                } else {
                    var previous = slides[slideIndex - (step - 1)];
                    var previousScale = step === 2 ? 0.94 : (step === 3 ? 0.9 : 0.86);
                    var previousTop = restingShift(-(step - 1)) - cardHalf(previous, previousScale, true);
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

    function parkHidden(slide, visual, vertical) {
        var edge = vertical ? 2.2 : 1.35;
        var parked = visual < 0 ? -edge : edge;
        var shift = shiftFor(parked).toFixed(2) + 'px';
        var scale = vertical ? '0.880' : '0.700';
        slide.style.opacity = '0';
        slide.style.pointerEvents = 'none';
        slide.style.zIndex = '0';
        slide.style.transform = vertical
            ? 'translate(-50%, calc(-50% + ' + shift + ')) scale(' + scale + ')'
            : 'translate(calc(-50% + ' + shift + '), -50%) scale(' + scale + ')';
    }

    function placeStackVisual(visualIndex) {
        if (!calendar.classList.contains('is-carousel')) {
            return;
        }
        var current = slides[slideIndex];
        if (!current) {
            return;
        }
        var vertical = calendar.classList.contains('is-vertical');
        var step1 = Math.max(48, Math.abs(restingShift(1) - restingShift(0)) || stackStep());
        slides.forEach(function (slide, i) {
            var visual = i - visualIndex;
            var pose = stackPose(visual, vertical, step1, step1);
            if (!pose || (!vertical && Math.abs(visual) > 1.35) || (vertical && Math.abs(visual) > 2.2)) {
                parkHidden(slide, visual, vertical);
                return;
            }
            var shift = shiftFor(visual).toFixed(2) + 'px';
            var scale = vertical ? pose.scale : lerp(1.04, 0.7, Math.min(1, Math.abs(visual)));
            slide.style.opacity = pose.opacity.toFixed(3);
            slide.style.zIndex = String(pose.z);
            slide.style.pointerEvents = Math.abs(visual) <= 1.05 ? 'auto' : 'none';
            slide.style.transform = vertical
                ? 'translate(-50%, calc(-50% + ' + shift + ')) scale(' + scale.toFixed(3) + ')'
                : 'translate(calc(-50% + ' + shift + '), -50%) scale(' + scale.toFixed(3) + ')';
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
        var progress = dragPx / step1;
        slides.forEach(function (slide, i) {
            var visual = (i - slideIndex) + progress;
            var pose = stackPose(visual, vertical, step1, step1);
            if (!pose || (!vertical && Math.abs(visual) > 1.35) || (vertical && Math.abs(visual) > 2.2)) {
                parkHidden(slide, visual, vertical);
                return;
            }
            var shift = shiftFor(visual).toFixed(2) + 'px';
            var scale = vertical ? pose.scale : lerp(1.04, 0.7, Math.min(1, Math.abs(visual)));
            slide.style.opacity = pose.opacity.toFixed(3);
            slide.style.zIndex = String(pose.z);
            slide.style.pointerEvents = Math.abs(visual) <= 1.05 ? 'auto' : 'none';
            slide.style.transform = vertical
                ? 'translate(-50%, calc(-50% + ' + shift + ')) scale(' + scale.toFixed(3) + ')'
                : 'translate(calc(-50% + ' + shift + '), -50%) scale(' + scale.toFixed(3) + ')';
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
        for (var i = 0; i < slides.length; i += 1) {
            if (slides[i].getAttribute('data-date') === nextDay) {
                return i;
            }
        }
        return 0;
    }

    function updateTodayJump() {
        var button = document.getElementById('today-jump');
        if (!button) {
            return;
        }
        var current = slides[slideIndex];
        var away = !!current && current.getAttribute('data-date') !== nextDay;
        if (jumpingHome) {
            away = false;
        }
        var home = document.querySelector('.home');
        button.hidden = false;
        button.classList.toggle('is-on', away);
        button.setAttribute('aria-hidden', away ? 'false' : 'true');
        if (home) {
            home.classList.toggle('is-away', away);
        }
    }

    function cancelJump() {
        if (jumpTimer) {
            window.cancelAnimationFrame(jumpTimer);
            window.clearTimeout(jumpTimer);
            jumpTimer = 0;
        }
        calendar.classList.remove('is-rewinding');
        calendar.classList.remove('is-dragging');
        frozenShift = null;
        jumpingHome = false;
        endUnfold();
    }

    function goToSlide(index, keepJump) {
        if (!keepJump) {
            cancelJump();
        }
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
    }

    function moveSlide(step, keepJump) {
        goToSlide(slideIndex + step, keepJump);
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
                openSettledCard();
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
        calendar.classList.add('is-dragging');
        layoutCarousel();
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
            day.style.transform = 'translate(' + x + 'px, ' + y + 'px) ' + base;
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
        day.style.transform = 'translate(' + dx.toFixed(2) + 'px, ' + dy.toFixed(2) + 'px) ' + base;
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

    showNext();
    updateFade();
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
        centerSlides();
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
        if (calendar.classList.contains('is-unfolding')) {
            endUnfold();
            centerSlides();
            placeStack(0);
        }
        drag = { id: event.pointerId, x: event.clientX, y: event.clientY, moved: false, offset: 0 };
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
            drag.moved = true;
            drag.offset = primary;
            calendar.classList.add('is-dragging');
            placeStack(primary);
        }
    });

    calendar.addEventListener('pointerup', function (event) {
        if (!drag || drag.id !== event.pointerId) {
            return;
        }
        var dx = event.clientX - drag.x;
        var dy = event.clientY - drag.y;
        var moved = drag.moved;
        var vertical = calendar.classList.contains('is-vertical');
        drag = null;
        calendar.classList.remove('is-dragging');
        var delta = vertical ? dy : dx;
        var threshold = Math.max(36, stackStep() * 0.22);
        if (!moved || Math.abs(delta) < threshold) {
            placeStack(0);
            return;
        }
        suppressClick = true;
        moveSlide(delta < 0 ? 1 : -1);
    });

    calendar.addEventListener('pointercancel', function () {
        drag = null;
        calendar.classList.remove('is-dragging');
        placeStack(0);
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
        goToSlide(index);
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
        wheelLock = Date.now() + (reduceMotion ? 0 : 420);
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
