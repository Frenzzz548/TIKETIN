<?php
use App\Services\PosterStorage;
use App\Services\TicketAvailability;
[$src, $small, $fallback, $alt] = PosterStorage::presentation($event);
$formatter = new IntlDateFormatter('id_ID', IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'Asia/Jakarta', IntlDateFormatter::GREGORIAN, 'EEEE, d MMM yyyy');
?>
<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container py-4">
    <nav aria-label="Breadcrumb" class="mb-3"><a href="<?= site_url('events') ?>">Event</a> / <span aria-current="page"><?= esc($event['category_name']) ?></span></nav>
    <div class="event-detail-layout">
        <figure class="detail-poster">
            <img src="<?= esc($src, 'attr') ?>" data-fallback="<?= esc($fallback, 'attr') ?>" alt="<?= esc($alt, 'attr') ?>" width="768" height="432">
        </figure>
        <section>
            <p class="event-category"><?= esc($event['category_name']) ?></p>
            <h1 class="detail-heading"><?= esc($event['event_name']) ?></h1>
            <dl class="detail-facts">
                <dt>Jadwal</dt><dd><?= esc($formatter->format(new DateTimeImmutable($event['event_date']))) ?> · <?= esc(substr($event['start_time'], 0, 5) . '–' . substr($event['end_time'], 0, 5)) ?> WIB</dd>
                <dt>Lokasi</dt><dd><?= esc($event['venue']) ?><br><?= esc($event['address']) ?></dd>
                <dt>Penyelenggara</dt><dd><?= esc($event['organizer_name']) ?></dd>
            </dl>
        </section>
    </div>
    <div class="event-detail-layout mt-4">
        <section class="detail-card">
            <h2>Tentang Event</h2>
            <p class="event-description"><?= esc($event['description']) ?></p>
        </section>
        <section class="detail-card" id="pilih-tiket">
            <h2>Kategori Tiket</h2>
            <?php if (!$tickets) : ?><p>Belum ada kategori tiket aktif.</p><?php endif ?>
            <?php foreach ($tickets as $ticket) : ?>
                <article class="detail-ticket">
                    <h3><?= esc($ticket['ticket_name']) ?></h3>
                    <p><strong><?= esc(TicketAvailability::price($ticket['price'])) ?></strong> · <?= esc(TicketAvailability::LABELS[$ticket['availability']]) ?></p>
                    <p>Stok tersisa <?= (int) $ticket['remaining'] ?> · Maks. <?= (int) $ticket['max_per_order'] ?> per pesanan</p>
                    <small>Penjualan <?= esc(substr($ticket['sale_start'], 0, 16) . ' – ' . substr($ticket['sale_end'], 0, 16)) ?> WIB</small>
                </article>
            <?php endforeach ?>
            <p class="form-text mt-3">Informasi tiket ditampilkan sebagai contoh katalog.</p>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
