<?php
use App\Services\PosterStorage;
use App\Services\Rupiah;

[$poster, , , $alt] = PosterStorage::presentation($event);
?>
<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container py-4">
    <a href="<?= site_url('events/' . $event['slug']) ?>#pilih-tiket">Kembali ke Pilih Tiket</a>
    <h1 class="portal-heading mt-2">Checkout</h1>
    <ol class="checkout-steps"><li>Pilih Tiket</li><li aria-current="step">Data Peserta</li><li>Pembayaran</li></ol>
    <?= $this->include('components/flash') ?>
    <form method="post" action="<?= site_url('customer/bookings') ?>" class="checkout-layout" data-booking-form>
        <?= csrf_field() ?>
        <input type="hidden" name="checkout_key" value="<?= esc($key, 'attr') ?>">
        <div class="checkout-stack">
            <section class="portal-card event-checkout-summary">
                <img src="<?= esc($poster, 'attr') ?>" alt="<?= esc($alt, 'attr') ?>" width="128" height="82">
                <div><h2><?= esc($event['event_name']) ?></h2><p><?= esc($event['event_date'] . ' · ' . substr($event['start_time'], 0, 5)) ?> WIB</p><p><?= esc($event['venue']) ?></p></div>
            </section>
            <section class="portal-card">
                <h2>Data Pemesan</h2>
                <p><strong><?= esc($actor['name']) ?></strong> · <?= esc($actor['email']) ?></p>
                <?php if ($actor['phone']) : ?><p><?= esc($actor['phone']) ?></p><?php endif ?>
            </section>
            <section class="portal-card">
                <h2>Data Peserta</h2>
                <button type="button" class="btn btn-outline-brand mb-2" data-copy-buyer data-name="<?= esc($actor['name'], 'attr') ?>" data-email="<?= esc($actor['email'], 'attr') ?>">Isi peserta pertama dengan data pemesan</button>
                <?php foreach ($quote['items'] as $item) : ?>
                    <?php for ($unit = 0; $unit < $item['quantity']; $unit++) : ?>
                        <?php $field = 'attendees[' . $item['id'] . '][' . $unit . ']'; $id = $item['id'] . '-' . $unit; ?>
                        <fieldset class="participant-group">
                            <legend><?= esc($item['ticket_name']) ?> · Peserta <?= $unit + 1 ?></legend>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label" for="<?= $id ?>-name">Nama lengkap</label><input type="text" class="form-control" id="<?= $id ?>-name" name="<?= $field ?>[name]" maxlength="120" required data-participant-name></div>
                                <div class="col-md-6"><label class="form-label" for="<?= $id ?>-email">Email (opsional)</label><input type="email" class="form-control" id="<?= $id ?>-email" name="<?= $field ?>[email]" maxlength="254" data-participant-email></div>
                            </div>
                        </fieldset>
                    <?php endfor ?>
                <?php endforeach ?>
            </section>
        </div>
        <aside class="portal-card">
            <h2>Ringkasan Pesanan</h2>
            <?php foreach ($quote['items'] as $item) : ?>
                <p class="transaction-line"><span><?= (int) $item['quantity'] ?> × <?= esc($item['ticket_name']) ?><small class="d-block"><?= esc(Rupiah::label($item['price'])) ?> per tiket</small></span><strong><?= esc(Rupiah::label($item['line_total'])) ?></strong></p>
            <?php endforeach ?>
            <p class="transaction-line"><span>Subtotal</span><span><?= esc(Rupiah::label($quote['total'])) ?></span></p>
            <p class="transaction-line"><span>Biaya admin</span><span>Rp 0</span></p>
            <p class="transaction-line"><span>Diskon</span><span>Rp 0</span></p>
            <p class="transaction-line checkout-total"><span>Total</span><strong><?= esc(Rupiah::label($quote['total'])) ?></strong></p>
            <p class="form-text mb-3">Reservasi berlaku hingga <?= (int) config('Tiketin')->bookingExpiryMinutes ?> menit, atau lebih singkat jika penjualan ditutup. Batas dipastikan saat pemesanan dibuat.</p>
            <button class="btn btn-brand w-100">Konfirmasi Pemesanan</button>
        </aside>
    </form>
</div>
<?= $this->endSection() ?>
