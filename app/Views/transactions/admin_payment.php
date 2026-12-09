<?php
use App\Services\Rupiah;
use App\Services\TransactionRead as Labels;
?>
<?= $this->extend('layouts/management') ?>
<?= $this->section('content') ?>
<a href="<?= site_url('admin/payments') ?>">Daftar Pembayaran</a>
<h1 class="portal-heading mt-2">Detail Pembayaran</h1>
<?= $this->include('components/flash') ?>
<div class="portal-columns">
    <section class="portal-card checkout-stack">
        <h2><?= esc($payment['payment_reference']) ?></h2>
        <p><?= esc($payment['event_name']) ?> · <a href="<?= site_url('admin/bookings/' . $payment['booking_code']) ?>"><?= esc($payment['booking_code']) ?></a></p>
        <p><?= esc(Labels::PROVIDERS[$payment['provider']]) ?> · <?= esc(Labels::METHODS[$payment['payment_method']] ?? $payment['payment_method']) ?></p>
        <p>Nominal <?= esc(Rupiah::label($payment['amount'])) ?> · <?= esc(Labels::PAYMENT_STATES[$payment['payment_status']]) ?></p>
        <p>Dibuat <?= esc($payment['created_at']) ?> WIB<?php if ($payment['paid_at']) : ?><br>Terverifikasi <?= esc($payment['paid_at']) ?> WIB<?php endif ?></p>
        <?php if ($payment['provider_state']) : ?><p>Status penyedia <code><?= esc($payment['provider_state']) ?></code></p><?php endif ?>
        <?php if ($payment['reconciliation_reason']) : ?><p class="alert alert-warning mb-0">Perlu rekonsiliasi <code><?= esc($payment['reconciliation_reason']) ?></code></p><?php endif ?>
        <?php if ($payment['provider'] === 'midtrans') : ?><form method="post" action="<?= site_url("admin/payments/{$payment['id']}/refresh") ?>"><?= csrf_field() ?><button class="btn btn-brand">Verifikasi ke Midtrans</button></form><?php endif ?>
    </section>
    <section class="portal-card">
        <h2>Bukti Pemeriksaan</h2>
        <?php if (!$logs) : ?><p>Belum ada bukti pemeriksaan.</p><?php endif ?>
        <?php foreach ($logs as $row) : ?>
            <?php $evidence = json_decode($row['payload'], true) ?: []; ?>
            <p class="transaction-line"><span><?= esc($evidence['state'] ?? $evidence['reason'] ?? 'Pemeriksaan') ?><?php if (isset($evidence['amount'])) : ?><small class="d-block"><?= esc($evidence['amount']) ?> IDR</small><?php endif ?></span><span><?= esc($row['received_at']) ?> WIB</span></p>
        <?php endforeach ?>
    </section>
</div>
<?= $this->endSection() ?>
