(function () {
    var timers = new WeakMap();

    function checkIcon() {
        return '<svg class="shot-check" viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><circle cx="16" cy="16" r="13"></circle><path d="M9.5 16.5l4.2 4.2 8.8-9.2"></path></svg>';
    }

    function finishProgressCheck(button) {
        var svg = button.querySelector('.shot-progress');
        if (!svg) {
            return false;
        }
        var circle = svg.querySelector('circle');
        var length = 2 * Math.PI * 16;
        if (circle) {
            circle.style.strokeDasharray = String(length);
            circle.style.strokeDashoffset = '0';
        }
        svg.classList.remove('shot-progress');
        svg.classList.add('shot-check', 'is-from-progress');
        svg.setAttribute('viewBox', '0 0 36 36');
        svg.setAttribute('width', '28');
        svg.setAttribute('height', '28');
        if (!svg.querySelector('path')) {
            var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('d', 'M10.7 18.6l4.7 4.7 9.9-10.4');
            svg.appendChild(path);
        }
        return true;
    }

    function failIcon() {
        return '<svg class="shot-fail" viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><circle cx="16" cy="16" r="13"></circle><path d="M11 11l10 10"></path><path d="M21 11L11 21"></path></svg>';
    }

    function progressIcon() {
        return '<svg class="shot-progress" viewBox="0 0 36 36" aria-hidden="true"><circle cx="18" cy="18" r="16"></circle></svg>';
    }

    function setButtonProgress(button, ratio) {
        if (!button) {
            return;
        }
        if (!button.querySelector('.shot-progress')) {
            button.innerHTML = progressIcon();
        }
        var circle = button.querySelector('.shot-progress circle');
        if (!circle) {
            return;
        }
        var length = 2 * Math.PI * 16;
        var value = Math.max(0.06, Math.min(1, ratio));
        circle.style.strokeDasharray = String(length);
        circle.style.strokeDashoffset = String(length * (1 - value));
    }

    function restoreButton(button) {
        if (!button || !button.dataset.label) {
            return;
        }
        window.clearTimeout(timers.get(button));
        button.classList.remove('is-saving', 'is-saved', 'is-failed');
        button.innerHTML = button.dataset.label;
        button.disabled = false;
        button.removeAttribute('aria-label');
    }

    window.mcmResetSaveFeedback = restoreButton;

    window.mcmSaveProgress = function (button, ratio) {
        if (!button) {
            return;
        }
        if (!button.dataset.label) {
            button.dataset.label = button.textContent.trim();
        }
        button.classList.remove('is-saved', 'is-failed');
        button.classList.add('is-saving');
        button.disabled = true;
        setButtonProgress(button, ratio);
        button.setAttribute('aria-label', (window.MCM_I18N && window.MCM_I18N.loading) || 'Lädt');
    };

    window.mcmSaveResult = function (button, ok, hold) {
        if (!button) {
            return;
        }
        if (!button.dataset.label) {
            button.dataset.label = button.textContent.trim();
        }
        button.classList.remove('is-saving');
        var note = button.nextElementSibling;
        if (note && note.classList.contains('form-note')) {
            note.remove();
        }
        button.classList.remove('is-saved', 'is-failed');
        void button.offsetWidth;
        button.classList.add(ok ? 'is-saved' : 'is-failed');
        if (!(ok && finishProgressCheck(button))) {
            button.innerHTML = ok ? checkIcon() : failIcon();
        }
        button.setAttribute('aria-label', ok ? button.dataset.label : ((window.MCM_I18N && window.MCM_I18N.not_saved) || 'Nicht gespeichert.'));
        window.clearTimeout(timers.get(button));
        if (ok && hold) {
            button.disabled = true;
            return;
        }
        timers.set(button, window.setTimeout(function () {
            restoreButton(button);
        }, 4000));
    };

    function isSaveButton(button) {
        if (!button || button.tagName !== 'BUTTON' || !button.classList.contains('btn')) {
            return false;
        }
        if (button.type && button.type !== 'submit') {
            return false;
        }
        if (button.classList.contains('btn-danger') || button.classList.contains('btn-quiet') || button.classList.contains('btn-cancel')) {
            return false;
        }
        if (button.name === 'action' && /delete|remove/i.test(button.value || '')) {
            return false;
        }
        return true;
    }

    function formActionValue(form) {
        var field = form.querySelector('input[name="action"]');
        return field ? String(field.value || '') : '';
    }

    function formErrorNote(form) {
        var note = form.querySelector('.form-error');
        if (note) {
            return note;
        }
        var previous = form.previousElementSibling;
        if (previous && previous.classList.contains('form-error')) {
            return previous;
        }
        return null;
    }

    function clearFormError(form) {
        var notes = form.querySelectorAll('.form-error');
        notes.forEach(function (note) {
            note.hidden = true;
            note.textContent = '';
        });
        var previous = form.previousElementSibling;
        if (previous && previous.classList.contains('form-error')) {
            previous.hidden = true;
            previous.textContent = '';
        }
    }

    function showFormError(form, html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var source = doc.querySelector('.form-error');
        if (!source || !source.textContent.trim()) {
            return;
        }
        var note = formErrorNote(form);
        if (!note) {
            note = document.createElement('p');
            note.className = 'form-error';
            var button = form.querySelector('button.btn[type="submit"]');
            if (button) {
                button.parentNode.insertBefore(note, button);
            } else {
                form.appendChild(note);
            }
        }
        note.hidden = false;
        note.textContent = source.textContent.trim();
    }

    function successUrl(response, text, json) {
        var url = new URL(response.url, location.href);
        if (json && json.ok) {
            if (json.match) {
                return '/?saved=' + encodeURIComponent(String(json.match));
            }
            return url.pathname.indexOf('photos.php') !== -1 ? '/' : url.href;
        }
        if (url.pathname === '/profile.php' && ['player', 'player-deleted'].includes(url.searchParams.get('saved'))) {
            url.hash = 'player-db';
        }
        if (url.searchParams.get('saved') || url.searchParams.get('upload') === 'ok') {
            return url.href;
        }
        return '';
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || form.tagName !== 'FORM' || form.dataset.saveFeedback === 'off' || event.defaultPrevented) {
            return;
        }
        var button = event.submitter || form.querySelector('button.btn[type="submit"]');
        var action = formActionValue(form);
        var lutRemove = action === 'lut-remove';
        if (!lutRemove && !isSaveButton(button)) {
            return;
        }
        if (!lutRemove && /delete|remove/i.test(action)) {
            return;
        }
        if (lutRemove && (!button || button.tagName !== 'BUTTON')) {
            return;
        }
        if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
            return;
        }
        event.preventDefault();
        clearFormError(form);
        var data = new FormData(form);
        if (button.name) {
            data.set(button.name, button.value);
        }
        window.mcmSaveProgress(button, 0.08);
        var xhr = new XMLHttpRequest();
        xhr.open((form.getAttribute('method') || 'post').toUpperCase(), form.getAttribute('action') || location.href);
        xhr.withCredentials = true;
        xhr.setRequestHeader('X-Requested-With', 'fetch');
        xhr.upload.addEventListener('progress', function (progressEvent) {
            if (progressEvent.lengthComputable && progressEvent.total > 0) {
                window.mcmSaveProgress(button, Math.min(0.92, progressEvent.loaded / progressEvent.total));
            }
        });
        xhr.addEventListener('load', function () {
            window.mcmSaveProgress(button, 1);
            var json = null;
            var type = xhr.getResponseHeader('content-type') || '';
            if (type.indexOf('application/json') !== -1) {
                try {
                    json = JSON.parse(xhr.responseText);
                } catch (error) {
                    json = null;
                }
            }
            var response = {
                ok: xhr.status >= 200 && xhr.status < 400,
                url: xhr.responseURL || location.href,
                headers: {
                    get: function (name) {
                        return xhr.getResponseHeader(name);
                    }
                }
            };
            var next = successUrl(response, xhr.responseText, json);
            var failed = !response.ok || (json && json.ok === false) || next === '';
            var passwordSave = formActionValue(form) === 'password';
            var templateSave = form.classList.contains('template-style');
            var stay = !failed && (passwordSave || templateSave);
            window.mcmSaveResult(button, !failed, lutRemove);
            if (failed) {
                button.disabled = false;
                if (json && json.error) {
                    showFormError(form, '<p class="form-error">' + String(json.error).replace(/[&<>"']/g, '') + '</p>');
                } else {
                    showFormError(form, xhr.responseText);
                }
                return;
            }
            clearFormError(form);
            if (lutRemove) {
                window.setTimeout(function () {
                    history.replaceState(null, '', '/profile.php#lut');
                    location.reload();
                }, 4000);
                return;
            }
            if (!form.dispatchEvent(new CustomEvent('mcm-save-success', { cancelable: true, detail: json }))) {
                return;
            }
            if (stay) {
                if (passwordSave) {
                    ['password_current', 'password', 'password_again'].forEach(function (id) {
                        var input = document.getElementById(id);
                        if (input) {
                            input.value = '';
                        }
                    });
                }
                if (templateSave) {
                    form.dispatchEvent(new CustomEvent('mcm-saved'));
                }
                if (window.history.replaceState) {
                    window.history.replaceState(null, '', location.pathname);
                }
                return;
            }
            window.setTimeout(function () {
                location.assign(next);
            }, 1200);
        });
        xhr.addEventListener('error', function () {
            window.mcmSaveResult(button, false);
            button.disabled = false;
        });
        xhr.send(data);
    });
})();
