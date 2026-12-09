<div class="mb-3">
    <label class="form-label" for="<?= esc($fieldId, 'attr') ?>"><?= esc($label) ?></label>
    <div class="input-group">
        <input type="password" class="form-control" id="<?= esc($fieldId, 'attr') ?>" name="<?= esc($name, 'attr') ?>"
            autocomplete="<?= esc($autocomplete, 'attr') ?>" required>
        <button class="btn btn-outline-brand" type="button" data-password-toggle="<?= esc($fieldId, 'attr') ?>" aria-controls="<?= esc($fieldId, 'attr') ?>">Tampilkan</button>
    </div>
</div>
