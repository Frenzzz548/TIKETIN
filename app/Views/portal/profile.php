<?php use App\Services\Accounts; ?>
<?= $this->extend($actor['role_name'] === 'customer' ? 'layouts/public' : 'layouts/management') ?>
<?= $this->section('content') ?>
<div class="<?= $actor['role_name'] === 'customer' ? 'container py-5' : '' ?>">
    <h1 class="portal-heading">Profil Saya</h1>
    <p class="mb-3 text-secondary"><?= esc(Accounts::ROLES[$actor['role_name']]) ?> · Bergabung <?= esc(substr($actor['created_at'], 0, 10)) ?></p>
    <?php if ($actor['role_name'] === 'customer') : ?><?= $this->include('components/flash') ?><?php endif ?>
    <div class="portal-columns">
        <form class="portal-card" method="post" action="<?= site_url('profile/update') ?>">
            <h2>Informasi Akun</h2>
            <?= csrf_field() ?>
            <?= view('components/account_fields', ['account' => $actor]) ?>
            <p class="form-text mb-2">Masukkan password saat ini bila mengubah email.</p>
            <label class="form-label" for="confirm-email">Password saat ini</label>
            <input class="form-control mb-3" id="confirm-email" name="current_password" type="password" autocomplete="current-password">
            <button class="btn btn-brand" type="submit">Simpan Profil</button>
        </form>
        <form class="portal-card" method="post" action="<?= site_url('profile/password') ?>">
            <h2>Ubah Password</h2>
            <?= csrf_field() ?>
            <?= view('components/password_field', ['fieldId' => 'current-password', 'name' => 'current_password', 'label' => 'Password saat ini', 'autocomplete' => 'current-password']) ?>
            <?= view('components/password_field', ['fieldId' => 'new-password', 'name' => 'password', 'label' => 'Password baru', 'autocomplete' => 'new-password']) ?>
            <?= view('components/password_field', ['fieldId' => 'confirm-password', 'name' => 'confirmation', 'label' => 'Konfirmasi password baru', 'autocomplete' => 'new-password']) ?>
            <button class="btn btn-brand" type="submit">Ubah Password</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
