(function () {
    function decodeVapidKey(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const raw = window.atob(base64);
        return Uint8Array.from(raw, character => character.charCodeAt(0));
    }

    async function enableIntegrationPushNotifications(button) {
        if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
            throw new Error('Browser tidak mendukung Web Push.');
        }
        if (!('Notification' in window) || Notification.permission !== 'granted') {
            throw new Error('Izin notifikasi desktop belum diberikan.');
        }

        const publicKey = button.dataset.pushPublicKey;
        const subscribeUrl = button.dataset.pushSubscribeUrl;
        const workerUrl = button.dataset.pushWorkerUrl;
        if (!publicKey || !subscribeUrl || !workerUrl) {
            throw new Error('Konfigurasi Web Push belum lengkap. Periksa VAPID_PUBLIC_KEY.');
        }

        const registration = await navigator.serviceWorker.register(workerUrl);
        await navigator.serviceWorker.ready;

        let subscription = await registration.pushManager.getSubscription();
        if (!subscription) {
            subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: decodeVapidKey(publicKey)
            });
        }

        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        const response = await fetch(subscribeUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {})
            },
            body: JSON.stringify(subscription)
        });

        if (!response.ok) {
            throw new Error('Gagal menyimpan subscription Web Push ke server.');
        }

        button.textContent = 'Notifikasi desktop aktif';
        button.disabled = true;
        return true;
    }

    window.enableIntegrationPushNotifications = enableIntegrationPushNotifications;

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-enable-desktop-notifications]').forEach(function (button) {
            button.addEventListener('click', async function () {
                try {
                    if ('Notification' in window && Notification.permission === 'granted') {
                        await enableIntegrationPushNotifications(button);
                    }
                } catch (error) {
                    console.error('Web Push gagal diaktifkan:', error);
                    button.textContent = 'Gagal mengaktifkan push — coba lagi';
                    button.disabled = false;
                }
            });
        });
    });
})();
