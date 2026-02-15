<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pdo = Database::pdo();

$newEmail = 'sachinkumarmd7838@gmail.com';
$newPassword = 'Sachin@2006';
$hash = password_hash($newPassword, PASSWORD_DEFAULT);

// Update the admin record
$stmt = $pdo->prepare('UPDATE admins SET email = ?, password_hash = ? WHERE email = ? LIMIT 1');
$stmt->execute([$newEmail, $hash, 'admin@shopwavehq.local']);

echo "Admin updated.\n";
echo "Email: $newEmail\n";
echo "Password: $newPassword\n";
echo "Hash: $hash\n";
?>
