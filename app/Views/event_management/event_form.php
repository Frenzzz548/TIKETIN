<?php
use App\Services\EventManagement;
use App\Services\PosterStorage;
$old = session()->getFlashdata('event_form') ?? [];
$values = $old + ($event ?? []);
$path = $event ? $base . '/' . $event['id'] . '/update' : $base;
?>
<?= $this->extend('layouts/management') ?>
<?= $this->section('content') ?>
<h1 class="portal-heading"><?= esc($title) ?></h1>
<?php if ($event && $event['status'] === 'archived') : ?><p>Event arsip hanya dapat dilihat.</p>
<?php else : ?>
<form class="event-manage-form" action="<?= site_url($path) ?>" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <section class="portal-card"><h2>Informasi Event</h2>
        <label class="form-label" for="event_name">Nama event</label>
        <input name="event_name" id="event_name" class="form-control mb-3" maxlength="160" value="<?= esc($values['event_name'] ?? '', 'attr') ?>" required>
        <label class="form-label" for="category_id">Kategori</label>
        <select id="category_id" name="category_id" class="form-select mb-3" required><option value="">Pilih kategori</option><?php foreach ($categories as $category) : ?>
            <option value="<?= (int) $category['id'] ?>" <?= (string) $category['id'] === (string) ($values['category_id'] ?? '') ? 'selected' : '' ?>><?= esc($category['category_name']) ?></option>
        <?php endforeach ?></select>
        <?php if (!$event && $actor['role_name'] === 'admin') : ?>
            <label class="form-label" for="organizer_id">Penyelenggara aktif</label>
            <select id="organizer_id" name="organizer_id" class="form-select mb-3" required><option value="">Pilih penyelenggara</option>
                <?php foreach ($organizers as $organizer) : ?><option value="<?= (int) $organizer['id'] ?>" <?= (string) $organizer['id'] === (string) ($values['organizer_id'] ?? '') ? 'selected' : '' ?>><?= esc($organizer['name']) ?></option><?php endforeach ?>
            </select>
        <?php endif ?>
        <label class="form-label" for="description">Deskripsi</label>
        <textarea id="description" name="description" class="form-control" rows="5" maxlength="8000" required><?= esc($values['description'] ?? '') ?></textarea>
    </section>
    <section class="portal-card"><h2>Jadwal dan Lokasi</h2>
        <div class="row g-3">
            <?php foreach (['event_date'=>['Tanggal','date',10], 'start_time'=>['Waktu mulai','time',5], 'end_time'=>['Waktu selesai','time',5]] as $name => [$label, $type, $length]) : ?>
                <div class="col-sm-4"><label class="form-label" for="<?= $name ?>"><?= $label ?></label><input class="form-control" id="<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" value="<?= esc(substr($values[$name] ?? '', 0, $length), 'attr') ?>" required></div>
            <?php endforeach ?>
            <div class="col-12"><label class="form-label" for="venue">Venue</label><input class="form-control" id="venue" name="venue" maxlength="150" value="<?= esc($values['venue'] ?? '', 'attr') ?>" required></div>
            <div class="col-12"><label class="form-label" for="address">Alamat</label><input class="form-control" id="address" name="address" maxlength="255" value="<?= esc($values['address'] ?? '', 'attr') ?>" required></div>
        </div>
    </section>
    <section class="portal-card"><h2>Poster Event</h2>
        <label class="form-label" for="poster">File poster</label><input id="poster" name="poster" class="form-control" type="file" accept=".jpg,.jpeg,.png,.webp" data-poster-preview aria-describedby="poster-help">
        <p id="poster-help" class="form-text">JPEG, PNG, atau WebP. Batas <?= esc(number_format(config('Tiketin')->posterMaxBytes / 1048576, 1, ',', '.')) ?> MB.</p>
        <?php $preview = $event ? PosterStorage::presentation($event)[0] : null; ?>
        <img id="poster-preview" class="poster-preview" <?= $preview ? 'src="' . esc($preview, 'attr') . '"' : 'hidden' ?> alt="Pratinjau poster">
    </section>
    <section class="portal-card"><h2>Status Publikasi</h2>
        <p><?= esc(EventManagement::STATUSES[$event['status'] ?? 'draft']) ?></p>
        <p class="form-text">Tindakan publikasi tersedia di detail event.</p>
    </section>
    <p><button class="btn btn-brand">Simpan Event</button> <a class="btn btn-outline-brand" href="<?= site_url($event ? $base . '/' . $event['id'] : $base) ?>">Kembali</a></p>
</form>
<?php endif ?>
<?= $this->endSection() ?>
