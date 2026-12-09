<?php
use App\Services\Accounts;

$auditLabels = [
    'auth.login' => 'Masuk', 'auth.logout' => 'Keluar', 'auth.register' => 'Registrasi pelanggan',
    'profile.update' => 'Profil diperbarui', 'profile.password' => 'Password diubah', 'user.create' => 'Pengguna dibuat',
    'user.update' => 'Akun diperbarui', 'user.password_reset' => 'Password diatur ulang', 'user.role_change' => 'Peran diubah',
    'user.activate' => 'Akun diaktifkan', 'user.deactivate' => 'Akun dinonaktifkan', 'user.demo_provision' => 'Akun demo disiapkan',
    'category.create' => 'Kategori event dibuat', 'category.update' => 'Kategori event diperbarui', 'category.delete' => 'Kategori event dihapus',
    'event.create' => 'Event dibuat', 'event.update' => 'Event diperbarui', 'event.poster' => 'Poster diganti',
    'event.publish' => 'Event diterbitkan', 'event.archive' => 'Event diarsipkan', 'event.delete' => 'Draf event dihapus',
    'ticket.create' => 'Kategori tiket dibuat', 'ticket.update' => 'Kategori tiket diperbarui',
    'ticket.price' => 'Harga tiket diubah', 'ticket.quota' => 'Kuota diubah', 'ticket.status' => 'Status kategori tiket diubah',
    'ticket.active' => 'Tiket diaktifkan', 'ticket.inactive' => 'Tiket dinonaktifkan', 'ticket.delete' => 'Kategori tiket dihapus',
    'officer.assign' => 'Petugas ditugaskan', 'officer.remove' => 'Penugasan dilepas',
    'ticket.check_in' => 'Check-in tercatat', 'ticket.issue' => 'E-ticket diterbitkan',
    'payment.settle' => 'Pembayaran diverifikasi',
];
?>
<?= $this->extend($actor['role_name'] === 'customer' ? 'layouts/public' : 'layouts/management') ?>
<?php if ($actor['role_name'] !== 'customer') : ?>
    <?= $this->section('portalHead') ?>
    <link rel="stylesheet" href="<?= base_url('assets/css/reports.css') ?>">
    <?php if (isset($analytics)) : ?><script defer src="<?= base_url('assets/js/report-charts.js') ?>"></script><?php endif ?>
    <?= $this->endSection() ?>
