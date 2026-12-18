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

    var labelFormat = new Intl.DateTimeFormat('de-CH', {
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

    function action(id, href, label, icon) {
        return '<a href="' + href + '"><span class="orb">' + icon + '</span><span>' + label + '</span></a>';
    }

    function photoAction(id) {
        return '<label class="shot">' +
            '<input type="file" accept="image/jpeg,image/png" capture="environment" data-match="' + id + '">' +
            '<span class="orb">' + cameraIcon() + '</span><span>Foto</span></label>';
    }

    function cameraIcon() {
        return '<img class="action-icon" src="/assets/icon-camera.png" alt="">';
    }

    function peopleIcon() {
        return '<img class="action-icon action-icon-wide" src="/assets/icon-lineup.png" alt="">';
    }

    function ballIcon() {
        return '<img class="action-icon" src="/assets/icon-goal.png" alt="">';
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
            var pencil = '<button class="edit-match" type="button" data-id="' + Number(match.id) + '" aria-label="Spiel ändern"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M4 20h4l10.5-10.5a1.5 1.5 0 0 0 0-2.1L16.6 5.5a1.5 1.5 0 0 0-2.1 0L4 16v4z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M13.5 6.5l4 4" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></button>';
            var lock = '<span class="lock" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="11" width="14" height="10" rx="1"></rect><path d="M8 11V8a4 4 0 0 1 8 0v3"></path></svg></span>';
            if (match.open) {
                body += '<div class="meta-row"><span class="meta">' + detail + pencil + '</span></div>';
            } else {
                body = lock + body + '<div class="meta-row"><span class="meta">' + detail + '</span></div>';
            }
            if (match.open) {
                var id = Number(match.id);
                body += '<div class="match-actions">' +
                    photoAction(id) +
                    action(id, '/lineup.php?id=' + id, 'Aufstellung', peopleIcon()) +
                    action(id, '/goal.php?id=' + id, 'Tor', ballIcon()) +
                    action(id, '/score.php?id=' + id + '&kind=pause', 'Halbzeit', '<span class="orb-num">45</span>') +
                    action(id, '/score.php?id=' + id + '&kind=final', 'Endstand', '<span class="orb-num">90</span>') +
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
        html = '<p class="empty">Noch kein Spiel. Trag eines mit dem Plus ein.</p>';
    } else {
        days.forEach(function (iso) {
            html += dayHtml(iso);
        });
    }

    function fitTeamNames() {
        calendar.querySelectorAll('.match .fixture').forEach(function (fixture) {
            var names = fixture.querySelectorAll('.side span');
            if (!names.length) {
                return;
            }
            var logos = fixture.querySelectorAll('img');
            var dash = fixture.querySelector('.versus');
            var gaps = names.length > 1 ? 20 : 0;
            var chrome = gaps;
            for (var n = 0; n < logos.length; n += 1) {
                chrome += logos[n].getBoundingClientRect().width || 28;
            }
            chrome += names.length * 6;
            var room = fixture.clientWidth - chrome;
            if (room < 40) {
                return;
            }
            function apply(next) {
                for (var i = 0; i < names.length; i += 1) {
                    names[i].style.fontSize = next + 'px';
                }
                if (dash) {
                    dash.style.fontSize = next + 'px';
                }
            }
            function textWidth() {
                var total = 0;
                var count = names.length + (dash ? 1 : 0);
                for (var i = 0; i < count; i += 1) {
                    var node = i < names.length ? names[i] : dash;
                    var range = document.createRange();
                    range.selectNodeContents(node);
                    total += range.getBoundingClientRect().width;
                }
                return total;
            }
            var min = 22;
            var low = min;
            var high = window.matchMedia('(min-width: 960px)').matches ? 36 : 28;
            var best = min;
            while (low <= high) {
                var mid = Math.floor((low + high) / 2);
                apply(mid);
                if (textWidth() <= room + 1) {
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

    function settleCards() {
        fitTeamNames();
        refreshLive();
    }

    calendar.innerHTML = html;
    settleCards();
    requestAnimationFrame(settleCards);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(settleCards);
    }
    window.addEventListener('resize', settleCards);
    setInterval(refreshLive, 20000);

    function finishShot(shot, caption, text, failed) {
        shot.classList.remove('is-uploading');
        if (caption) {
            caption.textContent = 'Foto';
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
        shot.classList.add('is-uploading');
        if (caption) {
            caption.textContent = 'Lädt';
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
                    throw new Error(body.error || 'Upload hat nicht geklappt.');
                }
                finishShot(shot, caption, 'Gespeichert.', false);
            });
        }).catch(function () {
            finishShot(shot, caption, 'Nicht gespeichert.', true);
        });
    });

    var nextEl = nextDay ? document.getElementById('day-' + nextDay) : null;
    var desktopQuery = window.matchMedia('(min-width: 960px)');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    var focusObserver = null;
    var fadeTick = 0;

    function isDesktop() {
        return desktopQuery.matches;
    }

    function dayOffset(el) {
        return el.getBoundingClientRect().top - calendar.getBoundingClientRect().top + calendar.scrollTop;
    }

    function showNext() {
        if (!nextEl) {
            return;
        }
        if (isDesktop()) {
            var top = dayOffset(nextEl);
            calendar.scrollTop = Math.max(0, top - ((calendar.clientHeight - nextEl.offsetHeight) / 2));
            return;
        }
        calendar.scrollTop = nextEl.offsetTop;
    }

    function updateFade() {
        var overflow = calendar.scrollHeight - calendar.clientHeight;
        calendar.classList.toggle('is-fade-top', overflow > 8 && calendar.scrollTop > 4);
        calendar.classList.toggle('is-fade-bottom', overflow > 8 && calendar.scrollHeight - calendar.scrollTop - calendar.clientHeight > 4);
    }

    function scheduleFade() {
        if (fadeTick) {
            return;
        }
        fadeTick = requestAnimationFrame(function () {
            fadeTick = 0;
            updateFade();
        });
    }

    function clearFocus() {
        calendar.querySelectorAll('.day.is-focus').forEach(function (day) {
            day.classList.remove('is-focus');
        });
    }

    function watchFocus() {
        if (focusObserver) {
            focusObserver.disconnect();
            focusObserver = null;
        }
        clearFocus();
        if (!isDesktop() || !days.length || typeof IntersectionObserver !== 'function') {
            return;
        }
        var ratios = {};
        focusObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                ratios[entry.target.id] = entry.isIntersecting ? entry.intersectionRatio : 0;
            });
            var bestId = '';
            var best = 0;
            Object.keys(ratios).forEach(function (id) {
                if (ratios[id] > best) {
                    best = ratios[id];
                    bestId = id;
                }
            });
            calendar.querySelectorAll('.day').forEach(function (day) {
                day.classList.toggle('is-focus', day.id === bestId && best > 0.2);
            });
        }, {
            root: calendar,
            threshold: [0.2, 0.4, 0.6, 0.8, 1]
        });
        calendar.querySelectorAll('.day').forEach(function (day) {
            focusObserver.observe(day);
        });
    }

    function syncLayout() {
        calendar.classList.toggle('is-carousel', isDesktop() && days.length > 0);
        watchFocus();
        fitTeamNames();
        showNext();
        updateFade();
    }

    if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
    }

    syncLayout();
    requestAnimationFrame(syncLayout);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(syncLayout);
    }
    window.addEventListener('pageshow', syncLayout);
    window.addEventListener('resize', function () {
        fitTeamNames();
        updateFade();
    });
    if (desktopQuery.addEventListener) {
        desktopQuery.addEventListener('change', syncLayout);
    }
    calendar.addEventListener('scroll', scheduleFade, { passive: true });
    calendar.addEventListener('keydown', function (event) {
        if (!isDesktop() || (event.key !== 'ArrowDown' && event.key !== 'ArrowUp')) {
            return;
        }
        var dayNodes = Array.prototype.slice.call(calendar.querySelectorAll('.day'));
        if (!dayNodes.length) {
            return;
        }
        var current = calendar.querySelector('.day.is-focus') || dayNodes[0];
        var index = dayNodes.indexOf(current);
        var nextIndex = event.key === 'ArrowDown' ? Math.min(dayNodes.length - 1, index + 1) : Math.max(0, index - 1);
        if (nextIndex === index) {
            return;
        }
        event.preventDefault();
        var target = dayNodes[nextIndex];
        var top = dayOffset(target) - ((calendar.clientHeight - target.offsetHeight) / 2);
        calendar.scrollTo({
            top: Math.max(0, top),
            behavior: reduceMotion.matches ? 'auto' : 'smooth'
        });
    });
    if (!calendar.hasAttribute('tabindex')) {
        calendar.setAttribute('tabindex', '0');
    }
})();
