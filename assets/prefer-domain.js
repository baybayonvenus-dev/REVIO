(() => {
    if (location.origin !== 'https://revio-brown-nu.vercel.app' || !window.AbortController) return;
    const target = new URL('https://www.reviocse.tech');
    target.pathname = location.pathname;
    target.search = location.search;
    target.hash = location.hash;

    // Keep the working page available and never interrupt a visitor who has started using it.
    const controller = new AbortController();
    const cancel = () => controller.abort();
    const events = ['pointerdown', 'keydown', 'input', 'scroll', 'pagehide', 'hashchange'];
    for (const event of events) window.addEventListener(event, cancel, true);
    const timer = setTimeout(cancel, 3000);
    fetch(target, {
        method: 'HEAD', credentials: 'omit', cache: 'no-store', redirect: 'error',
        referrerPolicy: 'no-referrer', signal: controller.signal
    }).then(response => {
        if (!controller.signal.aborted && response.ok && response.headers.get('X-Revio-Ready') === '1') {
            location.replace(target.href);
        }
    }).catch(() => {
        // DNS, TLS, timeout or unexpected redirect: continue on Vercel.
    }).finally(() => {
        clearTimeout(timer);
        for (const event of events) window.removeEventListener(event, cancel, true);
    });
})();
