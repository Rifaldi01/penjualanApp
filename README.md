<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains over 2000 video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the Laravel [Patreon page](https://patreon.com/taylorotwell).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Cubet Techno Labs](https://cubettech.com)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[Many](https://www.many.co.uk)**
- **[Webdock, Fast VPS Hosting](https://www.webdock.io/en)**
- **[DevSquad](https://devsquad.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[OP.GG](https://op.gg)**
- **[WebReinvent](https://webreinvent.com/?utm_source=laravel&utm_medium=github&utm_campaign=patreon-sponsors)**
- **[Lendio](https://lendio.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).


## Integrasi dua arah AdhijasaRental

Branch `feature/adhijasa-integration` menambahkan:
- API katalog item berserial, accessories, dan divisi.
- Endpoint penerimaan transfer dari AdhijasaRental.
- Halaman Manager untuk membuat transfer keluar, menyetujui, mengirim, dan menerima transfer masuk.
- Pencatatan transfer eksternal dan detail item/accessories.
- Outbox dengan retry untuk pengiriman request dan callback status.
- Autentikasi bearer token bersama.

Konfigurasi `.env` PenjualanApp:

```dotenv
ADHIJASA_INTEGRATION_TOKEN=<token-rahasia-yang-sama-di-kedua-aplikasi>
ADHIJASA_RENTAL_API_URL=https://alamat-adhijasa-rental
```

URL harus berupa root aplikasi tanpa suffix `/api`. Kode divisi tujuan harus cocok dengan kode divisi di aplikasi penerima.

Endpoint:
- `GET /api/integration/v1/catalog`
- `POST /api/integration/v1/transfers`
- `GET /api/integration/v1/transfers/{uuid}`
- `PATCH /api/integration/v1/transfers/{uuid}/status`

Setelah migration diterapkan, jalankan scheduler Laravel 9 di `app/Console/Kernel.php` untuk memproses outbox:

```bash
php artisan schedule:work
```

Untuk transfer item, nomor seri adalah identitas utama. Untuk accessories, kode accessories dan jumlah menjadi dasar perpindahan stok.


## Validasi otomatis

GitHub Actions menggunakan PHP 8.4 dan menjalankan instalasi dependency, pemeriksaan route Laravel, migrasi database MySQL, pemeriksaan route Laravel, kompilasi Blade, build asset frontend, dan PHP syntax lint pada setiap push ke branch.


Callback status transfer dirancang idempoten agar retry outbox tidak menggandakan atau menggagalkan konfirmasi yang sudah diterapkan.

CI juga memasang ekstensi PDO SQLite untuk test suite dan PDO MySQL untuk migrasi database.
