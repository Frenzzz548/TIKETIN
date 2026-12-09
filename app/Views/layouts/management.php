<?= $this->extend('layouts/base') ?>

<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/portal.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/events.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/transactions.css') ?>">
<script defer src="<?= base_url('assets/vendor/bootstrap.min.js') ?>"></script>
<script defer src="<?= base_url('assets/js/portal.js') ?>"></script>
<script defer src="<?= base_url('assets/js/event-management.js') ?>"></script>
<?= $this->renderSection('portalHead') ?>
<?= $this->endSection() ?>

<?= $this->section('body') ?>
<div class="portal-shell">
    <aside class="portal-sidebar">
        <a href="<?= site_url('/') ?>" aria-label="TIKETIN, Beranda">
            <img src="<?= base_url('assets/images/branding/logo-inverse.svg') ?>" alt="TIKETIN" width="138" height="36">
        </a>
        <button type="button" class="btn btn-sm btn-outline-light d-lg-none float-end" data-bs-toggle="collapse" data-bs-target="#portal-navigation" aria-controls="portal-navigation" aria-expanded="false">Menu</button>
        <nav class="collapse d-lg-grid" id="portal-navigation" aria-label="Navigasi portal">
            <a href="<?= \App\Services\Accounts::destination($actor) ?>" <?= $title === 'Dasbor' ? 'aria-current="page"' : '' ?>>Dasbor</a>
            <?php if ($actor['role_name'] === 'admin') : ?>
                <a href="<?= site_url('admin/users') ?>" <?= $title === 'Pengguna' ? 'aria-current="page"' : '' ?>>Pengguna</a>
                <a href="<?= site_url('admin/event-categories') ?>" <?= $title === 'Kategori Event' ? 'aria-current="page"' : '' ?>>Kategori Event</a>
            <?php endif ?>
            <?php if ($actor['role_name'] !== 'customer') : ?>
                <a href="<?= site_url($actor['role_name'] . '/events') ?>" <?= $title === 'Event' ? 'aria-current="page"' : '' ?>><?= match ($actor['role_name']) { 'organizer' => 'Event Saya', 'officer' => 'Event Penugasan', default => 'Event' } ?></a>
                <a href="<?= site_url($actor['role_name'] . '/attendance') ?>" <?= str_starts_with($title, 'Kehadiran') ? 'aria-current="page"' : '' ?>><?= $actor['role_name'] === 'officer' ? 'Check-in' : 'Kehadiran' ?></a>
            <?php endif ?>
            <?php if (in_array($actor['role_name'], ['admin', 'organizer'], true)) : ?>
                <a href="<?= site_url($actor['role_name'] . '/bookings') ?>">Pemesanan</a>
                <a href="<?= site_url($actor['role_name'] . '/payments') ?>">Pembayaran</a>
                <a href="<?= site_url($actor['role_name'] . '/reports') ?>">Laporan</a>
            <?php endif ?>
            <a href="<?= site_url('profile') ?>" <?= $title === 'Profil Saya' ? 'aria-current="page"' : '' ?>>Profil Saya</a>
            <a href="<?= site_url('/') ?>">Beranda TIKETIN</a>
        </nav>
    </aside>
    <div>
        <header class="portal-topbar">
            <nav aria-label="Breadcrumb" class="small">
                <a href="<?= \App\Services\Accounts::destination($actor) ?>"><?= esc(\App\Services\Accounts::ROLES[$actor['role_name']]) ?></a>
                <span aria-current="page"> / <?= esc($title) ?></span>
            </nav>
            <?= $this->include('components/account_menu') ?>
        </header>
        <main class="portal-main" id="konten" tabindex="-1">
            <?= $this->include('components/flash') ?>
            <?= $this->renderSection('content') ?>
        </main>
    </div>
</div>
<?= $this->endSection() ?>