<?php endif ?>
<?= $this->section('content') ?>
<div class="<?= $actor['role_name'] === 'customer' ? 'container py-5' : '' ?>">
    <h1 class="portal-heading"><?= $actor['role_name'] === 'customer' ? 'Halo, ' . esc($actor['name']) : 'Dasbor ' . esc(Accounts::ROLES[$actor['role_name']]) ?></h1>
    <?php if (isset($analytics)) : ?>
        <?= view('reports/dashboard', $analytics + compact('actor')) ?>
        <h2 class="h5">Ringkasan Operasional</h2>
    <?php endif ?>
    <dl class="metric-grid">
        <?php foreach ($metrics + ($customerMetrics ?? []) + ($bookingMetrics ?? []) as $label => $value) : ?>
            <div><dt><?= esc($label) ?></dt><dd><?= esc((string) $value) ?></dd></div>
        <?php endforeach ?>
    </dl>
    <?php if (isset($officer)) : ?><?= view('portal/officer_metrics', compact('officer','events')) ?><?php endif ?>
    <?php if (isset($recentBookings)) : ?>
        <section class="portal-card mb-3"><h2>Pemesanan Terbaru</h2>
            <?php if (!$recentBookings) : ?><p class="text-secondary">Belum ada pemesanan.</p><?php endif ?>
            <?php foreach ($recentBookings as $booking) : ?>
                <p class="portal-line"><a href="<?= site_url($actor['role_name'] . '/bookings/' . $booking['booking_code']) ?>"><?= esc($booking['event_name'] . ' · ' . $booking['booking_code']) ?></a>
                <span><?= esc(\App\Services\Rupiah::label((string) $booking['total_amount'])) ?> · <?= esc(\App\Services\TransactionRead::BOOKING_STATES[$booking['status']]) ?>
                    <?php if ($actor['role_name'] === 'customer' && $booking['can_pay']) : ?>
                        · <a href="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/payment') ?>">Lanjut bayar</a>
                    <?php endif ?>
                </span></p>
            <?php endforeach ?>
            <a class="d-inline-block mt-2" href="<?= site_url($actor['role_name'] . '/bookings') ?>">Daftar Pemesanan</a>
            <a class="d-inline-block mt-2 ms-2" href="<?= site_url($actor['role_name'] . '/payments') ?>">Riwayat Pembayaran</a>
        </section>
    <?php endif ?>
    <?php if ($actor['role_name'] === 'customer') : ?>
        <section class="portal-card mb-3">
            <h2>Event Mendatang dari Pemesanan Lunas</h2>
            <?php if (!$upcomingBooked) : ?><p>Belum ada event mendatang yang sudah lunas.</p><?php endif ?>
            <?php foreach ($upcomingBooked as $event) : ?>
                <p class="portal-line"><span><?= esc($event['event_name']) ?><br><small><?= esc($event['venue']) ?></small></span>
                    <span><?= esc($event['event_date'] . ' · ' . substr($event['start_time'],0,5) . ' WIB') ?></span></p>
            <?php endforeach ?>
            <a href="<?= site_url('customer/tickets') ?>">Buka Tiket Saya</a>
        </section>
        <section class="portal-card">
            <h2>Ringkasan Akun</h2><p><?= esc($actor['email']) ?></p>
            <?php if (array_sum($metrics) === 0) : ?><p class="mt-2 text-secondary">Belum ada pemesanan atau e-ticket di akunmu.</p><?php endif ?>
            <div class="d-flex flex-wrap gap-2 mt-3"><a class="btn btn-brand" href="<?= site_url('events') ?>#event">Jelajahi Event</a><a class="btn btn-outline-brand" href="<?= site_url('customer/tickets') ?>">Tiket Saya</a><a class="btn btn-outline-brand" href="<?= site_url('profile') ?>">Profil Saya</a></div>
        </section>
    <?php else : ?>
        <section class="portal-card">
            <h2><?= match ($actor['role_name']) { 'organizer' => 'Event Saya', 'officer' => 'Event Ditugaskan', default => 'Event Terbaru' } ?></h2>
            <?php if ($actor['role_name'] === 'officer') : ?><p class="mb-3"><a class="btn btn-brand" href="<?= site_url('officer/attendance') ?>">Buka Check-in</a></p><?php endif ?>
            <?php if ($events === []) : ?>
                <p class="text-secondary">Belum ada event untuk ditampilkan.</p>
            <?php else : ?>
                <div class="table-responsive" tabindex="0" aria-label="Daftar event">
                    <table class="table table-sm align-middle"><thead><tr><th>Event</th><th>Jadwal WIB</th><th>Lokasi</th><th>Status</th><?php if ($actor['role_name'] !== 'officer') : ?><th>Sisa Kuota</th><?php endif ?></tr></thead><tbody>
                        <?php foreach ($events as $event) : ?>
                            <tr><th scope="row"><a href="<?= site_url($actor['role_name'] . '/events/' . (int) $event['id']) ?>"><?= esc($event['event_name']) ?></a></th><td><?= esc($event['event_date'] . ' ' . substr($event['start_time'], 0, 5)) ?></td><td><?= esc($event['venue']) ?></td><td><?= esc(match ($event['status']) { 'published' => 'Terbit', 'archived' => 'Arsip', default => 'Draf' }) ?></td><?php if ($actor['role_name'] !== 'officer') : ?><td><?= (int) $event['available'] ?></td><?php endif ?></tr>
                        <?php endforeach ?>
                    </tbody></table>
                </div>
            <?php endif ?>
        </section>
    <?php endif ?>
    <?php if ($actor['role_name'] === 'admin') : ?>
        <div class="portal-columns mt-3">
            <section class="portal-card">
                <h2>Pengguna Terbaru</h2>
                <?php foreach ($recent as $user) : ?><p class="portal-line"><a href="<?= site_url('admin/users/' . (int) $user['id']) ?>"><?= esc($user['name']) ?></a> <span><?= esc(Accounts::ROLES[$user['role_name']]) ?></span></p><?php endforeach ?>
                <a class="d-inline-block mt-3" href="<?= site_url('admin/users') ?>">Kelola Pengguna</a>
            </section>
            <section class="portal-card">
                <h2>Pengguna per Peran</h2>
                <?php foreach ($distribution as $row) : ?><p class="portal-line"><?= esc(Accounts::ROLES[$row['role_name']]) ?> <strong><?= (int) $row['total'] ?></strong></p><?php endforeach ?>
            </section>
            <section class="portal-card">
                <h2>Aktivitas Terbaru</h2>
                <?php if (!$audit) : ?><p>Belum ada aktivitas.</p><?php endif ?>
                <?php foreach ($audit as $entry) : ?><p class="portal-line"><?= esc($auditLabels[$entry['activity']] ?? 'Aktivitas tercatat') ?> <small><?= esc($entry['created_at']) ?></small></p><?php endforeach ?>
            </section>
        </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
