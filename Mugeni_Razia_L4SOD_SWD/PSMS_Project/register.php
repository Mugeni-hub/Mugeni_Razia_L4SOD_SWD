<?php
// register.php
require_once 'config/database.php';
require_once 'config/session.php';

$error = '';
$success = '';
$username = '';
$fullname = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $fullname = trim($_POST['fullname']);
    $userrole = $_POST['userrole'] ?? 'User';
    
    // Validate inputs
    if (empty($username) || empty($password) || empty($fullname)) {
        $error = "All fields are required!";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long!";
    } else {
        $database = new Database();
        $db = $database->getConnection();
        
        // Check if username exists
        $checkQuery = "SELECT * FROM users WHERE Username = :username";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':username', $username);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() > 0) {
            $error = "Username '$username' already exists! Please choose a different username.";
        } else {
            // Insert new user
            $hashedPassword = md5($password); // Using MD5 for simplicity (consider using password_hash() in production)
            $query = "INSERT INTO users (Username, Password, FullName, UserRole) 
                      VALUES (:username, :password, :fullname, :userrole)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':password', $hashedPassword);
            $stmt->bindParam(':fullname', $fullname);
            $stmt->bindParam(':userrole', $userrole);
            
            if ($stmt->execute()) {
                $success = "Registration successful! You can now <a href='login.php'>login here</a>.";
                // Clear form fields
                $username = '';
                $fullname = '';
            } else {
                $error = "Registration failed! Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Parking Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .register-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            width: 500px;
            max-width: 100%;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo i {
            font-size: 3rem;
            color: #3498db;
            margin-bottom: 10px;
        }
        
        .logo h2 {
            color: #2c3e50;
            font-size: 1.8rem;
        }
        
        .logo p {
            color: #666;
            font-size: 0.9rem;
        }
        
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }
        
        .form-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #3498db;
            font-size: 1.1rem;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 12px 12px 45px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52,152,219,0.1);
        }
        
        .form-group input::placeholder {
            color: #999;
        }
        
        .password-hint {
            font-size: 0.8rem;
            color: #666;
            margin-top: 5px;
            margin-left: 5px;
        }
        
        .btn-register {
            width: 100%;
            padding: 14px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
        }
        
        .btn-register:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52,152,219,0.3);
        }
        
        .btn-register i {
            margin-right: 8px;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #e74c3c;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #27ae60;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }
        
        .login-link a {
            color: #3498db;
            text-decoration: none;
            font-weight: bold;
            transition: color 0.3s;
        }
        
        .login-link a:hover {
            color: #2980b9;
            text-decoration: underline;
        }
        
        .info-box {
            background: #e8f4fd;
            border-left: 4px solid #3498db;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .info-box i {
            color: #3498db;
            margin-right: 8px;
        }
        
        .role-selector {
            margin-bottom: 20px;
        }
        
        .role-selector label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: bold;
        }
        
        .demo-users {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            font-size: 0.9rem;
        }
        
        .demo-users h4 {
            color: #2c3e50;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .demo-users ul {
            list-style: none;
            padding-left: 0;
        }
        
        .demo-users li {
            margin-bottom: 5px;
            color: #666;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .demo-users li i {
            color: #3498db;
            width: 20px;
        }
        
        .demo-users strong {
            color: #2c3e50;
        }
        
        @media (max-width: 480px) {
            .register-container {
                padding: 20px;
            }
            
            .logo h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="logo">
            <i class="fas fa-parking"></i>
            <h2>Parking Management System</h2>
            <p>Create a new account</p>
        </div>
        
        <?php if($error): ?>
            <div class="error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <div class="info-box">
            <i class="fas fa-info-circle"></i>
            <strong>Already have an account?</strong> <a href="login.php" style="color: #3498db;">Login here</a>
        </div>
        
        <form method="POST" action="" id="registerForm">
            <div class="form-group">
                <i class="fas fa-user"></i>
                <input type="text" name="fullname" value="<?php echo htmlspecialchars($fullname); ?>" 
                       placeholder="Full Name" required>
            </div>
            
            <div class="form-group">
                <i class="fas fa-envelope"></i>
                <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" 
                       placeholder="Username" required>
            </div>
            
            <div class="form-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" id="password" 
                       placeholder="Password" required>
                <div class="password-hint">
                    <i class="fas fa-info-circle"></i> Minimum 6 characters
                </div>
            </div>
            
            <div class="form-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="confirm_password" id="confirm_password" 
                       placeholder="Confirm Password" required>
            </div>
            
            <div class="role-selector">
                <label><i class="fas fa-tag"></i> User Role</label>
                <div class="form-group" style="margin-bottom: 0;">
                    <i class="fas fa-user-tag"></i>
                    <select name="userrole">
                        <option value="User">Regular User</option>
                        <option value="Attendant">Parking Attendant</option>
                        <option value="Manager">Manager</option>
                        <option value="Admin">Administrator</option>
                    </select>
                </div>
            </div>
            
            <button type="submit" class="btn-register">
                <i class="fas fa-user-plus"></i> Register
            </button>
        </form>
        
        <div class="demo-users">
            <h4><i class="fas fa-users"></i> Existing Demo Users:</h4>
            <ul>
                <li><i class="fas fa-user-shield"></i> <strong>admin</strong> - Administrator</li>
                <li><i class="fas fa-user-tie"></i> <strong>manager</strong> - Manager</li>
                <li><i class="fas fa-user-cog"></i> <strong>attendant</strong> - Attendant</li>
                <li><i class="fas fa-user"></i> <strong>john</strong> - Regular User</li>
            </ul>
            <p style="margin-top: 10px; color: #666; font-size: 0.85rem;">
                <i class="fas fa-exclamation-triangle" style="color: #f39c12;"></i>
                These usernames are already taken. Please choose a different username.
            </p>
        </div>
        
        <div class="login-link">
            <a href="login.php">
                <i class="fas fa-sign-in-alt"></i> Back to Login
            </a>
        </div>
    </div>
    
    <script>
        // Password match validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            var password = document.getElementById('password').value;
            var confirm = document.getElementById('confirm_password').value;
            
            if (password !== confirm) {
                e.preventDefault();
                alert('Passwords do not match!');
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
            }
        });
        
        // Real-time password match indicator
        document.getElementById('confirm_password').addEventListener('keyup', function() {
            var password = document.getElementById('password').value;
            var confirm = this.value;
            
            if (password === confirm) {
                this.style.borderColor = '#27ae60';
            } else {
                this.style.borderColor = '#e74c3c';
            }
        });
        
        document.getElementById('password').addEventListener('keyup', function() {
            var confirm = document.getElementById('confirm_password').value;
            if (confirm !== '') {
                if (this.value === confirm) {
                    document.getElementById('confirm_password').style.borderColor = '#27ae60';
                } else {
                    document.getElementById('confirm_password').style.borderColor = '#e74c3c';
                }
            }
        });
    </script>
</body>
</html>