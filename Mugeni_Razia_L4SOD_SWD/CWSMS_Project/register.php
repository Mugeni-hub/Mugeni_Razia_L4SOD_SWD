<?php
// register.php
require_once 'config/database.php';

$error = '';
$success = '';
$username = '';
$fullname = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $fullname = $_POST['fullname'];
    $userrole = $_POST['userrole'] ?? 'User';
    
    if (empty($username) || empty($password) || empty($fullname)) {
        $error = "All fields are required!";
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // First check if users table exists
            $tableCheck = $db->query("SHOW TABLES LIKE 'users'");
            if($tableCheck->rowCount() == 0) {
                die("Users table does not exist! Please run the database setup script.");
            }
            
            // Check if username exists
            $checkQuery = "SELECT * FROM users WHERE Username = :username";
            $checkStmt = $db->prepare($checkQuery);
            $checkStmt->bindParam(':username', $username);
            $checkStmt->execute();
            
            if ($checkStmt->rowCount() > 0) {
                $error = "Username '$username' already exists! Please choose a different username.";
            } else {
                $hashedPassword = md5($password);
                $query = "INSERT INTO users (Username, Password, FullName, UserRole) 
                          VALUES (:username, :password, :fullname, :userrole)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':username', $username);
                $stmt->bindParam(':password', $hashedPassword);
                $stmt->bindParam(':fullname', $fullname);
                $stmt->bindParam(':userrole', $userrole);
                
                if ($stmt->execute()) {
                    $success = "Registration successful! You can now <a href='login.php'>login here</a>.";
                    $username = '';
                    $fullname = '';
                }
            }
        } catch(PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Register - CWSMS</title>
    <style>
        body { font-family: Arial; background: linear-gradient(135deg, #667eea, #764ba2); padding: 20px; }
        .container { max-width: 500px; margin: 50px auto; background: white; padding: 30px; border-radius: 10px; }
        h2 { text-align: center; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        button { width: 100%; padding: 12px; background: #667eea; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .error { background: #fed7d7; color: #742a2a; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        .success { background: #c6f6d5; color: #22543d; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        .login-link { text-align: center; margin-top: 20px; }
        a { color: #667eea; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Create New Account</h2>
        
        <?php if($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="fullname" value="<?php echo htmlspecialchars($fullname); ?>" required>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="userrole">
                    <option value="User">User</option>
                    <option value="Employee">Employee</option>
                    <option value="Manager">Manager</option>
                </select>
            </div>
            <button type="submit">Register</button>
        </form>
        
        <div class="login-link">
            <a href="login.php">Already have an account? Login</a>
        </div>
    </div>
</body>
</html>