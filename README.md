# B1NG Empire

[![CI](https://github.com/Ftih07/B11N-GYM-REMAKE/actions/workflows/ci.yml/badge.svg)](https://github.com/Ftih07/B11N-GYM-REMAKE/actions/workflows/ci.yml)

Website dan sistem pengelolaan **B1NG Empire**: dua gym (**B11N Gym** dan **K1NG Gym**), **Kost Istana Merdeka 3**, serta toko/kasir. Situs: [bingempire.my.id](https://bingempire.my.id).

## Isi aplikasi

| Bagian | Untuk siapa | Fitur |
|---|---|---|
| Situs publik | Pengunjung | Landing page tiap gym dan kost, program latihan, inventaris alat, blog, toko, survei, kebijakan privasi |
| Portal member | Member (login Google/Facebook) | Status membership, riwayat absensi, catatan progres tubuh |
| Panel admin `/admin` | Admin & super admin | Member dan perpanjangan, absensi (manual, scan wajah di perangkat admin, QR mandiri), transaksi, keuangan, analisis penjualan, konten situs, akun pengguna |
| API | Skrip OCR kasir | `POST /api/v1/sync/daily-recap`: rekap transaksi harian, idempoten |

## Teknologi

- **Laravel 12** (PHP 8.2+; produksi PHP 8.4), **MySQL 8**
- **Filament 3.3** untuk panel admin, Livewire untuk absen mandiri
- **Tailwind CSS 3.4**, di-build per halaman (tanpa Vite, tanpa Play CDN)
- Paket utama: `maatwebsite/excel`, `barryvdh/laravel-dompdf`, `laravel/socialite`, `pragmarx/google2fa`, `mews/purifier`, `intervention/image`
- `face-api.js` di browser untuk scan wajah (berkas model ada di `public/models`)

## Menjalankan di lokal

Butuh Docker. Semua perintah berjalan lewat [Laravel Sail](https://laravel.com/docs/sail).

```bash
git clone https://github.com/Ftih07/B11N-GYM-REMAKE.git b1ng-empire
cd b1ng-empire
cp .env.example .env

# Pasang dependensi PHP tanpa PHP lokal
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
    laravelsail/php84-composer:latest composer install --ignore-platform-reqs

./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan storage:link
./vendor/bin/sail npm install
```

Aplikasi berjalan di <http://localhost>.

### Data awal

ID cabang ditulis langsung di kode: **1 = B11N Gym, 2 = K1NG Gym, 3 = Kost**. Database baru perlu baris cabang dan satu akun super admin:

```bash
./vendor/bin/sail artisan tinker --execute="
DB::table('gymkos')->insert([
    ['id' => 1, 'name' => 'B11N Gym', 'created_at' => now(), 'updated_at' => now()],
    ['id' => 2, 'name' => 'K1NG Gym', 'created_at' => now(), 'updated_at' => now()],
    ['id' => 3, 'name' => 'Kost Istana Merdeka 3', 'created_at' => now(), 'updated_at' => now()],
]);
App\Models\User::create(['name' => 'Admin Lokal', 'email' => 'admin@example.test', 'password' => 'ganti-password-ini', 'role' => 'super_admin']);
"
```

Masuk di `/admin`. Super admin wajib memasang 2FA (aplikasi authenticator) saat pertama kali login. Untuk pengembangan lokal, 2FA boleh dimatikan dengan `ADMIN_2FA_ENABLED=false` di `.env`.

Data produksi tidak ada di repo. Kalau butuh data nyata, impor salinan database yang aman dan jangan pernah meng-commit-nya.

## Perintah penting

```bash
./vendor/bin/sail artisan test           # semua test (DB "testing", dibuat otomatis oleh Sail)
./vendor/bin/sail pint                   # rapikan kode; CI menolak kode yang belum dirapikan
./vendor/bin/sail npm run build:css      # WAJIB setelah mengubah view publik / tema Tailwind
```

| Perintah artisan | Fungsi |
|---|---|
| `member:expire` | Ubah member kedaluwarsa jadi nonaktif (otomatis juga tiap jam saat panel dibuka) |
| `absen:links [--rotate]` | Tampilkan URL absen mandiri per cabang; `--rotate` mengganti token (QR lama mati) |
| `transaksi:ganda-ocr [--hapus]` | Daftar transaksi OCR kembar; `--hapus` memindahkannya ke tempat sampah |
| `media:pindah-privat [--dry-run]` | Pindahkan berkas sensitif lama dari disk publik ke privat |
| `admin:reset-2fa <email>` | Darurat: cabut 2FA akun panel |
| `admin:reset-password <email> [--generate]` | Darurat: reset password akun panel dan putus semua sesinya |
| `pantau:tes-telegram` | Kirim pesan uji untuk memastikan notifikasi error ke Telegram berfungsi |

## Tailwind CSS

CSS tidak di-build saat deploy. Hasil build (`public/css/tw/*.css` + `manifest.json`) **di-commit**.

- Tema tiap halaman ada di `resources/tailwind/pages/<halaman>.cjs`, dimuat dengan `<x-tailwind page="<halaman>" />` sebelum `</head>`.
- Class baru di view baru muncul setelah `npm run build:css`. Jangan menyusun nama class secara dinamis (`'bg-'.$warna`); tulis nama class lengkap.
- Test `TailwindBuildTest` dan CI gagal kalau view berubah tetapi CSS belum di-build ulang.

## Konfigurasi `.env`

Daftar lengkapnya ada di `.env.example`. Yang khusus proyek ini:

| Variabel | Keterangan |
|---|---|
| `OCR_SYNC_SECRET` | Kunci header `X-API-KEY` untuk API rekap harian. Kosong = API menolak semua permintaan |
| `GOOGLE_*`, `FACEBOOK_*` | Login sosial member |
| `ADMIN_2FA_ENABLED` | 2FA panel admin (default `true`; sakelar darurat) |
| `CSP_ENABLED` | Content-Security-Policy (default `true`; sakelar darurat) |
| `LOG_TELEGRAM_BOT_TOKEN`, `LOG_TELEGRAM_CHAT_ID` | Notifikasi error ke Telegram (aktif bila `LOG_STACK` memuat `telegram`) |
| `B1NG_WHATSAPP`, `B1NG_PHONE_DISPLAY` | Opsional: menimpa nomor kontak di `config/b1ng.php` |

Produksi wajib memakai `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `LOG_STACK=daily,telegram`, dan `LOG_LEVEL=warning`.

## Pemantauan

- **Error**: setiap error di produksi dikirim ringkas ke Telegram (`App\Logging\TelegramErrorHandler`). Error yang sama hanya dikirim sekali per jam, dan isi query SQL tidak ikut dikirim. Detail lengkap tetap ada di `storage/logs`.
- **Uptime**: `GET /up` menjawab 200 bila aplikasi dan database hidup, 500 bila database mati. Endpoint ini dipantau oleh layanan uptime eksternal.

## Deploy

Produksi adalah shared hosting yang **tidak bisa menjalankan composer maupun npm**:

1. CSS Tailwind sudah di-commit (lihat di atas).
2. Kalau `composer.lock` berubah, `vendor/` dibangun di lokal (`composer install --no-dev --optimize-autoloader --no-scripts`) lalu diunggah. Setelah itu jalankan `php artisan package:discover` di server. `composer audit` harus bersih.
3. Alur rilis: push branch → backup database bila ada migration → di server `php artisan down`, checkout branch, `php artisan migrate --force`, `php artisan optimize:clear`, `php artisan up` → uji → merge ke `main`.

## Kualitas & CI

GitHub Actions (`.github/workflows/ci.yml`) berjalan di setiap push dan PR: `pint --test`, seluruh test (PHP 8.4 + MySQL 8), `composer audit`, `npm audit`, dan pengecekan CSS Tailwind. Dependabot membuka PR pembaruan paket sebulan sekali.

## Keamanan & privasi

- Panel admin hanya untuk role `admin`/`super_admin`, dengan 2FA TOTP dan opsi "ingat perangkat".
- Foto wajah, foto progres, dan bukti bayar disimpan di disk privat dan hanya disajikan lewat controller yang memeriksa hak akses.
- Header keamanan dan CSP dipasang global. Pustaka CDN dikunci versinya dengan SRI (`config/cdn.php`).
- Data kunjungan situs hanya menyimpan hash IP dan dihapus otomatis setelah 13 bulan.

Menemukan celah keamanan? Jangan buka issue publik. Hubungi pemilik repo secara pribadi lewat GitHub.
