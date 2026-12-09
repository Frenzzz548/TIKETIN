<?= $this->extend('layouts/management') ?>
<?= $this->section('content') ?>
<h1 class="portal-heading"><?= $actor['role_name'] === 'officer' ? 'Check-in Event' : 'Kehadiran' ?></h1>
<div class="portal-card">
    <?php if (!$events) : ?><p>Belum ada event yang dapat diakses.</p><?php endif ?>
    <?php foreach ($events as $event) : ?>
        <p class="portal-line">
            <a href="<?= site_url($actor['role_name'] . '/attendance/' . (int) $event['id']) ?>"><?= esc($event['event_name']) ?></a>
            <span><?= esc($event['event_date'] . ' · ' . $event['venue']) ?></span>
        </p>
    <?php endforeach ?>
</div>
<?= $this->endSection() ?>
