<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#123B72">
    <title><?= esc($title ?? config('Tiketin')->name) ?></title>
    <link rel="icon" href="<?= base_url('assets/images/branding/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/tiketin.css') ?>">
    <?= $this->renderSection('head') ?>
</head>
<body>
    <a class="skip-link" href="#konten">Lewati ke konten utama</a>
    <?= $this->renderSection('body') ?>
</body>
</html>
