(function () {
    var box = document.querySelector('.imprint-box');
    if (!box) {
        return;
    }
    var openButton = box.querySelector('.imprint-open');
    var check = box.querySelector('.imprint-check');
    var spinner = box.querySelector('.imprint-spinner');
    var error = box.querySelector('.imprint-error');
    var result = box.querySelector('.imprint-result');
    var widget = box.querySelector('.imprint-turnstile');
    var widgetId = null;
    if (!openButton || !check || !result) {
        return;
    }

    function showError() {
        check.classList.remove('is-interactive');
        if (spinner) {
            spinner.hidden = true;
        }
        if (widget) {
            widget.hidden = true;
        }
        if (error) {
            error.hidden = false;
        }
        openButton.hidden = false;
        if (widgetId !== null && window.turnstile) {
            window.turnstile.reset(widgetId);
        }
    }

    function reveal(token) {
        var body = new FormData();
        body.set('csrf', box.getAttribute('data-csrf') || '');
        body.set('lang', window.MCM_LANG || 'de');
        if (token) {
            body.set('cf-turnstile-response', token);
        }
        fetch('/impressum.php', { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (response) {
                return response.ok ? response.json() : Promise.reject();
            })
            .then(function (data) {
                if (!data || !data.ok || !Array.isArray(data.lines)) {
                    throw new Error('imprint');
                }
                result.textContent = '';
                data.lines.forEach(function (line, index) {
                    if (index) {
                        result.appendChild(document.createElement('br'));
                    }
                    result.appendChild(document.createTextNode(String(line)));
                });
                result.hidden = false;
                check.hidden = true;
            })
            .catch(showError);
    }

    function mountTurnstile() {
        if (!widget || !window.turnstile) {
            showError();
            return;
        }
        if (widgetId === null) {
            widget.hidden = true;
            widgetId = window.turnstile.render(widget, {
                sitekey: widget.getAttribute('data-sitekey'),
                theme: 'dark',
                size: 'flexible',
                appearance: 'interaction-only',
                execution: 'execute',
                action: 'imprint',
                callback: function (token) {
                    if (spinner) {
                        spinner.hidden = false;
                    }
                    check.classList.remove('is-interactive');
                    widget.hidden = true;
                    reveal(token);
                },
                'before-interactive-callback': function () {
                    check.classList.add('is-interactive');
                    widget.hidden = false;
                },
                'after-interactive-callback': function () {
                    check.classList.remove('is-interactive');
                    widget.hidden = true;
                    if (spinner) {
                        spinner.hidden = false;
                    }
                },
                'error-callback': showError,
                'expired-callback': showError
            });
        }
        window.turnstile.execute(widgetId);
    }

    openButton.addEventListener('click', function () {
        openButton.hidden = true;
        check.hidden = false;
        check.classList.remove('is-interactive');
        if (error) {
            error.hidden = true;
        }
        if (spinner) {
            spinner.hidden = false;
        }
        if (box.getAttribute('data-local') === '1') {
            reveal('');
            return;
        }
        if (!widget) {
            showError();
            return;
        }
        if (window.turnstile) {
            mountTurnstile();
            return;
        }
        var script = document.createElement('script');
        script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        script.async = true;
        script.onload = mountTurnstile;
        script.onerror = showError;
        document.head.appendChild(script);
    });
})();
