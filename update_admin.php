<?php
require_once __DIR__ . '/config/config.php';
$pdo = Database::pdo();

$hash = password_hash('Sachin@2006', PASSWORD_DEFAULT);
$stmt = $pdo->prepare('UPDATE admins SET email = ?, password_hash = ? WHERE email = ? LIMIT 1');
$stmt->execute(['sachinkumarmd7838@gmail.com', $hash, 'admin@shopwavehq.local']);
echo 'Admin email updated to sachinkumarmd7838@gmail.com and password set to Sachin@2006';
?>
