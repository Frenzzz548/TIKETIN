<footer class="site-footer">
    <div class="container">
        <div class="footer-inner">
            <div>
                <a href="<?= site_url('/') ?>">
                    <img src="<?= base_url('assets/images/branding/logo-inverse.svg') ?>" alt="TIKETIN" width="153" height="40" decoding="async">
                </a>
                <p>Jelajahi event di Surabaya dan sekitarnya.</p>
            </div>
            <nav aria-label="Navigasi footer">
                <a href="<?= site_url('events') ?>">Event</a>
                <a href="<?= site_url('events') ?>#kategori">Kategori</a>
                <a href="<?= site_url('/') ?>#cara-beli">Cara Beli</a>
                <a href="<?= site_url('/') ?>#bantuan">Bantuan</a>
            </nav>
        </div>
        <div class="footer-detail">
            <small>&copy; <?= esc($year) ?> TIKETIN</small>
            <small>Proyek PBKK</small>
        </div>
    </div>
</footer>
