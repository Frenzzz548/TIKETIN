<?php
[$poster, $smallPoster, $fallback, $alt] = \App\Services\PosterStorage::presentation($event);
$detail = site_url('events/' . $event['slug']);
$date = new DateTimeImmutable($event['event_date'] . ' ' . $event['start_time']);
$stock = (int) $event['available_qty'];
$price = $event['lowest_price'];
$status = match (true) {
    $stock > 0 => number_format($stock, 0, ',', '.') . ' tiket tersedia',
    (bool) $event['opens_later'] => 'Segera dibuka',
    (bool) $event['sale_open'] => 'Kuota habis',
    (bool) $event['sale_closed'] => 'Penjualan berakhir',
    default => 'Tiket belum tersedia',
};
?>
<article class="event-card">
    <div class="event-poster">
        <img src="<?= esc($poster, 'attr') ?>"
            <?php if ($smallPoster !== null) : ?>
                srcset="<?= esc($smallPoster, 'attr') ?> 384w, <?= esc($poster, 'attr') ?> 768w"
                sizes="(min-width: 1400px) 300px, (min-width: 1200px) 270px, (min-width: 992px) 300px, (min-width: 768px) 336px, (min-width: 576px) 250px, calc(100vw - 36px)"
            <?php endif ?>
            <?php if ($poster !== $fallback) : ?>
                data-fallback="<?= esc($fallback, 'attr') ?>"
            <?php endif ?>
            width="768" height="432" loading="lazy" decoding="async" alt="<?= esc($alt, 'attr') ?>">
    </div>
    <div class="event-body">
        <p class="event-category"><?= esc($event['category_name']) ?></p>
        <h3><a class="event-detail-link" href="<?= esc($detail, 'attr') ?>"><?= esc($event['event_name']) ?></a></h3>
        <ul class="event-meta list-unstyled">
            <li>
                <img src="<?= base_url('assets/vendor/calendar3.svg') ?>" alt="" width="15" height="15">
                <time datetime="<?= esc($date->format('Y-m-d\TH:i:sP'), 'attr') ?>"><?= esc($dateFormat->format($date)) ?> WIB</time>
            </li>
            <li>
                <img src="<?= base_url('assets/vendor/geo-alt.svg') ?>" alt="" width="16" height="16">
                <span><?= esc($event['venue']) ?><small><?= esc($event['address']) ?></small></span>
            </li>
        </ul>
    </div>
    <div class="event-bottom">
        <div class="event-price">
            <?php if ($price !== null) : ?>
                <?php if ((float) $price === 0.0) : ?>
                    <strong>Gratis</strong>
                <?php else : ?>
                    <small>Mulai dari</small>
                    <strong>Rp <?= esc(number_format((float) $price, str_ends_with((string) $price, '.00') ? 0 : 2, ',', '.')) ?></strong>
                <?php endif ?>
            <?php endif ?>
        </div>
        <span class="event-stock <?= $stock > 0 ? 'is-available' : '' ?>"><?= esc($status) ?></span>
    </div>
</article>
