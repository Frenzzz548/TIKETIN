<?php $message = session()->getFlashdata('message'); ?>
<?php $error = session()->getFlashdata('error'); ?>
<?php if (is_string($error) && $error !== '') : ?>
    <p class="alert alert-danger" role="alert"><?= esc($error) ?></p>
<?php endif ?>
<?php if (is_string($message) && $message !== '') : ?>
    <p class="alert alert-info" role="status"><?= esc($message) ?></p>
<?php endif ?>
