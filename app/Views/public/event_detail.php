<?php
use App\Services\PosterStorage;
use App\Services\Rupiah;
use App\Services\TicketAvailability;
$sessionActor = (new \App\Services\Accounts())->actor();
$selectable = !$sessionActor || $sessionActor['role_name'] === 'customer';
$hasSale = in_array('on_sale', array_column($tickets, 'availability'), true);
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
            <h1 class="portal-heading"><?= esc($event['event_name']) ?></h1>
            <dl class="detail-facts">
                <dt>Jadwal</dt><dd><?= esc($formatter->format(new DateTimeImmutable($event['event_date']))) ?> · <?= esc(substr($event['start_time'], 0, 5) . '–' . substr($event['end_time'], 0, 5)) ?> WIB</dd>
                <dt>Lokasi</dt><dd><?= esc($event['venue']) ?><br><?= esc($event['address']) ?></dd>
                <dt>Penyelenggara</dt><dd><?= esc($event['organizer_name']) ?></dd>
            </dl>
        </section>
    </div>
    <div class="event-detail-layout mt-4">
        <section class="portal-card">
            <h2>Tentang Event</h2>
            <p class="event-description"><?= esc($event['description']) ?></p>
        </section>
        <section class="portal-card" id="pilih-tiket">
            <h2>Kategori Tiket</h2>
            <?= $this->include('components/flash') ?>
            <?php if (!$tickets) : ?><p>Belum ada kategori tiket aktif.</p><?php endif ?>
            <?php if ($selectable && $hasSale) : ?><form method="post" action="<?= site_url('checkout/select/' . $event['slug']) ?>" data-ticket-selection>
                <?= csrf_field() ?>
            <?php endif ?>
            <?php foreach ($tickets as $ticket) : ?>
                <article class="detail-ticket">
                    <h3><?= esc($ticket['ticket_name']) ?></h3>
                    <p><strong><?= esc(TicketAvailability::price($ticket['price'])) ?></strong> · <?= esc(TicketAvailability::LABELS[$ticket['availability']]) ?></p>
                    <p>Stok tersisa <?= (int) $ticket['remaining'] ?> · Maks. <?= (int) $ticket['max_per_order'] ?> per pesanan</p>
                    <small>Penjualan <?= esc(substr($ticket['sale_start'], 0, 16) . ' – ' . substr($ticket['sale_end'], 0, 16)) ?> WIB</small>
                    <?php if ($selectable && $ticket['availability'] === 'on_sale') : ?>
                        <div class="mt-2"><label class="form-label" for="quantity-<?= (int) $ticket['id'] ?>">Jumlah <?= esc($ticket['ticket_name']) ?></label>
                        <input class="form-control ticket-quantity" type="number" min="0" step="1" max="<?= min(50, (int) $ticket['remaining'], (int) $ticket['max_per_order']) ?>" value="0"
                            id="quantity-<?= (int) $ticket['id'] ?>" name="quantity[<?= (int) $ticket['id'] ?>]" data-price-cents="<?= Rupiah::cents($ticket['price']) ?>" required></div>
                    <?php endif ?>
                </article>
            <?php endforeach ?>
            <?php if ($selectable && $hasSale) : ?>
                <p class="transaction-line"><span>Perkiraan subtotal</span><output data-ticket-subtotal>Rp 0</output></p>
                <button class="btn btn-brand mt-2">Lanjut ke Checkout</button>
                </form>
            <?php elseif ($hasSale) : ?><p class="form-text mt-3">Checkout tersedia untuk akun pelanggan.</p>
            <?php endif ?>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
