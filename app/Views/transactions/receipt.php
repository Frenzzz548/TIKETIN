<?php
use App\Services\Rupiah;
use App\Services\TransactionRead as Labels;
?>
<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<div class="container py-4 transaction-receipt">
    <a href="<?= site_url('customer/bookings/' . $booking['booking_code']) ?>">Kembali ke Pemesanan</a>
    <h1 class="portal-heading mt-2">Bukti Transaksi</h1>
    <article class="portal-card">
        <p class="demo-payment mb-3"><?= match ($payment['provider']) { 'simulation' => 'BUKTI TRANSAKSI SIMULASI', 'midtrans' => 'TRANSAKSI SANDBOX — BUKAN PEMBAYARAN PRODUKSI', 'free' => 'PENYELESAIAN INTERNAL TIKET GRATIS', default => 'BUKTI PEMESANAN TIKETIN' } ?></p>
        <h2><?= esc($booking['event_name']) ?></h2>
        <dl><dt>Kode pemesanan</dt><dd><?= esc($booking['booking_code']) ?></dd><dt>Referensi pembayaran</dt><dd><?= esc($payment['payment_reference']) ?></dd>
            <dt>Penyedia dan metode</dt><dd><?= esc(Labels::PROVIDERS[$payment['provider']] . ' · ' . (Labels::METHODS[$payment['payment_method']] ?? $payment['payment_method'])) ?></dd>
            <dt>Status dan waktu</dt><dd>Terverifikasi · <?= esc($payment['paid_at']) ?> WIB</dd>
        </dl>
        <?php foreach ($items as $item) : ?><p class="transaction-line"><span><?= (int) $item['quantity'] ?> × <?= esc($item['ticket_name']) ?> · <?= esc(Rupiah::label($item['unit_price'])) ?></span><strong><?= esc(Rupiah::label($item['subtotal'])) ?></strong></p><?php endforeach ?>
        <p class="transaction-line checkout-total"><span>Total</span><strong><?= esc(Rupiah::label($payment['amount'])) ?></strong></p>
        <button type="button" class="btn btn-outline-brand mt-3" data-print-receipt>Cetak Bukti</button>
        <a class="btn btn-brand mt-3" href="<?= site_url('customer/tickets') . '?' . http_build_query(['booking' => $booking['booking_code']]) ?>">Lihat E-Ticket</a>
    </article>
</div>
<?= $this->endSection() ?>
