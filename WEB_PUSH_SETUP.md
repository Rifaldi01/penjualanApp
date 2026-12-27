# Web Push Notifications

Web Push requires a VAPID key pair. Generate it once per application environment:

```bash
php artisan webpush:vapid
```

Copy the generated values into the application's local `.env` file (never commit the private key):

```dotenv
VAPID_SUBJECT=https://your-app-domain.example
VAPID_PUBLIC_KEY=generated-public-key
VAPID_PRIVATE_KEY=generated-private-key
```

Then refresh Laravel's configuration and build assets:

```bash
php artisan migrate
php artisan optimize:clear
npm run build
```

Sign in over HTTPS (or localhost), open the integration notification panel, and select **Aktifkan notifikasi desktop**. Allow notifications when the browser asks. The browser registers `public/sw.js` and stores the push subscription for the authenticated account.

The private VAPID key belongs only in the server-side `.env`. Do not put it in JavaScript, commit it to Git, or share it. If the key pair is rotated, users must subscribe again and the old subscriptions may need to be removed.

Push notifications are sent only to the intended recipient group:
- RentalAdhijasa: employe users for incoming PenjualanApp requests/returns; the requesting user for outgoing approval/rejection.
- penjualanApp: Gudang users in the transfer's source division for incoming Rental requests/returns; the requesting user for outgoing approval/rejection.

Web Push requires the server to have outbound HTTPS access to browser push services. Delivery is best-effort and may be delayed by browser/OS power-saving policies.
