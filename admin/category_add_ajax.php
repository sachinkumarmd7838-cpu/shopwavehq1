<?php

declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/bootstrap.php';

require_admin_login();

if (!is_post()) {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

csrf_verify();

$name = post_string('name', 120);
if ($name === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Category name required']);
    exit;
}

$slug = slugify($name);

$pdo = Database::pdo();

// Ensure unique slug
for ($i = 0; $i < 20; $i++) {
    $testSlug = $i === 0 ? $slug : $slug . '-' . ($i + 2);
    $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM categories WHERE slug = ?');
    $stmt->execute([$testSlug]);
    if ((int)$stmt->fetch()['c'] === 0) {
        $slug = $testSlug;
        break;
    }
}

try {
    $stmt = $pdo->prepare('INSERT INTO categories (name, slug, is_active) VALUES (?, ?, 1)');
    $stmt->execute([$name, $slug]);
    $id = (int)$pdo->lastInsertId();
    echo json_encode(['id' => $id, 'name' => $name, 'slug' => $slug]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to add category']);
}
