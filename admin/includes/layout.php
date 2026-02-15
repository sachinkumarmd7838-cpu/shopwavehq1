<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

function admin_header(string $title): void
{
    $flashError = get_flash('error');
    $flashSuccess = get_flash('success');

    $isLoggedIn = !empty($_SESSION['admin_id']);

    echo '<!doctype html>';
    echo '<html lang="en">';
    echo '<head>';
    echo '<meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' - ' . e(APP_NAME) . ' Admin</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<style>';
    echo 'body{background:#f6f7fb;}';
    echo '.swhq-shell{min-height:100vh;display:flex;}';
    echo '.swhq-sidebar{width:260px;flex:0 0 260px;background:#111827;color:#fff;}';
    echo '.swhq-brand{padding:18px 18px 10px;font-weight:700;letter-spacing:.2px;}';
    echo '.swhq-sub{padding:0 18px 14px;color:rgba(255,255,255,.7);font-size:.875rem;}';
    echo '.swhq-nav a{display:flex;align-items:center;gap:10px;padding:10px 18px;color:rgba(255,255,255,.85);text-decoration:none;border-radius:10px;margin:4px 10px;}';
    echo '.swhq-nav a:hover{background:rgba(255,255,255,.08);color:#fff;}';
    echo '.swhq-topbar{background:#fff;border-bottom:1px solid #e5e7eb;}';
    echo '.swhq-content{flex:1;min-width:0;}';
    echo '.swhq-page{padding:22px;}';
    echo '@media (max-width: 991px){.swhq-sidebar{display:none;}}';
    echo '</style>';
    echo '</head>';
    echo '<body>';

    if ($isLoggedIn) {
        echo '<div class="swhq-shell">';
        echo '<aside class="swhq-sidebar">';
        echo '<div class="swhq-brand d-flex align-items-center">';
    echo '<img src="' . e(url_for('assets/images/logo.svg')) . '" alt="' . e(APP_NAME) . '" width="30" height="30" class="me-2">';
    echo e(APP_NAME);
    echo '</div>';
        echo '<div class="swhq-sub">Admin Panel</div>';
        echo '<nav class="swhq-nav">';
        echo '<a href="' . e(url_for('admin/index.php')) . '">Dashboard</a>';
        echo '<li><a class="nav-link" href="' . e(url_for('admin/products.php')) . '">Products</a></li>';
        echo '<li><a class="nav-link" href="' . e(url_for('admin/categories.php')) . '">Categories</a></li>';
        echo '<li><a class="nav-link" href="' . e(url_for('admin/orders.php')) . '">Orders</a></li>';
        echo '<a href="' . e(url_for('admin/returns.php')) . '">Returns & Cancellations</a>';
        echo '<a href="' . e(url_for('admin/payments.php')) . '">Payments</a>';
        echo '<a href="' . e(url_for('admin/chat.php')) . '">Chat Support</a>';
        echo '<a href="' . e(url_for('admin/notifications.php')) . '">Notifications</a>';
        echo '<a href="' . e(url_for('admin/users.php')) . '">Users</a>';
        echo '<a href="' . e(url_for('admin/profile.php')) . '">My Profile</a>';
        echo '</nav>';
        echo '<div class="px-3 pt-3">';
        echo '<div class="small" style="color:rgba(255,255,255,.7);">Signed in as</div>';
        echo '<div class="fw-semibold">' . e((string)($_SESSION['admin_name'] ?? 'Admin')) . '</div>';
        echo '<div class="mt-3"><a class="btn btn-outline-light btn-sm w-100" href="' . e(url_for('admin/logout.php')) . '">Logout</a></div>';
        echo '</div>';
        echo '</aside>';

        echo '<div class="swhq-content">';
        echo '<div class="swhq-topbar">';
        echo '<div class="container-fluid py-2 d-flex align-items-center justify-content-between">';
        echo '<div class="fw-semibold">' . e($title) . '</div>';
        echo '<div class="text-muted small">' . e(APP_NAME) . '</div>';
        echo '</div>';
        echo '</div>';

        echo '<main class="swhq-page">';
    } else {
        echo '<main class="container py-4">';
    }

    if ($flashError) {
        echo '<div class="alert alert-danger">' . e($flashError) . '</div>';
    }

    if ($flashSuccess) {
        echo '<div class="alert alert-success">' . e($flashSuccess) . '</div>';
    }
}

function admin_footer(): void
{
    $isLoggedIn = !empty($_SESSION['admin_id']);

    echo '</main>';
    if ($isLoggedIn) {
        echo '</div>';
        echo '</div>';
    }
    echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
    echo '</body>';
    echo '</html>';
}
