<?php
use App\Services\Reporting;
$counts = $officer['counts'];
$selected = $officer['selected'];
$eligible = $counts['checked'] + $counts['remaining'];
?>
<section class="portal-card mb-3" aria-labelledby="officer-event-title">
    <h2 id="officer-event-title">Ringkasan Event Penugasan</h2>
    <form class="row g-2 align-items-end mb-3" method="get">
        <div class="col-sm-8"><label class="form-label" for="officer-event">Event</label>
            <select class="form-select" id="officer-event" name="event">
                <?php foreach ($events as $event) : ?>
                    <option value="<?= (int) $event['id'] ?>" <?= $event['id'] === $selected['id'] ? 'selected' : '' ?>><?= esc($event['event_name']) ?></option>
                <?php endforeach ?>
            </select></div>
        <div class="col-auto"><button class="btn btn-outline-brand">Pilih Event</button></div>
    </form>
    <p><?= esc($selected['event_date'] . ' · ' . substr($selected['start_time'],0,5) . ' WIB · ' . $selected['venue']) ?></p>
    <dl class="metric-grid">
        <?php foreach (['Tiket terbit'=>$counts['issued'],'Peserta tercakup'=>$eligible,'Check-in'=>$counts['checked'],
            'Peserta tersisa'=>$counts['remaining'],'Kehadiran'=>Reporting::percent($counts['checked'],$eligible)] as $label=>$value) : ?>
            <div><dt><?= esc($label) ?></dt><dd><?= esc((string) $value) ?></dd></div>
        <?php endforeach ?>
    </dl>
    <progress class="w-100 mb-3" aria-label="Kehadiran event" max="<?= max(1,$eligible) ?>" value="<?= $counts['checked'] ?>"></progress>
    <a class="btn btn-brand" href="<?= site_url('officer/attendance/' . (int) $selected['id']) ?>">Pindai atau Masukkan Kode</a>
    <h3 class="h6 mt-3">Check-in Terbaru</h3>
    <?php if (!$officer['recent']) : ?><p>Belum ada check-in.</p><?php endif ?>
    <?php foreach ($officer['recent'] as $row) : ?><p class="portal-line"><?= esc($row['attendee_name']) ?><span><?= esc($row['checkin_time']) ?> WIB</span></p><?php endforeach ?>
</section>
