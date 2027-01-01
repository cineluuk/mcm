(function () {
    function load(src) {
        return new Promise(function (resolve, reject) {
            var script = document.createElement('script');
            script.src = src;
            script.async = true;
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    function start() {
        if (window.THREE) {
            load('/liquid-gradient.js?v=14');
            return;
        }
        load('/assets/three.min.js?v=128').then(function () {
            return load('/liquid-gradient.js?v=14');
        }).catch(function () {
        });
    }

    if ('requestIdleCallback' in window) {
        window.requestIdleCallback(start, { timeout: 1400 });
    } else {
        window.addEventListener('load', function () {
            window.setTimeout(start, 1);
        });
    }
})();
