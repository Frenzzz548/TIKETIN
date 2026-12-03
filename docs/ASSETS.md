# Aset visual Stage 1

Stage 2 menggunakan kembali logo dan foto konser Gema Panggung Surabaya untuk halaman masuk dan daftar. Portal berbagi aset visual, font, dan token Stage 1.

Stage 3 menggunakan poster dan fallback Stage 1. Poster unggahan JPEG, PNG, dan WebP dicek melalui extension, MIME, header dimensi, dan decode GD. Hasil encode WebP memakai nama acak server dan disimpan di writable/uploads/posters. Batas default adalah 5 MiB, sisi 64–4096 piksel, dan 12 megapiksel. Encode ulang melepas metadata dan membatasi sisi terpanjang ke 1440 px. Orientasi JPEG disesuaikan ketika ekstensi EXIF tersedia. Portal memakai thumbnail WebP 384 px untuk poster yang lebih lebar dari 384 px. Thumbnail memiliki aturan akses yang sama dengan poster utama. Penggantian menjaga file lama sampai data baru tersimpan, lalu membersihkan kedua versi file yang sudah tidak dirujuk. Poster unggahan dan file runtime dikecualikan dari Git.

Aset lokal berada di public/assets/images. ImageGen terintegrasi membuat satu komposisi hero dan sepuluh foto poster fiktif pada 3 Desember 2026. PNG hasil generasi dikonversi dengan PHP GD ke WebP dan dipotong sesuai rasio layout. Logo, favicon, ikon kategori, ilustrasi langkah, dan gambar cadangan dibuat sebagai SVG orisinal untuk proyek ini.

| Direktori | Isi dan pemakaian | Asal dan atribusi |
| --- | --- | --- |
| branding | Logo TIKETIN untuk navbar, versi putih untuk footer, dan favicon | SVG orisinal. Tanpa aset pihak ketiga |
| hero | tiketin-hero.webp 1680×700 (104 kB), tiketin-hero-mobile.webp 780×508 (61 kB) | ImageGen. Subjek, komposisi event, dan tiket adalah ilustrasi fiktif. Tanpa foto stok, logo pihak ketiga, atau kredit fotografer |
| events | Sepuluh gambar poster, masing-masing berukuran 768×432 dan 384×216 | ImageGen. Setiap slug memakai generasi terpisah |
| categories | Enam SVG, satu untuk Semua Event dan masing-masing lima kategori | SVG orisinal |
| illustrations | Empat SVG untuk Cari Event, Pilih Tiket, Lakukan Pembayaran, dan Terima E-Ticket | SVG orisinal |
| placeholders | Enam cadangan SVG berasio 16:9 dengan warna dan ikon sesuai kategori | SVG orisinal |

Poster utama ditautkan melalui events.poster. Kolom poster_alt berisi deskripsi foto berbahasa Indonesia. Browser menggunakan srcset, lazy loading, serta dimensi eksplisit. Poster 384 px berukuran 12–32 kB. Versi 768 px berukuran 33–103 kB. Hero memakai picture dengan crop terpisah untuk lebar sampai 767 px dan fetchpriority high. Server memeriksa path poster lokal. JavaScript memuat SVG kategori jika request poster gagal. Ikon dan ilustrasi yang didampingi teks memakai alt kosong. QR pada layar hero dan ilustrasi adalah motif visual.

## Prompt ImageGen yang digunakan

**Hero**

> Photorealistic event platform hero photographed for an Indonesian audience, ultra-wide composition approximately 2.4:1. Solid deep navy #0c2345 on LEFT 43 percent with subtle smooth transition and no objects there, reserved for website copy. On the right, upbeat young adult Indonesian woman in a blue denim jacket and white tee, waist-up, showing an upright smartphone to the camera. On its screen a credible clean white fictional digital pass with the exact title TIKETIN and decorative QR-like squares. Keep the full face and phone legible in the right central third for mobile reframing. Behind her, professionally layered rectangular photographic glimpses of a blue-live-concert crowd, business conference in an auditorium, and a warmly lit Indonesian outdoor festival, restrained amber, premium editorial campaign lighting. Deep navy throughout at edges, brighter on the right. No text outside the phone, no navigation, no headline, no CTA, no watermark, no logos other than TIKETIN on screen.

**Poster**

> Generate one landscape 3:2 photographic poster artwork for a fictional TIKETIN event. Subject and art direction: [brief]. Compose the key subject within the central 75% so a 2:1 website card crop still works. Full bleed realistic high quality photograph. No text, no typography, no actual commercial marks, no watermarks, no dates, no prices, no venues printed in the art.

| Slug dan nama file WebP | [brief] untuk generasi terpisah |
| --- | --- |
| gema-panggung-surabaya | wide-angle concert audience at an indie rock show in Surabaya, silhouettes of raised hands, guitarist silhouettes and intense cobalt spotlights with tiny amber highlights. Grainy live music photography with a compelling central stage |
| forum-kreator-digital | business conference photographed across the front of a contemporary Surabaya auditorium, a Southeast Asian speaker gesturing toward a plain blue stage screen, audience in foreground, clean premium corporate editorial |
| pasar-rasa-jatim | outdoor East Java street food festival at dusk, amber string lights, a row of white canopies and Indonesian visitors at food stalls, appetizing visible skewers and steam, layered candid travel photography |
| kelas-sains-cilik | bright documentary photograph of an Indonesian child and lab facilitator looking at a colorful hands-on science experiment with beakers in a classroom, blue aprons, soft daylight, focus on the experiment and expressions |
| temu-sepeda-kota | Indonesian urban cycling group with helmets and colorful jerseys cruising through a leafy Surabaya street at early sunrise, warm sunlight, broad candid documentary composition, realistic bikes |
| malam-jazz-darmo | intimate Indonesian jazz performance, saxophonist and double bassist in an atmospheric dark small venue with a warm copper spotlight and wood paneling, elegant low-light editorial photo |
| lokakarya-foto-jalanan | Indonesian adult photographer framing an old-town Surabaya alley with a camera, textured historic buildings, soft overcast light, layered street-photography perspective |
| pameran-rupa-pesisir | contemporary Indonesian art exhibition in a bright gallery, textile and abstract ocean-inspired artworks, one or two visitors looking at the installation, cream walls and blue textiles, art magazine photography |
| jelajah-karier-kampus | career education fair at an Indonesian campus, young adult students chatting with an exhibitor amid busy stands, bright natural light and green campus views, practical editorial photography |
| temu-baca-taman | outdoor Indonesian community book club, book-holding adult readers in a Surabaya park in dappled late afternoon light, relaxed candid scene with picnic blanket and trees, warm editorial photography |

## Dependensi visual pihak ketiga

- Bootstrap 5.3.8 dan tujuh SVG Bootstrap Icons 1.13.2 dimuat dari public/assets/vendor. Lisensi MIT dipertahankan di bootstrap-LICENSE.txt dan bootstrap-icons-LICENSE.txt. [Bootstrap 5.3.8](https://getbootstrap.com/docs/5.3/getting-started/download/), [Bootstrap Icons](https://icons.getbootstrap.com/usage/).
- Inter Variable, subset Latin, berasal dari paket @fontsource-variable/inter 5.2.8. Lisensi SIL Open Font License 1.1 dipertahankan di inter-OFL.txt. [Inter](https://rsms.me/inter/).
- Referensi dosen disimpan sebagai bahan desain di references/Referensi_Landing_Page.png. Struktur navigasi, hero, kategori, dan prioritas informasi kartu menginspirasi layout HTML. Aset yang disajikan ke browser dibuat untuk TIKETIN.
