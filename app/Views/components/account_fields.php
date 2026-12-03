<?php $form = session()->getFlashdata('form') ?? []; ?>
<?php foreach ([
    'name' => ['Nama lengkap', 'text', 'name', 120, true],
    'email' => ['Email', 'email', 'email', 254, true],
    'phone' => ['Nomor telepon (opsional)', 'tel', 'tel', 24, false],
] as $field => [$label, $type, $complete, $length, $required]) : ?>
    <div class="mb-3">
        <label for="<?= $field ?>" class="form-label"><?= $label ?></label>
        <input id="<?= $field ?>" name="<?= $field ?>" class="form-control" type="<?= $type ?>" autocomplete="<?= $complete ?>"
            value="<?= esc($form[$field] ?? $account[$field] ?? '', 'attr') ?>" maxlength="<?= $length ?>" <?= $required ? 'required' : '' ?>>
    </div>
<?php endforeach ?>
