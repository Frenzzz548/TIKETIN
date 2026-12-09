<?php
use App\Services\Reporting;
$query = '?' . http_build_query($period->params());
?>
<?= $this->extend('layouts/management') ?>
<?= $this->section('portalHead') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/reports.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<h1 class="portal-heading"><?= esc($title) ?></h1>
<nav class="d-flex gap-2 flex-wrap mb-3" aria-label="Jenis laporan">
    <?php foreach (Reporting::TYPES as $key => [$label]) : ?>
        <?php $params = array_diff_key($period->params(), ['status'=>null,'ticket'=>null]); ?>
        <a class="btn <?= $key === $type ? 'btn-brand' : 'btn-outline-brand' ?>" <?= $key === $type ? 'aria-current="page"' : '' ?>
            href="<?= esc(site_url($actor['role_name'] . '/reports/' . $key) . '?' . http_build_query($params), 'attr') ?>"><?= esc($label) ?></a>
    <?php endforeach ?>
</nav>
<section class="portal-card mb-3">
    <?= $this->include('reports/filters') ?>
</section>
<section class="portal-card">
    <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-3">
        <div><h2 class="mb-1">Ringkasan Periode</h2><p class="mb-0"><?= esc($dateLabel . ' · ' . $period->from . ' sampai ' . $period->to . ' WIB') ?></p></div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-brand" href="<?= esc(site_url($path . '/csv') . $query, 'attr') ?>">Unduh CSV</a>
            <a class="btn btn-outline-brand" href="<?= esc(site_url($path . '/pdf') . $query, 'attr') ?>">Unduh PDF</a>
        </div>
    </div>
    <p class="text-secondary">Nilai mencakup transaksi demo. Simulasi dan Midtrans Sandbox adalah transaksi uji.</p>
    <div class="table-responsive" tabindex="0" aria-label="<?= esc($title, 'attr') ?>"><?= $this->include('reports/table') ?></div>
    <?= view('components/event_pagination', ['path'=>$path,'total'=>$total,'page'=>$page,'params'=>$period->params()]) ?>
</section>
<?= $this->endSection() ?>
