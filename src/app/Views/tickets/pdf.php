<html><head><meta charset="utf-8"><style>
body { font-family: sans-serif; color: #123B72; } .page { page-break-after: always; border: 2px solid #123B72; padding: 18px; }
.page:last-child { page-break-after: auto; } h1 { margin: 0; font-size: 22px; } td { padding: 3px 0; font-size: 12px; vertical-align: top; } .l { color: #666; width: 90px; }
</style></head><body>
<?php foreach ($tickets as $t): ?>
<div class="page">
    <h1>TIKETIN E-TICKET</h1><hr>
    <h2 style="margin:6px 0"><?= esc($t['event_name']) ?></h2>
    <table width="100%">
        <tr><td class="l">Ticket no.</td><td><b><?= esc($t['ticket_code']) ?></b></td></tr>
        <tr><td class="l">Booking no.</td><td><?= esc($t['booking_code']) ?></td></tr>
        <tr><td class="l">Attendee</td><td><?= esc($t['attendee_name']) ?></td></tr>
        <tr><td class="l">Category</td><td><?= esc($t['ticket_name']) ?></td></tr>
        <tr><td class="l">Date &amp; time</td><td><?= esc($t['event_date']) ?>, <?= esc(substr($t['start_time'], 0, 5)) ?> - <?= esc(substr($t['end_time'], 0, 5)) ?></td></tr>
        <tr><td class="l">Venue</td><td><?= esc($t['venue']) ?>, <?= esc($t['address']) ?></td></tr>
        <tr><td class="l">Status</td><td><?= esc($t['status']) ?></td></tr>
    </table>
    <p style="text-align:center"><img src="<?= $t['qr'] ?>" width="200" height="200"></p>
    <p style="text-align:center;font-size:10px;color:#666">One ticket = one person, one check-in. Present this QR code at the entrance.</p>
</div>
<?php endforeach ?>
</body></html>
