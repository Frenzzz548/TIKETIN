<?php
use App\Services\TicketRead;
$state = TicketRead::state($ticket);
$base = site_url('customer/tickets/' . (int) $ticket['id']);
?>
<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container py-4">
    <a href="<?= site_url('customer/tickets') ?>">Kembali ke Tiket Saya</a>
    <h1 class="portal-heading mt-2">E-Ticket</h1>
    <div class="checkout-layout">
        <article class="portal-card">
            <h2><?= esc($ticket['event_name']) ?></h2>
            <dl>
                <dt>Jadwal</dt><dd><?= esc($ticket['event_date'] . ' · ' . substr($ticket['start_time'], 0, 5) . ' WIB') ?></dd>
                <dt>Lokasi</dt><dd><?= esc($ticket['venue']) ?><br><?= esc($ticket['address']) ?></dd>
                <dt>Peserta</dt><dd><?= esc($ticket['attendee_name']) ?></dd>
                <dt>Kategori</dt><dd><?= esc($ticket['ticket_name']) ?></dd>
                <dt>Kode tiket</dt><dd class="font-monospace text-break"><?= esc($ticket['ticket_code']) ?></dd>
                <dt>Status</dt><dd><?= esc(TicketRead::LABELS[$state]) ?><?php if ($ticket['checkin_time']) : ?> · <?= esc($ticket['checkin_time']) ?> WIB<?php endif ?></dd>
            </dl>
            <a class="btn btn-brand" href="<?= $base ?>/pdf">Unduh PDF</a>
            <a class="btn btn-outline-brand" href="<?= site_url('customer/bookings/' . $ticket['booking_code']) ?>">Lihat Pemesanan</a>
        </article>
        <?php if ($state === 'valid') : ?>
            <section class="portal-card text-center">
                <h2>QR Check-in</h2>
                <img class="img-fluid" src="<?= $base ?>/qr" width="280" height="280" alt="QR untuk check-in tiket ini">
                <p>Tunjukkan QR atau kode tiket kepada petugas. Satu tiket berlaku untuk satu kali masuk.</p>
            </section>
        <?php endif ?>
    </div>
</div>
<?= $this->endSection() ?>
