(function () {
    var config = window.MCM_GALLERY_LIVE;
    var root = document.querySelector('[data-gallery-live]');
    if (!config || !root) {
        return;
    }

    var failedImages = new Map();
    var timer = 0;
    var request = null;
    var etag = '';
    var interval = Math.max(3000, Number(config.interval) || 4000);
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
        function loaded() {
            failedImages.delete(img);
            markReady(item);
        }
        function failed() {
            var src = img.getAttribute('src');
            if (src) {
                var entry = failedImages.get(img) || { src: src, attempts: 0 };
                entry.retryAt = Date.now() + Math.min(30000, 1000 * Math.pow(2, entry.attempts));
                failedImages.set(img, entry);
            }
            markReady(item);
        }
        img.addEventListener('load', loaded);
        img.addEventListener('error', failed);
        if (img.complete && img.getAttribute('src')) {
            if (img.naturalWidth > 0) {
                loaded();
            } else {
                failed();
            }
        }
    }

    function retryImages() {
        var now = Date.now();
        failedImages.forEach(function (entry, img) {
            if (!root.contains(img)) {
                failedImages.delete(img);
                return;
            }
            if (now >= entry.retryAt) {
                entry.attempts += 1;
                entry.retryAt = Infinity;
                var url = new URL(entry.src, location.href);
                url.searchParams.set('retry', String(now));
                img.src = url.href;
            }
        });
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
        var next = Object.create(null);
        photos.forEach(function (photo) {
            next[photo.name] = photo;
        });
        currentNames().forEach(function (name) {
            if (!next[name]) {
                var stale = root.querySelector('[data-photo="' + name.replace(/"/g, '') + '"]');
                if (stale) {
                    stale.remove();
                }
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
        if (request || navigator.onLine === false || document.visibilityState !== 'visible') {
            return;
        }
        var input = document.getElementById('photo');
        if (input && input.value) {
            return;
        }
        var headers = { 'X-Requested-With': 'fetch' };
        if (etag) {
            headers['If-None-Match'] = etag;
        }
        var controller = new AbortController();
        request = controller;
        var timeout = window.setTimeout(function () { controller.abort(); }, interval * 3);
        fetch(config.feed, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: headers,
            signal: controller.signal
        }).then(function (response) {
            if (request !== controller) {
                return;
            }
            if (response.status === 304) {
                retryImages();
            } else if (response.ok) {
                return response.json().then(function (body) {
                    if (request === controller && body && body.ok && Array.isArray(body.photos)) {
                        apply(body.photos);
                        etag = response.headers.get('ETag') || '';
                        retryImages();
                    }
                });
            }
        }).catch(function () {
        }).then(function () {
            window.clearTimeout(timeout);
            if (request === controller) {
                request = null;
            }
        });
    }

    watchVisible();
    currentNames();
    refreshItems();
    timer = window.setInterval(poll, interval);
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            poll();
        }
    });
    window.addEventListener('online', poll);
    function stopRequest() {
        if (request) {
            request.abort();
            request = null;
        }
    }
    window.addEventListener('offline', stopRequest);
    window.addEventListener('pagehide', function () {
        window.clearInterval(timer);
        stopRequest();
        if (observer) {
            observer.disconnect();
        }
    });
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            watchVisible();
            refreshItems();
            timer = window.setInterval(poll, interval);
            poll();
        }
    });
})();
