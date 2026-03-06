<?php
// test_connection.php
echo "<h1 style='color: #333; font-family: Arial;'>🔧 Parking System Connection Test</h1>";

// Test 1: Check PHP version
echo "<h3>PHP Version:</h3>";
echo "<p>✅ PHP Version: " . phpversion() . "</p>";

// Test 2: Check required files
echo "<h3>Required Files:</h3>";
$files = [
    'config/database.php',
    'config/session.php',
    'login.php',
    'dashboard.php',
    'vehicles.php',
    'packages.php',
    'parking.php',
    'payment.php',
    'reports.php'
];

foreach($files as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✅ $file - Found</p>";
    } else {
        echo "<p style='color: red;'>❌ $file - NOT FOUND</p>";
    }
}

// Test 3: Database Connection
echo "<h3>Database Connection:</h3>";
try {
    require_once 'config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    echo "<p style='color: green;'>✅ Connected to database: <strong>psms_db</strong></p>";
    
    // Check all tables
    $tables = ['vehicles', 'packages', 'parking_records', 'payments', 'users'];
    foreach($tables as $table) {
        $result = $db->query("SHOW TABLES LIKE '$table'");
        if($result->rowCount() > 0) {
            $count = $db->query("SELECT COUNT(*) as total FROM $table")->fetch();
            echo "<p style='color: green;'>✅ Table '$table' exists - {$count['total']} records</p>";
        } else {
            echo "<p style='color: red;'>❌ Table '$table' MISSING</p>";
        }
    }
} catch(Exception $e) {
    echo "<p style='color: red;'>❌ Connection Failed: " . $e->getMessage() . "</p>";
}

// Test 4: Session
echo "<h3>Session Status:</h3>";
require_once 'config/session.php';
SessionManager::startSession();
if(SessionManager::isLoggedIn()) {
    echo "<p style='color: green;'>✅ User logged in: " . SessionManager::getUsername() . "</p>";
    echo "<p>Role: " . SessionManager::getUserRole() . "</p>";
} else {
    echo "<p style='color: orange;'>ℹ️ No user logged in (go to login.php first)</p>";
}

echo "<br><br>";
echo "<a href='login.php' style='background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a>";
?>