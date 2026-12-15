<?php $soldOut = (int) $e['available'] <= 0; ?>
<div class="col-md-6 col-lg-4">
    <div class="card event-card h-100">
        <?php if ($e['poster']): ?><img class="poster" src="<?= base_url('uploads/' . esc($e['poster'], 'url')) ?>" alt="">
        <?php else: ?><div class="poster poster-empty"><i class="bi bi-ticket-perforated"></i></div><?php endif ?>
        <div class="card-body d-flex flex-column">
            <div class="eyebrow"><?= esc($e['category_name']) ?></div>
            <h5 class="card-title"><?= esc($e['event_name']) ?></h5>
            <div class="event-meta"><i class="bi bi-calendar-event"></i> <?= esc(date('D, j M Y', strtotime($e['event_date']))) ?> &middot; <?= esc(substr($e['start_time'], 0, 5)) ?></div>
            <div class="event-meta mb-3"><i class="bi bi-geo-alt"></i> <?= esc($e['venue']) ?></div>
            <div class="d-flex justify-content-between align-items-center gap-2 mt-auto">
                <div>
                    <?php if ($soldOut): ?><span class="badge bg-danger">Sold out</span>
                    <?php else: ?><strong>From <?= rupiah($e['min_price']) ?></strong><div class="small text-muted"><?= (int) $e['available'] ?> left</div><?php endif ?>
                </div>
                <a class="btn btn-primary btn-sm stretched-link" href="<?= site_url('events/' . $e['slug']) ?>">View details</a>
            </div>
        </div>
    </div>
</div>
