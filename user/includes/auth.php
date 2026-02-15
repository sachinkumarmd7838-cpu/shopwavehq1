<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

function user_is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function require_user_login(): void
{
    if (!user_is_logged_in()) {
        $returnTo = $_SERVER['REQUEST_URI'] ?? '';
        if (!is_string($returnTo)) {
            $returnTo = '';
        }
        redirect('login.php?return_to=' . urlencode($returnTo));
    }

    $userId = (int)($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        unset($_SESSION['user_id'], $_SESSION['user_name']);
        redirect('login.php');
    }

    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT is_blocked, name FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if (!$row) {
        unset($_SESSION['user_id'], $_SESSION['user_name']);
        redirect('login.php');
    }

    if ((int)$row['is_blocked'] === 1) {
        unset($_SESSION['user_id'], $_SESSION['user_name']);
        set_flash('error', 'Your account is blocked. Please contact support.');
        redirect('login.php');
    }

    $_SESSION['user_name'] = (string)($row['name'] ?? ($_SESSION['user_name'] ?? ''));
}

function current_user_id(): int
{
    return (int)($_SESSION['user_id'] ?? 0);
}

function current_user_name(): string
{
    return (string)($_SESSION['user_name'] ?? '');
}
