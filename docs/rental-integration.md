# Integrasi PenjualanApp ↔ RentalAdhijasa

Implementasi PenjualanApp berada di branch `feature/rental-stock-integration`. Integrasi menggunakan database terpisah dan shared secret; tidak ada koneksi langsung ke database aplikasi lain.

## Konfigurasi PenjualanApp

Tambahkan ke `.env` PenjualanApp:

```dotenv
STOCK_INTEGRATION_SHARED_SECRET=isi-dengan-secret-random-panjang-yang-sama-di-RentalAdhijasa
ADHIJASA_RENTAL_URL=https://alamat-rental-adhijasa
```

Di RentalAdhijasa, gunakan secret yang sama pada `STOCK_INTEGRATION_SHARED_SECRET` dan atur `PENJUALAN_APP_URL` ke root PenjualanApp. Jangan commit secret ke Git.

Setelah mengubah konfigurasi, jalankan:

```bash
php artisan config:clear
php artisan route:clear
```

## Mapping

1. Buat mapping barang di menu Gudang → Integrasi Rental → Mapping Barang.
2. Salin UUID mapping PenjualanApp ke mapping barang pasangannya di RentalAdhijasa.
3. Untuk Accessories, cocokkan record lokal pada kedua aplikasi menggunakan UUID yang sama.
4. Untuk Item, serial number wajib sama pada kedua aplikasi dan UUID mapping harus sama.
5. ID lokal antar-aplikasi boleh berbeda; API memvalidasi UUID, ID lokal, tipe barang, dan serial number.

## Alur transfer

- Permintaan PenjualanApp ke RentalAdhijasa: dibuat dari menu Integrasi Rental. Rental menyetujui, menyiapkan, dan mengirim; PenjualanApp mengonfirmasi penerimaan.
- Permintaan RentalAdhijasa ke PenjualanApp: diterima pada daftar transfer masuk. Gudang PenjualanApp menyetujui, menyiapkan, dan mengirim; Rental mengonfirmasi penerimaan.
- Accessories dikurangi dari stok penyedia saat pengiriman dan ditambahkan ke stok penerima saat penerimaan dikonfirmasi. Ketika retur, mutasi dibalik.
- Item memakai `items.is_external` dan `item_ins.is_external`. Saat dikirim keluar, Item ditandai eksternal agar tidak dipakai oleh alur internal; saat diterima, flag dibuka; saat retur, flag ditandai eksternal kembali.

Semua mutasi stok memakai transaksi database, row lock, pemeriksaan ketersediaan, dan penanda waktu untuk mencegah proses ganda.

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

Workflow GitHub Actions PenjualanApp telah ditambahkan untuk menjalankan automated tests dan PHP lint. Namun hasil eksekusi workflow belum tersedia pada PR ini. Pengujian migrasi, runtime, dan end-to-end kedua aplikasi tetap wajib lulus pada staging sebelum merge/produksi.
