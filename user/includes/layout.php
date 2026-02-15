<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

function user_header(string $title): void
{
    $pdo = Database::pdo();
    $cartCount = 0;
    if (!empty($_SESSION['user_id'])) {
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) AS c FROM cart WHERE user_id = ?');
        $stmt->execute([(int)$_SESSION['user_id']]);
        $cartCount = (int)($stmt->fetch()['c'] ?? 0);
    }

    echo '<!doctype html>';
    echo '<html lang="en">';
    echo '<head>';
    echo '<meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' - ' . e(APP_NAME) . '</title>';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<style>';
    echo 'body{background:#f6f7fb;}';
    echo '.hero{background:linear-gradient(120deg,#111827,#1f2937);color:#fff;border-radius:18px;}';
    echo '.product-card{border:0;border-radius:16px;overflow:hidden;transition:transform 0.2s,box-shadow 0.2s;}';
    echo '.product-card:hover{transform:translateY(-4px);box-shadow:0 8px 24px rgba(0,0,0,0.12);}';
    echo '.nav-pill{border:1px solid #e5e7eb;border-radius:999px;padding:.35rem .75rem;background:#fff;transition:background 0.2s,border-color 0.2s;}';
    echo '.nav-pill:hover{background:#f3f4f6;border-color:#d1d5db;}';
    echo '.navbar-nav .nav-link{transition:color 0.2s;}';
    echo '.navbar-nav .nav-link:hover{color:#111827;}';
    echo '.user-avatar{width:36px;height:36px;border-radius:50%;object-fit:cover;border:2px solid #e5e7eb;}';
    echo '.product-img{width:100%;height:200px;object-fit:cover;border-radius:12px 12px 0 0;background:#f3f4f6;}';
    echo '.product-img:empty{display:block;content:"";background:#f3f4f6 url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'%239ca3af\'%3E%3Cpath d=\'M4 5h16a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zm4 3v8l5-4-5-4z\'/%3E%3C/svg%3E") center/40px no-repeat;}';
    echo '</style>';
    echo '</head>';
    echo '<body>';

    echo '<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom">';
    echo '<div class="container">';
    echo '<a class="navbar-brand fw-semibold d-flex align-items-center" href="' . e(url_for('user/index.php')) . '">';
    echo '<img src="' . e(url_for('assets/images/logo.svg')) . '" alt="' . e(APP_NAME) . '" width="40" height="40" class="me-2">';
    echo e(APP_NAME);
    echo '</a>';
    echo '<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation">';
    echo '<span class="navbar-toggler-icon"></span>';
    echo '</button>';
    echo '<div class="collapse navbar-collapse" id="nav">';
    echo '<ul class="navbar-nav ms-auto align-items-lg-center">';
    echo '<li class="nav-item"><a class="nav-link" href="' . e(url_for('user/index.php')) . '">Home</a></li>';
    echo '<li class="nav-item"><a class="nav-link" href="' . e(url_for('user/about.php')) . '">About</a></li>';
    echo '<li class="nav-item"><a class="nav-link" href="' . e(url_for('user/products.php')) . '">Products</a></li>';
    echo '<li class="nav-item"><a class="nav-link" href="' . e(url_for('user/categories.php')) . '">Categories</a></li>';
    echo '<li class="nav-item ms-lg-2">';
    echo '<a class="nav-link nav-pill position-relative" href="' . e(url_for('user/cart.php')) . '">';
    echo '<span class="me-1">🛒</span>Cart';
    if ($cartCount > 0) {
        echo '<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-dark">' . e((string)$cartCount) . '</span>';
    }
    echo '</a>';
    echo '</li>';

    if (!empty($_SESSION['user_id'])) {
        echo '<li class="nav-item dropdown ms-lg-2">';
        echo '<a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">';
        echo '<img src="https://ui-avatars.com/api/?name=' . urlencode((string)($_SESSION['user_name'] ?? 'User')) . '&background=111827&color=fff&size=36" class="user-avatar me-2" alt="">';
        echo '<span class="d-none d-lg-inline">' . e((string)($_SESSION['user_name'] ?? 'User')) . '</span>';
        echo '</a>';
        echo '<ul class="dropdown-menu dropdown-menu-end">';
        echo '<li><a class="dropdown-item" href="' . e(url_for('user/orders.php')) . '">My Orders</a></li>';
        echo '<li><hr class="dropdown-divider"></li>';
        echo '<li><a class="dropdown-item" href="' . e(url_for('user/logout.php')) . '">Logout</a></li>';
        echo '</ul>';
        echo '</li>';
    } else {
        echo '<li class="nav-item"><a class="nav-link" href="' . e(url_for('user/login.php')) . '">Login</a></li>';
        echo '<li class="nav-item"><a class="nav-link" href="' . e(url_for('user/register.php')) . '">Register</a></li>';
    }
    echo '</ul>';
    echo '</div>';
    echo '</div>';
    echo '</nav>';

    echo '<main class="container py-4">';
}

function user_footer(): void
{
    echo '</main>';
    echo '<footer class="border-top bg-white">';
    echo '<div class="container py-4">';
    echo '<div class="row g-3 align-items-center">';
    echo '<div class="col-md-6">';
    echo '<div class="d-flex align-items-center mb-2">';
    echo '<img src="' . e(url_for('assets/images/logo.svg')) . '" alt="' . e(APP_NAME) . '" width="30" height="30" class="me-2">';
    echo '<div class="fw-semibold">' . e(APP_NAME) . '</div>';
    echo '</div>';
    echo '<div class="text-muted small">Contact: ' . e(CONTACT_EMAIL) . '</div>';
    echo '<div class="mt-2"><a href="' . e(url_for('user/chat.php')) . '" class="btn btn-sm btn-outline-primary">💬 Chat Support</a></div>';
    echo '</div>';
    echo '<div class="col-md-6 text-md-end">';
    echo '<div class="text-muted small">© ' . e((string)date('Y')) . ' ' . e(APP_NAME) . '</div>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    echo '</footer>';

    echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
    echo '</body>';
    echo '</html>';
}
