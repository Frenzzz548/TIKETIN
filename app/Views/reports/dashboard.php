<?php
use App\Services\Reporting;
use App\Services\Rupiah;

$attendancePercent = Reporting::percent((int) $attendance['checked'], (int) $attendance['eligible']);
$kpis = [
    'Pemesanan periode'=>$events['totals']['bookings'], 'Pemesanan dengan settlement sah'=>$events['totals']['paid'],
    'Unit terjual periode'=>$sales['totals']['units'], 'Pembayaran tertunda'=>$pending,
    'Tiket terbit periode'=>$attendance['issued'], 'Check-in'=>$attendance['checked'],
    'Masih dapat check-in'=>$attendance['remaining'], 'Persentase kehadiran'=>$attendancePercent,
    'Nilai Settlement Periode'=>Rupiah::label((string) $totalValue),
    'Nilai Transaksi Simulasi'=>Rupiah::label((string) ($providers['simulation'] ?? '0.00')),
    'Nilai Transaksi Sandbox'=>Rupiah::label((string) ($providers['midtrans'] ?? '0.00')),
];
if (isset($providers['legacy'])) {
    $kpis['Nilai Historis Belum Terklasifikasi'] = Rupiah::label((string) $providers['legacy']);
}
$root = $actor['role_name'] . '/reports/';
$reportQuery = '?' . http_build_query($period->params());
$maximum = max([1, ...array_map('intval', array_column($events['rows'], 'units'))]);
$categoryMaximum = max([1, ...array_map('intval', array_column($sales['rows'], 'units'))]);
?>
<section aria-labelledby="analytics-title" class="mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
        <h2 class="h5 mb-0" id="analytics-title">Analitik Periode</h2>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-brand" href="<?= esc(site_url($root . 'sales') . $reportQuery, 'attr') ?>">Laporan Penjualan</a>
            <a class="btn btn-outline-brand" href="<?= esc(site_url($root . 'attendance') . $reportQuery, 'attr') ?>">Laporan Kehadiran</a>
        </div>
    </div>
    <section class="portal-card mb-3">
        <?= view('reports/filters', compact('period','path','categories') + ['events'=>$eventOptions,'type'=>null]) ?>
    </section>
    <p class="text-secondary">Periode <?= esc($period->from . ' sampai ' . $period->to) ?> WIB. Simulasi dan Sandbox adalah transaksi uji. Pembayaran produksi belum terhubung.</p>
    <dl class="metric-grid">
        <?php foreach ($kpis as $label => $value) : ?><div><dt><?= esc($label) ?></dt><dd><?= esc((string) $value) ?></dd></div><?php endforeach ?>
    </dl>
    <section class="portal-card mb-3">
        <h2>Kapasitas Saat Ini</h2>
        <p>Kuota <?= (int) $stock['capacity'] ?> · Reservasi <?= (int) $stock['reserved'] ?> · Sisa <?= (int) $stock['available'] ?></p>
        <progress class="w-100" aria-label="Kapasitas dialokasikan" max="<?= max(1,(int) $stock['capacity']) ?>" value="<?= (int) $stock['capacity'] - (int) $stock['available'] ?>"></progress>
        <label class="d-block mt-3" for="attendance-progress">Kehadiran periode <?= esc($attendancePercent) ?></label>
        <progress id="attendance-progress" class="w-100" max="<?= max(1,(int) $attendance['eligible']) ?>" value="<?= (int) $attendance['checked'] ?>"></progress>
    </section>
    <div class="portal-columns mb-3">
        <?php foreach (['Pemesanan Harian'=>[$trendBookings,'bookings'], 'Nilai Settlement Harian'=>[$trendSettlement,'amount']] as $heading => [$series,$field]) : ?>
            <section class="portal-card">
                <h2><?= esc($heading) ?></h2>
                <?php if (!$series) : ?><p class="text-secondary">Belum ada aktivitas pada periode ini.</p>
                <?php else : ?>
                    <canvas class="report-trend" height="155" aria-hidden="true" hidden data-trend="<?= esc(json_encode([
                        'from'=>$period->from,'to'=>$period->to,'points'=>array_column($series,$field,'day'),'money'=>$field === 'amount',
                    ], JSON_THROW_ON_ERROR), 'attr') ?>"></canvas>
                    <details class="mt-2"><summary>Tabel <?= esc($heading) ?></summary>
                        <div class="table-responsive" tabindex="0" aria-label="<?= esc($heading, 'attr') ?>">
                            <table class="table table-sm"><thead><tr><th>Tanggal WIB</th><th><?= $field === 'amount' ? 'Nilai settlement' : 'Pemesanan' ?></th></tr></thead>
                                <tbody><?php foreach ($series as $point) : ?><tr><td><?= esc($point['day']) ?></td>
                                    <td><?= esc($field === 'amount' ? Rupiah::label((string) $point[$field]) : (string) $point[$field]) ?></td></tr><?php endforeach ?></tbody>
                            </table>
                        </div>
                    </details>
                <?php endif ?>
            </section>
        <?php endforeach ?>
    </div>
    <div class="portal-columns">
        <section class="portal-card">
            <h2>Kinerja Event</h2>
            <p class="text-secondary">Berdasarkan tanggal booking.</p>
            <?php if (!$events['rows']) : ?><p>Tidak ada event untuk filter ini.</p><?php endif ?>
            <?php foreach (array_slice($events['rows'], 0, 5) as $row) : ?>
                <div class="mb-3">
                    <p class="mb-1"><strong><?= esc($row['event_name']) ?></strong><br><small><?= (int) $row['units'] ?> unit · <?= esc(Rupiah::label((string) $row['amount'])) ?></small></p>
                    <meter class="w-100" aria-label="<?= esc('Penjualan ' . $row['event_name'], 'attr') ?>" min="0" max="<?= $maximum ?>" value="<?= (int) $row['units'] ?>"></meter>
                </div>
            <?php endforeach ?>
            <a href="<?= esc(site_url($root . 'events') . $reportQuery, 'attr') ?>">Laporan Kinerja Event</a>
        </section>
        <section class="portal-card">
            <h2>Penjualan per Kategori Tiket</h2>
            <?php if (!$sales['rows']) : ?><p>Belum ada penjualan pada periode ini.</p><?php endif ?>
            <?php foreach (array_slice($sales['rows'], 0, 5) as $row) : ?>
                <div class="mb-3">
                    <p class="portal-line mb-1"><span><?= esc($row['ticket_name']) ?><br><small><?= esc($row['event_name']) ?></small></span>
                        <strong><?= (int) $row['units'] ?> tiket</strong></p>
                    <meter class="w-100" aria-label="<?= esc('Penjualan ' . $row['ticket_name'] . ' · ' . $row['event_name'], 'attr') ?>"
                        min="0" max="<?= $categoryMaximum ?>" value="<?= (int) $row['units'] ?>"></meter>
                </div>
            <?php endforeach ?>
            <a href="<?= esc(site_url($root . 'revenue') . $reportQuery, 'attr') ?>">Laporan Nilai Settlement</a>
        </section>
    </div>
</section>
