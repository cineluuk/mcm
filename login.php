<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/clubs.php';

mcm_session_start();

if (isset($_GET['persist'])) {
    $pick = strtolower((string) ($_GET['lang'] ?? ''));
    if (in_array($pick, mcm_allowed_langs(), true)) {
        $_SESSION['lang'] = $pick;
        $_SESSION['lang_manual'] = true;
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo '{"ok":true}';
    exit;
}

if (current_user() !== null) {
    header('Location: /', true, 302);
    exit;
}

$error = false;
$accounts = club_login_accounts();
$teams = array_filter(swiss_teams(), static fn (array $team): bool =>
    !club_login_disabled($accounts[(string) $team['slug']] ?? [])
);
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

$loginLocked = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    $token = (string) ($_POST['cf-turnstile-response'] ?? '');

    if (login_is_blocked($selectedClub)) {
        $loginLocked = true;
        $error = true;
    } elseif (turnstile_ok($token) && attempt_login($password, $selectedClub)) {
        login_clear_failures($selectedClub);
        header('Location: /', true, 302);
        exit;
    } else {
        login_record_failure($selectedClub);
        $error = true;
    }

    if ($selectedClub !== '') {
        apply_club_language($selectedClub);
    }
}

$loginPack = [];
foreach (mcm_allowed_langs() as $code) {
    $loginPack[$code] = [
        'html' => ['de' => 'de-CH', 'it' => 'it-CH', 'fr' => 'fr-CH', 'en' => 'en'][$code],
        'login' => i18n_catalog()['login'][$code],
        'password' => i18n_catalog()['password'][$code],
        'club' => i18n_catalog()['club'][$code],
        'choose_club' => i18n_catalog()['choose_club'][$code],
        'search_club' => i18n_catalog()['search_club'][$code],
        'no_club' => i18n_catalog()['no_club'][$code],
        'login_error' => i18n_catalog()['login_error'][$code],
        'login_locked' => i18n_catalog()['login_locked'][$code],
        'login_legal' => i18n_catalog()['login_legal'][$code],
        'privacy_link' => i18n_catalog()['privacy_link'][$code],
        'manual_link' => i18n_catalog()['manual_link'][$code],
        'terms_link' => i18n_catalog()['terms_link'][$code],
    ];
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
    <link rel="preload" href="/assets/fonts/bebas-neue-latin.woff2" as="font" type="font/woff2" crossorigin>
    <?= favicon_tags() ?>
    <link rel="stylesheet" href="/css/fonts.css?v=1">
    <link rel="stylesheet" href="/css/app.css?v=368">
    <link rel="preload" as="image" href="/assets/mcm-logo.webp?v=8">
    <?php if ($selectedLogo !== ''): ?>
    <link rel="preload" as="image" href="<?= h($selectedLogo) ?>">
    <?php endif; ?>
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
<script>window.MCM_LOGIN_I18N=<?= json_encode($loginPack, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<?= liquid_gradient_tags($selectedClub !== '' ? swiss_team_color($selectedClub) : null) ?>
<div class="login-wrap">
    <div class="login-brand" id="login-brand">
        <img class="logo logo-hero" src="/assets/mcm-logo.webp?v=8" alt="Matchday Content Manager">
        <span class="brand-rule" aria-hidden="true"></span>
        <span class="club-slot">
            <p class="brand-name" id="brand-name">Matchday<br>Content<br>Manager</p>
            <img class="club-pick" id="club-logo" alt="" width="104" height="104"<?= $selectedClub !== '' ? ' src="' . h($selectedLogo) . '"' : '' ?>>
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
                                <img data-club-icon="<?= h(club_icon_url((string) $team['slug'], 128)) ?>" alt="" width="22" height="22">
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
            <p class="form-error"<?= $loginLocked ? ' data-locked="1"' : '' ?>><?= $loginLocked ? h(t('login_locked')) : h(t('login_error')) . '<a href="mailto:contact@cineluuk.ch">contact@cineluuk.ch</a>.' ?></p>
        <?php endif; ?>
        <button class="btn" type="submit"><?= h(t('login')) ?></button>
    </form>
    <p class="login-legal"><?= h(t('login_legal')) ?></p>
    <?php render_legal_links(); ?>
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
        if (menu.hidden) {
            return;
        }
        var box = menu.getBoundingClientRect();
        if (box.height < 1) {
            return;
        }
        (root || menu).querySelectorAll('img[data-club-icon]').forEach(function (img) {
            if (img.getAttribute('src')) {
                return;
            }
            var option = img.closest('.club-option');
            if (option && option.hidden) {
                return;
            }
            var rect = img.getBoundingClientRect();
            if (rect.bottom < box.top - 120 || rect.top > box.bottom + 120) {
                return;
            }
            var src = img.getAttribute('data-club-icon');
            if (src) {
                img.src = src;
            }
        });
    }

    function warmFirstClubIcons() {
        Array.from(menu.querySelectorAll('img[data-club-icon]')).slice(0, 5).forEach(function (img) {
            if (!img.hasAttribute('src')) {
                img.fetchPriority = 'low';
                img.src = img.dataset.clubIcon;
            }
        });
    }

    window.addEventListener('load', function () {
        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(warmFirstClubIcons, { timeout: 1500 });
        } else {
            window.setTimeout(warmFirstClubIcons, 150);
        }
    }, { once: true });

    function preloadClubLogo(src) {
        if (!src) {
            return;
        }
        var probe = new Image();
        probe.src = src;
    }

    var loginPack = window.MCM_LOGIN_I18N || {};

    function applyLoginLang(lang) {
        var pack = loginPack[lang];
        if (!pack) {
            return;
        }
        window.MCM_LANG = lang;
        window.MCM_I18N = window.MCM_I18N || {};
        window.MCM_I18N.choose_club = pack.choose_club;
        window.MCM_I18N.search_club = pack.search_club;
        window.MCM_I18N.no_club = pack.no_club;
        i18n = window.MCM_I18N;
        document.documentElement.lang = pack.html;
        document.title = pack.login + ' · Matchday Content Manager';
        search.setAttribute('aria-label', pack.club);
        if (menuOpen) {
            search.placeholder = pack.search_club;
        } else if (field.value === '') {
            search.placeholder = pack.choose_club;
        }
        if (empty) {
            empty.textContent = pack.no_club;
        }
        var password = document.getElementById('password');
        if (password) {
            password.placeholder = pack.password;
            password.setAttribute('aria-label', pack.password);
        }
        var submit = form ? form.querySelector('button[type="submit"]') : null;
        if (submit) {
            submit.textContent = pack.login;
        }
        var legal = document.querySelector('.login-legal');
        if (legal && pack.login_legal) {
            legal.textContent = pack.login_legal;
        }
        document.querySelectorAll('.legal-links a[data-label-key]').forEach(function (link) {
            var label = pack[link.dataset.labelKey];
            if (label) {
                link.textContent = label;
            }
        });
        var error = document.querySelector('.form-error');
        if (error) {
            var mail = error.querySelector('a');
            if (error.getAttribute('data-locked') === '1') {
                error.textContent = pack.login_locked;
            } else {
                error.textContent = pack.login_error;
                if (mail) {
                    error.appendChild(mail);
                }
                error.appendChild(document.createTextNode('.'));
            }
        }
    }

    function persistLoginLang(lang, club) {
        var url = '/login.php?persist=1&lang=' + encodeURIComponent(lang);
        if (club) {
            url += '&club=' + encodeURIComponent(club);
        }
        if (window.fetch) {
            window.fetch(url, { credentials: 'same-origin', cache: 'no-store' }).catch(function () {});
        }
        if (window.history && history.replaceState) {
            history.replaceState(null, '', '/login.php?lang=' + encodeURIComponent(lang) + (club ? '&club=' + encodeURIComponent(club) : ''));
        }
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
            menu.hidden = false;
            menu.scrollTop = 0;
            showSearchValue();
            window.requestAnimationFrame(function () {
                picker.classList.add('is-open');
                hydrateClubIcons(menu);
                search.focus();
                window.setTimeout(function () {
                    if (menuOpen) {
                        hydrateClubIcons(menu);
                    }
                }, 380);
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
            hydrateClubIcons(menu);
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
        hydrateClubIcons(menu);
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

    function fontsReady() {
        if (!document.fonts || document.fonts.status === 'loaded' || !document.fonts.ready) {
            return Promise.resolve();
        }
        return Promise.race([
            document.fonts.ready,
            new Promise(function (resolve) {
                window.setTimeout(resolve, 240);
            })
        ]);
    }

    function preloadLogo(src) {
        return new Promise(function (resolve) {
            if (!src) {
                resolve();
                return;
            }
            var probe = new Image();
            var settled = false;
            var done = function () {
                if (settled) {
                    return;
                }
                settled = true;
                resolve();
            };
            probe.onload = done;
            probe.onerror = done;
            probe.src = src;
            if (probe.complete) {
                done();
            }
            window.setTimeout(done, 1400);
        });
    }

    function applyLogo(src) {
        if (src && logo.getAttribute('src') !== src) {
            logo.src = src;
        }
        logo.hidden = !src;
        if (src && typeof logo.decode === 'function') {
            return Promise.race([
                logo.decode().catch(function () {}),
                new Promise(function (resolve) {
                    window.setTimeout(resolve, 400);
                })
            ]);
        }
        return Promise.resolve();
    }

    function loadLogo(src) {
        return preloadLogo(src).then(function () {
            return applyLogo(src);
        });
    }

    function afterTransform(node, wait) {
        return new Promise(function (resolve) {
            var timer = window.setTimeout(finish, wait);
            function finish(event) {
                if (event && (event.target !== node || event.propertyName !== 'transform')) {
                    return;
                }
                node.removeEventListener('transitionend', finish);
                window.clearTimeout(timer);
                resolve();
            }
            node.addEventListener('transitionend', finish);
        });
    }

    function showClubLogo(name, src) {
        logo.alt = name;
        showClubLogo.pending = { name: name, src: src };
        pumpClubLogo();
    }

    function pumpClubLogo() {
        if (showClubLogo.busy || !showClubLogo.pending) {
            return;
        }
        var job = showClubLogo.pending;
        showClubLogo.pending = null;
        showClubLogo.busy = true;
        var current = logo.getAttribute('src') || '';
        var paired = brand.classList.contains('is-paired');
        var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var work;
        if (paired && current === job.src) {
            work = Promise.resolve();
        } else if (reduce) {
            work = loadLogo(job.src).then(function () {
                brand.classList.remove('is-waiting', 'is-fast', 'is-swapping');
                brand.classList.add('is-paired');
            });
        } else if (!paired || current === '') {
            brand.classList.add('is-waiting');
            brand.classList.remove('is-paired', 'is-fast', 'is-swapping');
            work = fontsReady().then(function () {
                return loadLogo(job.src);
            }).then(function () {
                void brand.offsetWidth;
                brand.classList.remove('is-waiting');
                return new Promise(function (resolve) {
                    window.requestAnimationFrame(function () {
                        brand.classList.add('is-paired');
                        resolve();
                    });
                });
            }).then(function () {
                return afterTransform(logo, 1200);
            });
        } else {
            work = preloadLogo(job.src).then(function () {
                brand.classList.add('is-fast', 'is-swapping');
                return afterTransform(logo, 480);
            }).then(function () {
                return applyLogo(job.src);
            }).then(function () {
                brand.classList.remove('is-swapping');
                return afterTransform(logo, 480);
            }).then(function () {
                brand.classList.remove('is-fast');
            });
        }
        work.catch(function () {
            brand.classList.remove('is-waiting', 'is-fast', 'is-swapping');
            if (job.src) {
                logo.src = job.src;
            }
            brand.classList.add('is-paired');
        }).then(function () {
            showClubLogo.busy = false;
            pumpClubLogo();
        });
    }

    function choose(name, src, color, lang) {
        var nextLang = String(lang || '').toLowerCase();
        if (nextLang) {
            applyLoginLang(nextLang);
        }
        persistLoginLang(nextLang || String(window.MCM_LANG || 'en'), name);
        preloadClubLogo(src);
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

    menu.addEventListener('pointerenter', function (event) {
        var option = event.target.closest('.club-option');
        if (option) {
            preloadClubLogo(option.getAttribute('data-logo'));
        }
    }, true);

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
        var selected = menu.querySelector('.club-option.is-selected');
        if (selected) {
            applyClubColor(selected.getAttribute('data-color'));
        }
        showClubLogo(field.value, triggerLogo.getAttribute('src'));
    }
})();
document.addEventListener('touchstart', function () {}, { passive: true });
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js?v=3');
}
</script>
</body>
</html>
