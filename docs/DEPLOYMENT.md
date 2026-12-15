# Deployment TIKETIN di Alwaysdata Free

Deploy aplikasi utama dengan Apache dan PHP bawaan Alwaysdata. Situs akademik memakai MariaDB cloud yang terpisah dari `db_tiketin` dan `db_tiketin_test`. Pembayaran memakai simulasi, termasuk pada situs HTTPS. Nilai yang tampil di dashboard adalah transaksi uji.

## Pengaturan hosting

| Pengaturan | Nilai |
| --- | --- |
| Alamat situs | `tiketin.alwaysdata.net` |
| Web > Sites > Type | PHP |
| Root directory | `/home/tiketin/www/tiketin/public` |
| Versi PHP | Pilih PHP 8.5 untuk situs dan CLI |
| SSL | Aktifkan Redirect HTTP requests to HTTPS |
| MariaDB | `mysql-tiketin.alwaysdata.net:3306`, skema `tiketin_db` |
| Direktori aplikasi | `/home/tiketin/www/tiketin` |
| Lokasi privat untuk deployment | `/home/tiketin/.tiketin-deploy` |

PHP memerlukan ekstensi mysqli, intl, mbstring, gd dengan WebP, dom, iconv, ctype, fileinfo, dan OpenSSL. Pakai versi paket pada `composer.lock` dan verifikasi dengan `composer check-platform-reqs --no-dev`. Jangan jalankan server pengembangan PHP sebagai server publik. [Konfigurasi situs Alwaysdata](https://help.alwaysdata.com/en/docs/web-hosting/sites/add-a-site/) · [Konfigurasi PHP](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/configuration/) · [MariaDB](https://help.alwaysdata.com/en/docs/web-hosting/databases/mariadb/)

## Instalasi dan konfigurasi privat

1. Siapkan arsip dari commit yang sudah diperiksa. Dari root Git, jalankan `git archive --format=tar.gz --output=tiketin-release.tar.gz HEAD -- .env.example LICENSE composer.json composer.lock spark preload.php app public writable`. Periksa daftar isi, ukuran dan SHA-256. `public/assets/vendor/` memuat aset frontend yang dipakai aplikasi.
2. Unggah arsip melalui SCP ke direktori privat di luar document root. Ekstrak ke direktori kandidat baru, lalu jalankan `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction` dan `composer check-platform-reqs --no-dev`.
3. Simpan konfigurasi produksi terpisah dengan izin `0600`. Gunakan `CI_ENVIRONMENT = production`, `app.baseURL = 'https://tiketin.alwaysdata.net/'`, zona `Asia/Jakarta`, `cookie.secure = true`, `cookie.httponly = true`, dan kunci enkripsi acak khusus hosting. Pertahankan CSRF berbasis sesi. Setel `payment.provider = simulation`, `payment.simulationEnabled = true`, `payment.publicDemoEnabled = true`, `payment.midtransEnvironment = disabled`, dan kosongkan kedua kunci Midtrans.
4. Masukkan password database melalui prompt SSH privat atau editor server. Verifikasi `SELECT DATABASE(), VERSION()` dan daftar tabel sebelum menjalankan `php spark migrate`. Jalankan `TIKETIN_SEED_PUBLIC_DEMO=1 php spark db:seed DatabaseSeeder` sekali pada instalasi demo baru sesudah memverifikasi skema kosong. Lanjutkan dengan `php spark migrate:status`, `php spark tiketin:payment-config` dan `php spark tiketin:audit-bookings`. Pertahankan data pada deployment berikutnya.
5. Tempatkan `.env` dan direktori `writable/` di lokasi persisten privat di luar document root. Periksa akses tulis ke `cache`, `logs`, `session`, dan `uploads` sebagai pengguna aplikasi. Pastikan Apache memiliki akses baca terhadap `public/`. Arahkan situs ke `public/` dan periksa URL HTTPS, katalog, aset statis, serta proteksi path privat dengan HTTP.

## Akses demonstrasi

Jalankan perintah ini dari direktori aplikasi di terminal SSH interaktif untuk membuat administrator awal. Gunakan alamat sendiri dan password unik 14–72 byte.

```bash
set +x
read -r -p 'Email administrator: ' tiketin_admin_email
read -r -s -p 'Password administrator: ' tiketin_admin_password
printf '\n'
TIKETIN_ADMIN_PASSWORD="$tiketin_admin_password" php spark tiketin:admin "$tiketin_admin_email"
unset tiketin_admin_password
```

Sebagai administrator, atur kata sandi dan aktifkan organizer serta officer untuk demo melalui menu Pengguna. Customer dapat mendaftar melalui halaman publik. Bagikan akses kepada penguji secara privat. Data event seed bersifat fiktif dan akun seed mulai dalam kondisi nonaktif.

## Pembaruan dan pemeliharaan

Siapkan release baru di direktori kandidat dan verifikasi checksum, platform, dan konfigurasi database. Pertahankan `.env`, `writable/`, dan backup database di luar document root. Tinjau migrasi baru sebelum menerapkannya. Simpan rilis sebelumnya di luar direktori situs sampai verifikasi berhasil. Setelah berpindah release, periksa ulang HTTPS, login, katalog, transaksi simulasi, PDF, dan akses lintas peran. Jika terjadi galat, periksa log PHP dan log aplikasi dari akun hosting. Jaga halaman galat publik tetap generik.

Untuk melepas reservasi yang kedaluwarsa secara berkala, gunakan **Advanced > Scheduled tasks**. Pilih **Command**, interval lima menit, dan jalankan `cd /home/tiketin/www/tiketin && php spark tiketin:expire-bookings --limit 10`. Periksa log tugas setelah penjadwalan. Pantau penggunaan penyimpanan pada dashboard Alwaysdata dan ukuran `writable/`. Uji fungsi secara ringan pada paket Free. [Scheduled tasks Alwaysdata](https://help.alwaysdata.com/en/docs/web-hosting/tasks/)
