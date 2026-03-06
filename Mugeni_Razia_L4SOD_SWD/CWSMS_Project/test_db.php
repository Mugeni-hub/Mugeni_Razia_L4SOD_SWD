<?php
// test_db.php
require_once 'config/database.php';

echo "<h2>Database Connection Test</h2>";

try {
    $database = new Database();
    $db = $database->getConnection();
    echo "<p style='color:green'>✅ Connected to database: <strong>cwsms</strong></p>";
    
    // Check if users table exists
    $result = $db->query("SHOW TABLES LIKE 'users'");
    if($result->rowCount() > 0) {
        echo "<p style='color:green'>✅ Users table exists</p>";
        
        // Count users
        $count = $db->query("SELECT COUNT(*) as total FROM users")->fetch();
        echo "<p>📊 Total users: " . $count['total'] . "</p>";
        
        // Show users
        $users = $db->query("SELECT * FROM users")->fetchAll(PDO::FETCH_ASSOC);
        echo "<h3>Users in database:</h3>";
        echo "<ul>";
        foreach($users as $user) {
            echo "<li><strong>" . $user['Username'] . "</strong> - " . $user['FullName'] . " (" . $user['UserRole'] . ")</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color:red'>❌ Users table does NOT exist in database 'cwsms'</p>";
        echo "<p>Please create the users table using the SQL above.</p>";
    }
    
} catch(PDOException $e) {
    echo "<p style='color:red'>❌ Error: " . $e->getMessage() . "</p>";
}
?>