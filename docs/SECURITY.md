# Keamanan TIKETIN

| Area | Kontrol |
| --- | --- |
| Autentikasi | Password memakai password_hash dan password_verify. Login dibatasi 8 percobaan per IP dalam 300 detik. Akun nonaktif ditolak. ID sesi diputar saat login dan sesi dihancurkan saat logout. Perubahan password, peran, atau status membatalkan sesi sebelumnya melalui versi sesi. |
| HTTP | Rute eksplisit memakai filter peran. Mutasi dan logout memerlukan POST serta CSRF. Pengecualian CSRF hanya pada webhook yang memverifikasi signature serta status pembayaran. |
| Scope data | QR, PDF, dan booking hanya tersedia bagi customer pemilik. Organizer hanya membaca event dan laporan miliknya. Officer hanya bisa membaca atau memvalidasi event penugasan. |
| Input dan output | Filter memakai Query Builder atau parameter binding. View meng-escape teks dan atribut. Poster diperiksa berdasarkan isi, dibatasi ukurannya, dan disimpan sebagai WebP. |
| Pembayaran | Settlement memeriksa referensi, nominal, provider, status, dan idempotensi. Notifikasi Midtrans diuji dengan signature dan status otoritatif. Simulasi hanya untuk demonstrasi. |
| Penerbitan dan check-in | QR memakai data turunan dari kode tiket acak 128 bit tanpa data peserta pada payload. Basis data menyimpan digest. Check-in dan status tiket dicatat atomik. Constraint unik mencegah tiket atau kehadiran ganda. |
| Ekspor | CSV menetralisir awalan formula. Ekspor mengikuti scope dan filter. QR, kode tiket, dan kontak peserta dikecualikan dari laporan. PDF tidak memuat sumber jarak jauh. |
| Galat dan runtime | Galat HTTP memakai pesan umum. Session, log, unggahan privat, data database, Composer vendor, dan .env dikecualikan dari publikasi. |

Gunakan HTTP pada loopback untuk demo lokal. Untuk deployment, gunakan HTTPS, cookie Secure, public/ sebagai document root, akun database dengan hak terbatas, serta pengaturan aplikasi produksi. Simpan .env di luar document root. Gunakan kata sandi berbeda per akun dan siapkan backup database.

Pada deployment akademik, redirect HTTP ke HTTPS, cookie Secure/HttpOnly, CSRF, scope lintas peran, dan penolakan akses ke konfigurasi privat diverifikasi. Aplikasi memakai mode production. Hanya simulator akademik yang diaktifkan melalui konfigurasi server. Sandbox eksternal, pengiriman webhook aktual, dan kamera fisik masih berada di luar hasil uji. [Konfigurasi pembayaran](PAYMENT.md) · [Hasil pengujian publik](TESTING.md#stage-8--deployment-publik)
