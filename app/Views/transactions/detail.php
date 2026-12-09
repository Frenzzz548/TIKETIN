<?php
use App\Services\Rupiah;
use App\Services\TransactionRead as Labels;
use App\Services\Payments\MidtransSandboxPaymentProvider;
$customer = $actor['role_name'] === 'customer';
$base = site_url($actor['role_name'] . '/bookings/' . $booking['booking_code']);
$pending = array_values(array_filter($attempts, static fn ($attempt) => $attempt['payment_status'] === 'pending'))[0] ?? null;
$mode = $booking['payment_provider'];
$exception = (bool) array_filter($attempts, static fn ($attempt) => $attempt['reconciliation_reason'] !== null);
$config = config('Payment');
$enabled = match ($mode) {
    'simulation' => $config->simulationAvailable(), 'midtrans' => $config->sandboxAvailable(), default => false,
};
?>
<?= $this->extend($customer ? 'layouts/public' : 'layouts/management') ?>
<?= $this->section('content') ?>
<div class="<?= $customer ? 'container py-4' : '' ?>">
    <a href="<?= site_url($actor['role_name'] . '/bookings') ?>">Daftar Pemesanan</a>
    <h1 class="portal-heading mt-2"><?= esc($title) ?></h1>
    <?= $this->include('components/flash') ?>
    <?php if ($paymentPage && $mode === 'simulation') : ?><p class="demo-payment mb-3">Simulasi Pembayaran — Tidak Melibatkan Uang Asli</p><?php endif ?>
    <?php if ($paymentPage && $mode === 'midtrans') : ?><p class="demo-payment mb-3">Transaksi Sandbox — Bukan Pembayaran Produksi</p><?php endif ?>
    <div class="checkout-layout">
        <div class="checkout-stack">
            <section class="portal-card">
                <p class="text-secondary"><?= esc($booking['booking_code']) ?></p>
                <h2><?= esc($booking['event_name']) ?></h2>
                <p><?= esc($booking['event_date'] . ' · ' . substr($booking['start_time'], 0, 5)) ?> WIB · <?= esc($booking['venue']) ?></p>
            </section>
            <?php if (!$paymentPage) : ?>
                <section class="portal-card"><h2>Rincian Tiket</h2>
                    <?php foreach ($items as $item) : ?>
                        <p class="transaction-line"><span><?= (int) $item['quantity'] ?> × <?= esc($item['ticket_name']) ?> · <?= esc(Rupiah::label($item['unit_price'])) ?></span><strong><?= esc(Rupiah::label($item['subtotal'])) ?></strong></p>
                    <?php endforeach ?>
                    <h2 class="mt-3">Peserta</h2>
                    <?php foreach ($participants as $participant) : ?>
                        <p class="transaction-line"><span><?= esc($participant['attendee_name']) ?><?php if (!empty($participant['attendee_email'])) : ?><small class="d-block"><?= esc($participant['attendee_email']) ?></small><?php endif ?></span> <span><?= esc($participant['ticket_name']) ?> #<?= (int) $participant['unit_number'] ?></span></p>
                    <?php endforeach ?>
                </section>
            <?php endif ?>
            <section class="portal-card"><h2>Riwayat Percobaan</h2>
                <?php if (!$attempts) : ?><p>Belum ada percobaan pembayaran.</p><?php endif ?>
                <?php foreach ($attempts as $attempt) : ?>
                    <div class="transaction-line">
                        <div><?php if ($actor['role_name'] === 'admin') : ?><a href="<?= site_url('admin/payments/' . (int) $attempt['id']) ?>"><?= esc($attempt['payment_reference']) ?></a><?php else : ?><?= esc($attempt['payment_reference']) ?><?php endif ?>
                        <small class="d-block"><?= esc(Labels::PROVIDERS[$attempt['provider']]) ?> · <?= esc(Labels::METHODS[$attempt['payment_method']] ?? $attempt['payment_method']) ?></small></div>
                        <span><?= esc(Labels::PAYMENT_STATES[$attempt['payment_status']]) ?></span>
                    </div>
                <?php endforeach ?>
            </section>
        </div>
        <aside class="portal-card checkout-stack">
            <div><p class="text-secondary">Total pemesanan</p><strong class="checkout-total"><?= esc(Rupiah::label($booking['total_amount'])) ?></strong></div>
            <p><strong><?= esc(Labels::BOOKING_STATES[$booking['status']]) ?></strong><br>Batas pembayaran <?= esc($booking['expired_at']) ?> WIB</p>
            <?php if ($booking['status'] === 'pending') : ?>
                <?php if ($open && $customer) : ?><p data-countdown="<?= (new DateTimeImmutable($booking['expired_at'], new DateTimeZone('Asia/Jakarta')))->getTimestamp() - $now ?>" aria-label="Sisa waktu pembayaran"></p><?php endif ?>
                <?php if ($booking['close_intent'] || $exception || !$open) : ?><p class="alert alert-warning mb-0">Status reservasi menunggu pemeriksaan atau penutupan pembayaran.</p><?php endif ?>
            <?php endif ?>
            <?php if ($booking['status'] === 'paid' && $customer) : ?>
                <p>Pembayaran berhasil.</p>
                <a class="btn btn-brand" href="<?= site_url('customer/tickets') . '?' . http_build_query(['booking' => $booking['booking_code']]) ?>">Lihat E-Ticket</a>
                <a class="btn btn-brand" href="<?= $base ?>/receipt">Bukti Transaksi</a>
            <?php elseif ($customer && !$paymentPage && $booking['status'] === 'pending') : ?>
                <a class="btn btn-brand" href="<?= $base ?>/payment">Buka Pembayaran</a>
            <?php endif ?>
            <?php if ($customer && $paymentPage && $booking['status'] === 'pending') : ?>
                <?php if ($open && $pending && $mode === 'simulation' && $enabled) : ?>
                    <div><h2><?= esc(Labels::METHODS[$pending['payment_method']]) ?> simulasi</h2><p>Gunakan tombol uji untuk memilih hasil pembayaran fiktif.</p></div>
                    <?php foreach (['success'=>'Simulasikan Pembayaran Berhasil', 'failure'=>'Simulasikan Pembayaran Gagal'] as $result => $label) : ?>
                        <form method="post" action="<?= $base ?>/simulation/<?= (int) $pending['id'] ?>/<?= $result ?>"><?= csrf_field() ?><button class="btn <?= $result === 'success' ? 'btn-brand' : 'btn-outline-brand' ?> w-100" data-needs-time><?= esc($label) ?></button></form>
                    <?php endforeach ?>
                <?php elseif ($open && $pending && $mode === 'midtrans' && $enabled && MidtransSandboxPaymentProvider::token($pending['checkout_url']) && !$exception) : ?>
                    <a class="btn btn-brand" href="<?= esc($pending['checkout_url'], 'attr') ?>" rel="noreferrer" data-needs-time>Buka Midtrans Snap Sandbox</a>
                <?php elseif ($open && !$pending && !$exception && ($enabled || ($mode === 'midtrans' && !$attempts && $config->simulationAvailable()))) : ?>
                    <form method="post" action="<?= $base ?>/payments">
                        <?= csrf_field() ?>
                        <label for="method" class="form-label">Metode Pembayaran</label><select id="method" name="method" class="form-select mb-2">
                        <?php foreach (['va','qris','ewallet'] as $method) : ?><option value="<?= $method ?>"><?= esc(Labels::METHODS[$method]) ?></option><?php endforeach ?>
                        </select>
                        <?php if ($mode === 'midtrans' && !$attempts && $config->simulationAvailable()) : ?>
                            <label class="form-label"><input type="checkbox" name="use_simulation" value="1"> Pilih simulasi lokal untuk pemesanan ini</label>
                        <?php endif ?>
                        <button class="btn btn-brand w-100" data-needs-time>Mulai Pembayaran</button>
                    </form>
                <?php elseif (!$enabled && $open) : ?><p class="form-text">Penyedia pembayaran sedang tidak tersedia.</p><?php endif ?>
                <form method="post" action="<?= $base ?>/payment/refresh" data-payment-refresh><?= csrf_field() ?><button class="btn btn-outline-brand w-100">Periksa Status</button></form>
                <?php if (!$booking['close_intent']) : ?>
                    <form method="post" action="<?= $base ?>/cancel" data-booking-confirm><?= csrf_field() ?><button class="btn btn-outline-brand w-100">Batalkan Pemesanan</button></form>
                <?php endif ?>
                <a href="<?= $base ?>">Kembali ke Detail</a>
            <?php endif ?>
            <?php if ($actor['role_name'] === 'admin' && $booking['status'] === 'pending') : ?>
                <form method="post" action="<?= $base ?>/expire"><?= csrf_field() ?><button class="btn btn-outline-brand">Periksa Kedaluwarsa</button></form>
            <?php endif ?>
        </aside>
    </div>
    <?php if ($audit) : ?><section class="portal-card mt-3"><h2>Audit Pemesanan</h2>
        <?php foreach ($audit as $entry) : ?><p class="transaction-line"><?= esc($entry['activity']) ?> <span><?= esc($entry['created_at']) ?> WIB</span></p><?php endforeach ?>
    </section><?php endif ?>
</div>
<?= $this->endSection() ?>
