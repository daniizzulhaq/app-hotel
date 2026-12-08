(() => {
    const script = document.currentScript;
    const containers = [...document.querySelectorAll('[data-pwa-install-container]')];
    const buttons = [...document.querySelectorAll('[data-pwa-install]')];
    const statuses = [...document.querySelectorAll('[data-pwa-install-status]')];
    const standalone = () => window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    let installPrompt = null;

    function hideInstall() { containers.forEach(container => { container.hidden = true; }); }
    window.addEventListener('beforeinstallprompt', event => {
        if (standalone()) return;
        event.preventDefault();
        installPrompt = event;
        containers.forEach(container => { container.hidden = false; });
    });
    window.addEventListener('appinstalled', () => { installPrompt = null; hideInstall(); });

    buttons.forEach(button => button.addEventListener('click', async () => {
        if (!installPrompt) return;
        const prompt = installPrompt;
        installPrompt = null;
        buttons.forEach(control => { control.disabled = true; });
        try {
            await prompt.prompt();
            await prompt.userChoice;
            hideInstall();
        } catch {
            statuses.forEach(status => { status.textContent = 'Gunakan menu browser → Pasang aplikasi atau Tambahkan ke layar utama.'; });
        } finally {
            buttons.forEach(control => { control.disabled = false; });
        }
    }));

    if ('serviceWorker' in navigator && window.isSecureContext && script?.dataset.workerUrl) {
        const workerUrl = new URL(script.dataset.workerUrl, window.location.href);
        navigator.serviceWorker.register(workerUrl.href, {
            scope: new URL('./', workerUrl).pathname,
            updateViaCache: 'none',
        }).catch(() => { /* The online application remains usable if registration fails. */ });
    }

    // Keep invoice links inside the installed app instead of opening a browser tab.
    if (standalone()) document.querySelectorAll('a[target="_blank"]').forEach(link => {
        const url = new URL(link.href, window.location.href);
        if (url.origin === window.location.origin) link.removeAttribute('target');
    });
})();
