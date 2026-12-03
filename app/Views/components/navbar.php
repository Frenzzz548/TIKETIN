<?php $navigationActor = $actor ?? (new \App\Services\Accounts())->actor(); ?>
<header class="site-header">
    <nav class="navbar navbar-expand-lg container" aria-label="Navigasi utama">
        <a class="navbar-brand" href="<?= site_url('/') ?>" aria-label="TIKETIN, Beranda">
            <img src="<?= base_url('assets/images/branding/logo.svg') ?>" alt="TIKETIN" width="153" height="40">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navigasi"
            aria-controls="navigasi" aria-expanded="false" aria-label="Buka atau tutup navigasi">
            <img src="<?= base_url('assets/vendor/list.svg') ?>" width="25" height="25" alt="">
        </button>
        <div class="collapse navbar-collapse" id="navigasi">
            <ul class="navbar-nav mx-lg-auto">
                <li><a class="nav-link" href="<?= site_url('/') ?>">Beranda</a></li>
                <li><a class="nav-link" href="<?= site_url('events') ?>">Event</a></li>
                <li><a class="nav-link" href="<?= site_url('events') ?>#kategori">Kategori</a></li>
                <li><a class="nav-link" href="<?= site_url('/') ?>#cara-beli">Cara Beli</a></li>
                <li><a class="nav-link" href="<?= site_url('/') ?>#bantuan">Bantuan</a></li>
            </ul>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-brand header-search" href="<?= site_url('events') ?>#pencarian" aria-label="Cari Event">
                    <img src="<?= base_url('assets/vendor/search.svg') ?>" alt="" width="15" height="15">
                </a>
                <?php if ($navigationActor) : ?>
                    <?= view('components/account_menu', ['actor' => $navigationActor]) ?>
                <?php else : ?>
                    <a class="btn btn-outline-brand" href="<?= site_url('login') ?>">Masuk</a>
                    <a class="btn btn-brand" href="<?= site_url('register') ?>">Daftar</a>
                <?php endif ?>
            </div>
        </div>
    </nav>
</header>
