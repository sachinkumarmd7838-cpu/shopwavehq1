<?php
// Database Setup Script for ShopWaveHQ
// This script will create the database and import the schema

echo "<h1>ShopWaveHQ Database Setup</h1>";

try {
    // Connect to MySQL without specifying database
    $host = '127.0.0.1';
    $username = 'root';
    $password = '';
    
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Connected to MySQL server</p>";
    
    // Read and execute the SQL file
    $sqlFile = __DIR__ . '/database/shopwavehq.sql';
    if (!file_exists($sqlFile)) {
        throw new Exception("SQL file not found: $sqlFile");
    }
    
    $sql = file_get_contents($sqlFile);
    
    // Remove comments and split SQL into individual statements
    $sql = preg_replace('/--.*$/m', '', $sql); // Remove comments
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    echo "<p>Executing database setup...</p>";
    
    // First create the database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `shopwavehq` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `shopwavehq`");
    
    foreach ($statements as $statement) {
        if (!empty($statement) && 
            !preg_match('/^(SET|CREATE DATABASE|USE)/i', $statement) &&
            strlen($statement) > 10) {
            try {
                $pdo->exec($statement);
                echo "<p style='color: blue;'>Executed: " . substr($statement, 0, 50) . "...</p>";
            } catch (Exception $e) {
                echo "<p style='color: orange;'>⚠️ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
                echo "<p style='color: gray;'>Statement: " . substr($statement, 0, 100) . "...</p>";
            }
        }
    }
    
    echo "<p style='color: green; font-weight: bold;'>✅ Database setup completed successfully!</p>";
    
    // Test connection to the new database
    $pdo = new PDO("mysql:host=$host;dbname=shopwavehq", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Connected to shopwavehq database</p>";
    
    // Show table count
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Created " . count($tables) . " tables: " . implode(', ', $tables) . "</p>";
    
    echo "<hr>";
    echo "<h2>Next Steps:</h2>";
    echo "<p><a href='index.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🏠 Go to Main Site</a></p>";
    echo "<p><a href='admin/login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔐 Go to Admin Login</a></p>";
    echo "<p><small>Default admin credentials: admin@example.com / admin123</small></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red; font-weight: bold;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Please check:</p>";
    echo "<ul>";
    echo "<li>MySQL/XAMPP is running</li>";
    echo "<li>Database credentials are correct (root with no password)</li>";
    echo "<li>The SQL file exists and is readable</li>";
    echo "</ul>";
}
?>
