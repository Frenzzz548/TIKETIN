# TIKETIN

TIKETIN adalah Online Ticket Booking & Management System berbasis modular monolith CodeIgniter 4. Gunakan bahasa Indonesia untuk antarmuka dan dokumentasi proyek. Gunakan identifier berbahasa Inggris dalam kode.

## Referensi dan cakupan

- Baca [PRD versi 1.0](references/PRD_Aplikasi_TIKETIN_CodeIgniter4.pdf), [alur aplikasi](references/Diagram_Alur_Aplikasi.png), [alur customer](references/Diagram_Alur_Customer.png), dan [referensi landing page](references/Referensi_Landing_Page.png) sebelum mengubah perilaku yang terkait.
- Prioritaskan instruksi pemilik proyek untuk tahap aktif, lalu PRD, diagram alur, dan keputusan teknik yang masuk akal. Dokumentasikan konflik dan keputusan yang berdampak.
- Petakan perubahan ke FR, NFR, dan kriteria penerimaan di [docs/REQUIREMENTS.md](docs/REQUIREMENTS.md). Tandai fitur selesai setelah perilakunya tersedia dan terverifikasi.
- Implementasikan tahap yang diminta. Stage 1 — Project Foundation, Database & Landing Page mencakup pencarian publik dan katalog. Mulai Stage 2 setelah pemilik meninjau Stage 1 dan meminta tahap berikutnya.

## Arsitektur dan database

- Gunakan MVC native CI4 dengan controller tipis, Models untuk akses data, reusable Views untuk presentasi, dan service yang fokus untuk aturan bisnis. Bagikan aturan lintas portal dan gunakan lapisan tambahan bila memiliki tanggung jawab yang jelas.
- Jadikan migrations sumber kebenaran skema. Buat migration baru untuk perubahan terhadap skema yang sudah diterapkan. Gunakan InnoDB, FK, constraint, dan indeks yang selaras dengan kueri dan hubungan data.
- Pertahankan histori keuangan, tiket, dan audit. Arsipkan acara dengan histori. Periksa identitas server, skema, dan isi sebelum migrasi. Reset atau drop database yang berisi data memerlukan otorisasi eksplisit.
- Gunakan transaksi dan row locking dalam urutan konsisten untuk stok, penyelesaian pembayaran, penerbitan, dan check-in. Terapkan invariant kuota, penerbitan unik, dan check-in unik. Ikuti [docs/DATABASE.md](docs/DATABASE.md).

## Keamanan

- Definisikan routes dan metode HTTP secara eksplisit. Matikan auto-routing. Aktifkan CSRF untuk request web yang mengubah data.
- Validasi input di server, gunakan parameter kueri terikat atau Query Builder, dan escape output menurut konteks. Validasi poster upload berdasarkan isinya dan izinkan format gambar yang aman. Gunakan public/ sebagai document root.
- Gunakan password_hash dan password_verify. Otorisasi per peran, kepemilikan objek, dan penugasan event. Registrasi publik pada Stage 2 hanya untuk customer.
- Hitung harga dan status pembayaran dari data server. Verifikasi signature, referensi, nominal, dan status callback. Terapkan idempotensi pembayaran. Lindungi kredensial, QR token, dan data peserta dari log atau respons publik.
- Pertahankan kontrol keamanan saat memperbaiki tes. Simpan unggahan privat dan ekspor di writable/.

## Desain antarmuka

- Gunakan Bootstrap 5, Bootstrap Icons, aset lokal, serta Inter dengan fallback system font.
- Gunakan primary #123B72, secondary #2563EB, accent #F59E0B, background #F1F5F9, surface #FFFFFF, teks utama #0F172A, teks sekunder #475569, border #E2E8F0, success #15803D, dan danger #DC2626.
- Gunakan hierarki tipografi yang jelas, spasi konsisten, border tipis, radius 4–8px untuk komponen umum, event card yang sedikit lebih membulat, tabel portal yang ringkas, focus state jelas, kontras yang memadai, serta layout responsif.
- Buat navigasi dan status yang membantu tindakan pengguna. Gunakan empty state informatif, label formulir, alt text sesuai fungsi gambar, dan ukuran media yang stabil. Pertahankan semua CTA pada jalur yang aktif.
- Hindari glassmorphism berlebihan, gradien neon, branding ungu dominan, kartu dan hero berlebihan, banyak badge berbentuk pil, border gradien, animasi berlebihan, emoji sebagai ikon, statistik rekaan, teks pengisi, dan hotlink acak.

## Verifikasi dan Git

- Periksa implementasi terkini dan pertahankan perilaku yang masih digunakan. Jalankan pengujian yang relevan tiap tahap dan catat kegagalan, skip, serta batas verifikasi.
- Gunakan db_tiketin_test yang terisolasi untuk pengujian database. Hindari fixture dan cleanup destruktif pada db_tiketin.
- Perbarui [README](README.md), dokumen pengembangan, bukti pengujian, dan status penerimaan berdasarkan hasil aktual.
- Pertahankan perubahan lain di workspace. Kecualikan rahasia, vendor PHP, dan runtime dari Git. Commit, push, atau rewrite history memerlukan instruksi pemilik.

## Efisiensi konteks dan eksekusi

- Fokus pada cakupan tahap aktif. Gunakan dokumentasi pengembangan dan status implementasi sebagai titik awal. Periksa source code yang relevan sebelum mengubahnya.
- Baca bagian PRD dan referensi yang berkaitan dengan perubahan. Hindari membaca ulang seluruh referensi, dependency, aset biner, atau modul yang tidak terdampak.
- Gunakan pencarian simbol, nama file, dan pembacaan terarah sebelum melakukan pemindaian luas. Jangan membaca `vendor/`, runtime, atau direktori data database secara rekursif tanpa kebutuhan yang jelas.
- Gunakan kembali service, model, komponen UI, aset, dan pengujian yang sudah tersedia. Hindari regenerasi aset dan refactoring yang tidak diperlukan.
- Kelompokkan operasi yang berkaitan. Batasi keluaran terminal pada informasi yang diperlukan, ringkasan hasil, dan detail kesalahan.
- Jalankan targeted tests selama implementasi. Jalankan full regression suite sebelum menyatakan suatu stage proyek utama selesai. Ulangi pengujian hanya jika perubahan atau kegagalan mengharuskannya.
- Lakukan browser testing terhadap alur utama dan bagian UI yang terdampak. Perluas cakupan viewport dan skenario apabila terdapat perubahan layout atau risiko regresi.
- Jangan mengurangi pengujian keamanan, concurrency, integritas transaksi, atau acceptance criteria demi menghemat usage.
- Perbarui hanya bagian dokumentasi yang terdampak. Hindari menyalin ulang dokumentasi dan laporan tahap sebelumnya.
- Gunakan `docs/DEVELOPMENT.md` sebagai checkpoint progres. Setelah menyelesaikan milestone penting, catat perubahan utama, hasil verifikasi, pekerjaan tersisa, dan blocker secara ringkas.
- Jika eksekusi terputus, lanjutkan dari checkpoint dan kondisi workspace aktual. Jangan mengulang instalasi, implementasi, migrasi, atau pengujian yang sudah terverifikasi tanpa alasan teknis.
- Ambil keputusan implementasi kecil yang aman dan reversible secara mandiri. Minta persetujuan hanya untuk perubahan cakupan material, operasi destruktif, pengeluaran biaya, atau akses eksternal yang membutuhkan otorisasi.
- Berikan completion report ringkas yang mencakup status, perubahan penting, bukti pengujian, blocker, dan langkah berikutnya. Gunakan tautan dokumentasi untuk detail tambahan.
