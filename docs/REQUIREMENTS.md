# Traceability TIKETIN

Sumbernya adalah [PRD v1.0, halaman 4–9](../references/PRD_Aplikasi_TIKETIN_CodeIgniter4.pdf). Kolom Stage mengikuti roadmap tujuh tahap pemilik. Status Sebagian menunjukkan cakupan yang sudah tersedia dan bagian yang masih tertunda.

## Functional requirements

| ID | Kebutuhan | Stage | Status | Bukti |
| --- | --- | --- | --- | --- |
| FR-001 | Registrasi customer | 2 | Selesai | POST /auth/register, validasi, dan peran customer tetap. |
| FR-002 | Login email dan password | 2 | Selesai | POST /auth/login, akun aktif, throttle, dan rotasi sesi. |
| FR-003 | Logout | 2 | Selesai | POST /logout dengan CSRF, penghancuran sesi, dan audit. |
| FR-004 | Lupa dan reset password | 2 | Sebagian | Reset oleh admin dan perubahan mandiri tersedia. Pemulihan melalui email ditunda. |
| FR-005 | Pengelolaan pengguna oleh admin | 2 | Selesai | Daftar dengan filter dan paginasi, detail, tambah, edit, dan reset password. |
| FR-006 | Role-based access control | 2 | Selesai | Matriks empat peran, filter route, dan pembatasan data pada portal yang tersedia. |
| FR-007 | Aktivasi akun | 2 | Selesai | Admin mengaktifkan atau menonaktifkan akun dengan audit dan pencabutan sesi. |
| FR-008 | Tambah event | 3 | Selesai | Draft, pemilik sah, dan kategori valid. |
| FR-009 | Ubah event | 3 | Selesai | Validasi scope, jadwal, dan slug yang stabil. |
| FR-010 | Penghapusan atau arsip event | 3 | Selesai | Soft delete untuk draf aman. Event terbit dipertahankan lewat arsip. |
| FR-011 | Unggah poster | 3 | Selesai | Upload multipart, normalisasi WebP, endpoint visibilitas, dan fallback. |
| FR-012 | Atur kategori event | 3 | Selesai | CRUD kategori admin dan relasi kategori saat pembuatan/pengeditan. |
| FR-013 | Atur jadwal event | 3 | Selesai | Jadwal WIB satu hari dengan batas waktu mulai dan selesai. |
| FR-014 | Atur lokasi dan alamat | 3 | Selesai | Input wajib. Ditampilkan dan dapat dicari di katalog. |
| FR-015 | Atur publikasi | 3 | Selesai | Draf, publikasi terverifikasi, dan arsip. |
| FR-016 | Tampilkan daftar event | 1 | Selesai | GET / dan /events. Stage 3 menambahkan paginasi serta urutan. |
| FR-017 | Cari dan filter event | 1 | Selesai | Pencarian, filter kategori dan jadwal, kombinasi, serta empty state. |
| FR-018 | Buat kategori tiket | 3 | Selesai | CRUD aman di dalam scope event. |
| FR-019 | Tentukan harga tiket | 3 | Selesai | Harga DECIMAL, tiket gratis, harga minimum, dan perlindungan snapshot histori. |
| FR-020 | Tentukan kuota | 3 | Selesai | Validasi kuota dengan row lock dan pemeriksaan stok aktual. |
| FR-021 | Tentukan periode penjualan | 3 | Selesai | Jendela WIB dan deadline saat event dimulai. |
| FR-022 | Tentukan batas pembelian | 3 | Selesai | Batas positif dan maksimal sebesar kuota. |
| FR-023 | Tampilkan ketersediaan tiket | 3 | Selesai | Perhitungan yang sama untuk katalog, detail, dan portal. |
| FR-024 | Hentikan penjualan saat kuota habis | 4 | Selesai | Tiket habis tidak dapat dipilih. BookingService memeriksa kuota dengan row lock dan tes koneksi terpisah. |
| FR-025 | Atur status kategori tiket | 3 | Selesai | Aktivasi dan deaktivasi dengan audit. |
| FR-026 | Tampilkan detail event | 3 | Selesai | GET /events/{slug} menyajikan detail publik. |
| FR-027 | Pilih kategori tiket | 4 | Selesai | Detail event, checkout, dan validasi QA lokal. |
| FR-028 | Tentukan jumlah tiket | 4 | Selesai | Batas per kategori dan per booking di BookingService. |
| FR-029 | Hitung total otomatis | 4 | Selesai | Rupiah menghitung total server dan menyimpan harga unit. Chrome memeriksa subtotal. |
| FR-030 | Isi data pemesan atau peserta | 4 | Selesai | Checkout menyimpan satu peserta per unit. UI dan audit DB terverifikasi. |
| FR-031 | Buat nomor booking unik | 4 | Selesai | Constraint unik booking_code, kode acak, dan uji retry. |
| FR-032 | Simpan pemesanan | 4 | Selesai | Booking, item, peserta, dan reservasi atomik. Replay dan stok serentak diuji. |
| FR-033 | Tentukan batas bayar | 4 | Selesai | Batas paling awal dari masa reservasi, penjualan, dan jadwal. Diverifikasi di server dan lewat countdown Chrome. |
| FR-034 | Batalkan booking kedaluwarsa | 4 | Selesai lokal | Expiry CLI dan refresh ber-CSRF. Rekonsiliasi sesi Midtrans diuji dengan mock. |
| FR-035 | Tampilkan riwayat pemesanan | 4 | Selesai | Browser untuk customer, admin, dan organizer dengan scope kepemilikan. |
| FR-036 | Tampilkan ringkasan tagihan | 4 | Selesai | Checkout, detail pembayaran, dan bukti transaksi di Chrome. |
| FR-037 | Buat transaksi pembayaran | 4 | Selesai lokal | Simulasi dan transaksi internal Rp 0 diuji. |
| FR-038 | Integrasikan gateway | 4 | Sebagian | Midtrans Snap Sandbox diimplementasikan dan HTTP contract lulus. Transaksi eksternal BLOCKED karena kredensial. |
| FR-039 | Terima notifikasi pembayaran | 4 | Sebagian | Route POST dan pemrosesan tersedia. Notifikasi eksternal BLOCKED karena kredensial dan URL HTTPS. |
| FR-040 | Validasi callback | 4 | Sebagian | Signature, nominal, referensi, provider, dan GET Status diuji lokal dengan mock. Verifikasi eksternal masih BLOCKED. |
| FR-041 | Perbarui status pembayaran otomatis | 4 | Sebagian | Simulasi dan settlement gratis terverifikasi lokal. Status Midtrans ditangani melalui webhook dan rekonsiliasi serta diuji dengan mock. |
| FR-042 | Simpan histori pembayaran | 4 | Selesai lokal | Riwayat dan bukti audit, pembayaran gagal dan retry dengan percobaan terpisah. |
| FR-043 | Tangani pembayaran gagal atau kedaluwarsa | 4 | Selesai lokal | Simulasi, cancellation, dan expiry terverifikasi. Hasil eksternal yang tidak pasti diuji dengan mock. |
| FR-044 | Sediakan bukti transaksi | 4 | Selesai lokal | Bukti HTML bisa dicetak dan terlindung scope kepemilikan. |
| FR-045 | Terbitkan e-ticket setelah pembayaran terverifikasi | 5 | Terverifikasi lokal | Settlement simulasi dan gratis, kontrak Midtrans terkontrol, replay, pemulihan, dan rollback. |
| FR-046 | Buat kode tiket unik | 5 | Selesai | Kode 128 bit acak dan constraint unik. |
| FR-047 | Buat QR Code per tiket | 5 | Selesai | PNG privat dan QR pada PDF terbaca oleh jsQR. |
| FR-048 | Tampilkan e-ticket pada akun | 5 | Selesai | Tiket Saya, scope customer, filter booking, dan akses detail. |
| FR-049 | Unduh e-ticket PDF | 5 | Selesai | Unduhan privat diuji dengan browser serta raster PDF satu halaman. |
| FR-050 | Kirim e-ticket melalui email | 5 | Ditunda | Brief Stage 5 mencakup portal dan unduhan PDF. Pengiriman email belum termasuk. |
| FR-051 | Tampilkan detail event pada e-ticket | 5 | Selesai | Detail layar dan PDF memuat event, peserta, kategori, jadwal, dan lokasi. |
| FR-052 | Login petugas | 2 | Selesai | Login aktif menuju /officer/dashboard. |
| FR-053 | Pindai QR Code | 5 | Terverifikasi lokal | Kamera fixture Chrome lewat getUserMedia dan jsQR. Kamera fisik belum diuji. |
| FR-054 | Verifikasi keaslian tiket | 5 | Selesai | Format, digest, dan event diperiksa di server. |
| FR-055 | Verifikasi status pembayaran untuk check-in | 5 | Selesai | Booking paid, settlement, nominal, provider, dan pengecualian diperiksa di dalam transaksi. |
| FR-056 | Periksa penggunaan tiket | 5 | Selesai | Status tiket dan check-in sebelumnya diperiksa dengan lock. |
| FR-057 | Ubah status tiket menjadi used | 5 | Selesai | Status dan check_ins berubah dalam satu transaksi. |
| FR-058 | Tolak tiket yang sudah digunakan | 5 | Selesai | Replay dan dua koneksi MariaDB terpisah hanya menghasilkan satu penerimaan. |
| FR-059 | Catat waktu check-in | 5 | Selesai | Waktu WIB, event, tiket, dan petugas tercatat. |
| FR-060 | Tampilkan rekap kehadiran admin | 5, 6 | Selesai | Riwayat per event dan agregat periode dengan total peserta tercakup, check-in, dan sisa. |
| FR-061 | Ekspor daftar event PDF/Excel | 6 | Tersedia PDF/CSV | Laporan kinerja event mencakup jadwal, booking, unit, dan nilai settlement. |
| FR-062 | Ekspor penjualan tiket PDF/Excel | 6 | Tersedia PDF/CSV | Data snapshot, unit, dan total terfilter diverifikasi di HTML, CSV, serta PDF. |
| FR-063 | Ekspor pembayaran PDF/Excel | 6 | Tersedia PDF/CSV | Percobaan dikelompokkan menurut status dan penyedia. Nilai mengikuti settlement sah. |
| FR-064 | Ekspor pendapatan per event PDF/Excel | 6 | Tersedia PDF/CSV | Settlement berdasarkan event dan penyedia, dengan penandaan nilai demo. |
| FR-065 | Ekspor penjualan per kategori tiket PDF/Excel | 6 | Tersedia PDF/CSV | Filter kategori tiket dan subtotal snapshot. |
| FR-066 | Ekspor peserta PDF/Excel | 6 | Tersedia PDF/CSV | Daftar peserta bertiket dalam scope event. Kontak dan kredensial tiket dikecualikan. |
| FR-067 | Ekspor kehadiran PDF/Excel | 6 | Tersedia PDF/CSV | Kelompok tanggal penerbitan tiket dan detail waktu check-in pada daftar peserta. |
| FR-068 | Dashboard statistik | 6 | Selesai | Empat dasbor berbasis database, tren, perbandingan event, dan data per peran diuji dalam Chrome. |

