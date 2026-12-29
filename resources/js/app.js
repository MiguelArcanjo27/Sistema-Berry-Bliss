let deferredInstallPrompt = null;
const installButtons = document.querySelectorAll('[data-pwa-install]');

function hideInstallButtons() {
    installButtons.forEach((button) => button.classList.add('hidden'));
}

if (
    window.matchMedia('(display-mode: standalone)').matches ||
    window.navigator.standalone === true
) {
    hideInstallButtons();
}

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;
    installButtons.forEach((button) => button.classList.remove('hidden'));
});

window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;
    hideInstallButtons();
});

installButtons.forEach((button) => {
    button.addEventListener('click', async () => {
        if (!deferredInstallPrompt) {
            return;
        }

        const prompt = deferredInstallPrompt;
        deferredInstallPrompt = null;

        try {
            await prompt.prompt();
            await prompt.userChoice;
        } catch (error) {
            console.error('Não foi possível iniciar a instalação da PWA.', error);
        }

        hideInstallButtons();
    });
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch((error) => {
            console.error('Não foi possível registrar o service worker.', error);
        });
    });
}
