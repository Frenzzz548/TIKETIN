<?= $this->extend('layouts/management') ?>
<?= $this->section('content') ?>
<h1 class="portal-heading">Periksa Filter Laporan</h1>
<section class="portal-card">
    <p role="alert"><?= esc($message) ?></p>
    <a href="<?= site_url($path) ?>">Buka laporan tanpa filter</a>
</section>
<?= $this->endSection() ?>
