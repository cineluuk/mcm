(function () {
    var i18n = window.MCM_I18N || {};

    function sortPlayers(list) {
        return list.slice().sort(function (a, b) {
            var left = a && a.number !== null && a.number !== undefined ? Number(a.number) : 999;
            var right = b && b.number !== null && b.number !== undefined ? Number(b.number) : 999;
            if (left !== right) {
                return left - right;
            }
            return String(a && a.name || '').localeCompare(String(b && b.name || ''), 'de');
        });
    }

    var squad = sortPlayers(Array.isArray(window.MCM_PLAYERS) ? window.MCM_PLAYERS : []);

    function pickerSquad(picker) {
        var key = picker && picker.dataset ? String(picker.dataset.squad || '') : '';
        var squads = window.MCM_PLAYER_SQUADS;
        if (key !== '' && squads && Array.isArray(squads[key])) {
            return sortPlayers(squads[key]);
        }
        return squad;
    }

    function fold(value) {
        return String(value || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/ß/g, 'ss');
    }

    function matches(player, query) {
        var raw = String(query || '').trim();
        if (raw === '') {
            return true;
        }
        var numberQuery = raw.replace(/^#/, '').trim();
        if (/^\d+$/.test(numberQuery) && player.number !== null && String(player.number).indexOf(numberQuery) === 0) {
            return true;
        }
        return fold(player.name).indexOf(fold(raw)) !== -1;
    }

    function colorDist(a, b) {
        return Math.abs(a[0] - b[0]) + Math.abs(a[1] - b[1]) + Math.abs(a[2] - b[2]);
    }

    function pixelAt(data, width, x, y) {
        var i = (y * width + x) * 4;
        return [data[i], data[i + 1], data[i + 2]];
    }

    function medianColor(colors) {
        var out = [];
        for (var c = 0; c < 3; c += 1) {
            var vals = colors.map(function (color) { return color[c]; }).sort(function (a, b) { return a - b; });
            out.push(vals[Math.floor(vals.length / 2)]);
        }
        return out;
    }

    function rgbCss(color) {
        return 'rgb(' + color[0] + ', ' + color[1] + ', ' + color[2] + ')';
    }

    function medianAt(values) {
        var sorted = values.slice().sort(function (a, b) { return a - b; });
        return sorted[Math.floor(sorted.length / 2)];
    }

    function rowMedian(data, width, x0, x1, y) {
        var colors = [];
        var x;
        for (x = x0; x <= x1; x += 1) {
            colors.push(pixelAt(data, width, x, y));
        }
        return medianColor(colors);
    }

    function portraitBox(data, width, height) {
        var outer = pixelAt(data, width, 2, 2);
        var tol = 28;
        var minX = width;
        var minY = height;
        var maxX = 0;
        var maxY = 0;
        var x;
        var y;
        for (y = 0; y < height; y += 2) {
            for (x = 0; x < width; x += 2) {
                if (colorDist(pixelAt(data, width, x, y), outer) > tol) {
                    if (x < minX) minX = x;
                    if (y < minY) minY = y;
                    if (x > maxX) maxX = x;
                    if (y > maxY) maxY = y;
                }
            }
        }
        var margin = Math.min(minX, minY, width - 1 - maxX, height - 1 - maxY);
        if (maxX > minX && maxY > minY && margin >= Math.min(width, height) * 0.06) {
            return { x0: minX, y0: minY, x1: maxX, y1: maxY };
        }
        return { x0: 0, y0: 0, x1: width - 1, y1: height - 1 };
    }

    function measureHead(data, width, height) {
        var box = portraitBox(data, width, height);
        var bw = box.x1 - box.x0 + 1;
        var bh = box.y1 - box.y0 + 1;
        var topBg = medianColor([
            pixelAt(data, width, box.x0 + 3, box.y0 + 3),
            pixelAt(data, width, box.x1 - 3, box.y0 + 3),
            pixelAt(data, width, box.x0 + 3, Math.min(height - 1, box.y0 + 10)),
            pixelAt(data, width, box.x1 - 3, Math.min(height - 1, box.y0 + 10))
        ]);
        var widths = [];
        var lefts = [];
        var rights = [];
        var sides = [];
        var p;
        for (p = 0.30; p <= 0.50; p += 0.04) {
            var y = box.y0 + Math.round(bh * p);
            var edge = Math.max(4, Math.round(bw * 0.04));
            var leftBg = rowMedian(data, width, box.x0, Math.min(box.x1, box.x0 + edge), y);
            var rightBg = rowMedian(data, width, Math.max(box.x0, box.x1 - edge), box.x1, y);
            sides.push(leftBg, rightBg);
            var cx = Math.round((box.x0 + box.x1) / 2);
            var left = box.x0;
            var right = box.x1;
            var run = 0;
            var x;
            for (x = cx; x >= box.x0; x -= 1) {
                if (colorDist(pixelAt(data, width, x, y), leftBg) <= 40) {
                    run += 1;
                    if (run >= 4) {
                        left = Math.min(box.x1, x + 4);
                        break;
                    }
                } else {
                    run = 0;
                    left = x;
                }
            }
            run = 0;
            for (x = cx; x <= box.x1; x += 1) {
                if (colorDist(pixelAt(data, width, x, y), rightBg) <= 40) {
                    run += 1;
                    if (run >= 4) {
                        right = Math.max(box.x0, x - 4);
                        break;
                    }
                } else {
                    run = 0;
                    right = x;
                }
            }
            if (right - left > bw * 0.28) {
                widths.push(right - left + 1);
                lefts.push(left);
                rights.push(right);
            }
        }
        if (!widths.length) {
            return null;
        }
        var headW = medianAt(widths);
        var leftEdge = medianAt(lefts);
        var rightEdge = medianAt(rights);
        var headCx = Math.round((leftEdge + rightEdge) / 2);
        var top = box.y0;
        var y;
        for (y = box.y0; y <= box.y1; y += 1) {
            var hit = 0;
            var x;
            for (x = leftEdge; x <= rightEdge; x += 2) {
                if (colorDist(pixelAt(data, width, x, y), topBg) > 36) {
                    hit += 1;
                }
            }
            if (hit > (rightEdge - leftEdge) * 0.12) {
                top = y;
                break;
            }
        }
        var fill = medianColor(sides);
        if (colorDist(fill, topBg) > 70) {
            fill = topBg;
        }
        return {
            box: box,
            top: top,
            cx: headCx,
            headW: headW,
            bg: fill
        };
    }

    function normalizeFaceImage(img) {
        var width = img.naturalWidth;
        var height = img.naturalHeight;
        if (!width || !height) {
            return null;
        }
        var canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        var ctx = canvas.getContext('2d', { willReadFrequently: true });
        if (!ctx) {
            return null;
        }
        ctx.drawImage(img, 0, 0);
        var image = ctx.getImageData(0, 0, width, height);
        var measured = measureHead(image.data, width, height);
        if (!measured) {
            return { color: rgbCss(pixelAt(image.data, width, 2, 2)) };
        }
        var size = 512;
        var scale = (size * 0.52) / Math.max(1, measured.headW);
        var out = document.createElement('canvas');
        out.width = size;
        out.height = size;
        var outCtx = out.getContext('2d');
        if (!outCtx) {
            return null;
        }
        outCtx.fillStyle = rgbCss(measured.bg);
        outCtx.fillRect(0, 0, size, size);
        var box = measured.box;
        var dx = (size / 2) + (box.x0 - measured.cx) * scale;
        var dy = (size * 0.12) + (box.y0 - measured.top) * scale;
        var dw = (box.x1 - box.x0 + 1) * scale;
        var dh = (box.y1 - box.y0 + 1) * scale;
        outCtx.drawImage(
            canvas,
            box.x0,
            box.y0,
            box.x1 - box.x0 + 1,
            box.y1 - box.y0 + 1,
            dx,
            dy,
            dw,
            dh
        );
        return { src: out.toDataURL('image/jpeg', 0.92), color: rgbCss(measured.bg) };
    }

    function prepareFace(wrap, img) {
        function apply() {
            if (img.dataset.faceReady === '1') {
                return;
            }
            img.dataset.faceReady = '1';
            try {
                var result = normalizeFaceImage(img);
                if (!result) {
                    return;
                }
                if (result.color) {
                    wrap.style.background = result.color;
                }
                if (result.src) {
                    img.src = result.src;
                }
            } catch (error) {
                img.dataset.faceReady = '0';
            }
        }
        if (img.complete && img.naturalWidth) {
            apply();
        } else {
            img.addEventListener('load', apply);
        }
    }

    function face(player) {
        var wrap = document.createElement('span');
        wrap.className = 'player-face';
        if (player && player.photo) {
            var img = document.createElement('img');
            img.src = player.photo;
            img.alt = '';
            img.addEventListener('error', function () {
                img.remove();
                wrap.textContent = initials(player.name);
            });
            wrap.appendChild(img);
            prepareFace(wrap, img);
        } else {
            wrap.textContent = player ? initials(player.name) : '';
        }
        return wrap;
    }

    function initials(name) {
        var parts = String(name || '').trim().split(/\s+/).filter(Boolean);
        var letters = parts.slice(0, 2).map(function (part) {
            return part.charAt(0);
        }).join('');
        return letters.toUpperCase();
    }

    function numberLabel(player) {
        return player && player.number !== null && player.number !== undefined ? '#' + player.number : '';
    }

    function fillRow(row, player) {
        row.replaceChildren();
        row.appendChild(face(player));
        var name = document.createElement('span');
        name.className = 'player-name';
        name.textContent = player.name;
        row.appendChild(name);
        var number = document.createElement('span');
        number.className = 'player-number';
        number.textContent = numberLabel(player);
        row.appendChild(number);
    }

    function pencilButton(player, onEdit) {
        var button = document.createElement('button');
        button.className = 'edit-match edit-player';
        button.type = 'button';
        button.setAttribute('aria-label', i18n.edit_player || 'Spieler ändern');
        button.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M4 20h4l10.5-10.5a1.5 1.5 0 0 0 0-2.1L16.6 5.5a1.5 1.5 0 0 0-2.1 0L4 16v4z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M13.5 6.5l4 4" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>';
        button.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            onEdit(player);
        });
        return button;
    }

    function renderList(host, query, onPick, onEdit, picker) {
        host.replaceChildren();
        var list = pickerSquad(picker);
        var lineup = picker && picker.closest('[data-unique-lineup]');
        var used = new Set();
        if (lineup) {
            lineup.querySelectorAll('[data-player-picker][data-selected-player]').forEach(function (slot) {
                if (slot !== picker) {
                    used.add(slot.dataset.selectedPlayer);
                }
            });
        }
        var found = list.filter(function (player) {
            return !used.has(String(player.id)) && matches(player, query);
        });
        if (found.length === 0) {
            var empty = document.createElement('p');
            empty.className = 'club-empty';
            empty.textContent = list.length === 0 ? (i18n.players_failed || 'Spieler konnten nicht geladen werden.') : (i18n.no_player || 'Kein Spieler gefunden.');
            host.appendChild(empty);
            return;
        }
        found.forEach(function (player) {
            var row = document.createElement(onPick ? 'button' : 'div');
            row.className = 'player-row' + (onPick ? ' club-option' : '');
            if (onPick) {
                row.type = 'button';
                row.setAttribute('role', 'option');
                var picked = false;
                var tracking = false;
                var moved = false;
                var startX = 0;
                var startY = 0;
                function pickPlayer(event) {
                    if (picked) {
                        return;
                    }
                    picked = true;
                    if (event) {
                        event.preventDefault();
                    }
                    onPick(player);
                }
                row.addEventListener('pointerdown', function (event) {
                    if (event.pointerType === 'mouse' && event.button !== 0) {
                        return;
                    }
                    if (event.pointerType === 'mouse') {
                        event.preventDefault();
                    }
                    tracking = true;
                    moved = false;
                    startX = event.clientX;
                    startY = event.clientY;
                });
                row.addEventListener('pointermove', function (event) {
                    if (!tracking) {
                        return;
                    }
                    if (Math.hypot(event.clientX - startX, event.clientY - startY) > 8) {
                        moved = true;
                    }
                });
                row.addEventListener('pointerup', function (event) {
                    if (!tracking) {
                        return;
                    }
                    tracking = false;
                    if (!moved) {
                        pickPlayer(event);
                    }
                });
                row.addEventListener('pointercancel', function () {
                    tracking = false;
                    moved = true;
                });
                row.addEventListener('click', function (event) {
                    if (moved) {
                        event.preventDefault();
                        moved = false;
                        return;
                    }
                    pickPlayer(event);
                });
            }
            fillRow(row, player);
            if (onEdit) {
                row.appendChild(pencilButton(player, onEdit));
            }
            host.appendChild(row);
        });
    }

    var search = document.getElementById('player-search');
    var results = document.getElementById('player-results');
    var dbPicker = document.getElementById('player-db-picker');
    var dbTrigger = document.getElementById('player-db-trigger');
    var playerForm = document.getElementById('player-add');
    var playerIdField = document.getElementById('player-id');
    var playerNameField = document.getElementById('player-name');
    var playerNumberField = document.getElementById('player-number');
    var playerPhotoField = document.getElementById('player-photo');
    var playerSave = document.getElementById('player-save');
    var playerCancel = document.getElementById('player-cancel');
    var playerDelete = document.getElementById('player-delete');
    var playerAction = document.getElementById('player-action');
    var playerPhotoFace = document.getElementById('player-photo-face');
    var playerPhotoText = document.getElementById('player-photo-text');
    var playerPhotoPreview = '';
    var playerAddPanel = document.getElementById('player-add-panel');
    var playerDbAdd = document.getElementById('player-db-add');
    var playerPanelOpen = Boolean(playerAddPanel && playerAddPanel.classList.contains('is-open'));
    var profileBack = document.getElementById('profile-back');
    var leaveAfterSave = false;
    function playerDraft() {
        return JSON.stringify([playerNameField.value, playerNumberField.value]);
    }
    var originalPlayerDraft = playerForm && playerForm.dataset.unsaved !== '1' ? playerDraft() : '';
    var playerPanelTimer = 0;
    var playerReduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function finishPlayerPanelClose(event) {
        if (playerPanelOpen || !playerAddPanel) {
            return;
        }
        if (event && (event.target !== playerAddPanel || (event.propertyName !== 'max-height' && event.propertyName !== 'opacity'))) {
            return;
        }
        playerAddPanel.hidden = true;
        playerAddPanel.removeEventListener('transitionend', finishPlayerPanelClose);
        window.clearTimeout(playerPanelTimer);
    }

    function setPlayerPanel(open) {
        if (!playerAddPanel || open === playerPanelOpen) {
            return;
        }
        playerPanelOpen = open;
        playerAddPanel.removeEventListener('transitionend', finishPlayerPanelClose);
        window.clearTimeout(playerPanelTimer);
        if (open) {
            playerAddPanel.hidden = false;
            window.requestAnimationFrame(function () {
                playerAddPanel.classList.add('is-open');
            });
            if (playerDbAdd) {
                playerDbAdd.hidden = true;
            }
            return;
        }
        playerAddPanel.classList.remove('is-open');
        if (playerReduceMotion) {
            playerAddPanel.hidden = true;
            return;
        }
        playerAddPanel.addEventListener('transitionend', finishPlayerPanelClose);
        playerPanelTimer = window.setTimeout(function () {
            finishPlayerPanelClose();
        }, 420);
    }

    function paintPlayerPhotoFace(player) {
        if (!playerPhotoFace) {
            return;
        }
        var name = playerNameField ? String(playerNameField.value || '') : '';
        var photo = player && player.photo ? String(player.photo) : '';
        playerPhotoFace.replaceChildren(face({
            name: name !== '' ? name : (player ? String(player.name || '') : ''),
            photo: photo
        }));
        playerPhotoFace.hidden = false;
    }

    function setPlayerEdit(player, openPanel) {
        if (!playerForm || !playerIdField || !playerNameField || !playerNumberField || !playerPhotoField || !playerSave) {
            return;
        }
        var editing = Boolean(player);
        playerForm.classList.toggle('is-editing', editing);
        playerIdField.value = editing ? String(player.id || '') : '';
        playerNameField.value = editing ? String(player.name || '') : '';
        playerNumberField.value = editing && player.number !== null && player.number !== undefined ? String(player.number) : '';
        playerPhotoField.value = '';
        originalPlayerDraft = playerDraft();
        leaveAfterSave = false;
        playerPhotoField.required = false;
        playerPhotoField.setAttribute('aria-label', editing ? (i18n.upload_new_file || 'Neue Datei hochladen') : (i18n.choose_photo || 'Foto wählen'));
        playerSave.textContent = editing ? (i18n.player_save || 'Spieler speichern') : (i18n.player_add || 'Spieler hinzufügen');
        if (playerPhotoText) {
            playerPhotoText.textContent = '';
        }
        var playerPhotoBtn = document.getElementById('player-photo-btn');
        if (playerPhotoBtn) {
            playerPhotoBtn.textContent = editing ? (i18n.upload_new_file || 'Neue Datei hochladen') : (i18n.choose_photo || 'Foto wählen');
        }
        if (playerCancel) {
            playerCancel.hidden = false;
        }
        if (playerDelete) {
            playerDelete.hidden = !editing;
        }
        if (playerAction) {
            playerAction.value = 'player';
        }
        if (playerPhotoPreview) {
            URL.revokeObjectURL(playerPhotoPreview);
            playerPhotoPreview = '';
        }
        paintPlayerPhotoFace(editing ? player : null);
        if (openPanel !== false) {
            setPlayerPanel(true);
            playerNameField.focus();
            playerForm.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
    }

    function updateAddOffer() {
        if (!playerDbAdd || !search) {
            return;
        }
        if (playerPanelOpen) {
            playerDbAdd.hidden = true;
            return;
        }
        playerDbAdd.hidden = playerPanelOpen;
    }

    function restorePlayerDeleteButton() {
        if (!playerDelete) {
            return;
        }
        playerDelete.classList.remove('is-saving', 'is-saved', 'is-failed');
        if (playerDelete.dataset.label) {
            playerDelete.innerHTML = playerDelete.dataset.label;
        }
        playerDelete.disabled = false;
        playerDelete.removeAttribute('aria-label');
    }

    function closePlayerForm() {
        setPlayerEdit(null, false);
        if (playerCancel) {
            playerCancel.hidden = true;
        }
        if (playerDelete) {
            playerDelete.hidden = true;
        }
        restorePlayerDeleteButton();
        if (playerAction) {
            playerAction.value = 'player';
        }
        setPlayerPanel(false);
        updateAddOffer();
    }

    function showPlayerFormError(message) {
        if (!playerForm) {
            return;
        }
        var note = playerForm.querySelector('.form-error');
        if (!note) {
            note = document.createElement('p');
            note.className = 'form-error';
            playerForm.insertBefore(note, playerForm.firstChild);
        }
        note.hidden = false;
        note.textContent = message;
    }

    function deleteCurrentPlayer() {
        if (!playerForm || !playerIdField || playerIdField.value === '' || !playerDelete) {
            return;
        }
        if (playerAction) {
            playerAction.value = 'player-delete';
        }
        var deletedId = String(playerIdField.value);
        var data = new FormData(playerForm);
        data.set('action', 'player-delete');
        if (typeof window.mcmSaveProgress === 'function') {
            window.mcmSaveProgress(playerDelete, 0.08);
        } else {
            playerDelete.disabled = true;
        }
        if (playerSave) {
            playerSave.disabled = true;
        }
        if (playerCancel) {
            playerCancel.disabled = true;
        }
        fetch('/profile.php', {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'fetch' }
        }).then(function (response) {
            if (typeof window.mcmSaveProgress === 'function') {
                window.mcmSaveProgress(playerDelete, 1);
            }
            return response.json().catch(function () {
                return {};
            }).then(function (body) {
                var ok = response.ok && body && body.ok;
                if (typeof window.mcmSaveResult === 'function') {
                    window.mcmSaveResult(playerDelete, !!ok);
                }
                if (!ok) {
                    if (playerSave) {
                        playerSave.disabled = false;
                    }
                    if (playerCancel) {
                        playerCancel.disabled = false;
                    }
                    playerDelete.disabled = false;
                    showPlayerFormError((body && body.error) || i18n.not_saved || 'Nicht gespeichert.');
                    if (playerAction) {
                        playerAction.value = 'player';
                    }
                    return;
                }
                squad = squad.filter(function (player) {
                    return String(player.id) !== deletedId;
                });
                window.MCM_PLAYERS = squad;
                window.setTimeout(function () {
                    closePlayerForm();
                    if (playerSave) {
                        playerSave.disabled = false;
                    }
                    if (playerCancel) {
                        playerCancel.disabled = false;
                    }
                }, 4000);
            });
        }).catch(function () {
            if (typeof window.mcmSaveResult === 'function') {
                window.mcmSaveResult(playerDelete, false);
            }
            if (playerSave) {
                playerSave.disabled = false;
            }
            if (playerCancel) {
                playerCancel.disabled = false;
            }
            playerDelete.disabled = false;
            showPlayerFormError(i18n.not_saved || 'Nicht gespeichert.');
            if (playerAction) {
                playerAction.value = 'player';
            }
        });
    }

    if (playerCancel) {
        playerCancel.addEventListener('click', function () {
            closePlayerForm();
        });
    }
    if (playerForm && profileBack) {
        profileBack.addEventListener('click', function (event) {
            if (!playerPanelOpen || (originalPlayerDraft === playerDraft() && !playerPhotoField.files.length)) {
                return;
            }
            event.preventDefault();
            window.mcmConfirmChoice(
                i18n.confirm_save_changes,
                i18n.discard,
                i18n.save,
                function () { location.assign(profileBack.href); },
                function () {
                    if (playerForm.reportValidity() && !playerSave.disabled) {
                        leaveAfterSave = true;
                        playerForm.requestSubmit(playerSave);
                    }
                },
                { save: true }
            );
        });
        playerForm.addEventListener('mcm-save-success', function (event) {
            if (leaveAfterSave) {
                event.preventDefault();
                window.setTimeout(function () { location.assign(profileBack.href); }, 1200);
                return;
            }
            if (!Array.isArray(event.detail && event.detail.players)) {
                return;
            }
            event.preventDefault();
            squad = sortPlayers(event.detail.players);
            window.MCM_PLAYERS = squad;
            window.setTimeout(function () {
                window.mcmResetSaveFeedback(playerSave);
                delete playerSave.dataset.label;
                closePlayerForm();
            }, 1200);
        });
    }
    if (playerDelete && playerForm) {
        playerDelete.addEventListener('click', function () {
            if (!playerIdField || playerIdField.value === '') {
                return;
            }
            window.mcmConfirmDelete(i18n.confirm_delete_player || 'Möchtest du den Spieler wirklich löschen?', function () {
                deleteCurrentPlayer();
            });
        });
    }
    if (playerPhotoField && playerPhotoFace) {
        playerPhotoField.addEventListener('change', function () {
            var file = playerPhotoField.files && playerPhotoField.files[0];
            if (!file) {
                return;
            }
            if (playerPhotoPreview) {
                URL.revokeObjectURL(playerPhotoPreview);
            }
            playerPhotoPreview = URL.createObjectURL(file);
            var img = document.createElement('img');
            img.src = playerPhotoPreview;
            img.alt = '';
            var wrap = document.createElement('span');
            wrap.className = 'player-face';
            wrap.appendChild(img);
            playerPhotoFace.replaceChildren(wrap);
            playerPhotoFace.hidden = false;
            if (playerPhotoText) {
                playerPhotoText.textContent = file.name;
            }
            var playerPhotoBtn = document.getElementById('player-photo-btn');
            if (playerPhotoBtn) {
                playerPhotoBtn.textContent = i18n.upload_new_file || 'Neue Datei hochladen';
            }
            playerPhotoField.setAttribute('aria-label', i18n.upload_new_file || 'Neue Datei hochladen');
        });
    }
    if (playerNameField) {
        playerNameField.addEventListener('input', function () {
            if (playerPhotoField && playerPhotoField.files && playerPhotoField.files[0]) {
                return;
            }
            var editing = playerIdField && playerIdField.value !== ''
                ? squad.find(function (player) {
                    return String(player.id) === String(playerIdField.value);
                })
                : null;
            if (editing && editing.photo) {
                return;
            }
            paintPlayerPhotoFace(editing || null);
        });
    }
    if (playerIdField && playerIdField.value) {
        playerPhotoField.required = false;
        if (playerSave) {
            playerSave.textContent = i18n.player_save || 'Spieler speichern';
        }
        if (playerCancel) {
            playerCancel.hidden = false;
        }
        playerPanelOpen = true;
        if (playerAddPanel) {
            playerAddPanel.hidden = false;
            playerAddPanel.classList.add('is-open');
        }
        var editing = squad.find(function (player) {
            return String(player.id) === String(playerIdField.value);
        });
        if (editing) {
            setPlayerEdit(editing, false);
        }
    } else if (playerAddPanel && playerAddPanel.classList.contains('is-open')) {
        if (playerCancel) {
            playerCancel.hidden = false;
        }
    }

    if (search && results && dbPicker) {
        var dbOpen = false;
        var dbCloseTimer = 0;
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function finishDbClose(event) {
            if (dbOpen) {
                return;
            }
            if (event && (event.target !== results || (event.propertyName !== 'max-height' && event.propertyName !== 'opacity'))) {
                return;
            }
            results.hidden = true;
            results.removeEventListener('transitionend', finishDbClose);
            window.clearTimeout(dbCloseTimer);
        }

        function setDbOpen(open) {
            if (open === dbOpen) {
                return;
            }
            dbOpen = open;
            results.removeEventListener('transitionend', finishDbClose);
            window.clearTimeout(dbCloseTimer);
            search.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                results.hidden = false;
                results.scrollTop = 0;
                window.requestAnimationFrame(function () {
                    dbPicker.classList.add('is-open');
                });
                return;
            }
            dbPicker.classList.remove('is-open');
            updateAddOffer();
            if (reduceMotion) {
                results.hidden = true;
                return;
            }
            results.addEventListener('transitionend', finishDbClose);
            dbCloseTimer = window.setTimeout(function () {
                finishDbClose();
            }, 420);
        }

        function startPlayerEdit(player) {
            setPlayerEdit(player);
            search.value = '';
            setDbOpen(false);
            if (playerDbAdd) {
                playerDbAdd.hidden = true;
            }
        }

        function syncDb() {
            renderList(results, search.value, null, startPlayerEdit);
            var query = String(search.value || '').trim();
            var found = squad.filter(function (player) {
                return matches(player, query);
            });
            if (!playerPanelOpen && ((query !== '' && found.length === 0) || squad.length === 0)) {
                var addInList = document.createElement('button');
                addInList.className = 'btn btn-quiet player-db-add-inline';
                addInList.type = 'button';
                addInList.textContent = i18n.add_player || 'Neuer Spieler hinzufügen';
                addInList.addEventListener('click', function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    openNewPlayer();
                });
                results.appendChild(addInList);
            }
            setDbOpen(true);
            updateAddOffer();
        }

        function openNewPlayer() {
            var query = String(search.value || '').trim();
            var numberQuery = query.replace(/^#/, '').trim();
            setDbOpen(false);
            setPlayerEdit(null);
            if (/^\d+$/.test(numberQuery)) {
                playerNumberField.value = numberQuery;
                playerNumberField.focus();
            } else if (query !== '') {
                playerNameField.value = query;
                paintPlayerPhotoFace(null);
            }
        }

        if (dbTrigger) {
            dbTrigger.addEventListener('click', function (event) {
                if (dbOpen && event.target === search) {
                    return;
                }
                if (dbOpen) {
                    setDbOpen(false);
                    return;
                }
                syncDb();
                search.focus();
            });
        }
        search.addEventListener('input', syncDb);
        search.addEventListener('focus', function () {
            if (!dbOpen) {
                syncDb();
            }
        });
        search.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                search.value = '';
                setDbOpen(false);
                search.blur();
                updateAddOffer();
            }
        });
        document.addEventListener('click', function (event) {
            if (dbOpen && !dbPicker.contains(event.target)) {
                setDbOpen(false);
            }
        });
        if (playerDbAdd) {
            playerDbAdd.addEventListener('click', openNewPlayer);
        }
    }

    var openPicker = null;

    function closePicker(picker) {
        if (!picker) {
            return;
        }
        picker.classList.remove('is-open');
        var query = picker.querySelector('.club-query');
        var menu = picker.querySelector('.club-menu');
        if (query) {
            query.setAttribute('aria-expanded', 'false');
            query.readOnly = true;
            query.placeholder = picker.dataset.placeholder || i18n.search_player || 'Spieler suchen';
            query.value = picker.dataset.name || '';
            query.dispatchEvent(new Event('input', { bubbles: true }));
        }
        if (menu) {
            menu.hidden = true;
        }
        if (openPicker === picker) {
            openPicker = null;
        }
    }

    function ensureChosenName(picker) {
        var trigger = picker.querySelector('.club-trigger');
        var name = picker.querySelector('.player-chosen-name');
        if (name || !trigger) {
            return name;
        }
        name = document.createElement('span');
        name.className = 'player-chosen-name';
        name.hidden = true;
        var query = trigger.querySelector('.club-query');
        if (query && query.nextSibling) {
            trigger.insertBefore(name, query.nextSibling);
        } else {
            trigger.appendChild(name);
        }
        return name;
    }

    function ensureClear(picker) {
        var trigger = picker.querySelector('.club-trigger');
        var clear = picker.querySelector('.player-clear');
        if (clear || !trigger) {
            return clear;
        }
        clear = document.createElement('button');
        clear.className = 'player-clear';
        clear.type = 'button';
        clear.hidden = true;
        clear.setAttribute('aria-label', i18n.clear_player || 'Spieler entfernen');
        clear.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"></path></svg>';
        var chevron = trigger.querySelector(':scope > svg');
        if (chevron) {
            trigger.insertBefore(clear, chevron);
        } else {
            trigger.appendChild(clear);
        }
        return clear;
    }

    function paintTrigger(picker, player) {
        var faceHost = picker.querySelector('.player-face-slot');
        var number = picker.querySelector('.player-number');
        var query = picker.querySelector('.club-query');
        var chosen = ensureChosenName(picker);
        var clear = ensureClear(picker);
        if (faceHost) {
            faceHost.replaceChildren();
            if (player) {
                faceHost.appendChild(face(player));
                faceHost.hidden = false;
            } else {
                faceHost.hidden = true;
            }
        }
        if (number) {
            number.textContent = player ? numberLabel(player) : '';
        }
        if (query) {
            if (player) {
                query.value = player.name;
                query.size = 1;
            } else {
                query.value = '';
                query.size = 8;
            }
        }
        if (chosen) {
            chosen.textContent = player ? player.name : '';
            chosen.hidden = !player;
        }
        if (clear) {
            clear.hidden = !player;
        }
        picker.classList.toggle('is-filled', !!player);
        picker.dataset.name = player ? player.name : '';
        if (player && player.id !== undefined) {
            picker.dataset.selectedPlayer = String(player.id);
        } else {
            delete picker.dataset.selectedPlayer;
        }
    }

    function clearPlayer(picker) {
        paintTrigger(picker, null);
        var query = picker.querySelector('.club-query');
        if (query) {
            query.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }

    function open(picker) {
        if (openPicker && openPicker !== picker) {
            closePicker(openPicker);
        }
        var query = picker.querySelector('.club-query');
        var menu = picker.querySelector('.club-menu');
        picker.classList.add('is-open');
        openPicker = picker;
        if (menu) {
            menu.hidden = false;
            renderList(menu, '', function (player) {
                paintTrigger(picker, player);
                query.dispatchEvent(new Event('input', { bubbles: true }));
                closePicker(picker);
            }, null, picker);
        }
        if (query) {
            query.readOnly = false;
            query.value = '';
            query.size = 8;
            query.placeholder = i18n.search_player || 'Spieler suchen';
            query.setAttribute('aria-expanded', 'true');
            query.focus();
        }
    }

    function bindPicker(picker) {
        if (!picker || picker.dataset.bound === '1') {
            return;
        }
        var query = picker.querySelector('.club-query');
        var trigger = picker.querySelector('.club-trigger');
        var menu = picker.querySelector('.club-menu');
        if (!query || !trigger || !menu) {
            return;
        }
        picker.dataset.bound = '1';
        ensureChosenName(picker);
        function choose(player) {
            paintTrigger(picker, player);
            closePicker(picker);
        }
        function exactPlayer(name) {
            var key = fold(name);
            return pickerSquad(picker).find(function (player) {
                return fold(player.name) === key;
            });
        }
        function renderChoices() {
            renderList(menu, query.value, choose, null, picker);
            var name = query.value.trim();
            if (!picker.hasAttribute('data-allow-manual') || !name || exactPlayer(name)) {
                return;
            }
            var confirm = document.createElement('button');
            confirm.className = 'club-option player-manual-option';
            confirm.type = 'button';
            confirm.setAttribute('role', 'option');
            confirm.textContent = (i18n.player_use_name || '«{name}» übernehmen').replace('{name}', function () { return name; });
            confirm.addEventListener('click', function () {
                choose({ name: name });
            });
            menu.appendChild(confirm);
        }
        var clear = ensureClear(picker);
        if (clear) {
            clear.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                if (picker.classList.contains('is-open')) {
                    closePicker(picker);
                } else if (openPicker && picker.closest('[data-unique-lineup]')) {
                    closePicker(openPicker);
                }
                clearPlayer(picker);
            });
        }
        trigger.addEventListener('click', function (event) {
            if (event.target.closest('.player-clear')) {
                return;
            }
            if (!picker.classList.contains('is-open')) {
                open(picker);
            }
        });
        query.addEventListener('input', function () {
            if (!picker.classList.contains('is-open')) {
                return;
            }
            renderChoices();
        });
        query.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closePicker(picker);
            } else if (event.key === 'Enter' && !event.isComposing && picker.hasAttribute('data-allow-manual')
                && picker.classList.contains('is-open') && query.value.trim()) {
                event.preventDefault();
                var name = query.value.trim();
                choose(exactPlayer(name) || { name: name });
            }
        });
        menu.addEventListener('pointerdown', function () {
            picker.dataset.menuPointer = '1';
        });
        menu.addEventListener('pointerup', function () {
            window.setTimeout(function () {
                delete picker.dataset.menuPointer;
            }, 220);
        });
        menu.addEventListener('pointercancel', function () {
            delete picker.dataset.menuPointer;
        });
        query.addEventListener('blur', function () {
            window.setTimeout(function () {
                if (!picker.classList.contains('is-open')) {
                    return;
                }
                if (picker.dataset.menuPointer === '1' || picker.contains(document.activeElement)) {
                    return;
                }
                closePicker(picker);
            }, 180);
        });
    }

    function bindPickers() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-player-picker]'), bindPicker);
    }

    window.mcmBindPlayerPickers = bindPickers;
    window.mcmClearPlayerPicker = clearPlayer;
    bindPickers();

    document.addEventListener('click', function (event) {
        if (openPicker && !openPicker.contains(event.target)) {
            closePicker(openPicker);
        }
    });

    document.querySelectorAll('.player-face img').forEach(function (img) {
        if (img.parentElement) {
            prepareFace(img.parentElement, img);
        }
    });
})();
