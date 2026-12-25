<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/clubs.php';

mcm_session_start();

if (current_user() !== null) {
    header('Location: /', true, 302);
    exit;
}

$error = false;
$teams = swiss_teams();
$groups = [];
foreach ($teams as $team) {
    $groups[(string) $team['league']][] = $team;
}
$selectedClub = (string) ($_POST['club'] ?? $_GET['club'] ?? '');
if ($selectedClub === '' && !isset($_GET['lang'])) {
    $_SESSION['lang'] = 'en';
    unset($_SESSION['lang_manual']);
}
$selectedLogo = '';
foreach ($teams as $team) {
    if ((string) $team['name'] === $selectedClub) {
        $selectedLogo = (string) $team['logo'];
        break;
    }
}

$turnstileSite = (string) (mcm_config()['turnstile_site'] ?? '');
$loginHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$loginHost = (string) preg_replace('/:\d+$/', '', $loginHost);
$localLogin = $loginHost === '127.0.0.1' || $loginHost === 'localhost';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    $token = (string) ($_POST['cf-turnstile-response'] ?? '');

    if (turnstile_ok($token) && attempt_login($password, $selectedClub)) {
        header('Location: /', true, 302);
        exit;
    }

    $error = true;
}
?>
<!doctype html>
<html lang="<?= h(['de' => 'de-CH', 'it' => 'it-CH', 'fr' => 'fr-CH', 'en' => 'en'][current_lang()]) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#070707">
    <meta name="color-scheme" content="dark">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <style>html,body{background:#070707;color:#f7f7f7;color-scheme:dark}</style>
    <title><?= h(t('login')) ?> · Matchday Content Manager</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js" as="script">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet">
    <?= favicon_tags() ?>
    <link rel="stylesheet" href="/css/app.css?v=264">
    <?php if (!$localLogin): ?>
    <script>
    window.mcmTurnstileReady = function () {
        var host = document.getElementById('turnstile-widget');
        if (!host || !window.turnstile || host.dataset.rendered === '1') {
            return;
        }
        host.dataset.rendered = '1';
        window.turnstile.render(host, {
            sitekey: host.getAttribute('data-sitekey'),
            theme: 'dark',
            size: 'flexible',
            callback: function () {
                if (typeof window.mcmFitTurnstile === 'function') {
                    window.mcmFitTurnstile();
                }
            }
        });
        if (typeof window.mcmFitTurnstile === 'function') {
            window.mcmFitTurnstile();
        }
    };
    </script>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=mcmTurnstileReady" async defer></script>
    <?php endif; ?>
</head>
<body>
<?= i18n_script() ?>
<?= liquid_gradient_tags($selectedClub !== '' ? swiss_team_color($selectedClub) : null) ?>
<div class="login-wrap">
    <div class="login-brand<?= $selectedClub !== '' ? ' is-paired' : '' ?>" id="login-brand">
        <img class="logo logo-hero" src="/assets/mcm-logo.png?v=5" alt="Matchday Content Manager">
        <span class="brand-rule" aria-hidden="true"></span>
        <span class="club-slot">
            <p class="brand-name" id="brand-name">Matchday<br>Content<br>Manager</p>
            <img class="club-pick" id="club-logo" alt=""<?= $selectedClub !== '' ? ' src="' . h($selectedLogo) . '"' : '' ?>>
        </span>
    </div>
    <div class="login-main">
    <form class="login-form" method="post" action="/login.php" autocomplete="on">
        <div class="club-picker" id="club-picker">
            <input type="hidden" name="club" id="club" value="<?= h($selectedClub) ?>">
            <div class="club-trigger" id="club-trigger">
                <img class="club-mini" id="club-trigger-logo" alt=""<?= $selectedLogo === '' ? ' hidden' : ' src="' . h($selectedLogo) . '"' ?>>
                <input class="club-query" id="club-search" type="text" value="<?= $selectedClub !== '' ? h($selectedClub) : '' ?>" placeholder="<?= h(t('choose_club')) ?>" autocomplete="off" spellcheck="false" enterkeyhint="search" aria-label="<?= h(t('club')) ?>" aria-autocomplete="list" aria-controls="club-menu" aria-expanded="false" aria-haspopup="listbox" readonly>
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2"></path></svg>
            </div>
            <div class="club-menu" id="club-menu" role="listbox" hidden>
                <p class="club-empty" id="club-empty" hidden><?= h(t('no_club')) ?></p>
                <?php foreach ($groups as $league => $leagueTeams): ?>
                    <div class="club-group">
                        <div class="club-league"><?= h($league) ?></div>
                        <?php foreach ($leagueTeams as $team): ?>
                            <button class="club-option<?= $selectedClub === (string) $team['name'] ? ' is-selected' : '' ?>" type="button" role="option" data-name="<?= h((string) $team['name']) ?>" data-logo="<?= h((string) $team['logo']) ?>" data-color="<?= h((string) ($team['color'] ?? '')) ?>" data-lang="<?= h(strtolower((string) ($team['language'] ?? 'de'))) ?>"<?= $selectedClub === (string) $team['name'] ? ' aria-selected="true"' : '' ?>>
                                <img data-club-icon="<?= h(club_icon_url((string) $team['slug'], 64)) ?>" alt="" width="22" height="22">
                                <span><?= h((string) $team['name']) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <input id="password" name="password" type="password" autocomplete="current-password" placeholder="<?= h(t('password')) ?>" aria-label="<?= h(t('password')) ?>" required>

        <?php if (!$localLogin): ?>
        <div class="turnstile">
            <div class="turnstile-clip">
                <div id="turnstile-widget" class="cf-turnstile" data-sitekey="<?= h($turnstileSite) ?>"></div>
            </div>
        </div>
        <script>
        (function () {
            var box = document.querySelector('.turnstile');
            var clip = box && box.querySelector('.turnstile-clip');
            var widget = clip && clip.querySelector('.cf-turnstile');
            if (!box || !clip || !widget) {
                return;
            }

            function mobileView() {
                return window.matchMedia('(max-width: 1100px)').matches;
            }

            var lastFit = '';

            function fitTurnstile() {
                var host = widget.firstElementChild;
                var target = clip.clientWidth;
                if (target < 40) {
                    return;
                }
                if (!mobileView()) {
                    var rendered = host ? host.getBoundingClientRect().width : 0;
                    var desktopKey = 'd:' + Math.round(rendered) + ':' + Math.round(target);
                    if (desktopKey === lastFit) {
                        return;
                    }
                    widget.style.transform = 'none';
                    widget.style.width = '';
                    widget.style.margin = '';
                    clip.style.height = '61px';
                    if (rendered < 40 || Math.abs(rendered - (target + 4)) < 2) {
                        lastFit = desktopKey;
                        return;
                    }
                    var scale = (target + 4) / rendered;
                    widget.style.width = rendered + 'px';
                    widget.style.transform = 'scale(' + scale + ')';
                    clip.style.height = Math.max(48, Math.round((65 * scale) - 4)) + 'px';
                    lastFit = desktopKey;
                    return;
                }
                if (host) {
                    host.style.width = '100%';
                    host.style.maxWidth = 'none';
                }
                var mobileRendered = host ? host.getBoundingClientRect().width : 0;
                var mobileKey = 'm:' + Math.round(mobileRendered) + ':' + Math.round(target);
                if (mobileKey === lastFit && mobileRendered >= target - 1) {
                    return;
                }
                widget.style.transform = 'none';
                widget.style.width = (target + 4) + 'px';
                widget.style.margin = '-2px';
                clip.style.height = '61px';
                mobileRendered = host ? host.getBoundingClientRect().width : 0;
                if (mobileRendered > 40 && mobileRendered < target - 1) {
                    var fill = (target + 4) / mobileRendered;
                    widget.style.width = mobileRendered + 'px';
                    widget.style.transformOrigin = '0 0';
                    widget.style.transform = 'scale(' + fill + ')';
                    clip.style.height = Math.max(61, Math.round((65 * fill) - 4)) + 'px';
                }
                lastFit = 'm:' + Math.round(host ? host.getBoundingClientRect().width : 0) + ':' + Math.round(target);
            }

            window.mcmFitTurnstile = fitTurnstile;
            var observer = new MutationObserver(fitTurnstile);
            observer.observe(widget, { childList: true, subtree: true });
            if (window.ResizeObserver) {
                new ResizeObserver(fitTurnstile).observe(box);
            }
            window.addEventListener('resize', function () {
                lastFit = '';
                fitTurnstile();
            });
            window.addEventListener('orientationchange', function () {
                lastFit = '';
                fitTurnstile();
            });
            window.addEventListener('load', fitTurnstile);
            fitTurnstile();
            var tries = 0;
            var timer = window.setInterval(function () {
                fitTurnstile();
                tries += 1;
                if (tries > 24) {
                    window.clearInterval(timer);
                }
            }, 250);
            if (window.turnstile && typeof window.mcmTurnstileReady === 'function') {
                window.mcmTurnstileReady();
            }
        })();
        </script>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="form-error"><?= h(t('login_error')) ?><a href="mailto:contact@cineluuk.ch">contact@cineluuk.ch</a>.</p>
        <?php endif; ?>
        <button class="btn" type="submit"><?= h(t('login')) ?></button>
    </form>
    </div>
    <p class="by-cineluuk">
        <span>BY</span>
        <a href="https://cineluuk.ch/" target="_blank" rel="noopener noreferrer">
            <img src="/assets/cineluuk-logo.png" alt="Cineluuk" width="140" height="140">
        </a>
    </p>
</div>
<script>
(function () {
    var picker = document.getElementById('club-picker');
    var field = document.getElementById('club');
    var trigger = document.getElementById('club-trigger');
    var triggerLogo = document.getElementById('club-trigger-logo');
    var menu = document.getElementById('club-menu');
    var search = document.getElementById('club-search');
    var empty = document.getElementById('club-empty');
    var brand = document.getElementById('login-brand');
    var logo = document.getElementById('club-logo');
    var form = document.querySelector('.login-form');
    var i18n = window.MCM_I18N || {};
    if (!picker || !field || !trigger || !menu || !search || !brand || !logo) {
        return;
    }

    var menuOpen = false;
    var closeTimer = 0;
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function hydrateClubIcons(root) {
        (root || document).querySelectorAll('img[data-club-icon]').forEach(function (img) {
            var src = img.getAttribute('data-club-icon');
            if (src && img.getAttribute('src') !== src) {
                img.src = src;
            }
        });
    }

    function preloadClubIcons() {
        hydrateClubIcons(menu);
    }

    if (document.readyState === 'complete') {
        (window.requestIdleCallback || function (fn) { window.setTimeout(fn, 1); })(preloadClubIcons);
    } else {
        window.addEventListener('load', function () {
            (window.requestIdleCallback || function (fn) { window.setTimeout(fn, 1); })(preloadClubIcons);
        });
    }

    function showClosedValue() {
        search.readOnly = true;
        search.value = field.value;
        search.placeholder = field.value !== '' ? '' : (i18n.choose_club || 'Verein wählen');
        search.setAttribute('aria-expanded', 'false');
        triggerLogo.hidden = field.value === '' || !triggerLogo.getAttribute('src');
        picker.classList.remove('is-searching');
    }

    function showSearchValue() {
        search.readOnly = false;
        search.value = '';
        search.placeholder = i18n.search_club || 'Verein suchen';
        search.setAttribute('aria-expanded', 'true');
        triggerLogo.hidden = true;
        picker.classList.add('is-searching');
        filter();
    }

    function finishClose(event) {
        if (menuOpen) {
            return;
        }
        if (event && (event.target !== menu || (event.propertyName !== 'max-height' && event.propertyName !== 'opacity'))) {
            return;
        }
        menu.hidden = true;
        menu.removeEventListener('transitionend', finishClose);
        window.clearTimeout(closeTimer);
    }

    function setOpen(open) {
        if (open === menuOpen) {
            if (open) {
                search.focus();
            }
            return;
        }
        menuOpen = open;
        menu.removeEventListener('transitionend', finishClose);
        window.clearTimeout(closeTimer);
        if (open) {
            hydrateClubIcons(menu);
            menu.hidden = false;
            menu.scrollTop = 0;
            showSearchValue();
            window.requestAnimationFrame(function () {
                picker.classList.add('is-open');
                search.focus();
            });
            return;
        }
        picker.classList.remove('is-open');
        showClosedValue();
        if (reduceMotion) {
            menu.hidden = true;
            return;
        }
        menu.addEventListener('transitionend', finishClose);
        closeTimer = window.setTimeout(finishClose, 420);
    }

    if (menu && search) {
        menu.addEventListener('scroll', function () {
            menu.classList.toggle('is-scrolled', menu.scrollTop > 2);
        });
    }

    function foldClub(value) {
        return value.toLocaleLowerCase('de').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '');
    }

    function filter() {
        if (!search) {
            return;
        }
        var query = foldClub(search.value);
        var any = false;
        menu.querySelectorAll('.club-group').forEach(function (group) {
            var visible = false;
            group.querySelectorAll('.club-option').forEach(function (option) {
                var show = query === '' || foldClub(option.getAttribute('data-name') || '').indexOf(query) !== -1;
                option.hidden = !show;
                if (show) {
                    visible = true;
                    any = true;
                }
            });
            group.hidden = !visible;
        });
        if (empty) {
            empty.hidden = any;
        }
    }

    function buttonInk(hex) {
        var red = parseInt(hex.slice(1, 3), 16);
        var green = parseInt(hex.slice(3, 5), 16);
        var blue = parseInt(hex.slice(5, 7), 16);
        var yiq = (red * 299 + green * 587 + blue * 114) / 1000;
        return yiq >= 160 ? '#141414' : '#ffffff';
    }

    function hexRgb(hex) {
        return [
            parseInt(hex.slice(1, 3), 16) / 255,
            parseInt(hex.slice(3, 5), 16) / 255,
            parseInt(hex.slice(5, 7), 16) / 255
        ];
    }

    function rgbHsl(rgb) {
        var r = rgb[0];
        var g = rgb[1];
        var b = rgb[2];
        var max = Math.max(r, g, b);
        var min = Math.min(r, g, b);
        var light = (max + min) / 2;
        var delta = max - min;
        if (delta < 0.00001) {
            return { h: 0, s: 0, l: light };
        }
        var sat = delta / (1 - Math.abs(2 * light - 1));
        var hue;
        if (r >= g && r >= b) {
            hue = ((g - b) / delta) % 6;
        } else if (g >= b) {
            hue = (b - r) / delta + 2;
        } else {
            hue = (r - g) / delta + 4;
        }
        hue *= 60;
        if (hue < 0) {
            hue += 360;
        }
        return { h: hue, s: sat, l: light };
    }

    function hslRgb(h, s, l) {
        var c = (1 - Math.abs(2 * l - 1)) * s;
        var hp = h / 60;
        var x = c * (1 - Math.abs(hp % 2 - 1));
        var m = l - c / 2;
        var r = 0;
        var g = 0;
        var b = 0;
        if (hp < 1) {
            r = c;
            g = x;
        } else if (hp < 2) {
            r = x;
            g = c;
        } else if (hp < 3) {
            g = c;
            b = x;
        } else if (hp < 4) {
            g = x;
            b = c;
        } else if (hp < 5) {
            r = x;
            b = c;
        } else {
            r = c;
            b = x;
        }
        return [r + m, g + m, b + m];
    }

    function gradientColors(hex) {
        var gold = {
            color1: [0.9, 0.68, 0.1],
            color3: [0.75, 0.55, 0.16],
            color5: [0.82, 0.6, 0.1]
        };
        var white = {
            color1: [0.95, 0.95, 0.95],
            color3: [0.78, 0.78, 0.78],
            color5: [0.86, 0.86, 0.86]
        };
        if (!/^#[0-9A-Fa-f]{6}$/.test(hex || '')) {
            return gold;
        }
        var rgb = hexRgb(hex);
        if (Math.max(rgb[0], rgb[1], rgb[2]) < 0.2) {
            return white;
        }
        var club = rgbHsl(rgb);
        if (club.s < 0.08) {
            return gold;
        }
        var out = {};
        Object.keys(gold).forEach(function (key) {
            var slot = rgbHsl(gold[key]);
            out[key] = hslRgb(club.h, slot.s, slot.l);
        });
        return out;
    }

    function applyGradient(hex) {
        if (!window.cineluukGradient) {
            return;
        }
        var colors = gradientColors(hex);
        window.cineluukGradient.color1 = colors.color1;
        window.cineluukGradient.color3 = colors.color3;
        window.cineluukGradient.color5 = colors.color5;
    }

    function applyClubColor(color) {
        applyGradient(color);
        if (!/^#[0-9A-Fa-f]{6}$/.test(color || '')) {
            document.body.style.removeProperty('--btn');
            document.body.style.removeProperty('--btn-ink');
            document.body.style.removeProperty('--icon-filter');
            document.body.style.removeProperty('--icon-filter-hover');
            return;
        }
        var rgb = hexRgb(color);
        if (Math.max(rgb[0], rgb[1], rgb[2]) < 0.2) {
            color = '#F2F2F2';
        }
        document.body.style.setProperty('--btn', color);
        var ink = buttonInk(color);
        document.body.style.setProperty('--btn-ink', ink);
        document.body.style.setProperty('--icon-filter', ink === '#ffffff' ? 'invert(1)' : 'none');
        document.body.style.setProperty('--icon-filter-hover', ink === '#ffffff' ? 'none' : 'invert(1)');
    }

    function showClubLogo(name, src) {
        var current = logo.getAttribute('src') || '';
        var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        logo.alt = name;
        showClubLogo.next = src;
        if (reduce) {
            logo.src = src;
            brand.classList.add('is-paired');
            return;
        }
        if (!brand.classList.contains('is-paired') || current === '' || current === src) {
            logo.src = src;
            requestAnimationFrame(function () {
                requestAnimationFrame(function () {
                    brand.classList.add('is-paired');
                });
            });
            return;
        }
        if (showClubLogo.busy) {
            return;
        }
        showClubLogo.busy = true;
        brand.classList.add('is-fast');
        brand.classList.add('is-swapping');
        var timer = 0;
        var reveal = function (event) {
            if (event && (event.target !== logo || event.propertyName !== 'transform')) {
                return;
            }
            logo.removeEventListener('transitionend', reveal);
            clearTimeout(timer);
            logo.src = showClubLogo.next;
            brand.classList.remove('is-swapping');
            var done = function (endEvent) {
                if (endEvent && (endEvent.target !== logo || endEvent.propertyName !== 'transform')) {
                    return;
                }
                logo.removeEventListener('transitionend', done);
                clearTimeout(timer);
                brand.classList.remove('is-fast');
                showClubLogo.busy = false;
            };
            logo.addEventListener('transitionend', done);
            timer = setTimeout(done, 280);
        };
        logo.addEventListener('transitionend', reveal);
        timer = setTimeout(reveal, 280);
    }

    function choose(name, src, color, lang) {
        var nextLang = String(lang || '').toLowerCase();
        if (nextLang && nextLang !== String(window.MCM_LANG || 'en')) {
            window.location.href = '/login.php?lang=' + encodeURIComponent(nextLang) + '&club=' + encodeURIComponent(name);
            return;
        }
        field.value = name;
        applyClubColor(color);
        triggerLogo.hidden = false;
        triggerLogo.src = src;
        triggerLogo.alt = '';
        search.value = name;
        search.placeholder = '';
        menu.querySelectorAll('.club-option').forEach(function (option) {
            var selected = option.getAttribute('data-name') === name;
            option.classList.toggle('is-selected', selected);
            if (selected) {
                option.setAttribute('aria-selected', 'true');
            } else {
                option.removeAttribute('aria-selected');
            }
        });
        showClubLogo(name, src);
        setOpen(false);
    }

    trigger.addEventListener('click', function (event) {
        if (menuOpen && event.target === search) {
            return;
        }
        setOpen(!menuOpen);
    });

    search.addEventListener('focus', function () {
        if (!menuOpen) {
            setOpen(true);
        }
    });

    search.addEventListener('input', filter);
    search.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            var first = menu.querySelector('.club-option:not([hidden])');
            if (first) {
                choose(first.getAttribute('data-name'), first.getAttribute('data-logo'), first.getAttribute('data-color'), first.getAttribute('data-lang'));
            }
        }
        if (event.key === 'Escape') {
            setOpen(false);
            search.blur();
        }
    });

    menu.addEventListener('click', function (event) {
        var option = event.target.closest('.club-option');
        if (!option) {
            return;
        }
        choose(option.getAttribute('data-name'), option.getAttribute('data-logo'), option.getAttribute('data-color'), option.getAttribute('data-lang'));
    });

    document.addEventListener('click', function (event) {
        if (!picker.contains(event.target)) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });

    if (form) {
        var waitingTurnstile = false;
        var submitButton = form.querySelector('button[type="submit"]');

        function turnstileToken() {
            var input = form.querySelector('[name="cf-turnstile-response"]');
            return input && input.value ? String(input.value) : '';
        }

        function needsTurnstile() {
            return !!document.getElementById('turnstile-widget');
        }

        function submitWhenReady() {
            if (waitingTurnstile) {
                return;
            }
            waitingTurnstile = true;
            if (submitButton) {
                submitButton.disabled = true;
            }
            var started = Date.now();
            var timer = window.setInterval(function () {
                var ready = turnstileToken() !== '';
                if (!ready && Date.now() - started < 15000) {
                    return;
                }
                window.clearInterval(timer);
                waitingTurnstile = false;
                if (submitButton) {
                    submitButton.disabled = false;
                }
                if (!ready) {
                    return;
                }
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            }, 80);
        }

        form.addEventListener('submit', function (event) {
            if (field.value === '') {
                event.preventDefault();
                setOpen(true);
                return;
            }
            if (needsTurnstile() && turnstileToken() === '') {
                event.preventDefault();
                submitWhenReady();
            }
        });
    }

    if (field.value && triggerLogo.getAttribute('src')) {
        logo.hidden = false;
        logo.alt = field.value;
        logo.src = triggerLogo.getAttribute('src');
        brand.classList.add('is-paired');
        var selected = menu.querySelector('.club-option.is-selected');
        if (selected) {
            applyClubColor(selected.getAttribute('data-color'));
        }
    }
})();
document.addEventListener('touchstart', function () {}, { passive: true });
</script>
</body>
</html>
