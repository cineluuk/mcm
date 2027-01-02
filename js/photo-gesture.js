(function () {
    function distance(a, b) {
        var dx = a.x - b.x;
        var dy = a.y - b.y;
        return Math.hypot(dx, dy);
    }

    function midpoint(a, b) {
        return { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 };
    }

    function photoLevel(id, min, max) {
        var field = document.getElementById(id);
        var value = field ? Number(field.value) : 100;
        if (!isFinite(value)) {
            value = 100;
        }
        return Math.max(min, Math.min(max, value)) / 100;
    }

    function photoBrightness() {
        return photoLevel('brightness', 40, 160);
    }

    window.mcmGuardGraphicBack = function (getPhotoPosition) {
        var back = document.querySelector('.graphic-page .text-back');
        var controls = document.querySelector('.graphic-controls');
        var savedPosition = getPhotoPosition();
        if (back && controls) {
            function entries() {
                var inputs = Array.from(controls.querySelectorAll('input:not(#zoom)'));
                var values = inputs.filter(function (input) {
                    return !input.closest('.score-goal[hidden]');
                }).map(function (input) {
                    var picker = input.closest('[data-player-picker]');
                    return [input.value, picker ? picker.dataset.name || '' : ''];
                });
                var captain = controls.querySelector('[data-captain-btn][aria-pressed="true"]');
                return JSON.stringify([values, captain ? captain.dataset.player : '']);
            }
            var initialEntries = entries();
            function hasChanges() {
                var photoMoved = getPhotoPosition().some(function (value, index) {
                    return Math.abs(value - savedPosition[index]) > (index === 0 ? 0.001 : 0.5);
                });
                return entries() !== initialEntries || photoMoved;
            }
            function confirmLeave(href) {
                var i18n = window.MCM_I18N || {};
                window.mcmConfirmChoice(i18n.confirm_discard_graphic, i18n.cancel, i18n.discard, null, function () {
                    window.location.href = href;
                }, { danger: true });
            }
            back.addEventListener('click', function (event) {
                if (hasChanges()) {
                    event.preventDefault();
                    confirmLeave(back.href);
                }
            });

        }
        return function () {
            savedPosition = getPhotoPosition();
        };
    };

    window.mcmFitPhotoContain = function (img, canvas, zoom, setScale) {
        if (!img || !canvas || !img.naturalWidth || !canvas.width || !canvas.height) {
            return 1;
        }
        var canvasRatio = canvas.width / canvas.height;
        var imageRatio = img.naturalWidth / img.naturalHeight;
        var scale = 1;
        if (imageRatio > canvasRatio) {
            scale = (canvas.width / imageRatio) / canvas.height;
        } else {
            scale = (canvas.height * imageRatio) / canvas.width;
        }
        scale = Math.max(0.2, Math.min(1, scale));
        if (typeof setScale === 'function') {
            setScale(scale);
        }
        if (zoom) {
            zoom.min = String(Math.max(20, Math.round(scale * 100)));
            zoom.value = String(Math.round(scale * 100));
        }
        return scale;
    };

    function photoSaturation() {
        return photoLevel('saturation', 0, 200);
    }

    function clampByte(value) {
        return Math.max(0, Math.min(255, Math.round(value)));
    }

    function applyPhotoTone(ctx, canvas) {
        var brightness = photoBrightness();
        var saturation = photoSaturation();
        var image;
        var data;
        var i;
        var r;
        var g;
        var b;
        var gray;
        if (brightness === 1 && saturation === 1) {
            return;
        }
        try {
            image = ctx.getImageData(0, 0, canvas.width, canvas.height);
        } catch (err) {
            return;
        }
        data = image.data;
        for (i = 0; i < data.length; i += 4) {
            r = data[i];
            g = data[i + 1];
            b = data[i + 2];
            if (saturation !== 1) {
                gray = 0.2126 * r + 0.7152 * g + 0.0722 * b;
                r = gray + (r - gray) * saturation;
                g = gray + (g - gray) * saturation;
                b = gray + (b - gray) * saturation;
            }
            if (brightness !== 1) {
                r *= brightness;
                g *= brightness;
                b *= brightness;
            }
            data[i] = clampByte(r);
            data[i + 1] = clampByte(g);
            data[i + 2] = clampByte(b);
        }
        ctx.putImageData(image, 0, 0);
    }

    window.mcmDrawPhoto = function (ctx, img, canvas, config, coverSize) {
        ctx.fillStyle = '#111111';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        if (config.fixed) {
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
        } else {
            var frame = coverSize();
            ctx.drawImage(img, frame.x, frame.y, frame.width, frame.height);
        }
        applyPhotoTone(ctx, canvas);
    };

    window.mcmBindPhotoBrightness = function (draw) {
        if (typeof draw !== 'function') {
            return;
        }
        ['brightness', 'saturation'].forEach(function (id) {
            var field = document.getElementById(id);
            if (!field) {
                return;
            }
            field.addEventListener('input', draw);
            field.addEventListener('change', draw);
        });
    };

    window.mcmPhotoGesture = function (canvas, handlers) {
        var pointers = new Map();
        var drag = null;
        var pinch = null;

        function point(event) {
            var rect = canvas.getBoundingClientRect();
            return {
                x: (event.clientX - rect.left) * (canvas.width / rect.width),
                y: (event.clientY - rect.top) * (canvas.height / rect.height)
            };
        }

        function limits() {
            var min = handlers.zoom ? Number(handlers.zoom.min) / 100 : 1;
            var max = handlers.zoom ? Number(handlers.zoom.max) / 100 : 2.5;
            return { min: min, max: max };
        }

        function syncSlider() {
            if (!handlers.zoom) {
                return;
            }
            handlers.zoom.value = String(Math.round(handlers.getScale() * 100));
        }

        function zoomAt(next, cx, cy) {
            var bound = limits();
            var before = handlers.cover();
            var oldScale = handlers.getScale();
            if (!before.width || !before.height || !oldScale) {
                return;
            }
            var localX = (cx - before.x) / before.width;
            var localY = (cy - before.y) / before.height;
            var scale = Math.min(bound.max, Math.max(bound.min, next));
            handlers.setScale(scale);
            var after = handlers.cover();
            var pan = handlers.getPan();
            handlers.setPan(
                pan.x + (cx - localX * after.width) - after.x,
                pan.y + (cy - localY * after.height) - after.y
            );
        }

        canvas.addEventListener('pointerdown', function (event) {
            if (handlers.onStart) {
                handlers.onStart();
            }
            pointers.set(event.pointerId, point(event));
            try {
                canvas.setPointerCapture(event.pointerId);
            } catch (error) {
                /* Der Browser hält den Finger nicht fest, die Geste läuft trotzdem. */
            }
            if (pointers.size >= 2) {
                var pts = Array.from(pointers.values());
                pinch = { dist: distance(pts[0], pts[1]), mid: midpoint(pts[0], pts[1]) };
                drag = null;
                return;
            }
            var p = point(event);
            var pan = handlers.getPan();
            drag = { x: p.x - pan.x, y: p.y - pan.y };
        });

        canvas.addEventListener('pointermove', function (event) {
            if (!pointers.has(event.pointerId)) {
                return;
            }
            pointers.set(event.pointerId, point(event));
            if (pointers.size >= 2 && pinch) {
                event.preventDefault();
                var pts = Array.from(pointers.values());
                var nextDist = distance(pts[0], pts[1]);
                var nextMid = midpoint(pts[0], pts[1]);
                var pan = handlers.getPan();
                handlers.setPan(pan.x + nextMid.x - pinch.mid.x, pan.y + nextMid.y - pinch.mid.y);
                if (pinch.dist > 0) {
                    zoomAt(handlers.getScale() * (nextDist / pinch.dist), nextMid.x, nextMid.y);
                }
                pinch.dist = nextDist;
                pinch.mid = nextMid;
                syncSlider();
                handlers.draw();
                return;
            }
            if (!drag || pointers.size !== 1) {
                return;
            }
            event.preventDefault();
            var p = point(event);
            handlers.setPan(p.x - drag.x, p.y - drag.y);
            handlers.draw();
        });

        function endPointer(event) {
            pointers.delete(event.pointerId);
            if (pointers.size === 1) {
                var p = Array.from(pointers.values())[0];
                var pan = handlers.getPan();
                drag = { x: p.x - pan.x, y: p.y - pan.y };
                pinch = null;
                return;
            }
            drag = null;
            pinch = null;
        }

        canvas.addEventListener('pointerup', endPointer);
        canvas.addEventListener('pointercancel', endPointer);
    };
})();
