<?php
use App\Services\EventManagement;
use App\Services\PosterStorage;
use App\Services\TicketAvailability;
$path = $base . '/' . $event['id'];
[$poster, , , $alt] = PosterStorage::presentation($event);
?>
<?= $this->extend('layouts/management') ?>
<?= $this->section('content') ?>
<a href="<?= site_url($base) ?>">Kembali ke Event</a>
<h1 class="portal-heading mt-2"><?= esc($event['event_name']) ?></h1>
<div class="event-detail-layout">
    <figure class="detail-poster"><img src="<?= esc($poster, 'attr') ?>" alt="<?= esc($alt, 'attr') ?>" width="768" height="432"></figure>
    <section class="portal-card">
        <h2>Informasi Event</h2><p><?= esc($event['category_name']) ?> · <?= esc(EventManagement::STATUSES[$event['status']]) ?></p>
        <p>Penyelenggara <?= esc($event['organizer_name']) ?></p>
        <p><?= esc($event['event_date'] . ' · ' . substr($event['start_time'], 0, 5) . '–' . substr($event['end_time'], 0, 5)) ?> WIB</p>
        <p><?= esc($event['venue'] . ', ' . $event['address']) ?></p>
        <p class="event-description mt-2"><?= esc($event['description']) ?></p>
        <div class="d-flex gap-2 flex-wrap mt-3">
            <?php if ($editable) : ?>
                <a class="btn btn-outline-brand" href="<?= site_url($path . '/edit') ?>">Edit Event</a>
                <?php $actions = $event['status'] === 'draft' ? ['publish'=>'Terbitkan', 'delete'=>'Hapus Draf'] : ['archive'=>'Arsipkan']; ?>
                <?php foreach ($actions as $action => $label) : ?>
                    <form action="<?= site_url($path . '/' . $action) ?>" method="post" <?= $action !== 'publish' ? 'data-confirm="Konfirmasi tindakan pada event ini?"' : '' ?>>
                        <?= csrf_field() ?><button class="btn <?= $action === 'publish' ? 'btn-brand' : 'btn-outline-brand' ?>"><?= esc($label) ?></button>
                    </form>
                <?php endforeach ?>
            <?php endif ?>
        </div>
    </section>
</div>
<?php if ($actor['role_name'] !== 'officer') : ?>
    <div class="portal-columns mt-3">
        <section class="portal-card"><h2>Kategori Tiket dan Stok</h2>
            <?php if (!$tickets) : ?><p>Belum ada kategori tiket.</p><?php endif ?>
            <?php foreach ($tickets as $ticket) : ?><p class="portal-line"><?= esc($ticket['ticket_name']) ?> <span><?= (int) $ticket['remaining'] ?> / <?= (int) $ticket['quota'] ?> · <?= esc(TicketAvailability::LABELS[$ticket['availability']]) ?></span></p><?php endforeach ?>
            <?php if ($editable) : ?><a class="btn btn-outline-brand mt-3" href="<?= site_url($path . '/tickets') ?>">Kelola Tiket</a><?php endif ?>
        </section>
        <section class="portal-card"><h2>Petugas Ditugaskan</h2>
            <?php if (!$assigned) : ?><p>Belum ada penugasan.</p><?php endif ?>
            <?php foreach ($assigned as $officer) : ?><p class="portal-line"><?= esc($officer['name']) ?> <span><?= $officer['status'] === 'active' ? 'Aktif' : 'Nonaktif' ?></span></p><?php endforeach ?>
            <?php if ($editable) : ?><a class="btn btn-outline-brand mt-3" href="<?= site_url($path . '/assignments') ?>">Kelola Penugasan</a><?php endif ?>
        </section>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
