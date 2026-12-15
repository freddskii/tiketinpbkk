<?php $role = user_role(); $staff = in_array($role, ['admin', 'organizer', 'officer'], true); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tiketin · Event tickets</title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/ticket.svg') ?>">
    <link rel="preload" href="<?= base_url('assets/plus-jakarta-sans.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <script src="<?= base_url('assets/theme.js') ?>"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/app.css') ?>?v=<?= filemtime(FCPATH . 'assets/app.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-<?= $role ? 'xl' : 'md' ?> sticky-top topnav <?= $staff ? 'staff-nav' : '' ?>" aria-label="Main">
    <div class="container">
        <a class="navbar-brand" href="<?= base_url() ?>"><img src="<?= base_url('assets/ticket.svg') ?>" alt="" width="39" height="36">Tiketin</a>
        <button class="navbar-toggler order-2" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu" aria-controls="nav" aria-expanded="false"><i class="bi bi-list"></i></button>
        <div class="collapse navbar-collapse order-3 <?= $role ? 'order-xl-0' : 'order-md-0' ?>" id="nav">
            <ul class="navbar-nav">
                <?php if (! $staff): ?><li class="nav-item"><a class="nav-link" href="<?= base_url() ?>">Home</a></li><?php endif ?>
                <li class="nav-item"><a class="nav-link" href="<?= site_url('events') ?>"><?= $staff ? 'Events' : 'Explore events' ?></a></li>
                <?php if (! $role): ?><li class="nav-item d-sm-none"><a class="nav-link" href="<?= site_url('register') ?>">Sign up</a></li><?php endif ?>
                <?php if ($role === 'customer'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('customer/dashboard') ?>">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('customer/bookings') ?>">My Bookings</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('customer/tickets') ?>">My Tickets</a></li>
                <?php elseif ($staff): ?>
                    <?php if ($role !== 'officer'): ?>
                        <?php foreach (['dashboard' => 'Dashboard', 'events' => 'Manage events', 'bookings' => 'Bookings', 'payments' => 'Payments', 'e-tickets' => 'E-Tickets', 'reports' => 'Reports'] as $path => $label): ?>
                            <li class="nav-item"><a class="nav-link" href="<?= site_url($role . '/' . $path) ?>"><?= $label ?></a></li>
                        <?php endforeach ?>
                    <?php endif ?>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('officer/scan') ?>">Check-in</a></li>
                    <?php if ($role === 'admin'): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#">Admin</a>
                            <ul class="dropdown-menu">
                                <?php foreach (['users' => 'Users', 'event-categories' => 'Event categories', 'settings' => 'Settings', 'logs' => 'Activity log'] as $path => $label): ?>
                                    <li><a class="dropdown-item" href="<?= site_url('admin/' . $path) ?>"><?= $label ?></a></li>
                                <?php endforeach ?>
                            </ul>
                        </li>
                    <?php endif ?>
                <?php endif ?>
            </ul>
        </div>
        <div class="d-flex align-items-center ms-auto order-1 nav-actions">
            <div class="theme-switch" role="group" aria-label="Color theme">
                <button type="button" data-theme-choice="light" aria-label="Light mode" title="Light mode"><i class="bi bi-sun-fill" aria-hidden="true"></i></button>
                <button type="button" data-theme-choice="dark" aria-label="Dark mode" title="Dark mode"><i class="bi bi-moon-stars" aria-hidden="true"></i></button>
            </div>
            <?php if ($role): ?>
                <div class="dropdown">
                    <button class="user-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                        <i class="bi bi-person-circle"></i> <span class="text-truncate"><?= esc(session('name')) ?></span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <div class="dropdown-header text-wrap"><?= esc(session('name')) ?> · <?= esc(ucfirst($role)) ?></div>
                        <a class="dropdown-item" href="<?= site_url('profile') ?>">My profile</a>
                        <form method="post" action="<?= site_url('logout') ?>"><?= csrf_field() ?><button class="dropdown-item">Log out</button></form>
                    </div>
                </div>
            <?php else: ?>
                <a class="login-link" href="<?= site_url('login') ?>">Log in</a>
                <a class="btn btn-primary signup-link" href="<?= site_url('register') ?>">Sign up</a>
            <?php endif ?>
        </div>
    </div>
</nav>

<main class="container pb-5">
    <?php if (session('success')): ?><div role="status" class="alert alert-success"><?= esc(session('success')) ?></div><?php endif ?>
    <?php if (session('error')): ?><div role="alert" class="alert alert-danger"><?= esc(session('error')) ?></div><?php endif ?>
    <?php if (session('errors')): ?><div role="alert" class="alert alert-danger mb-3"><ul class="mb-0"><?php foreach ((array) session('errors') as $m): ?><li><?= esc($m) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <?php if (session('dev_link')): ?><div class="alert alert-info">Dev mode, reset link: <a href="<?= esc(session('dev_link')) ?>"><?= esc(session('dev_link')) ?></a></div><?php endif ?>

    <?= $this->renderSection('content') ?>
</main>

<footer class="site-footer text-center">&copy; <?= date('Y') ?> Tiketin · Online ticket booking</footer>

<script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script defer src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script defer src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script defer src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script>
// Highlight the menu entry for the current page.
document.querySelectorAll('.topnav .nav-link[href^="http"], .topnav a.dropdown-item').forEach(a => {
    const path = new URL(a.href).pathname;
    if (location.pathname === path || location.pathname.startsWith(path + '/')) {
        a.classList.add('active');
        a.setAttribute('aria-current', 'page');
    }
});

document.addEventListener('DOMContentLoaded', () => {
    if (window.jQuery?.fn.DataTable) $('table.dt').DataTable({order: []});
});
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
