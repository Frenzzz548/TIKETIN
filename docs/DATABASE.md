# Database TIKETIN

Stage 1 menggunakan 14 tabel domain dan satu tabel metadata migrations dari CI4. Tabel domain memakai InnoDB, utf8mb4_unicode_ci, PK BIGINT UNSIGNED, serta FK dengan perilaku default RESTRICT. Referensi gateway peka huruf besar-kecil dan digest token QR memakai kolasi biner ASCII. Tanggal dan waktu bisnis mengikuti Asia/Jakarta. [DDL dari MariaDB](database/schema.sql) memuat definisi lengkap tabel domain.

| Tabel | Kolom dan aturan utama |
| --- | --- |
| roles | role_name unik, deskripsi peran |
| users | role_id, email unik, hash password, status active/inactive, timestamps |
| event_categories | category_name dan slug unik. Slug dipakai filter katalog |
| events | organizer_id, category_id, slug unik, jadwal, venue, alamat, poster dan poster_alt opsional, status publikasi, deleted_at |
| ticket_categories | Nama unik per event, harga DECIMAL(14,2), kuota, reservasi, tiket terjual, batas pembelian, jendela penjualan, status active/inactive |
| bookings | booking_code unik, pengguna, event, snapshot subtotal, biaya, diskon, total, status dan batas waktu. Indeks pengguna/waktu dan status/kedaluwarsa |
| booking_items | Satu baris per kategori tiket dalam booking, kuantitas dan snapshot harga. FK komposit memastikan event booking dan kategori tiket sama |
| booking_attendees | booking_item_id, event_id, nomor unit, nama, email opsional, timestamps. Unik per item dan nomor unit |
| payments | Referensi unik, metode, nominal, status, paid_at dan timestamps. Indeks status per booking dan indeks unik settlement |
| e_tickets | booking_attendee_id unik, event_id, kode tiket unik, qr_token unik, status dan waktu penerbitan |
| event_officers | Pasangan event_id/officer_id unik dan waktu penugasan |
| check_ins | e_ticket_id unik. FK tiket/event dan pasangan event/petugas, waktu check-in sukses |
| payment_logs | payment_id opsional, gateway_event_id unik untuk callback valid, payload JSON, signature_valid, waktu penerimaan dan pemrosesan |
| activity_logs | Pengguna opsional, aksi, deskripsi, IP opsional, waktu. Indeks pengguna/waktu |

