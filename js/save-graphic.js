function saveGraphic(canvas, filename) {
    var dataUrl = canvas.toDataURL('image/jpeg', 0.92);
    var parts = dataUrl.split(',');
    var binary = atob(parts[1]);
    var bytes = new Uint8Array(binary.length);
    for (var i = 0; i < binary.length; i += 1) {
        bytes[i] = binary.charCodeAt(i);
    }
    var file = new File([bytes], filename, { type: 'image/jpeg' });

    function markSaved() {
        var button = document.getElementById('save');
        if (!button) {
            return;
        }
        var note = button.nextElementSibling;
        if (!note || !note.classList.contains('form-note')) {
            note = document.createElement('p');
            note.className = 'form-note';
            button.insertAdjacentElement('afterend', note);
        }
        note.textContent = 'Gespeichert.';
    }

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
            if (!err || err.name !== 'AbortError') {
                download();
            }
        });
        return;
    }

    download();
}
