function saveGraphic(canvas, filename) {
    var saveResetTimer = 0;

    function checkIcon() {
        return '<svg class="shot-check" viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><circle cx="16" cy="16" r="13"></circle><path d="M9.5 16.5l4.2 4.2 8.8-9.2"></path></svg>';
    }

    function failIcon() {
        return '<svg class="shot-fail" viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><circle cx="16" cy="16" r="13"></circle><path d="M11 11l10 10"></path><path d="M21 11L11 21"></path></svg>';
    }

    function saveButton() {
        return document.getElementById('save');
    }

    function rememberLabel(button) {
        if (!button.dataset.label) {
            button.dataset.label = button.textContent.trim();
        }
    }

    function restoreSaveButton(button) {
        if (!button || !button.dataset.label) {
            return;
        }
        button.classList.remove('is-saved', 'is-failed');
        button.innerHTML = button.dataset.label;
        button.removeAttribute('aria-label');
    }

    function showSaveResult(ok) {
        var button = saveButton();
        if (!button) {
            return;
        }
        if (typeof window.mcmSaveResult === 'function') {
            window.mcmSaveResult(button, ok);
            return;
        }
        var note = button.nextElementSibling;
        if (note && note.classList.contains('form-note')) {
            note.remove();
        }
        rememberLabel(button);
        button.classList.remove('is-saved', 'is-failed');
        void button.offsetWidth;
        button.classList.add(ok ? 'is-saved' : 'is-failed');
        button.innerHTML = ok ? checkIcon() : failIcon();
        button.setAttribute('aria-label', ok ? button.dataset.label : ((window.MCM_I18N && window.MCM_I18N.not_saved) || 'Nicht gespeichert.'));
        window.clearTimeout(saveResetTimer);
        saveResetTimer = window.setTimeout(function () {
            restoreSaveButton(button);
        }, 4000);
    }

    function markSaved() {
        showSaveResult(true);
    }

    function markFailed() {
        showSaveResult(false);
    }

    try {
        var dataUrl = canvas.toDataURL('image/jpeg', 0.92);
        var parts = dataUrl.split(',');
        if (!parts[1]) {
            throw new Error('empty');
        }
        var binary = atob(parts[1]);
        var bytes = new Uint8Array(binary.length);
        for (var i = 0; i < binary.length; i += 1) {
            bytes[i] = binary.charCodeAt(i);
        }
        var file = new File([bytes], filename, { type: 'image/jpeg' });

        function download() {
            var link = document.createElement('a');
            link.href = URL.createObjectURL(file);
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            link.remove();
            markSaved();
        }

        var phone = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent || '')
            || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        if (phone && navigator.canShare && navigator.canShare({ files: [file] })) {
            navigator.share({ files: [file], title: filename }).then(function () {
                markSaved();
            }).catch(function (err) {
                if (err && err.name === 'AbortError') {
                    return;
                }
                try {
                    download();
                } catch (downloadErr) {
                    markFailed();
                }
            });
            return;
        }

        download();
    } catch (err) {
        markFailed();
    }
}
