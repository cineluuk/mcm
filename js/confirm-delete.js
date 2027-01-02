(function () {
    var modal = document.getElementById('confirm-delete-modal');
    var text = document.getElementById('confirm-delete-text');
    var cancel = document.getElementById('confirm-delete-cancel');
    var ok = document.getElementById('confirm-delete-ok');
    var pendingOk = null;
    var pendingCancel = null;
    var lastFocus = null;
    var i18n = window.MCM_I18N || {};

    function closeModal(runCancel) {
        if (!modal) {
            return;
        }
        var cancelAction = pendingCancel;
        modal.hidden = true;
        pendingOk = null;
        pendingCancel = null;
        if (runCancel && typeof cancelAction === 'function') {
            cancelAction();
        }
        if (lastFocus && typeof lastFocus.focus === 'function') {
            lastFocus.focus();
        }
        lastFocus = null;
    }

    function openModal(options) {
        if (!modal || !text || !cancel || !ok) {
            if (typeof options.onOk === 'function') {
                options.onOk();
            }
            return;
        }
        lastFocus = document.activeElement;
        pendingOk = typeof options.onOk === 'function' ? options.onOk : null;
        pendingCancel = typeof options.onCancel === 'function' ? options.onCancel : null;
        text.textContent = options.message || '';
        cancel.textContent = options.cancelLabel || i18n.cancel || 'Abbrechen';
        ok.textContent = options.okLabel || i18n.delete || 'Löschen';
        ok.classList.toggle('btn-danger', options.danger !== false);
        ok.classList.toggle('btn-save', options.save === true);
        modal.hidden = false;
        cancel.focus();
    }

    window.mcmConfirmDelete = function (message, onConfirm) {
        openModal({
            message: message,
            cancelLabel: i18n.cancel || 'Abbrechen',
            okLabel: i18n.delete || 'Löschen',
            danger: true,
            save: false,
            onOk: onConfirm
        });
    };

    window.mcmConfirmChoice = function (message, cancelLabel, okLabel, onCancel, onOk, extra) {
        extra = extra || {};
        openModal({
            message: message,
            cancelLabel: cancelLabel,
            okLabel: okLabel,
            danger: extra.danger === true,
            save: extra.save === true,
            onCancel: onCancel,
            onOk: onOk
        });
    };

    if (!modal || !cancel || !ok) {
        return;
    }

    cancel.addEventListener('click', function () {
        closeModal(true);
    });
    ok.addEventListener('click', function () {
        var next = pendingOk;
        pendingOk = null;
        pendingCancel = null;
        modal.hidden = true;
        lastFocus = null;
        if (next) {
            next();
        }
    });
    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeModal(false);
        }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal && !modal.hidden) {
            closeModal(false);
        }
    });
})();
