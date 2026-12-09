<?php
use App\Services\EventManagement;
$path = 'admin/event-categories';
$values = (session()->getFlashdata('event_form') ?? []) + ($edit ?? []);
?>
<?= $this->extend('layouts/management') ?>
<?= $this->section('content') ?>
<h1 class="portal-heading">Kategori Event</h1>
<div class="category-management">
    <section class="portal-card">
        <form method="get" action="<?= site_url($path) ?>" class="user-filters">
            <div><label class="form-label" for="q">Cari kategori</label><input id="q" name="q" class="form-control" maxlength="100" value="<?= esc($q, 'attr') ?>"></div>
            <button class="btn btn-outline-brand">Cari</button>
        </form>
        <?php if (!$categories) : ?><p class="mt-3">Tidak ada kategori yang cocok.</p><?php else : ?>
            <div class="table-responsive mt-3" tabindex="0" aria-label="Daftar kategori event"><table class="table table-sm align-middle">
                <thead><tr><th>Kategori</th><th>Event</th><th>Aksi</th></tr></thead><tbody>
                <?php foreach ($categories as $category) : ?>
                    <?php $item = "$path/" . $category['id']; ?>
                    <tr><th><?= esc($category['category_name']) ?></th><td><?= (int) $category['event_count'] ?></td><td><div class="d-flex align-items-center flex-wrap gap-2">
                        <a href="<?= site_url("$item/edit") ?>">Edit</a>
                        <?php if (!(int) $category['event_count'] && !in_array($category['slug'], EventManagement::ORIGINAL_CATEGORIES, true)) : ?>
                            <form method="post" action="<?= site_url("$item/delete") ?>" data-confirm="Hapus kategori ini?"><?= csrf_field() ?><button class="btn btn-outline-brand btn-sm">Hapus</button></form>
                        <?php endif ?>
                    </div></td></tr>
                <?php endforeach ?>
                </tbody></table></div>
        <?php endif ?>
        <?= view('components/event_pagination', ['path'=>$path, 'params'=>['q'=>$q], 'total'=>$total, 'page'=>$page]) ?>
    </section>
    <form class="portal-card" method="post" action="<?= site_url($edit ? "$path/" . $edit['id'] : $path) ?>">
        <h2><?= $edit ? 'Edit Kategori' : 'Tambah Kategori' ?></h2><?= csrf_field() ?>
        <label for="category_name" class="form-label">Nama kategori</label><input id="category_name" name="category_name" class="form-control mb-3" maxlength="100" value="<?= esc($values['category_name'] ?? '', 'attr') ?>" required>
        <label for="description" class="form-label">Deskripsi</label><textarea id="description" name="description" class="form-control mb-3" rows="4" maxlength="255"><?= esc($values['description'] ?? '') ?></textarea>
        <button class="btn btn-brand">Simpan Kategori</button><?php if ($edit) : ?> <a class="btn btn-outline-brand" href="<?= site_url($path) ?>">Batal</a><?php endif ?>
    </form>
</div>
<?= $this->endSection() ?>
