<?php $pages = (int) ceil($total / 12); ?>
<?php if ($pages > 1) : ?>
    <nav class="d-flex align-items-center gap-3 mt-3" aria-label="Paginasi">
        <?php if ($page > 1) : ?><a href="<?= esc(site_url($path) . '?' . http_build_query($params + ['page' => $page - 1]) . ($anchor ?? ''), 'attr') ?>">Sebelumnya</a><?php endif ?>
        <span>Halaman <?= (int) $page ?> dari <?= $pages ?></span>
        <?php if ($page < $pages) : ?><a href="<?= esc(site_url($path) . '?' . http_build_query($params + ['page' => $page + 1]) . ($anchor ?? ''), 'attr') ?>">Berikutnya</a><?php endif ?>
    </nav>
<?php endif ?>
