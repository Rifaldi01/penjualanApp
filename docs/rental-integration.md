# Integrasi PenjualanApp ↔ RentalAdhijasa

Implementasi PenjualanApp berada di branch `feature/rental-stock-integration`. Integrasi menggunakan database terpisah dan shared secret; tidak ada koneksi langsung ke database aplikasi lain.

## Konfigurasi PenjualanApp

Tambahkan ke `.env` PenjualanApp:

```dotenv
STOCK_INTEGRATION_SHARED_SECRET=isi-dengan-secret-random-panjang-yang-sama-di-RentalAdhijasa
ADHIJASA_RENTAL_URL=https://alamat-rental-adhijasa
```

Di RentalAdhijasa, gunakan secret yang sama pada `STOCK_INTEGRATION_SHARED_SECRET` dan atur `PENJUALAN_APP_URL` ke root PenjualanApp.

Jangan commit secret ke Git. Setelah mengubah konfigurasi, jalankan:

```bash
php artisan config:clear
php artisan route:clear
```

## Mapping

1. Buat mapping barang di menu Gudang → Integrasi Rental → Mapping Barang.
2. Salin UUID mapping PenjualanApp ke mapping barang pasangannya di RentalAdhijasa, atau sebaliknya.
3. Untuk Accessories, cocokkan record Accessories lokal pada kedua aplikasi menggunakan UUID yang sama.
4. Untuk Item, serial number wajib sama pada kedua aplikasi dan UUID mapping harus sama.
5. ID lokal antar-aplikasi tidak harus sama. API memakai UUID mapping dan memvalidasi ID lokal serta serial number.

## Alur transfer

- Permintaan PenjualanApp ke RentalAdhijasa: dibuat di menu Integrasi Rental. Rental menyetujui, menyiapkan, dan mengirim. PenjualanApp mengonfirmasi penerimaan.
- Permintaan RentalAdhijasa ke PenjualanApp: diterima pada daftar transfer masuk. Gudang PenjualanApp menyetujui, menyiapkan, dan mengirim. Rental mengonfirmasi penerimaan.
- Accessories dikurangi saat pihak penyedia mengirim dan ditambahkan saat penerima mengonfirmasi retur.
- Item menggunakan flag `item_ins.is_external` agar tidak dapat diminta kembali melalui alur permintaan Item internal ketika sedang berada di luar PenjualanApp.

## Endpoint API PenjualanApp

Semua endpoint memakai header `X-Integration-Key`:

- `GET /api/integration/v1/catalog`
- `POST /api/integration/v1/transfers`
- `PATCH /api/integration/v1/transfers/{uuid}/status`

## Migrasi dan pengujian

Backup database sebelum deploy. Jalankan migrasi normal, jangan gunakan `migrate:fresh` pada database berisi data:

```bash
php artisan migrate --force
php artisan route:list
php artisan test
```

GitHub Actions menjalankan migrasi MySQL, route/view validation, automated tests, dan PHP syntax check. End-to-end tetap harus diuji pada staging dengan kedua aplikasi hidup dan mapping nyata.
