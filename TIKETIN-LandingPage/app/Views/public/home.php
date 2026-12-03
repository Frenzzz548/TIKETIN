<?php
$themes = ['seminar-workshop', 'konser-pertunjukan', 'pendidikan', 'festival-pameran', 'komunitas'];
$dateFormat = new IntlDateFormatter('id_ID', IntlDateFormatter::NONE, IntlDateFormatter::NONE,
    config('App')->appTimezone, IntlDateFormatter::GREGORIAN, 'EEE, d MMM yyyy · HH.mm');
$allEvents = site_url('events') . '#event';
$filterParams = ['q' => $search, 'kategori' => $selected, 'sort' => $sort, 'upcoming' => $upcoming ? '1' : ''];
$steps = [
    ['cari-event', 'Cari Event', 'Gunakan pencarian atau pilih kategori yang kamu minati.'],
    ['pilih-tiket', 'Pilih Tiket', 'Tentukan jenis tiket dan jumlah peserta.'],
    ['pembayaran', 'Lakukan Pembayaran', 'Selesaikan pembayaran sebelum batas waktu pemesanan.'],
    ['e-ticket', 'Terima E-Ticket', 'Tunjukkan kode QR pada e-ticket saat tiba di lokasi.'],
];
?>
<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<?php if (!$catalog) : ?>
<section class="hero" aria-labelledby="judul-utama">
    <div class="container hero-inner">
        <div class="hero-copy">
            <p class="hero-kicker">Jelajahi Event Jawa Timur</p>
            <h1 id="judul-utama">Temukan, Pesan, dan Nikmati <em>Event Favoritmu.</em></h1>
            <p class="hero-lead">Dari konser malam hingga workshop akhir pekan. Temukan event yang cocok untukmu di Surabaya dan sekitarnya.</p>
            <div class="hero-actions">
                <a class="btn btn-brand" href="#event">Jelajahi Event <img src="<?= base_url('assets/vendor/arrow-right.svg') ?>" alt="" width="17" height="17"></a>
                <a class="btn btn-hero-secondary" href="#cara-beli">Cara Beli Tiket</a>
            </div>
        </div>
    </div>
    <picture class="hero-picture">
        <source media="(max-width: 767px)" srcset="<?= base_url('assets/images/hero/tiketin-hero-mobile.webp') ?>" width="780" height="508">
        <img src="<?= base_url('assets/images/hero/tiketin-hero.webp') ?>" width="1680" height="700" fetchpriority="high"
            alt="Pengunjung menunjukkan contoh e-ticket TIKETIN di ponsel dengan latar konser, konferensi, dan festival.">
    </picture>
</section>
<?php endif ?>

<section class="discovery<?= $catalog ? ' catalog-discovery' : '' ?>" id="event" aria-labelledby="judul-event">
    <div class="container">
        <form class="search-panel" id="pencarian" role="search" aria-label="Cari event" method="get" action="<?= site_url('events') ?>#event">
            <div class="search-field">
                <img src="<?= base_url('assets/vendor/search.svg') ?>" alt="" width="20" height="20">
                <div>
                    <label for="q">Mau ke event apa?</label>
                    <input id="q" name="q" type="search" maxlength="100" value="<?= esc($search, 'attr') ?>"
                        placeholder="Cari nama event, venue, atau kota">
                </div>
            </div>
            <?php if ($selected !== '') : ?>
                <input type="hidden" name="kategori" value="<?= esc($selected, 'attr') ?>">
            <?php endif ?>
            <?php if ($sort !== 'date') : ?><input type="hidden" name="sort" value="<?= esc($sort, 'attr') ?>"><?php endif ?>
            <?php if ($upcoming) : ?><input type="hidden" name="upcoming" value="1"><?php endif ?>
            <button type="submit" class="btn btn-brand">Cari Event</button>
        </form>
        <?php if ($catalog) : ?>
            <form class="catalog-filters" method="get" action="<?= site_url('events') ?>#event">
                <input type="hidden" name="q" value="<?= esc($search, 'attr') ?>">
                <input type="hidden" name="kategori" value="<?= esc($selected, 'attr') ?>">
                <div><label for="sort" class="form-label">Urutkan</label><select name="sort" id="sort" class="form-select">
                    <?php foreach (['date'=>'Jadwal terdekat','recent'=>'Baru ditambahkan','price-low'=>'Harga terendah','price-high'=>'Harga tertinggi'] as $value => $label) : ?>
                        <option value="<?= $value ?>" <?= $sort === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach ?>
                </select></div>
                <label class="catalog-check"><input type="checkbox" name="upcoming" value="1" <?= $upcoming ? 'checked' : '' ?>> Belum dimulai</label>
                <button class="btn btn-outline-brand">Terapkan</button>
            </form>
        <?php endif ?>

        <div class="discovery-heading">
            <div>
                <h2 id="judul-event"><?= $search !== '' ? 'Hasil Pencarian' : ($catalog ? 'Katalog Event' : 'Event Mendatang') ?></h2>
                <p><?= $search === '' ? 'Jelajahi event di Surabaya dan sekitarnya.' : 'Menampilkan hasil untuk “' . esc($search) . '”.' ?></p>
                <?php if ($catalog) : ?><p><?= (int) $total ?> event</p><?php endif ?>
            </div>
            <?php if ($search !== '' || $selected !== '' || $sort !== 'date' || $upcoming) : ?>
                <a class="reset-link" href="<?= esc($allEvents, 'attr') ?>">Atur ulang filter</a>
            <?php endif ?>
        </div>
        <nav class="category-list" id="kategori" aria-label="Filter kategori event">
            <?php
            $filters = array_merge([['slug' => '', 'category_name' => 'Semua Event']], $categories);
            foreach ($filters as $category) :
                $slug = $category['slug'];
                $icon = in_array($slug, $themes, true) ? $slug : 'all';
                $params = array_filter(array_replace($filterParams, ['kategori' => $slug]), static fn ($value) => $value !== '');
                $href = site_url('events') . ($params ? '?' . http_build_query($params) : '') . '#event';
                ?>
                <a class="category-link<?= $slug === $selected ? ' is-current' : '' ?>" href="<?= esc($href, 'attr') ?>"
                    <?= $slug === $selected ? 'aria-current="true"' : '' ?>>
                    <img src="<?= base_url('assets/images/categories/' . $icon . '.svg') ?>" width="20" height="20" alt="">
                    <?= esc($category['category_name']) ?>
                </a>
            <?php endforeach ?>
        </nav>

        <?php if ($events === []) : ?>
            <?= view('components/empty_state', [
                'heading' => 'Event tidak ditemukan',
                'message' => 'Coba kata kunci lain atau pilih kategori yang berbeda.',
                'resetUrl' => $allEvents,
            ]) ?>
        <?php else : ?>
            <div class="event-grid">
                <?php foreach ($events as $event) : ?>
                    <?= view('components/event_card', [
                        'event' => $event,
                        'dateFormat' => $dateFormat,
                        'theme' => in_array($event['category_slug'], $themes, true) ? $event['category_slug'] : 'all',
                    ]) ?>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        <?= view('components/event_pagination', ['path' => 'events', 'params' => $filterParams, 'total' => $total, 'page' => $page, 'anchor' => '#event']) ?>
        <p class="demo-note">Katalog ini memuat event contoh untuk demonstrasi TIKETIN.</p>
    </div>
