<?php $role = user_role(); $staff = in_array($role, ['admin', 'organizer', 'officer'], true); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TIKETIN</title>
    <script>
        (function () {
            var t = localStorage.getItem('theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/app.css') ?>?v=<?= filemtime(FCPATH . 'assets/app.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-xl sticky-top topnav mb-4">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="<?= base_url() ?>"><i class="bi bi-ticket-perforated-fill"></i> TIKETIN</a>
        <button type="button" class="theme-toggle ms-auto me-2 order-xl-last ms-xl-2 me-xl-0" id="themeToggle" aria-label="Switch between light and dark mode" title="Light / dark mode"><i class="bi bi-moon"></i><i class="bi bi-sun"></i></button>
        <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu"><i class="bi bi-list"></i></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="<?= site_url('events') ?>">Events</a></li>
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
            <div class="d-flex align-items-center gap-2">
                <?php if ($role): ?>
                    <a class="user-link small" href="<?= site_url('profile') ?>"><i class="bi bi-person-circle"></i> <?= esc(session('name')) ?> (<?= esc($role) ?>)</a>
                    <form method="post" action="<?= site_url('logout') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary">Logout</button></form>
                <?php else: ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('login') ?>">Login</a>
                    <a class="btn btn-sm btn-primary" href="<?= site_url('register') ?>">Register</a>
                <?php endif ?>
            </div>
        </div>
    </div>
</nav>

<main class="container pb-5">
    <?php if (session('success')): ?><div class="alert alert-success"><?= esc(session('success')) ?></div><?php endif ?>
    <?php if (session('error')): ?><div class="alert alert-danger"><?= esc(session('error')) ?></div><?php endif ?>
    <?php if (session('errors')): ?><div class="alert alert-danger mb-3"><ul class="mb-0"><?php foreach ((array) session('errors') as $m): ?><li><?= esc($m) ?></li><?php endforeach ?></ul></div><?php endif ?>
    <?php if (session('dev_link')): ?><div class="alert alert-info">Dev mode, reset link: <a href="<?= esc(session('dev_link')) ?>"><?= esc(session('dev_link')) ?></a></div><?php endif ?>

    <?= $this->renderSection('content') ?>
</main>

<footer class="site-footer text-center">&copy; <?= date('Y') ?> TIKETIN - Online Ticket Booking</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script>
$('table.dt').DataTable({order: []});

// Highlight the menu entry for the current page.
document.querySelectorAll('.topnav .nav-link[href^="http"], .topnav .dropdown-item').forEach(a => {
    const path = new URL(a.href).pathname;
    if (location.pathname === path || location.pathname.startsWith(path + '/')) a.classList.add('active');
});

document.getElementById('themeToggle').addEventListener('click', () => {
    const next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-bs-theme', next);
    localStorage.setItem('theme', next);
    document.dispatchEvent(new Event('themechange'));
});
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
