<script>
    (function () {
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('{{ asset('sw.js') }}', { scope: '/' }).catch(function () {});
            });
        }

        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        let deferredInstallPrompt = null;

        function toggleInstallButtons(visible) {
            document.querySelectorAll('.js-pwa-install-btn').forEach(function (btn) {
                btn.classList.toggle('hidden', !visible);
                if (visible) {
                    btn.classList.add('inline-flex');
                } else {
                    btn.classList.remove('inline-flex');
                }
            });
        }

        window.addEventListener('beforeinstallprompt', function (event) {
            if (isStandalone) {
                return;
            }
            event.preventDefault();
            deferredInstallPrompt = event;
            toggleInstallButtons(true);
        });

        window.addEventListener('appinstalled', function () {
            deferredInstallPrompt = null;
            toggleInstallButtons(false);
        });

        window.triggerPwaInstall = async function () {
            if (!deferredInstallPrompt) {
                return;
            }
            deferredInstallPrompt.prompt();
            try {
                await deferredInstallPrompt.userChoice;
            } catch (_) {}
            deferredInstallPrompt = null;
            toggleInstallButtons(false);
        };
    })();
</script>
