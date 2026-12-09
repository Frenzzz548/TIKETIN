<?php
use App\Services\TicketAvailability;
$path = $base . '/' . $event['id'];
$values = (session()->getFlashdata('event_form') ?? []) + ($ticket ?? []);
$editable = $event['status'] !== 'archived';
?>
<?= $this->extend('layouts/management') ?>
<?= $this->section('content') ?>
<a href="<?= site_url($path) ?>">Kembali ke Detail Event</a>
<h1 class="portal-heading mt-2">Kategori Tiket</h1><p class="mb-3"><?= esc($event['event_name']) ?></p>
<section class="portal-card mb-3"><h2>Daftar Tiket</h2>
    <?php if (!$tickets) : ?><p>Belum ada kategori tiket.</p><?php else : ?>
        <div class="table-responsive" tabindex="0" aria-label="Daftar tiket"><table class="table table-sm align-middle">
            <thead class="text-nowrap"><tr><th>Tiket</th><th>Harga</th><th>Kuota</th><th>Reservasi</th><th>Terjual</th><th>Sisa</th><th>Penjualan</th><?php if ($editable) : ?><th>Aksi</th><?php endif ?></tr></thead>
            <tbody><?php foreach ($tickets as $item) : ?>
                <?php
                $itemPath = "$path/tickets/" . $item['id'];
                $saleLabel = $event['status'] === 'draft' && $item['status'] === 'active'
                    ? 'Menunggu penerbitan event' : TicketAvailability::LABELS[$item['availability']];
                ?>
                <tr><th><?= esc($item['ticket_name']) ?></th><td class="text-nowrap"><?= esc(TicketAvailability::price($item['price'])) ?></td>
                    <td><?= (int) $item['quota'] ?></td><td><?= (int) $item['reserved_qty'] ?></td><td><?= (int) $item['sold_qty'] ?></td><td><?= (int) $item['remaining'] ?></td>
                    <td><?= esc($saleLabel) ?><small class="d-block"><?= esc(substr($item['sale_start'], 0, 16) . ' – ' . substr($item['sale_end'], 0, 16)) ?> WIB</small></td>
                    <?php if ($editable) : ?><td><div class="d-flex align-items-center gap-2 flex-wrap">
                        <a href="<?= site_url("$itemPath/edit") ?>">Edit</a>
                        <form method="post" action="<?= site_url($itemPath . ($item['status'] === 'active' ? '/inactive' : '/active')) ?>"><?= csrf_field() ?><button class="btn btn-outline-brand btn-sm"><?= $item['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
                        <?php if ($event['status'] === 'draft') : ?><form method="post" action="<?= site_url("$itemPath/delete") ?>" data-confirm="Hapus kategori tiket ini?"><?= csrf_field() ?><button class="btn btn-outline-brand btn-sm">Hapus</button></form><?php endif ?>
                    </div></td><?php endif ?>
                </tr>
            <?php endforeach ?></tbody>
        </table></div>
    <?php endif ?>
</section>
<?php if ($editable) : ?>
<form class="portal-card narrow-card" method="post" action="<?= site_url($ticket ? "$path/tickets/" . $ticket['id'] . '/update' : "$path/tickets") ?>">
    <h2><?= $ticket ? 'Edit Tiket' : 'Tambah Tiket' ?></h2>
    <?= csrf_field() ?>
    <?php foreach (['ticket_name'=>['Nama tiket','text'], 'price'=>['Harga (Rp)','text'], 'quota'=>['Kuota','number'], 'max_per_order'=>['Maksimum per pesanan','number'], 'sale_start'=>['Awal penjualan (WIB)','datetime-local'], 'sale_end'=>['Akhir penjualan (WIB)','datetime-local']] as $key=>[$label,$type]) : ?>
        <?php $value = (string) ($values[$key] ?? ''); ?>
        <label class="form-label" for="<?= $key ?>"><?= esc($label) ?></label>
        <input id="<?= $key ?>" name="<?= $key ?>" type="<?= $type ?>" class="form-control mb-3" value="<?= esc($type === 'datetime-local' ? str_replace(' ', 'T', substr($value, 0, 16)) : $value, 'attr') ?>" <?= $type === 'number' ? 'min="1"' : '' ?> <?= $key === 'price' ? 'inputmode="decimal" aria-describedby="price-help"' : '' ?> required>
        <?php if ($key === 'price') : ?><p id="price-help" class="form-text mb-3">Gunakan titik untuk desimal. Masukkan 0 untuk tiket gratis.</p><?php endif ?>
    <?php endforeach ?>
    <label class="form-label" for="status">Status kategori</label><select id="status" class="form-select mb-3" name="status"><option value="active">Aktif</option><option value="inactive" <?= ($values['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select>
    <p class="form-text mb-3">Akhir penjualan paling lambat <?= esc($event['event_date'] . ' ' . substr($event['start_time'], 0, 5)) ?> WIB.</p>
    <button class="btn btn-brand">Simpan Tiket</button>
    <?php if ($ticket) : ?><a class="btn btn-outline-brand" href="<?= site_url("$path/tickets") ?>">Batal</a><?php endif ?>
</form>
<?php endif ?>
<?= $this->endSection() ?>
