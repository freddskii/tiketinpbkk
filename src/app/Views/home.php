<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="hero">
    <h1>Find your next <span>event.</span></h1>
    <p>Seminars, concerts, festivals and more. Book online, get your e-ticket instantly.</p>
    <form class="search-pill" action="<?= site_url('events') ?>">
        <i class="bi bi-search"></i>
        <input name="q" placeholder="Search event or venue..." aria-label="Search event or venue">
        <button class="btn btn-primary">Search</button>
    </form>
</div>
<div class="chips">
    <?php foreach ($categories as $c): ?><a class="chip" href="<?= site_url('events?category=' . $c['id']) ?>"><?= esc($c['category_name']) ?></a><?php endforeach ?>
</div>
<h4 class="section-title">Upcoming events</h4>
<div class="row g-4 mb-5"><?php foreach ($upcoming as $e) echo view('events/_card', ['e' => $e]); ?>
    <?php if (! $upcoming): ?><p class="text-muted">No upcoming events yet.</p><?php endif ?></div>
<h4 class="section-title">Newest</h4>
<div class="row g-4"><?php foreach ($newest as $e) echo view('events/_card', ['e' => $e]); ?></div>
<?= $this->endSection() ?>
