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
$selectedClub = (string) ($_POST['club'] ?? '');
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
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · Matchday Content Manager</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet">
    <meta name="theme-color" content="#070707">
    <?= favicon_tags() ?>
    <link rel="stylesheet" href="/css/app.css?v=133">
    <?php if (!$localLogin): ?>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <?php endif; ?>
</head>
<body>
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
            <button class="club-trigger" id="club-trigger" type="button" aria-label="Verein" aria-haspopup="listbox" aria-expanded="false">
                <img class="club-mini" id="club-trigger-logo" alt=""<?= $selectedLogo === '' ? ' hidden' : ' src="' . h($selectedLogo) . '"' ?>>
                <span id="club-trigger-label"<?= $selectedClub === '' ? ' class="is-placeholder"' : '' ?>><?= $selectedClub !== '' ? h($selectedClub) : 'Verein wählen' ?></span>
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2"></path></svg>
            </button>
            <div class="club-menu" id="club-menu" role="listbox" hidden>
                <input class="club-search" id="club-search" type="search" placeholder="Suchen" autocomplete="off" aria-label="Verein suchen">
                <?php foreach ($groups as $league => $leagueTeams): ?>
                    <div class="club-group">
                        <div class="club-league"><?= h($league) ?></div>
                        <?php foreach ($leagueTeams as $team): ?>
                            <button class="club-option<?= $selectedClub === (string) $team['name'] ? ' is-selected' : '' ?>" type="button" role="option" data-name="<?= h((string) $team['name']) ?>" data-logo="<?= h((string) $team['logo']) ?>" data-color="<?= h((string) ($team['color'] ?? '')) ?>"<?= $selectedClub === (string) $team['name'] ? ' aria-selected="true"' : '' ?>>
                                <img src="<?= h((string) $team['logo']) ?>" alt="" width="22" height="22">
                                <span><?= h((string) $team['name']) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Passwort" aria-label="Passwort" required>

        <?php if (!$localLogin): ?>
        <div class="turnstile">
            <div class="cf-turnstile" data-sitekey="<?= h($turnstileSite) ?>" data-theme="dark" data-size="flexible"></div>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="form-error">Eingabe ungültig. Bitte versuchen Sie es erneut.</p>
        <?php endif; ?>
        <button class="btn" type="submit">Anmelden</button>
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
    var triggerLabel = document.getElementById('club-trigger-label');
    var menu = document.getElementById('club-menu');
    var search = document.getElementById('club-search');
    var brand = document.getElementById('login-brand');
    var logo = document.getElementById('club-logo');
    var form = document.querySelector('.login-form');
    if (!picker || !field || !trigger || !menu || !brand || !logo) {
        return;
    }

    function setOpen(open) {
        menu.hidden = !open;
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open && search) {
            menu.classList.remove('is-scrolled');
            menu.scrollTop = 0;
            search.value = '';
            filter();
            search.focus();
        }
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
        menu.querySelectorAll('.club-group').forEach(function (group) {
            var visible = false;
            group.querySelectorAll('.club-option').forEach(function (option) {
                var show = query === '' || foldClub(option.getAttribute('data-name') || '').indexOf(query) !== -1;
                option.hidden = !show;
                if (show) {
                    visible = true;
                }
            });
            group.hidden = !visible;
        });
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
            return gradientShades(gold);
        }
        var rgb = hexRgb(hex);
        if (Math.max(rgb[0], rgb[1], rgb[2]) < 0.2) {
            return gradientShades(white);
        }
        var club = rgbHsl(rgb);
        if (club.s < 0.08) {
            return gradientShades(gold);
        }
        var out = {};
        Object.keys(gold).forEach(function (key) {
            var slot = rgbHsl(gold[key]);
            out[key] = hslRgb(club.h, Math.min(1, slot.s * 1.08), slot.l);
        });
        return gradientShades(out);
    }

    function gradientShades(colors) {
        var base = colors.color1;
        colors.color2 = [base[0] * 0.08, base[1] * 0.08, base[2] * 0.08];
        colors.color4 = [
            colors.color3[0] * 0.1 + 0.02,
            colors.color3[1] * 0.1 + 0.02,
            colors.color3[2] * 0.1 + 0.02
        ];
        colors.color6 = [colors.color5[0] * 0.09, colors.color5[1] * 0.09, colors.color5[2] * 0.09];
        return colors;
    }

    function applyGradient(hex) {
        if (!window.cineluukGradient) {
            return;
        }
        var colors = gradientColors(hex);
        window.cineluukGradient.color1 = colors.color1;
        window.cineluukGradient.color2 = colors.color2;
        window.cineluukGradient.color3 = colors.color3;
        window.cineluukGradient.color4 = colors.color4;
        window.cineluukGradient.color5 = colors.color5;
        window.cineluukGradient.color6 = colors.color6;
    }

    function applyClubColor(color) {
        applyGradient(color);
        if (!/^#[0-9A-Fa-f]{6}$/.test(color || '')) {
            document.body.style.removeProperty('--btn');
            document.body.style.removeProperty('--btn-ink');
            return;
        }
        var rgb = hexRgb(color);
        if (Math.max(rgb[0], rgb[1], rgb[2]) < 0.2) {
            color = '#F2F2F2';
        }
        document.body.style.setProperty('--btn', color);
        document.body.style.setProperty('--btn-ink', buttonInk(color));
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

    function choose(name, src, color) {
        field.value = name;
        applyClubColor(color);
        triggerLabel.textContent = name;
        triggerLabel.classList.remove('is-placeholder');
        triggerLogo.hidden = false;
        triggerLogo.src = src;
        triggerLogo.alt = '';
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

    trigger.addEventListener('click', function () {
        setOpen(menu.hidden);
    });

    if (search) {
        search.addEventListener('input', filter);
        search.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                var first = menu.querySelector('.club-option:not([hidden])');
                if (first) {
                    choose(first.getAttribute('data-name'), first.getAttribute('data-logo'), first.getAttribute('data-color'));
                }
            }
        });
    }

    menu.addEventListener('click', function (event) {
        var option = event.target.closest('.club-option');
        if (!option) {
            return;
        }
        choose(option.getAttribute('data-name'), option.getAttribute('data-logo'), option.getAttribute('data-color'));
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
        form.addEventListener('submit', function (event) {
            if (field.value !== '') {
                return;
            }
            event.preventDefault();
            setOpen(true);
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
</script>
</body>
</html>
