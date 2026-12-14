(() => {
    const script = document.currentScript;
    if (!script) return;
    const scope = script.dataset.liveSync || '';
    const slug  = script.dataset.liveSlug || '';
    if (!scope) return;

    const url = '/api/live-sync?scope=' + encodeURIComponent(scope) + (slug ? '&slug=' + encodeURIComponent(slug) : '');
    let lastHash = null;
    let pendingReload = false;
    let inFlight = false;

    function isUserBusy() {
        if (document.hidden) return true;
        const active = document.activeElement;
        if (active && ['INPUT', 'TEXTAREA', 'SELECT'].includes(active.tagName) && !active.readOnly && !active.disabled) {
            return true;
        }
        if (document.querySelector('.modal.show, .offcanvas.show')) {
            return true;
        }
        return false;
    }

    function showLiveToast(msg) {
        let el = document.getElementById('kartioraLiveSyncToast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'kartioraLiveSyncToast';
            el.style.cssText = 'position:fixed;bottom:18px;left:50%;transform:translateX(-50%);z-index:2000;background:#0F172A;color:#fff;padding:8px 16px;border-radius:999px;font-size:0.78rem;font-weight:600;box-shadow:0 10px 26px rgba(15,23,42,.28);display:flex;align-items:center;gap:8px;';
            document.body.appendChild(el);
        }
        el.innerHTML = '<span style="width:8px;height:8px;border-radius:50%;background:#10B981;display:inline-block;"></span>' + msg;
    }

    function triggerReload() {
        showLiveToast('New update received — refreshing…');
        setTimeout(() => window.location.reload(), 350);
    }

    async function tick() {
        if (inFlight || document.hidden) return;
        if (pendingReload && !isUserBusy()) {
            pendingReload = false;
            triggerReload();
            return;
        }
        inFlight = true;
        try {
            const res = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
            if (!res.ok) return;
            const data = await res.json();
            if (!data || !data.ok || !data.hash) return;

            if (lastHash === null) {
                lastHash = data.hash;
                return;
            }
            if (data.hash !== lastHash) {
                lastHash = data.hash;
                if (isUserBusy()) {
                    pendingReload = true;
                } else {
                    triggerReload();
                }
            }
        } catch (e) {
            // Silent retry on next 1s tick
        } finally {
            inFlight = false;
        }
    }

    setInterval(tick, 1000);
    tick();
})();
