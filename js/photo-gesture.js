(function () {
    function distance(a, b) {
        var dx = a.x - b.x;
        var dy = a.y - b.y;
        return Math.hypot(dx, dy);
    }

    function midpoint(a, b) {
        return { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 };
    }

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
