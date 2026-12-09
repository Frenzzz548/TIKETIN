<?php
use App\Services\PosterStorage;
use App\Services\TicketRead;
?>
<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container py-4">
    <h1 class="portal-heading">Tiket Saya</h1>
    <form class="d-flex flex-wrap align-items-end gap-2 mb-4" method="get" action="<?= site_url('customer/tickets') ?>">
        <?php if ($bookingCode !== '') : ?><input type="hidden" name="booking" value="<?= esc($bookingCode, 'attr') ?>"><?php endif ?>
        <div><label class="form-label" for="ticket-search">Cari event atau peserta</label>
            <input id="ticket-search" name="q" class="form-control" maxlength="100" value="<?= esc($search, 'attr') ?>"></div>
        <button class="btn btn-outline-brand">Cari Tiket</button>
        <?php if ($bookingCode !== '' || $search !== '') : ?><a class="btn btn-outline-brand" href="<?= site_url('customer/tickets') ?>">Semua Tiket</a><?php endif ?>
    </form>
    <?php if ($bookingCode !== '') : ?><p>Pemesanan <?= esc($bookingCode) ?></p><?php endif ?>
    <?php if (!$rows) : ?>
        <div class="portal-card"><p>Belum ada tiket yang cocok. Tiket terbit setelah pembayaran terverifikasi.</p>
            <a href="<?= site_url('customer/bookings') ?>">Lihat Pemesanan</a></div>
    <?php endif ?>
    <div class="row g-3">
        <?php foreach ($rows as $ticket) : ?>
            <?php [$image, $thumb, $fallback] = PosterStorage::presentation($ticket, true); ?>
            <div class="col-sm-6 col-lg-4">
                <article class="portal-card h-100">
                    <img class="w-100 rounded mb-3" src="<?= esc($thumb ?? $image, 'attr') ?>" data-fallback="<?= esc($fallback, 'attr') ?>" alt="" width="384" height="216" style="aspect-ratio:16/9;height:auto;object-fit:cover" loading="lazy">
                    <h2><?= esc($ticket['event_name']) ?></h2>
                    <p><?= esc($ticket['event_date'] . ' · ' . substr($ticket['start_time'], 0, 5) . ' WIB') ?><br><?= esc($ticket['venue']) ?></p>
                    <p><?= esc($ticket['attendee_name'] . ' · ' . $ticket['ticket_name']) ?><br><small class="font-monospace"><?= esc($ticket['ticket_code']) ?></small></p>
                    <p class="status-label"><?= esc(TicketRead::LABELS[TicketRead::state($ticket)]) ?></p>
                    <p><a href="<?= site_url('customer/tickets/' . (int) $ticket['id']) ?>" aria-label="<?= esc('Buka tiket untuk ' . $ticket['attendee_name'], 'attr') ?>">Buka E-Ticket</a></p>
                </article>
            </div>
        <?php endforeach ?>
    </div>
    <?= view('components/event_pagination', ['path' => 'customer/tickets', 'total' => $total, 'page' => $page, 'params' => ['q' => $search, 'booking' => $bookingCode]]) ?>
</div>
<?= $this->endSection() ?>
