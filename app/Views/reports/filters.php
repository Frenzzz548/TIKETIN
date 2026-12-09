<?php
use App\Services\Reporting;
use App\Services\TransactionRead;
$statuses = $type ? Reporting::statuses($type) : [];
?>
<form class="row g-2 align-items-end" method="get" action="<?= site_url($path) ?>" aria-label="Filter periode dan event">
    <div class="col-sm-6 col-lg-3"><label for="report-from" class="form-label">Dari tanggal</label>
        <input id="report-from" class="form-control" type="date" name="from" value="<?= esc($period->from, 'attr') ?>" required></div>
    <div class="col-sm-6 col-lg-3"><label for="report-to" class="form-label">Sampai tanggal</label>
        <input id="report-to" class="form-control" type="date" name="to" value="<?= esc($period->to, 'attr') ?>" required></div>
    <div class="col-sm-6 col-lg-3"><label for="report-event" class="form-label">Event</label>
        <select id="report-event" name="event" class="form-select">
            <option value="">Semua event</option>
            <?php foreach ($events as $event) : ?><option value="<?= (int) $event['id'] ?>" <?= (int) $event['id'] === $period->event ? 'selected' : '' ?>><?= esc($event['event_name']) ?></option><?php endforeach ?>
        </select></div>
    <div class="col-sm-6 col-lg-3"><label for="report-category" class="form-label">Kategori event</label>
        <select id="report-category" name="category" class="form-select">
            <option value="">Semua kategori</option>
            <?php foreach ($categories as $category) : ?><option value="<?= (int) $category['id'] ?>" <?= (int) $category['id'] === $period->category ? 'selected' : '' ?>><?= esc($category['category_name']) ?></option><?php endforeach ?>
        </select></div>
    <?php if ($type && Reporting::usesTicket($type)) : ?>
        <div class="col-sm-6 col-lg-3"><label for="report-ticket" class="form-label">Kategori tiket</label>
            <select id="report-ticket" name="ticket" class="form-select">
                <option value="">Semua kategori tiket</option>
                <?php foreach ($tickets as $ticket) : ?><option value="<?= (int) $ticket['id'] ?>" <?= (int) $ticket['id'] === $period->ticket ? 'selected' : '' ?>><?= esc($ticket['event_name'] . ' · ' . $ticket['ticket_name']) ?></option><?php endforeach ?>
            </select></div>
    <?php endif ?>
    <div class="col-sm-6 col-lg-3"><label for="report-provider" class="form-label">Penyedia</label>
        <select id="report-provider" name="provider" class="form-select">
            <option value="">Semua penyedia</option>
            <?php foreach (TransactionRead::PROVIDERS as $key => $label) : ?><option value="<?= esc($key, 'attr') ?>" <?= $key === $period->provider ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
        </select></div>
    <?php if ($statuses) : ?>
        <div class="col-sm-6 col-lg-3"><label for="report-status" class="form-label">Status</label>
            <select id="report-status" name="status" class="form-select">
                <option value="">Semua status</option>
                <?php foreach ($statuses as $key => $label) : ?><option value="<?= esc($key, 'attr') ?>" <?= $key === $period->status ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach ?>
            </select></div>
    <?php endif ?>
    <div class="col-auto d-flex gap-2"><button class="btn btn-brand">Terapkan Filter</button>
        <a class="btn btn-outline-brand" href="<?= site_url($path) ?>">Reset</a></div>
</form>
