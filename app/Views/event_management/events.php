<?php use App\Services\EventManagement; use App\Services\PosterStorage; ?>
<?= $this->extend('layouts/management') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="portal-heading mb-0"><?= $editable ? 'Kelola Event' : 'Event Penugasan' ?></h1>
    <?php if ($editable) : ?><a class="btn btn-brand" href="<?= site_url($base . '/create') ?>">Buat Event</a><?php endif ?>
</div>
<section class="portal-card">
    <form class="user-filters" method="get" action="<?= site_url($base) ?>">
        <div><label class="form-label" for="q">Nama atau lokasi</label><input id="q" class="form-control" name="q" value="<?= esc($q, 'attr') ?>"></div>
        <div><label class="form-label" for="category">Kategori</label><select class="form-select" id="category" name="category">
            <option value="">Semua kategori</option><?php foreach ($categories as $item) : ?><option value="<?= (int) $item['id'] ?>" <?= $category === (string) $item['id'] ? 'selected' : '' ?>><?= esc($item['category_name']) ?></option><?php endforeach ?>
        </select></div>
        <div><label class="form-label" for="status">Publikasi</label><select class="form-select" id="status" name="status">
            <option value="">Semua status</option><?php foreach (EventManagement::STATUSES as $value => $label) : ?><option value="<?= $value ?>" <?= $status === $value ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
        </select></div>
        <div><label class="form-label" for="period">Jadwal</label><select class="form-select" id="period" name="period">
            <option value="">Semua jadwal</option><option value="upcoming" <?= $period === 'upcoming' ? 'selected' : '' ?>>Belum berakhir</option><option value="past" <?= $period === 'past' ? 'selected' : '' ?>>Sudah berakhir</option>
        </select></div>
        <button class="btn btn-outline-brand">Terapkan</button>
    </form>
    <?php if (!$events) : ?><p class="mt-3">Tidak ada event yang cocok.</p><?php else : ?>
    <div class="table-responsive mt-3" tabindex="0" aria-label="Daftar event">
        <table class="table table-sm align-middle"><thead><tr><th>Event</th><?php if ($actor['role_name'] === 'admin') : ?><th>Penyelenggara</th><?php endif ?><th>Jadwal dan Venue</th><th>Status</th><?php if ($editable) : ?><th>Sisa / Kuota</th><?php endif ?><th>Aksi</th></tr></thead>
            <tbody><?php foreach ($events as $event) : ?>
                <?php [$poster] = PosterStorage::presentation($event, true); ?>
                <tr><th scope="row"><div class="event-table-name"><img src="<?= esc($poster, 'attr') ?>" width="56" height="38" loading="lazy" alt=""><div><?= esc($event['event_name']) ?><small class="d-block text-secondary"><?= esc($event['category_name']) ?></small></div></div></th>
                <?php if ($actor['role_name'] === 'admin') : ?><td><?= esc($event['organizer_name']) ?></td><?php endif ?>
                <td><?= esc($event['event_date']) ?><small class="d-block"><?= esc($event['venue']) ?></small></td>
                <td><span class="status-label <?= $event['status'] === 'published' ? 'status-active' : '' ?>"><?= esc(EventManagement::STATUSES[$event['status']]) ?></span></td>
                <?php if ($editable) : ?><td><?= (int) $event['remaining'] ?> / <?= (int) $event['quota'] ?></td><?php endif ?><td><a href="<?= site_url($base . '/' . $event['id']) ?>" aria-label="Detail <?= esc($event['event_name'], 'attr') ?>">Detail</a></td></tr>
            <?php endforeach ?></tbody>
        </table>
    </div>
    <?php endif ?>
    <?= view('components/event_pagination', ['path'=>$base, 'params'=>compact('q','category','status','period'), 'total'=>$total, 'page'=>$page]) ?>
</section>
<?= $this->endSection() ?>
