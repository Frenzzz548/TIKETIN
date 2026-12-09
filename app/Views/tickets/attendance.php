<?php
use App\Services\TicketRead;
$officer = $actor['role_name'] === 'officer';
$path = $actor['role_name'] . '/attendance/' . (int) $event['id'];
?>
<?= $this->extend('layouts/management') ?>
<?php if ($officer) : ?>
<?= $this->section('portalHead') ?>
<script defer src="<?= base_url('assets/vendor/jsQR.js') ?>"></script>
<script defer src="<?= base_url('assets/js/ticket-scanner.js') ?>"></script>
<?= $this->endSection() ?>
<?php endif ?>
<?= $this->section('content') ?>
<a href="<?= site_url($actor['role_name'] . '/attendance') ?>">Daftar Event</a>
<h1 class="portal-heading mt-2"><?= esc($event['event_name']) ?></h1>
<p><?= esc($event['event_date'] . ' · ' . substr($event['start_time'], 0, 5) . ' WIB · ' . $event['venue']) ?></p>
<dl class="metric-grid">
    <div><dt>Tiket terbit</dt><dd><?= $counts['issued'] ?></dd></div>
    <div><dt>Peserta tercakup</dt><dd data-attendance-eligible><?= $counts['checked'] + $counts['remaining'] ?></dd></div>
    <div><dt>Sudah check-in</dt><dd data-attendance-checked><?= $counts['checked'] ?></dd></div>
    <div><dt>Masih dapat check-in</dt><dd data-attendance-remaining><?= $counts['remaining'] ?></dd></div>
</dl>
<?php if ($officer) : ?>
    <section class="portal-card mb-3" aria-labelledby="checkin-title" data-scanner>
        <h2 id="checkin-title">Validasi Tiket</h2>
        <?php if (!$open) : ?>
            <p class="text-secondary">Check-in belum dibuka atau sudah ditutup.</p>
        <?php else : ?>
            <div class="d-flex gap-2 flex-wrap mb-2">
                <button type="button" class="btn btn-outline-brand" data-camera-start hidden>Nyalakan Kamera</button>
                <button type="button" class="btn btn-outline-brand" data-camera-stop hidden>Matikan Kamera</button>
            </div>
            <video data-camera-video class="w-100 rounded mb-3" style="max-width:440px;max-height:50vh" playsinline muted hidden aria-label="Pratinjau kamera QR"></video>
            <form action="<?= site_url($path . '/check') ?>" method="post" data-check-in-form class="d-flex flex-wrap gap-2 align-items-end">
                <?= csrf_field() ?>
                <div><label for="ticket-code" class="form-label">Kode tiket atau isi QR</label>
                    <input class="form-control" id="ticket-code" name="credential" maxlength="100" autocomplete="off" spellcheck="false" required></div>
                <button class="btn btn-brand">Catat Check-in</button>
            </form>
            <p class="mt-3 mb-0" data-scan-status role="status" aria-live="polite"></p>
            <a class="mt-2 d-inline-block" href="<?= site_url($path) ?>">Segarkan Riwayat</a>
        <?php endif ?>
    </section>
<?php endif ?>
<section class="portal-card">
    <h2>Peserta dan Riwayat Check-in</h2>
    <?php if (!$rows) : ?><p>Belum ada tiket terbit pada event ini.</p><?php else : ?>
        <p class="small text-secondary d-sm-none">Geser tabel untuk melihat waktu check-in dan petugas.</p>
        <div class="table-responsive" tabindex="0" aria-label="Daftar peserta"><table class="table table-sm align-middle">
            <thead><tr><th>Peserta</th><th>Kategori</th><th>Status</th><th>Waktu Check-in</th><th>Petugas</th></tr></thead>
            <tbody><?php foreach ($rows as $ticket) : ?>
                <tr><td><?= esc($ticket['attendee_name']) ?></td><td><?= esc($ticket['ticket_name']) ?></td>
                    <td><?= esc(TicketRead::LABELS[TicketRead::state($ticket)]) ?></td>
                    <td><?= $ticket['checkin_time'] ? esc($ticket['checkin_time'] . ' WIB') : '—' ?></td>
                    <td><?= esc($ticket['officer_name'] ?? '—') ?></td></tr>
            <?php endforeach ?></tbody>
        </table></div>
    <?php endif ?>
    <?= view('components/event_pagination', ['path' => $path, 'total' => $total, 'page' => $page, 'params' => []]) ?>
</section>
<?= $this->endSection() ?>
