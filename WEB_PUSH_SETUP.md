# Web Push Notifications

The Web Push package is already declared in this application's Composer dependencies. After pulling this branch, install dependencies if needed:

\`\`\`bash
composer install
\`\`\`

Generate one VAPID key pair for this application environment:

\`\`\`bash
php artisan webpush:vapid
\`\`\`

Copy the generated values into the local \`.env\` file (never commit the private key):

\`\`\`dotenv
VAPID_SUBJECT=http://localhost
VAPID_PUBLIC_KEY=generated-public-key
VAPID_PRIVATE_KEY=generated-private-key
\`\`\`

Then run:

\`\`\`bash
php artisan migrate
php artisan optimize:clear
npm run build
\`\`\`

Sign in over HTTPS (or localhost), open the Rental integration notification panel, and select **Aktifkan notifikasi desktop**. Allow notifications when the browser asks. The browser registers \`public/sw.js\` and stores the push subscription for the authenticated account.

The private VAPID key belongs only in the server-side \`.env\`. Do not put it in JavaScript, commit it to Git, or share it. If the key pair is rotated, users must subscribe again and old subscriptions may need to be removed.

Push notifications are targeted as follows:
- RentalAdhijasa: employe users for incoming PenjualanApp requests/returns; the requesting user for outgoing approval/rejection.
- penjualanApp: Gudang users in the transfer's source division for incoming Rental requests/returns; the requesting user for outgoing approval/rejection.

Web Push requires outbound HTTPS access from the server to browser push services. Delivery is best-effort and may be delayed by browser/OS power-saving policies.
