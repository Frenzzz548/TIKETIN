<details class="account-menu">
    <summary class="btn btn-outline-brand"><?= esc($actor['name']) ?></summary>
    <div class="account-panel">
        <a href="<?= \App\Services\Accounts::destination($actor) ?>">Dasbor</a>
        <?php if ($actor['role_name'] === 'customer') : ?>
            <a href="<?= site_url('customer/bookings') ?>">Pemesanan Saya</a>
            <a href="<?= site_url('customer/payments') ?>">Pembayaran Saya</a>
            <a href="<?= site_url('customer/tickets') ?>">Tiket Saya</a>
        <?php endif ?>
        <a href="<?= site_url('profile') ?>">Profil Saya</a>
        <form action="<?= site_url('logout') ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit">Keluar</button>
        </form>
    </div>
</details>
