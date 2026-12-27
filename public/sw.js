self.addEventListener('push', function (event) {
    let payload = {};
    try {
        payload = event.data ? event.data.json() : {};
    } catch (error) {
        payload = { body: event.data ? event.data.text() : '' };
    }

    const title = payload.title || 'Notifikasi PenjualanApp';
    const options = {
        body: payload.body || 'Ada pembaruan pada integrasi stok Rental.',
        icon: payload.icon || '/favicon.ico',
        badge: payload.badge || '/favicon.ico',
        tag: payload.tag || 'rental-integration-update',
        data: payload.data || { url: '/' },
        renotify: true
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    const target = event.notification.data && event.notification.data.url
        ? event.notification.data.url
        : '/';

    event.waitUntil(clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (windowClients) {
        for (const client of windowClients) {
            if ('focus' in client) {
                client.navigate(target);
                return client.focus();
            }
        }
        return clients.openWindow(target);
    }));
});
