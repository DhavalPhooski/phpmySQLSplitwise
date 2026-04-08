<?php
// ── Test 1: PHP is working
echo "✅ PHP is working<br>";

// ── Test 2: config.php is found
require_once __DIR__ . '/config.php';
echo "✅ config.php loaded<br>";

// ── Test 3: DB connection works
try {
    $pdo->query("SELECT 1");
    echo "✅ Database connected<br>";
} catch (Exception $e) {
    echo "❌ DB Error: " . $e->getMessage() . "<br>";
}

// ── Test 4: Tables exist
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "✅ Tables found: " . implode(', ', $tables) . "<br>";