</section>

<?php if (!$catalog) : ?>
<section class="benefits section-padding" aria-labelledby="judul-manfaat">
    <div class="container">
        <h2 id="judul-manfaat">Dari menemukan event hingga tiba di lokasi</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <img src="<?= base_url('assets/images/categories/all.svg') ?>" width="28" height="28" loading="lazy" alt="">
                <h3>Pencarian event praktis</h3>
                <p>Cari event berdasarkan nama, lokasi, atau kategori dalam satu katalog.</p>
            </div>
            <div class="col-md-4">
                <img src="<?= base_url('assets/images/branding/favicon.svg') ?>" width="30" height="30" loading="lazy" alt="">
                <h3>Pemesanan online</h3>
                <p>Lihat harga dan ketersediaan tiket sebelum pemesanan tersedia.</p>
            </div>
            <div class="col-md-4">
                <img src="<?= base_url('assets/vendor/check2-circle.svg') ?>" width="26" height="26" loading="lazy" alt="">
                <h3>E-ticket dengan kode QR</h3>
                <p>Direncanakan untuk memudahkan validasi tiket di pintu masuk event.</p>
            </div>
        </div>
    </div>
</section>

<section class="how-to section-padding" id="cara-beli" aria-labelledby="judul-cara-beli">
    <div class="container">
        <h2 id="judul-cara-beli">Cara Beli Tiket</h2>
        <p class="section-lead">Ilustrasi ini menjelaskan rencana alur pembelian. Edisi ini menyediakan penelusuran katalog dan informasi tiket.</p>
        <ol class="row g-3 list-unstyled">
            <?php foreach ($steps as $index => [$image, $heading, $description]) : ?>
                <li class="col-sm-6 col-lg-3">
                    <div class="workflow-step">
                        <img src="<?= base_url('assets/images/illustrations/' . $image . '.svg') ?>" width="126" height="76" alt="" loading="lazy" decoding="async">
                        <h3><?= $index + 1 ?>. <?= esc($heading) ?></h3>
                        <p><?= esc($description) ?></p>
                    </div>
                </li>
            <?php endforeach ?>
        </ol>
    </div>
</section>

<section class="help section-padding" id="bantuan" aria-labelledby="judul-bantuan">
    <div class="container">
        <div class="row gy-3">
            <div class="col-lg-4">
                <h2 id="judul-bantuan">Bantuan</h2>
                <p class="section-lead">Informasi tentang katalog TIKETIN.</p>
            </div>
            <div class="col-lg-8">
                <details>
                    <summary>Apakah saya sudah bisa membeli tiket?</summary>
                    <p>Pembelian tiket belum tersedia pada edisi tugas ini. Kamu dapat mencari acara dan melihat kategori, harga, serta ketersediaan tiket.</p>
                </details>
                <details>
                    <summary>Apakah jadwal event di katalog ini sudah dikonfirmasi?</summary>
                    <p>Seluruh event di katalog ini adalah contoh fiktif untuk demonstrasi proyek TIKETIN.</p>
                </details>
            </div>
        </div>
    </div>
</section>
<?php endif ?>
<?= $this->endSection() ?>