## Non-functional requirements

| ID | Kebutuhan | Stage | Status | Bukti |
| --- | --- | --- | --- | --- |
| NFR-001 | Homepage maksimal 3 detik dalam kondisi uji yang ditetapkan | 7 | Sebagian | Pengukuran navigasi Chrome lokal pada empat viewport dicatat di TESTING.md. Kondisi produksi dan jaringan lambat belum diuji. |
| NFR-002 | Hash password yang aman | 2 | Selesai | Pembuatan, verifikasi, rehash, dan reset password melalui password_hash dan password_verify. |
| NFR-003 | HTTPS untuk halaman transaksi | 4, 8 | Selesai | HTTPS, redirect HTTP, cookie Secure, dan transaksi simulasi diverifikasi pada deployment akademik. Webhook Midtrans eksternal tetap tertunda pada FR-040. |
| NFR-004 | CSRF pada formulir relevan | 2, 4 | Selesai | Mutasi akun dan transaksi memakai CSRF sesi. Pengecualian tepat pada webhook dengan signature dan GET Status. |
| NFR-005 | Validasi input server | 7 | Sebagian | Katalog, akun, event, checkout, dan pembayaran menerapkan validasi server. |
| NFR-006 | Pencegahan SQL injection dan XSS | 7 | Sebagian | Query Builder, binding, dan output escaping digunakan pada katalog dan portal termasuk transaksi. |
| NFR-007 | Transaksi database | 4, 5 | Selesai | Booking, settlement, penerbitan, dan check-in diuji dengan transaksi MariaDB, rollback, serta koneksi paralel. |
| NFR-008 | Skalabilitas | 7 | Terjadwal | Stage 1 menggunakan indeks query katalog dan agregasi tanpa N+1. |
| NFR-009 | Usability | 7 | Sebagian | Katalog, empty state, dan alur pencarian diuji di Chrome. UAT menyeluruh Stage 7. |
| NFR-010 | Dukungan browser desktop dan mobile modern | 7 | Sebagian | Chrome desktop dan emulasi mobile telah diverifikasi. |
| NFR-011 | Layout responsif | 7 | Sebagian | Katalog, autentikasi, portal, dan checkout diverifikasi pada 1440, 1024, 768, dan 390 px. |
| NFR-012 | Uptime minimal 99% | 7 | Terjadwal | — |
| NFR-013 | MVC CodeIgniter 4 | 1 | Selesai | Routes, controller, models, migrations, dan views terpasang di root proyek. |
| NFR-014 | Backup database terjadwal | 7 | Terjadwal | — |
| NFR-015 | Audit aktivitas penting | 6 | Sebagian | Audit akun, event, tiket, penugasan, reservasi, settlement, dan pengecualian pembayaran. |

