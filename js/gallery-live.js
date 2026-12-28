(function () {
    var config = window.MCM_GALLERY_LIVE;
    var root = document.querySelector('[data-gallery-live]');
    if (!config || !root) {
        return;
    }

    var known = {};
    var timer = 0;
    var busy = false;
    var limit = Math.max(1, Number(config.limit) || 48);
    var eager = Math.max(1, Number(config.eager) || 6);
    var progressive = config.mode === 'page';
    var observer = null;

    function gridClass() {
        if (config.mode === 'column') {
            return 'grid gallery-column';
        }
        if (config.mode === 'pick' || config.mode === 'page') {
            return 'grid gallery-pick';
        }
        return 'grid';
    }

    function hrefFor(name) {
        if (config.mode === 'page') {
            return '';
        }
        var join = config.pageUrl.indexOf('?') >= 0 ? '&' : '?';
        return config.pageUrl + join + 'photo=' + encodeURIComponent(name);
    }

    function scroller() {
        return null;
    }

    function markReady(item) {
        item.classList.remove('is-pending');
        item.classList.add('is-ready');
    }

    function ensureSpin(item) {
        if (!item.querySelector('.gallery-spin')) {
            var spin = document.createElement('span');
            spin.className = 'gallery-spin';
            spin.setAttribute('aria-hidden', 'true');
            item.appendChild(spin);
        }
    }

    function bindImage(item) {
        var img = item.querySelector('img');
        if (!img || img.dataset.bound === '1') {
            return;
        }
        img.dataset.bound = '1';
        ensureSpin(item);
        if (!item.classList.contains('is-ready')) {
            item.classList.add('is-pending');
        }
        function done() {
            markReady(item);
        }
        img.addEventListener('load', done);
        img.addEventListener('error', done);
        if (img.complete && img.naturalWidth > 0) {
            done();
        }
    }

    function startImage(img) {
        if (!img) {
            return;
        }
        var pending = img.getAttribute('data-src');
        if (pending && !img.getAttribute('src')) {
            img.setAttribute('src', pending);
            img.removeAttribute('data-src');
        }
    }

    function observeItem(item, index) {
        bindImage(item);
        var img = item.querySelector('img');
        if (!progressive) {
            startImage(img);
            return;
        }
        if (index < eager) {
            if (img) {
                img.loading = 'eager';
            }
            startImage(img);
            return;
        }
        if (!observer) {
            startImage(img);
            return;
        }
        observer.observe(item);
    }

    function watchVisible() {
        if (!progressive || typeof IntersectionObserver !== 'function') {
            return;
        }
        observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) {
                    return;
                }
                var item = entry.target;
                startImage(item.querySelector('img'));
                observer.unobserve(item);
            });
        }, {
            root: scroller(),
            rootMargin: '480px 0px',
            threshold: 0.01
        });
    }

    function refreshItems() {
        var items = root.querySelectorAll('.item');
        items.forEach(function (item, index) {
            observeItem(item, index);
        });
    }

    function ensureGrid() {
        var grid = root.querySelector('.grid');
        if (grid) {
            return grid;
        }
        var empty = root.querySelector('.empty');
        if (empty) {
            empty.remove();
        }
        var wrap = root;
        if (config.mode === 'pick') {
            wrap = root.querySelector('.gallery-pick-scroll');
            if (!wrap) {
                wrap = document.createElement('div');
                wrap.className = 'gallery-pick-scroll';
                root.appendChild(wrap);
            }
        }
        grid = document.createElement('div');
        grid.className = gridClass();
        wrap.appendChild(grid);
        return grid;
    }

    function itemFor(photo) {
        var node = config.mode === 'page' ? document.createElement('span') : document.createElement('a');
        node.className = 'item is-pending';
        node.setAttribute('data-photo', photo.name);
        if (config.mode !== 'page') {
            node.href = hrefFor(photo.name);
        }
        var spin = document.createElement('span');
        spin.className = 'gallery-spin';
        spin.setAttribute('aria-hidden', 'true');
        node.appendChild(spin);
        var img = document.createElement('img');
        img.alt = '';
        img.decoding = 'async';
        if (progressive) {
            img.setAttribute('data-src', photo.thumb);
            img.loading = 'lazy';
        } else {
            img.src = photo.thumb;
            img.loading = 'lazy';
        }
        node.appendChild(img);
        return node;
    }

    function currentNames() {
        var names = [];
        root.querySelectorAll('[data-photo], .item img').forEach(function (node) {
            var item = node.closest('.item') || node;
            var name = item.getAttribute('data-photo');
            if (!name) {
                var img = item.querySelector('img');
                var src = img ? (img.getAttribute('src') || img.getAttribute('data-src') || '') : '';
                var match = src.match(/[?&]f=([^&]+)/);
                name = match ? decodeURIComponent(match[1]) : '';
                if (name) {
                    item.setAttribute('data-photo', name);
                }
            }
            if (name) {
                names.push(name);
                known[name] = true;
            }
        });
        return names;
    }

    function showEmpty() {
        var grid = root.querySelector('.grid');
        var scroll = root.querySelector('.gallery-pick-scroll');
        if (grid) {
            grid.remove();
        }
        if (scroll) {
            scroll.remove();
        }
        if (!root.querySelector('.empty')) {
            var empty = document.createElement('p');
            empty.className = 'empty';
            empty.textContent = config.empty || '';
            root.appendChild(empty);
        }
    }

    function apply(photos) {
        photos = photos.slice(0, limit);
        var next = {};
        photos.forEach(function (photo) {
            next[photo.name] = photo;
        });
        currentNames().forEach(function (name) {
            if (!next[name]) {
                var stale = root.querySelector('[data-photo="' + name.replace(/"/g, '') + '"]');
                if (stale) {
                    stale.remove();
                }
                delete known[name];
            }
        });
        if (!photos.length) {
            showEmpty();
            return;
        }
        var grid = ensureGrid();
        photos.forEach(function (photo, index) {
            var existing = grid.querySelector('[data-photo="' + photo.name.replace(/"/g, '') + '"]');
            if (!existing) {
                existing = itemFor(photo);
            }
            if (grid.children[index] !== existing) {
                grid.insertBefore(existing, grid.children[index] || null);
            }
            known[photo.name] = true;
            observeItem(existing, index);
        });
        while (grid.children.length > limit) {
            grid.removeChild(grid.lastElementChild);
        }
        if (typeof window.mcmGalleryFade === 'function') {
            window.mcmGalleryFade();
        }
    }

    function poll() {
        if (busy || document.visibilityState !== 'visible') {
            return;
        }
        var input = document.getElementById('photo');
        if (input && input.value) {
            return;
        }
        busy = true;
        fetch(config.feed, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'X-Requested-With': 'fetch' }
        }).then(function (response) {
            return response.json();
        }).then(function (body) {
            if (body && body.ok && Array.isArray(body.photos)) {
                apply(body.photos);
            }
        }).catch(function () {
        }).then(function () {
            busy = false;
        });
    }

    watchVisible();
    currentNames();
    refreshItems();
    timer = window.setInterval(poll, Math.max(3000, Number(config.interval) || 4000));
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            poll();
        }
    });
    window.addEventListener('pagehide', function () {
        window.clearInterval(timer);
        if (observer) {
            observer.disconnect();
        }
    });
})();
