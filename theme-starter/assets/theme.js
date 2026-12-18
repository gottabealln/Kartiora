(function () {
    'use strict';
    if (window.Kartiora && typeof window.Kartiora.on === 'function') {
        window.Kartiora.on('cart:updated', function () {
            // Theme reacts cleanly via window.Kartiora only
        });
    }
})();
