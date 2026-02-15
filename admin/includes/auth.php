<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin_login(): void
{
    if (!is_admin_logged_in()) {
        set_flash('error', 'Please login to continue.');
        redirect(url_for('admin/login.php'));
    }
}

function current_admin_id(): int
{
    return (int)($_SESSION['admin_id'] ?? 0);
}

function current_admin_name(): string
{
    return (string)($_SESSION['admin_name'] ?? 'Admin');
}
