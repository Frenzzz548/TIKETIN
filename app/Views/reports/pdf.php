<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
@page { margin: 15mm; }
body { font-family:"DejaVu Sans", sans-serif; font-size:9pt; color:#0f172a; }
h1 { color:#123b72; margin:0 0 8pt; font-size:18pt; }
p { margin:0 0 5pt; }
table { width:100%; border-collapse:collapse; margin-top:10pt; }
th, td { border:1px solid #cbd5e1; padding:4pt; text-align:left; word-wrap:break-word; }
thead { display:table-header-group; background:#e2e8f0; }
tfoot { display:table-row-group; background:#e2e8f0; font-weight:bold; }
tr { page-break-inside:avoid; }
</style>
</head>
<body>
<h1>TIKETIN · <?= esc($title) ?></h1>
<p><?= esc($dateLabel . ' · ' . $period->from . ' sampai ' . $period->to . ' WIB') ?></p>
<p>Filter <?= esc($filterLabel) ?></p>
<p>Dibuat <?= esc($created) ?> WIB</p>
<p>Nilai mencakup transaksi demo. Midtrans Sandbox adalah transaksi uji.</p>
<?= $this->include('reports/table') ?>
</body>
</html>
