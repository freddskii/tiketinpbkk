<?php
$date = strtotime($e['event_date']);
$poster = event_poster($e);
$icon = category_icon($e['category_name']);
?>
<article class="card event-card">
    <div class="event-cover">
        <?php if ($poster): ?>
            <img class="poster" src="<?= esc($poster) ?>" alt="" loading="lazy">
        <?php else: ?>
            <div class="poster poster-empty"><i class="bi bi-<?= $icon ?>" aria-hidden="true"></i></div>
        <?php endif ?>
        <time class="event-date" datetime="<?= esc($e['event_date']) ?>">
            <?= date('M', $date) ?><strong><?= date('j', $date) ?></strong>
        </time>
    </div>
    <div class="card-body d-flex flex-column">
        <div class="event-category"><i class="bi bi-<?= $icon ?>" aria-hidden="true"></i> <?= esc($e['category_name']) ?></div>
        <h3 class="card-title"><a class="stretched-link" href="<?= site_url('events/' . $e['slug']) ?>"><?= esc($e['event_name']) ?></a></h3>
        <div class="event-info">
            <span class="event-meta"><i class="bi bi-clock"></i> <?= date('D, j M Y', $date) ?> · <?= esc(substr($e['start_time'], 0, 5)) ?></span>
            <span class="event-meta"><i class="bi bi-geo-alt"></i> <?= esc($e['venue']) ?></span>
        </div>
        <div class="event-price mt-auto">
            <?php if ((int) $e['available'] <= 0): ?>
                <span class="badge bg-danger">Sold out</span>
            <?php else: ?>
                <span>From <strong><?= rupiah($e['min_price']) ?></strong> · <?= (int) $e['available'] ?> left</span>
            <?php endif ?>
            <span class="event-action">View details <i class="bi bi-arrow-up-right"></i></span>
        </div>
    </div>
</article>
