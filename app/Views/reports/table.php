<?php
use App\Services\ReportExport;
?>
<table class="table table-sm align-middle report-table">
    <thead><tr><?php foreach ($columns as $label) : ?><th scope="col"><?= esc($label) ?></th><?php endforeach ?></tr></thead>
    <tbody>
        <?php if (!$rows) : ?><tr><td colspan="<?= count($columns) ?>">Tidak ada data untuk filter ini.</td></tr><?php endif ?>
        <?php foreach ($rows as $row) : ?><tr>
            <?php foreach ($columns as $key => $label) : ?><td><?= esc(ReportExport::cell($key, $row, $type)) ?></td><?php endforeach ?>
        </tr><?php endforeach ?>
    </tbody>
    <tfoot><tr><?php foreach ($columns as $key => $label) : ?>
        <?php if ($key === 'event_name') : ?><th scope="row">Total periode</th>
        <?php else : ?><td><?= esc(ReportExport::total($key, $totals, $type)) ?></td><?php endif ?>
    <?php endforeach ?></tr></tfoot>
</table>
