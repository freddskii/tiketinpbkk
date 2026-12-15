<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<section class="hero">
    <h1>Find your next<br><span>favorite event.</span></h1>
    <p>Discover concerts, workshops, festivals, and more.</p>
    <form class="event-search" role="search" action="<?= site_url('events') ?>">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="q" placeholder="Event name or venue" aria-label="Search by event or venue">
        <button class="btn btn-primary">Search</button>
    </form>
</section>

<nav class="categories" aria-label="Browse events by category">
    <a class="category-link" href="<?= site_url('events') ?>"><i class="bi bi-grid-fill" aria-hidden="true"></i>All events</a>
    <?php foreach ($categories as $c): ?>
        <a class="category-link" href="<?= site_url('events?category=' . $c['id']) ?>">
            <i class="bi bi-<?= category_icon($c['category_name']) ?>" aria-hidden="true"></i><?= esc($c['category_name']) ?>
        </a>
    <?php endforeach ?>
</nav>

<div class="section-heading">
    <h2>Upcoming events</h2>
    <a href="<?= site_url('events') ?>">View all <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
</div>
<?php if ($upcoming): ?>
    <?= view('events/_grid', ['events' => $upcoming]) ?>
<?php else: ?>
    <p class="text-muted">No upcoming events yet. Check back soon.</p>
<?php endif ?>

<?php
// Avoid repeating the same cards when there are only a few events.
$shown = array_column($upcoming, 'id');
$newest = array_filter($newest, static fn ($e) => ! in_array($e['id'], $shown, true));
?>
<?php if ($newest): ?>
    <div class="section-heading mt-5"><h2>Recently added</h2></div>
    <?= view('events/_grid', ['events' => $newest]) ?>
<?php endif ?>
<?= $this->endSection() ?>
