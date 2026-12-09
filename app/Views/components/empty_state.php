<div class="empty-state">
    <img src="<?= base_url('assets/images/categories/all.svg') ?>" alt="" width="32" height="32">
    <h3><?= esc($heading) ?></h3>
    <p><?= esc($message) ?></p>
    <?php if (isset($resetUrl)) : ?>
        <a class="btn btn-outline-brand" href="<?= esc($resetUrl, 'attr') ?>">Lihat Semua Event</a>
    <?php endif ?>
</div>
