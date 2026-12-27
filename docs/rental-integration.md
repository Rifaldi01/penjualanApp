# Integrasi Stok PenjualanApp dengan Aplikasi Rental

PenjualanApp mendukung partner RentalAdhijasa, RentalDhyas, dan RentalDnd. Integrasi menggunakan API v1 dan database setiap aplikasi tetap terpisah.

## Partner yang didukung

| Kode sistem | Nama aplikasi |
|---|---|
| `rentaladhijasa` | RentalAdhijasa |
| `rentaldhyas` | RentalDhyas |
| `rentaldnd` | RentalDnd |

RentalDhyas dan RentalDnd harus menyediakan API yang kompatibel dengan kontrak RentalAdhijasa: katalog dengan `system: rental`, endpoint mapping, endpoint transfer, dan callback status. Konfigurasi partner di PenjualanApp tidak otomatis memasang API pada server partner.

## Konfigurasi Super Admin

1. Buka Super Admin → Integrasi Antar Aplikasi.
2. Daftarkan partner dengan kode sistem, Base URL HTTPS, dan API Key yang diterbitkan aplikasi partner untuk PenjualanApp.
3. Simpan API Key PenjualanApp yang ditampilkan satu kali; daftarkan key tersebut sebagai kredensial masuk untuk partner PenjualanApp pada aplikasi tujuan.
4. Aktifkan partner, atur izin, dan jalankan uji koneksi.
5. Ulangi konfigurasi timbal balik pada aplikasi tujuan agar aplikasi tersebut dapat memanggil API PenjualanApp.

Arti izin pada konfigurasi partner:
- `request_accessories` / `request_items`: partner boleh meminta barang dari PenjualanApp.
- `provide_accessories` / `provide_items`: PenjualanApp boleh meminta barang tersebut dari partner.

Gunakan key terpisah per partner, HTTPS, dan jangan commit kredensial ke repository.

## Permintaan stok keluar

Pada Gudang → Integrasi Antar Aplikasi → Buat Permintaan Stok:
- Pilih RentalAdhijasa, RentalDhyas, atau RentalDnd sebagai aplikasi tujuan.
- Katalog dimuat dari Base URL dan API Key partner yang dipilih.
- Accessories harus mempunyai mapping UUID untuk partner tersebut.
- Item menggunakan nomor seri unik dan quantity satu.
- Sistem menyimpan kode partner tujuan pada transfer agar pengiriman, retry, dan sinkronisasi status selalu kembali ke aplikasi yang benar.

## Permintaan masuk

Permintaan dari partner diterima melalui API dengan identitas partner yang terautentikasi. Gudang memproses permintaan pada halaman Permintaan dari Aplikasi Lain. Transfer menyimpan kode partner peminta sehingga status, retur, dan notifikasi dapat dikirim kembali ke aplikasi asal.

## Divisi PenjualanApp

PenjualanApp memiliki divisi sumber. Ketika aplikasi lain meminta barang dari PenjualanApp, payload wajib mengidentifikasi `source_division_id`; semua Accessories dan Item dalam satu transfer harus berasal dari divisi yang sama. Ketika PenjualanApp meminta barang dari aplikasi Rental, tidak ada pilihan divisi tujuan.

## Kontrak API v1

Semua endpoint menggunakan header `X-Integration-Key`.

| Endpoint | Fungsi |
|---|---|
| `GET /api/integration/v1/catalog` | Katalog PenjualanApp, termasuk divisi, Accessories, Item, dan katalog mapping |
| `POST /api/integration/v1/mappings` | Sinkronisasi mapping Accessories/Item |
| `POST /api/integration/v1/transfers` | Menerima permintaan transfer |
| `PATCH /api/integration/v1/transfers/{transfer_uuid}/status` | Callback status transfer |

Ketika PenjualanApp meminta dari aplikasi Rental, payload menggunakan `requester_system: penjualan` dan `provider_system: rental`. Ketika partner Rental meminta dari PenjualanApp, `requester_system` harus sama dengan kode partner yang terautentikasi dan `provider_system: penjualan`.

UUID transfer bersifat idempotent. Retry dengan UUID dan payload yang sama tidak membuat transfer duplikat; payload berbeda dengan UUID yang sama ditolak. Validasi stok, row lock, transaksi, dan penanda mutasi mencegah pengiriman atau penerimaan stok diproses dua kali.

## Deployment dan pengujian

Backup database sebelum deployment. Jalankan:

```bash
php artisan migrate --force
php artisan route:list
php artisan test
npm ci
npm run build
```

Jangan gunakan `migrate:fresh` pada database berisi data. Uji koneksi live, mapping Accessories, Item berdasarkan serial number, permintaan dua arah, approval, pengiriman, penerimaan, retur, dan retry sinkronisasi pada data staging sebelum produksi.
