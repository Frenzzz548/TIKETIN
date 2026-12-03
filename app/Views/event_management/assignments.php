<?php $path = $base . '/' . $event['id'] . '/assignments'; ?>
<?= $this->extend('layouts/management') ?>
<?= $this->section('content') ?>
<a href="<?= site_url($base . '/' . $event['id']) ?>">Kembali ke Detail Event</a>
<h1 class="portal-heading mt-2">Penugasan Petugas</h1><p class="mb-3"><?= esc($event['event_name']) ?></p>
<div class="portal-columns">
    <section class="portal-card"><h2>Petugas Ditugaskan</h2>
        <?php if (!$assigned) : ?><p>Belum ada petugas yang ditugaskan.</p><?php endif ?>
        <?php foreach ($assigned as $person) : ?>
            <div class="portal-line align-items-center"><span><?= esc($person['name']) ?> · <?= $person['status'] === 'active' ? 'Aktif' : 'Nonaktif' ?></span>
                <?php if ($event['status'] !== 'archived') : ?><form method="post" action="<?= site_url("$path/" . $person['id'] . '/remove') ?>" data-confirm="Lepaskan penugasan petugas ini?"><?= csrf_field() ?><button class="btn btn-outline-brand btn-sm">Lepaskan</button></form><?php endif ?>
            </div>
        <?php endforeach ?>
    </section>
    <?php if ($event['status'] !== 'archived') : ?>
    <section class="portal-card"><h2>Tambah Petugas</h2>
        <form method="get" action="<?= site_url($path) ?>" class="user-filters mb-3"><div><label class="form-label" for="q">Cari nama petugas</label><input id="q" name="q" class="form-control" value="<?= esc($q, 'attr') ?>"></div><button class="btn btn-outline-brand">Cari</button></form>
        <?php if (!$officers) : ?><p>Tidak ada petugas aktif yang cocok.</p><?php else : ?>
            <form method="post" action="<?= site_url($path) ?>"><?= csrf_field() ?>
                <label class="form-label" for="officer_id">Petugas aktif</label><select id="officer_id" name="officer_id" class="form-select mb-3" required>
                    <option value="">Pilih petugas</option><?php foreach ($officers as $officer) : ?><option value="<?= (int) $officer['id'] ?>"><?= esc($officer['name']) ?></option><?php endforeach ?>
                </select><button class="btn btn-brand">Tugaskan</button>
            </form>
        <?php endif ?>
    </section>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
