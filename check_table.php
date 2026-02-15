<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pdo = Database::pdo();
$stmt = $pdo->query('DESCRIBE addresses');
echo "<h3>Addresses table structure:</h3>";
while ($row = $stmt->fetch()) {
    echo $row['Field'] . ' - ' . $row['Type'] . '<br>';
}
?>