## Penerimaan

- Fondasi, database, katalog publik, dan kualitas aset diperiksa di [checklist Stage 1](TESTING.md#checklist-penerimaan-stage-1).
- Kriteria login lintas peran dan pengelolaan pengguna diperiksa pada [Stage 2](TESTING.md#stage-2--authentication--management-portal). Pengelolaan event dan tiket diperiksa pada [Stage 3](TESTING.md#stage-3--event--ticket-management). Pemesanan, stok transaksional, dan pembayaran diperiksa pada [Stage 4](TESTING.md#stage-4--booking--payment-engine).
- Brief Stage 4 menetapkan transaksi organizer bersifat baca dalam scope event. Verifikasi pembayaran terpusat pada settlement service. Hak verifikasi manual oleh organizer yang digambarkan luas di PRD berada di luar tahap ini.
- E-ticket, token unik, validasi QR, dan check-in atomik diperiksa pada [Stage 5](TESTING.md#stage-5--e-ticket--qr-validation). Dasbor, rekap, serta ekspor PDF/CSV diperiksa pada [Stage 6](TESTING.md#stage-6--reporting--dashboard-completion). Format CSV mengikuti brief aktif untuk pertukaran data spreadsheet.

### Penerimaan Stage 7

| Kriteria | Pemetaan dan hasil |
| --- | --- |
| Katalog, login, dan portal event | Regresi katalog serta empat peran memverifikasi registrasi, penugasan, kategori tiket, penerbitan, dan arsip. FR-004 memakai reset oleh admin. Reset mandiri dengan email belum tersedia. |
| Reservasi, settlement, dan laporan | Simulasi berbayar, booking gratis, kedaluwarsa, pembatalan dan retry diverifikasi. FR-038–041 memakai fixture untuk verifikasi integrasi, dengan Sandbox eksternal dan webhook HTTPS publik tertunda. FR-061–067 diuji dengan PDF dan CSV. |
| E-ticket dan kehadiran | Penerbitan unik, dokumen privat, check-in manual dan kamera fixture, serta penolakan duplikat diverifikasi. Pengiriman email FR-050 dan kamera fisik belum diuji sebagai alur aktif. |
| Keamanan, integritas, dan tampilan | NFR-002, NFR-004, NFR-007 dan NFR-013 didukung regresi dan audit basis data. NFR-005, NFR-006, NFR-009 sampai NFR-011, dan NFR-015 telah diperiksa dalam cakupan aplikasi lokal. Sertifikasi lintas browser, UAT independen, HTTPS deployment, uji beban produksi, uptime dan backup terjadwal tetap terbuka. |

[Bukti penerimaan dan batas verifikasi](TESTING.md#stage-7--finalisasi-dan-publikasi)
