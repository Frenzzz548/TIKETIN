<?= $this->extend('layouts/base') ?>
<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/portal.css') ?>">
<script defer src="<?= base_url('assets/js/portal.js') ?>"></script>
<?= $this->endSection() ?>
<?= $this->section('body') ?>
<main id="konten" class="auth-shell" tabindex="-1">
    <div class="auth-content">
        <a href="<?= site_url('/') ?>"><img src="<?= base_url('assets/images/branding/logo.svg') ?>" alt="TIKETIN — Beranda" width="153" height="40"></a>
        <h1><?= $register ? 'Buat Akun' : 'Masuk ke TIKETIN' ?></h1>
        <?= $this->include('components/flash') ?>
        <form action="<?= site_url($register ? 'auth/register' : 'auth/login') ?>" method="post">
            <?= csrf_field() ?>
            <?php if ($register) : ?>
                <?= $this->include('components/account_fields') ?>
            <?php else : ?>
                <div class="mb-3"><label for="email" class="form-label">Email</label><input id="email" name="email" type="email" class="form-control" autocomplete="username" maxlength="254" required></div>
            <?php endif ?>
            <?= view('components/password_field', ['fieldId' => 'password', 'name' => 'password', 'label' => 'Password', 'autocomplete' => $register ? 'new-password' : 'current-password']) ?>
            <?php if ($register) : ?>
                <?= view('components/password_field', ['fieldId' => 'confirmation', 'name' => 'confirmation', 'label' => 'Konfirmasi password', 'autocomplete' => 'new-password']) ?>
            <?php endif ?>
            <button type="submit" class="btn btn-brand w-100"><?= $register ? 'Daftar' : 'Masuk' ?></button>
        </form>
        <p class="mt-3"><?= $register ? 'Sudah punya akun?' : 'Belum punya akun?' ?> <a href="<?= site_url($register ? 'login' : 'register') ?>"><?= $register ? 'Masuk' : 'Daftar' ?></a></p>
        <a class="d-inline-block mt-3" href="<?= site_url('/') ?>">Kembali ke Beranda</a>
    </div>
    <aside class="auth-photo" aria-hidden="true">
        <img src="<?= base_url('assets/images/events/gema-panggung-surabaya.webp') ?>" alt="" width="768" height="432">
    </aside>
</main>
<?= $this->endSection() ?>