~~~mermaid
erDiagram
    roles ||--o{ users : "role_id"
    users ||--o{ events : "organizer_id"
    event_categories ||--o{ events : "category_id"
    users ||--o{ bookings : "user_id"
    events ||--o{ bookings : "event_id"
    events ||--o{ ticket_categories : "event_id"
    bookings ||--o{ booking_items : "booking_id + event_id"
    ticket_categories ||--o{ booking_items : "ticket_category_id + event_id"
    booking_items ||--o{ booking_attendees : "booking_item_id + event_id"
    bookings ||--o{ payments : "booking_id"
    payments o|--o{ payment_logs : "payment_id"
    booking_attendees ||--o| e_tickets : "booking_attendee_id + event_id"
    users ||--o{ event_officers : "officer_id"
    events ||--o{ event_officers : "event_id"
    e_tickets ||--o| check_ins : "e_ticket_id + event_id"
    event_officers ||--o{ check_ins : "event_id + officer_id"
    users o|--o{ activity_logs : "user_id"
~~~

## Keputusan terhadap PRD

1. booking_attendees menyimpan peserta sejak transaksi pending. Nomor unit dimulai dari 1. Service pemesanan mengunci booking item dan memastikan jumlah peserta serta unit_number sesuai quantity. E-ticket mengambil nama dan email melalui FK attendee yang unik.
2. event_id dibawa pada booking item, attendee, e-ticket, dan check-in untuk FK komposit. check_ins menyimpan check-in sukses. Histori check-in menjaga assignment terkait tetap utuh. Aturan pencabutan penugasan perlu ditetapkan saat pengelolaan petugas dibuat.
3. Slug kategori, poster_alt, dan deleted_at mendukung filter, aksesibilitas, dan histori. Indeks event mencakup status, soft delete, tanggal, waktu, serta kategori. Service Event Stage 3 akan memvalidasi bahwa penyelenggara berperan organizer dan memenuhi aturan status akun.
4. Kolom STORED settled_booking_id menghasilkan booking_id bila status paid atau refunded dan NULL untuk percobaan lainnya. Indeks UNIQUE mencegah penyelesaian ganda dan mempertahankan histori setelah refund. Payment log mengklaim gateway_event_id setelah signature sah agar callback valid tetap bisa diproses setelah permintaan dengan signature tidak sah.
5. Katalog memuat event published yang belum berakhir dan belum dihapus secara lunak. Harga terendah berasal dari tiket aktif, tersedia, dan dalam jendela [sale_start, sale_end). Sesi lintas tengah malam memerlukan pemodelan lebih lanjut karena skema Stage 1 menyimpan satu tanggal dan end_time lebih besar dari start_time.

## Status dan konsistensi

| Entitas | Perpindahan yang direncanakan |
| --- | --- |
| Event | draft → published → archived. Aturan pembatalan dan publikasi ulang mengikuti Stage 3 |
| Booking | pending → paid, expired, atau cancelled. paid → refunded sesuai kebijakan. Batas bayar awal 15 menit |
| Pembayaran | pending → paid, failed, atau expired. paid → refunded. Percobaan baru memakai referensi berbeda |
| E-ticket | valid → used atau cancelled. Tiket valid diterbitkan setelah pembayaran terverifikasi. Keputusan refund setelah check-in masih terbuka |

Stok tersedia = quota − reserved_qty − sold_qty. Tipe unsigned dan CHECK menjaga konsistensi kuota. Stage 4 mengunci event, booking dan pembayaran yang terkait, lalu kategori tiket menurut ID. Service memeriksa periode dan kuota lalu menyimpan atau melepaskan stok secara atomik. Pembayaran terverifikasi memindahkan reserved_qty ke sold_qty dalam transaksi yang sama dengan perubahan status booking dan pembayaran. Percobaan ulang memeriksa referensi, nominal, dan histori perubahan.

Stage 5 menerbitkan tiket berdasarkan booking_attendee_id. Kode manual ET memiliki 128 bit acak. Payload QR diturunkan dari kode dengan SHA-256 dan prefiks versi. Kolom qr_token menyimpan digest SHA-256 payload. Kode manual merupakan kredensial masuk dan hanya ditampilkan pada portal customer pemilik. Kode pemberian akses, payload, dan data peserta dikecualikan dari audit aktivitas.

## Perubahan Stage 2

Migration 2026-12-03-000015 menambahkan users.session_version dan users.last_login_at. Nilai awal versi sesi adalah 0. Waktu login terakhir kosong sampai login berhasil. ERD dan jumlah tabel domain tetap sama. Aktivasi, perubahan peran, email, dan password meningkatkan versi sesi secara atomik. Seed Stage 1 tetap kompatibel dengan default kedua kolom.

Perubahan administratif mengunci baris peran admin sebelum mengunci pengguna. Pemeriksaan ulang aktor berjalan setelah memperoleh kunci, sehingga dua admin yang mencoba mencabut akses satu sama lain akan diproses secara serial. Aksi terhadap diri sendiri yang menonaktifkan atau menurunkan peran admin ditolak. Perubahan peran akun yang terikat event, penugasan, atau booking ditolak. Aktivasi dan deaktivasi mempertahankan referensi histori.

## Stage 3 — Event & Ticket Management

Stage 3 memakai 14 tabel domain dan 15 migrasi yang sudah ada. Kepemilikan event ditetapkan saat pembuatan dan slug event serta kategori dipertahankan saat pengeditan. Slug baru menggunakan nama dan sufiks acak agar event dengan nama sama memperoleh URL berbeda. Penghapusan draf tanpa booking memakai deleted_at, sehingga baris terkait tetap tersedia untuk histori. Event terbit dipertahankan lewat pengarsipan. Kategori bawaan dan kategori yang dirujuk event dipertahankan.

Mutasi event, tiket, dan penugasan mengunci baris event. Mutasi tiket membaca stok aktual dengan row lock. Kuota baru minimal sebesar reserved_qty ditambah sold_qty. Batas per pesanan positif dan maksimal sebesar kuota. Penjualan mengikuti rentang [sale_start, sale_end) WIB dengan deadline waktu mulai event. Harga dapat nol, dengan maksimal dua digit desimal dan 12 digit sebelum desimal. Perubahan harga hanya mengubah ticket_categories. Snapshot pada booking_items tetap tersimpan.

Tiket dapat dihapus pada draf jika belum memiliki reservasi, penjualan, atau referensi booking_items. Tiket yang perlu dipertahankan dapat dinonaktifkan. Penugasan baru memerlukan officer aktif dan pasangan event/officer unik. Penghapusan penugasan dengan check-in ditolak. Foreign key menjadi pengaman akhir saat ada transaksi yang menyisipkan histori secara bersamaan.

## Stage 4 — Booking & Payment Engine

Migration 2026-12-03-000016 menambah kolom secara maju pada db_tiketin dan db_tiketin_test. Jumlah tabel domain tetap 14. Relasi ERD dan constraint historis tetap berlaku.

| Tabel | Tambahan | Tujuan |
| --- | --- | --- |
| bookings | request_key, request_fingerprint, payment_provider, close_intent, UNIQUE(user_id, request_key) | Replay aman per customer, pemilihan provider yang persisten, dan pencatatan penutupan yang tertahan. |
| payments | provider, provider_state, external_transaction_id, checkout_url, reconciliation_reason, reconciled_at, generated active_booking_id, UNIQUE(active_booking_id), KEY(provider, payment_status, reconciled_at, id) | Pisahkan percobaan aktif dari histori, simpan bukti eksternal, dan dukung pemindaian rekonsiliasi. |

Record lama memakai provider legacy dengan atribut baru kosong. Unique aktif hanya mencakup percobaan pending selain legacy. Unique settlement yang sudah ada tetap mencegah settlement ganda. Race perubahan kuota dan reservasi diserialisasi oleh lock event. Stage 4 memblokir perubahan jadwal acara yang sudah memiliki booking pending atau paid sambil mengizinkan pengarsipan untuk menghentikan penjualan baru dengan histori yang tetap dapat diakses. [Skema terverifikasi](database/schema.sql) · [Audit dan penerimaan](TESTING.md#stage-4--booking--payment-engine)

## Stage 5 — Penerbitan dan check-in

Stage 5 tetap memakai 14 tabel domain dan 16 migrasi. e_tickets.booking_attendee_id, ticket_code, dan qr_token unik. FK komposit mempertahankan event yang sama untuk peserta, tiket, dan check-in. check_ins.e_ticket_id unik, dan pasangan event_id/officer_id harus merujuk penugasan.

PaymentService memindahkan stok, menyimpan pembayaran dan status paid, lalu memanggil TicketIssuance sebelum transaksi yang sama selesai. Kegagalan penerbitan ikut membatalkan perubahan tadi. Pengulangan settlement tidak menerbitkan tiket kedua. Perintah pemulihan memakai kunci event dan booking yang sama serta hanya menerbitkan peserta yang belum memiliki tiket.

Check-in mengunci sesi akun, event, penugasan, booking, pembayaran, dan tiket. Setelah memeriksa kelayakan, transaksi menambah check_ins, mengubah tiket ke used, dan menulis audit. Pemindaian berikutnya mengembalikan waktu check-in terdahulu kepada officer yang berwenang. Audit baca-saja memeriksa tiket yang belum terbit, relasi asal tiket, kecocokan digest, serta konsistensi status used dan riwayat masuk.

## Stage 6 — Agregasi Laporan

Tidak ada perubahan skema. Reporting menggabungkan booking dengan payments melalui unique index settled_booking_id untuk mendapatkan satu baris settlement kanonik. booking_items dan check_ins digunakan pada kelompok data terpisah agar banyak peserta, kategori, atau percobaan pembayaran tidak menggandakan nilai. Rentang DATETIME dibandingkan langsung dengan dua batas WIB. Halaman memakai limit dan offset setelah agregasi, sedangkan total dihitung di SQL untuk seluruh filter. MariaDB lokal memakai REPEATABLE READ sehingga baris dan total dapat dibaca dari snapshot yang sama.

Audit menambahkan pemeriksaan perkalian harga snapshot dan unit, kecocokan penyedia serta nominal gratis, dan rekonsiliasi antara nilai settlement dengan subtotal setelah biaya dan diskon. [Definisi metrik Stage 6](DEVELOPMENT.md#stage-6--reporting--dashboard-completion)
