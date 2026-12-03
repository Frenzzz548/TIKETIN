<?php use App\Services\Accounts; ?>
<?= $this->extend('layouts/management') ?>
<?= $this->section('content') ?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h1 class="portal-heading mb-0">Pengguna</h1>
    <a class="btn btn-brand" href="<?= site_url('admin/users/create') ?>">Tambah Pengguna</a>
</div>
<section class="portal-card">
    <form class="user-filters" action="<?= site_url('admin/users') ?>" method="get">
        <div><label class="form-label" for="q">Nama atau email</label><input class="form-control" type="search" id="q" name="q" maxlength="100" value="<?= esc($filters['q'], 'attr') ?>"></div>
        <div><label class="form-label" for="role">Peran</label><select class="form-select" id="role" name="role"><option value="">Semua peran</option><?php foreach (Accounts::ROLES as $key => $label) : ?><option value="<?= $key ?>" <?= $filters['role'] === $key ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></div>
        <div><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">Semua status</option><option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Aktif</option><option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select></div>
        <button class="btn btn-outline-brand" type="submit">Terapkan Filter</button>
    </form>
    <?php if (!$users) : ?><p class="mt-4">Tidak ada pengguna yang cocok.</p><?php else : ?>
    <div class="table-responsive mt-3" tabindex="0" aria-label="Daftar pengguna">
        <table class="table table-sm align-middle"><thead><tr><th>Nama dan Email</th><th>Peran</th><th>Status</th><th>Terdaftar</th><th>Terakhir Masuk</th><th>Aksi</th></tr></thead><tbody>
            <?php foreach ($users as $user) : ?>
                <tr><th scope="row"><?= esc($user['name']) ?><small class="d-block text-secondary"><?= esc($user['email']) ?></small></th><td><?= esc(Accounts::ROLES[$user['role_name']]) ?></td><td><span class="status-label <?= $user['status'] === 'active' ? 'status-active' : '' ?>"><?= $user['status'] === 'active' ? 'Aktif' : 'Nonaktif' ?></span></td><td><?= esc(substr($user['created_at'], 0, 10)) ?></td><td><?= esc($user['last_login_at'] ?? 'Belum pernah') ?></td><td><a href="<?= site_url('admin/users/' . (int) $user['id']) ?>" aria-label="Detail <?= esc($user['name'], 'attr') ?>">Detail</a></td></tr>
            <?php endforeach ?>
        </tbody></table>
    </div>
    <?php endif ?>
    <?php if ($pages > 1) : ?>
        <nav class="d-flex flex-wrap gap-3 align-items-center" aria-label="Halaman pengguna">
            <?php if ($page > 1) : ?><a href="<?= esc(site_url('admin/users') . '?' . http_build_query($filters + ['page' => $page - 1]), 'attr') ?>">Sebelumnya</a><?php endif ?>
            <span>Halaman <?= $page ?> dari <?= $pages ?></span>
            <?php if ($page < $pages) : ?><a href="<?= esc(site_url('admin/users') . '?' . http_build_query($filters + ['page' => $page + 1]), 'attr') ?>">Berikutnya</a><?php endif ?>
        </nav>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
