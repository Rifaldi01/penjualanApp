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

        const registration = await navigator.serviceWorker.register(workerUrl, { updateViaCache: 'none' });
        await navigator.serviceWorker.ready;

        let subscription = await registration.pushManager.getSubscription();
        if (!subscription) {
            subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: decodeVapidKey(publicKey)
            });
        }

        const csrf = button.dataset.pushCsrfToken
            || document.querySelector('meta[name="csrf-token"]')?.content;

        if (!csrf) {
            throw new Error('CSRF token tidak ditemukan. Muat ulang halaman dan coba lagi.');
        }

        const response = await fetch(subscribeUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify(subscription)
        });

        if (!response.ok) {
            const detail = await response.text();
            throw new Error('Gagal menyimpan subscription Web Push (' + response.status + '). ' + detail.slice(0, 300));
        }

        button.textContent = 'Notifikasi desktop aktif';
        button.disabled = true;
        button.dataset.pushReady = 'true';
        return true;
    }

    // Jika izin sudah pernah diberikan, pulihkan/daftarkan subscription otomatis
    // setiap kali halaman aplikasi dibuka. Tidak memunculkan prompt izin baru.
    document.addEventListener('DOMContentLoaded', async function () {
        const button = document.querySelector('[data-enable-desktop-notifications]');
        if (!button || !('Notification' in window)) return;

        if (Notification.permission === 'granted') {
            try {
                await enableIntegrationPushNotifications(button);
            } catch (error) {
                console.error('Pemulihan otomatis Web Push gagal:', error);
                button.textContent = 'Notifikasi perlu diaktifkan ulang';
                button.disabled = false;
                button.title = error.message || 'Periksa koneksi dan konfigurasi notifikasi.';
            }
        } else if (Notification.permission === 'denied') {
            button.textContent = 'Notifikasi diblokir browser';
            button.disabled = true;
        } else {
            button.textContent = 'Aktifkan notifikasi desktop';
        }
    });

    window.enableIntegrationPushNotifications = enableIntegrationPushNotifications;
})();
