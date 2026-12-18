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

    var dateLongYear = new Intl.DateTimeFormat('de-CH', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'Europe/Zurich'
    });
    var dateShort = new Intl.DateTimeFormat('de-CH', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        timeZone: 'Europe/Zurich'
    });

    function dateAt(iso) {
        var parts = iso.split('-');
        return new Date(Date.UTC(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]), 10, 0, 0));
    }

    function formatLong(iso) {
        return dateLongYear.format(dateAt(iso));
    }

    function dayDiff(iso) {
        return Math.round((dateAt(iso) - dateAt(today)) / 86400000);
    }

    function esc(value) {
        return String(value).replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }

    function sortKey(match) {
        if (match.kickoff) {
            return Number(match.kickoff);
        }
        if (match.day) {
            return dateAt(match.day).getTime();
        }
        return 0;
    }

    function isLive(match) {
        var start = Number(match.kickoff) || 0;
        return start > 0 && now >= start && now < start + LIVE_MS;
    }

    function isUpcoming(match) {
        if (isLive(match)) {
            return true;
        }
        var start = Number(match.kickoff) || 0;
        if (start > 0) {
            return start >= now;
        }
        return !!match.day && match.day >= today;
    }

    var dated = matches.filter(function (match) {
        return !!match.day;
    }).slice().sort(function (a, b) {
        return sortKey(a) - sortKey(b);
    });

    var upcoming = dated.filter(isUpcoming);
    var past = dated.filter(function (match) {
        return !isUpcoming(match);
    });
    var featured = upcoming[0] || null;

    function fixtureHtml(match) {
        var homeText = match.homeLabel || match.home || match.title;
        var home = '<span class="side">';
        if (match.homeLogo) {
            home += '<img src="' + esc(match.homeLogo) + '" alt="">';
        }
        home += '<span>' + esc(homeText) + '</span></span>';
        if (!match.away) {
            return '<strong class="fixture">' + home + '</strong>';
        }
        var away = '<span class="side side-away"><span>' + esc(match.awayLabel || match.away) + '</span>';
        if (match.awayLogo) {
            away += '<img src="' + esc(match.awayLogo) + '" alt="">';
        }
        away += '</span>';
        return '<strong class="fixture">' + home + '<span class="versus">–</span>' + away + '</strong>';
    }

    function metaHtml(match, withDate) {
        var bits = [];
        if (withDate && match.day) {
            bits.push(dateShort.format(dateAt(match.day)));
        }
        if (match.time) {
            bits.push(match.time);
        }
        if (match.venue) {
            bits.push(match.venue);
        }
        if (!bits.length) {
            return '';
        }
        return '<span class="meta">' + esc(bits.join(' · ')) + '</span>';
    }

    function lockHtml() {
        return '<span class="lock" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="11" width="14" height="10" rx="1"></rect><path d="M8 11V8a4 4 0 0 1 8 0v3"></path></svg></span>';
    }

    function liveBadge(match) {
        if (!isLive(match)) {
            return '';
        }
        return '<div class="live"><span>LIVE</span><i class="live-dot" aria-hidden="true"></i></div>';
    }

    function matchCard(match, extraClass) {
        var classes = 'match' + (extraClass ? ' ' + extraClass : '') + (match.open ? '' : ' is-locked');
        var body = liveBadge(match) + fixtureHtml(match) + metaHtml(match, extraClass === 'is-row');
        if (match.open) {
            return '<a class="' + classes + '" href="/match.php?id=' + Number(match.id) + '">' + body + '</a>';
        }
        return '<div class="' + classes + '">' + lockHtml() + body + '</div>';
    }

    function relativeLabel(iso) {
        var days = dayDiff(iso);
        if (days === 0) {
            return 'Heute';
        }
        if (days === 1) {
            return 'Morgen';
        }
        if (days === -1) {
            return 'Gestern';
        }
        if (days > 1 && days < 14) {
            return 'in ' + days + ' Tagen';
        }
        if (days < -1 && days > -14) {
            return 'vor ' + Math.abs(days) + ' Tagen';
        }
        return '';
    }

    function kickerFor(match) {
        if (isLive(match)) {
            return 'Live';
        }
        if (match.day === today) {
            return 'Heute';
        }
        return 'Nächstes Spiel';
    }

    var html = '';

    if (featured) {
        var when = relativeLabel(featured.day);
        html += '<article class="next-panel" aria-labelledby="next-date">';
        html += '<p class="next-kicker">' + esc(kickerFor(featured)) + '</p>';
        html += '<h2 class="next-date" id="next-date"><time datetime="' + esc(featured.day) + '">' + esc(formatLong(featured.day)) + '</time></h2>';
        if (when && when !== kickerFor(featured)) {
            html += '<p class="next-when">' + esc(when) + '</p>';
        }
        html += matchCard(featured, 'is-next');
        html += '</article>';
    } else {
        html += '<div class="calendar-empty">';
        html += '<p class="next-kicker">Nächstes Spiel</p>';
        html += '<p class="empty">Noch kein nächstes Spiel. Trag eines mit dem Plus ein.</p>';
        html += '</div>';
    }

    var later = upcoming.slice(featured ? 1 : 0);
    if (later.length) {
        html += '<section class="cal-block" aria-labelledby="cal-upcoming">';
        html += '<h2 class="cal-heading" id="cal-upcoming">Danach</h2>';
        later.forEach(function (match) {
            html += matchCard(match, 'is-row');
        });
        html += '</section>';
    }

    if (past.length) {
        html += '<details class="cal-block past-matches">';
        html += '<summary class="cal-heading">Vergangene Spiele <span class="cal-count">' + past.length + '</span></summary>';
        past.slice().reverse().forEach(function (match) {
            html += matchCard(match, 'is-row');
        });
        html += '</details>';
    }

    calendar.innerHTML = html;
    calendar.classList.add('is-overview');

    var desktopQuery = window.matchMedia('(min-width: 960px)');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    function slides() {
        return Array.prototype.slice.call(calendar.querySelectorAll('.next-panel, .match.is-row, .calendar-empty'));
    }

    function syncCarousel() {
        var on = desktopQuery.matches;
        calendar.classList.toggle('is-carousel', on);
        if (!calendar.hasAttribute('tabindex')) {
            calendar.setAttribute('tabindex', '0');
        }
    }

    function scrollSlide(index) {
        var items = slides();
        if (!items.length) {
            return;
        }
        var next = Math.max(0, Math.min(items.length - 1, index));
        var target = items[next];
        var top = target.getBoundingClientRect().top - calendar.getBoundingClientRect().top + calendar.scrollTop;
        calendar.scrollTo({
            top: Math.max(0, top - ((calendar.clientHeight - target.offsetHeight) / 2)),
            behavior: reduceMotion.matches ? 'auto' : 'smooth'
        });
        items.forEach(function (item, i) {
            item.classList.toggle('is-focus', i === next);
        });
    }

    function focusedIndex() {
        var items = slides();
        var mid = calendar.scrollTop + calendar.clientHeight / 2;
        var best = 0;
        var bestDist = Infinity;
        items.forEach(function (item, i) {
            var center = item.offsetTop + item.offsetHeight / 2;
            var dist = Math.abs(center - mid);
            if (dist < bestDist) {
                bestDist = dist;
                best = i;
            }
        });
        return best;
    }

    syncCarousel();
    if (desktopQuery.addEventListener) {
        desktopQuery.addEventListener('change', syncCarousel);
    }
    calendar.addEventListener('keydown', function (event) {
        if (!desktopQuery.matches || (event.key !== 'ArrowDown' && event.key !== 'ArrowUp')) {
            return;
        }
        event.preventDefault();
        scrollSlide(focusedIndex() + (event.key === 'ArrowDown' ? 1 : -1));
    });
})();
