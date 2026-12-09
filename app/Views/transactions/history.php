<?php
use App\Services\PosterStorage;
use App\Services\Rupiah;
use App\Services\TransactionRead as Labels;
$customer = $actor['role_name'] === 'customer';
$admin = $actor['role_name'] === 'admin';
$path = $actor['role_name'] . ($payments ? '/payments' : '/bookings');
?>
<?= $this->extend($customer ? 'layouts/public' : 'layouts/management') ?>
<?= $this->section('content') ?>
<div class="<?= $customer ? 'container py-4' : '' ?>">
    <h1 class="portal-heading"><?= esc($title . ($customer ? ' Saya' : '')) ?></h1>
    <div class="portal-card">
        <form class="user-filters" method="get" action="<?= site_url($path) ?>">
            <div><label class="form-label" for="q">Cari transaksi</label><input class="form-control" id="q" name="q" value="<?= esc($filters['q'], 'attr') ?>"></div>
            <div><label class="form-label" for="status">Status</label><select class="form-select" name="status" id="status"><option value="">Semua status</option>
            <?php foreach ($payments ? Labels::PAYMENT_STATES : Labels::BOOKING_STATES as $key => $label) : ?>
                <option value="<?= $key ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach ?></select></div>
            <div><label class="form-label" for="provider">Penyedia</label><select class="form-select" name="provider" id="provider"><option value="">Semua penyedia</option>
            <?php foreach (Labels::PROVIDERS as $key => $label) : ?><option value="<?= $key ?>" <?= $filters['provider'] === $key ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></div>
            <div><label class="form-label" for="event">Event</label><select class="form-select" name="event" id="event"><option value="">Semua event</option>
            <?php foreach ($events as $event) : ?><option value="<?= (int) $event['id'] ?>" <?= $filters['event'] === (string) $event['id'] ? 'selected' : '' ?>><?= esc($event['event_name']) ?></option><?php endforeach ?></select></div>
            <div><label class="form-label" for="date">Tanggal WIB</label><input class="form-control" type="date" id="date" name="date" value="<?= esc($filters['date'], 'attr') ?>"></div>
            <button type="submit" class="btn btn-outline-brand">Terapkan</button>
        </form>
        <?php if (!$rows) : ?><p class="mt-3">Belum ada transaksi yang cocok.</p><?php else : ?>
        <div class="table-responsive mt-3" tabindex="0" aria-label="<?= esc($title, 'attr') ?>"><table class="table table-sm align-middle">
            <thead><tr><th>Referensi dan Event</th><th>Tanggal WIB</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach ($rows as $row) : ?>
                <tr><th scope="row"><div class="event-table-name">
                    <?php if (!$payments) : ?>
                        <?php [$poster, $thumb, $fallback] = PosterStorage::presentation($row, true); ?>
                        <img src="<?= esc($thumb ?? $poster, 'attr') ?>" data-fallback="<?= esc($fallback, 'attr') ?>" width="56" height="38" loading="lazy" alt="">
                    <?php endif ?>
                    <div><?= esc($payments ? $row['payment_reference'] : $row['booking_code']) ?><small class="d-block"><?= esc($row['event_name']) ?><?php if ($admin) : ?> · <?= esc($row['customer_name']) ?><?php endif ?></small>
                        <?php if ($payments) : ?><small class="d-block"><?= esc($row['booking_code']) ?></small>
                        <?php else : ?><small class="d-block"><?= (int) $row['units'] ?> tiket</small><?php endif ?>
                    </div></div></th>
                    <td><?= esc($payments ? $row['created_at'] : $row['booking_date']) ?><?php if ($payments && $row['paid_at']) : ?><small class="d-block">Verifikasi <?= esc($row['paid_at']) ?></small><?php elseif (!$payments && $row['status'] === 'pending') : ?><small class="d-block">Batas <?= esc($row['expired_at']) ?></small><?php endif ?></td>
                    <td><?= esc(Rupiah::label($payments ? $row['amount'] : $row['total_amount'])) ?><small class="d-block"><?= esc(Labels::PROVIDERS[$payments ? $row['provider'] : $row['payment_provider']]) ?><?= $payments ? ' · ' . esc(Labels::METHODS[$row['payment_method']] ?? $row['payment_method']) : '' ?></small></td>
                    <td><span class="status-label"><?= esc($payments ? Labels::PAYMENT_STATES[$row['payment_status']] : Labels::BOOKING_STATES[$row['status']]) ?></span>
                        <?php if ($payments && $admin) : ?><small class="d-block"><?= esc($row['reconciliation_reason'] ? 'Perlu rekonsiliasi' : ($row['provider_state'] ?? '')) ?></small>
                        <?php elseif (!$payments && $row['payment_status']) : ?><small class="d-block"><?= esc(Labels::PAYMENT_STATES[$row['payment_status']]) ?></small><?php endif ?>
                    </td>
                    <td>
                        <a href="<?= site_url($payments && $admin ? 'admin/payments/' . (int) $row['id'] : $actor['role_name'] . '/bookings/' . $row['booking_code']) ?>">Detail</a>
                        <?php if ($customer && !$payments && $row['status'] === 'paid') : ?>
                            <a class="d-block" href="<?= site_url('customer/tickets') . '?' . http_build_query(['booking' => $row['booking_code']]) ?>">Lihat E-Ticket</a>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?></tbody>
        </table></div>
        <?php endif ?>
        <?= view('components/event_pagination', ['path'=>$path,'params'=>array_diff_key($filters,['page'=>null]),'total'=>$total,'page'=>$page]) ?>
    </div>
</div>
<?= $this->endSection() ?>
