<?php use App\Services\Accounts; ?>
<?= $this->extend('layouts/management') ?>
<?= $this->section('content') ?>
<h1 class="portal-heading"><?= esc($title) ?></h1>
<a href="<?= site_url('admin/users') ?>" class="d-inline-block mb-3">Kembali ke Pengguna</a>
<?php if ($showForm) : ?>
    <?php $form = session()->getFlashdata('form') ?? []; ?>
    <form class="portal-card narrow-card" action="<?= site_url($user ? 'admin/users/' . (int) $user['id'] . '/update' : 'admin/users') ?>" method="post">
        <?= csrf_field() ?>
        <?= view('components/account_fields', ['account' => $user]) ?>
        <div class="mb-3"><label class="form-label" for="role">Peran</label><select class="form-select" name="role" id="role" required><?php foreach (Accounts::ROLES as $key => $label) : ?><option value="<?= $key ?>" <?= ($form['role'] ?? $user['role_name'] ?? 'customer') === $key ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?></select></div>
        <div class="mb-3"><label class="form-label" for="status">Status</label><select class="form-select" name="status" id="status" required><option value="active" <?= ($form['status'] ?? $user['status'] ?? 'inactive') === 'active' ? 'selected' : '' ?>>Aktif</option><option value="inactive" <?= ($form['status'] ?? $user['status'] ?? 'inactive') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select></div>
        <?php if (!$user) : ?>
            <?= view('components/password_field', ['fieldId' => 'password', 'name' => 'password', 'label' => 'Password awal', 'autocomplete' => 'new-password']) ?>
            <?= view('components/password_field', ['fieldId' => 'confirmation', 'name' => 'confirmation', 'label' => 'Konfirmasi password', 'autocomplete' => 'new-password']) ?>
        <?php endif ?>
        <button class="btn btn-brand" type="submit">Simpan Pengguna</button>
    </form>
<?php else : ?>
    <?php $path = 'admin/users/' . (int) $user['id']; ?>
    <div class="portal-columns">
        <section class="portal-card">
            <h2><?= esc($user['name']) ?></h2>
            <p><?= esc($user['email']) ?></p><p><?= esc($user['phone'] ?? 'Telepon belum dicatat') ?></p>
            <p><?= esc(Accounts::ROLES[$user['role_name']]) ?> · <?= $user['status'] === 'active' ? 'Aktif' : 'Nonaktif' ?></p>
            <p class="form-text">Terakhir masuk <?= esc($user['last_login_at'] ?? 'belum pernah') ?></p>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <a class="btn btn-outline-brand" href="<?= site_url($path . '/edit') ?>">Edit Akun</a>
                <?php if ($user['id'] !== $actor['id']) : ?>
                    <form method="post" action="<?= site_url($path . '/status') ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-brand" name="status" value="<?= $user['status'] === 'active' ? 'inactive' : 'active' ?>"><?= $user['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form>
                <?php endif ?>
            </div>
        </section>
        <form class="portal-card" method="post" action="<?= site_url($path . '/reset-password') ?>">
            <h2>Atur Ulang Password</h2>
            <?= csrf_field() ?>
            <?= view('components/password_field', ['fieldId' => 'password', 'name' => 'password', 'label' => 'Password baru', 'autocomplete' => 'new-password']) ?>
            <?= view('components/password_field', ['fieldId' => 'confirmation', 'name' => 'confirmation', 'label' => 'Konfirmasi password', 'autocomplete' => 'new-password']) ?>
            <button class="btn btn-brand" type="submit">Atur Ulang Password</button>
        </form>
    </div>
<?php endif ?>
<?= $this->endSection() ?>
