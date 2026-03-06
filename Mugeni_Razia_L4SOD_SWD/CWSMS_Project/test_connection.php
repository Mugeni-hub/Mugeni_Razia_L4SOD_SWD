<?php
// test_connection.php
echo "<h2>🔧 CWSMS Connection Test</h2>";

// Test 1: Check if config files exist
echo "<h3>Checking Files:</h3>";
$files = [
    'config/database.php',
    'config/session.php',
    'login.php',
    'dashboard.php',
    'car.php',
    'packages.php',
    'service.php',
    'payment.php',
    'reports.php'
];

foreach($files as $file) {
    if (file_exists($file)) {
        echo "✅ $file - Found<br>";
    } else {
        echo "❌ $file - NOT FOUND<br>";
    }
}

// Test 2: Database Connection
echo "<h3>Database Connection:</h3>";
try {
    require_once 'config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    echo "✅ Database Connected Successfully!<br>";
    
    // Check tables
    $tables = ['car', 'package', 'servicepackage', 'payment', 'users'];
    foreach($tables as $table) {
        $result = $db->query("SHOW TABLES LIKE '$table'");
        if($result->rowCount() > 0) {
            $count = $db->query("SELECT COUNT(*) as total FROM $table")->fetch();
            echo "✅ Table '$table' exists - {$count['total']} records<br>";
        } else {
            echo "❌ Table '$table' MISSING<br>";
        }
    }
} catch(Exception $e) {
    echo "❌ Connection Failed: " . $e->getMessage() . "<br>";
}

// Test 3: Session
echo "<h3>Session Status:</h3>";
require_once 'config/session.php';
SessionManager::startSession();
if(SessionManager::isLoggedIn()) {
    echo "✅ User logged in: " . SessionManager::getUsername() . "<br>";
} else {
    echo "ℹ️ No user logged in<br>";
}

echo "<br><br><a href='login.php'>Go to Login Page</a>";
?>