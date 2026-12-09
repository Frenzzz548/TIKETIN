<?= $this->extend('layouts/base') ?>

<?= $this->section('head') ?>
<meta name="description" content="Jelajahi katalog demo konser, workshop, dan festival di Surabaya dan sekitarnya bersama TIKETIN.">
<link rel="stylesheet" href="<?= base_url('assets/css/storefront.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/portal.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/events.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/transactions.css') ?>">
<script src="<?= base_url('assets/vendor/bootstrap.min.js') ?>" defer></script>
<script src="<?= base_url('assets/js/storefront.js') ?>" defer></script>
<script src="<?= base_url('assets/js/portal.js') ?>" defer></script>
<script src="<?= base_url('assets/js/transactions.js') ?>" defer></script>
<?= $this->endSection() ?>

<?= $this->section('body') ?>
<?= $this->include('components/navbar') ?>
<main id="konten" tabindex="-1">
    <?= $this->renderSection('content') ?>
</main>
<?= $this->include('components/footer') ?>
<?= $this->endSection() ?>
