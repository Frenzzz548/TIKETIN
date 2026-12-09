<?php
use App\Services\TicketRead;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
@page { margin: 17mm; }
body { font: 10pt "DejaVu Sans", sans-serif; color: #0f172a; }
header { color: #123b72; border-bottom: 2pt solid #2563eb; padding-bottom: 7pt; }
h1 { font-size: 19pt; margin-bottom: 12pt; }
p { margin: 0 0 7pt; word-wrap: break-word; }
.code { font-family: "DejaVu Sans Mono", monospace; }
.qr { text-align: center; margin-top: 8pt; }
</style>
</head>
<body>
<header><strong>TIKETIN · E-TICKET</strong></header>
<h1><?= esc($ticket['event_name']) ?></h1>
<p><strong>Jadwal</strong> <?= esc($ticket['event_date'] . ' · ' . substr($ticket['start_time'], 0, 5) . ' WIB') ?></p>
<p><strong>Lokasi</strong> <?= esc($ticket['venue'] . ' · ' . $ticket['address']) ?></p>
<p><strong>Peserta</strong> <?= esc($ticket['attendee_name']) ?></p>
<p><strong>Kategori</strong> <?= esc($ticket['ticket_name']) ?></p>
<p><strong>Kode tiket</strong> <span class="code"><?= esc($ticket['ticket_code']) ?></span></p>
<p><strong>Status</strong> <?= esc(TicketRead::LABELS[TicketRead::state($ticket)]) ?></p>
<?php if ($qr !== '') : ?>
<div class="qr"><img src="data:image/png;base64,<?= $qr ?>" alt="QR Check-in" width="175" height="175"></div>
<p>Tunjukkan QR atau kode tiket kepada petugas di pintu masuk. Simpan tiket ini untuk penggunaan pribadi.</p>
<?php endif ?>
<?php if (in_array($ticket['payment_provider'], ['simulation', 'midtrans'], true)) : ?>
<p>Pembayaran menggunakan <?= $ticket['payment_provider'] === 'simulation' ? 'simulasi lokal' : 'Midtrans Sandbox' ?> TIKETIN.</p>
<?php endif ?>
</body>
</html>
