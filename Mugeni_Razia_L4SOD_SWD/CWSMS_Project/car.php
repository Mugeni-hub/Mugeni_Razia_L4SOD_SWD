<?php
// car.php
require_once 'config/session.php';
require_once 'config/database.php';
SessionManager::startSession();

if (!SessionManager::isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();
$message = '';
$messageType = '';

// Handle Insert
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'insert') {
    $platenumber = strtoupper($_POST['platenumber']);
    $cartype = $_POST['cartype'];
    $carsize = $_POST['carsize'];
    $drivername = $_POST['drivername'];
    $phonenumber = $_POST['phonenumber'];
    
    try {
        $query = "INSERT INTO car (PlateNumber, CarType, CarSize, DriverName, PhoneNumber) 
                  VALUES (:platenumber, :cartype, :carsize, :drivername, :phonenumber)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':platenumber', $platenumber);
        $stmt->bindParam(':cartype', $cartype);
        $stmt->bindParam(':carsize', $carsize);
        $stmt->bindParam(':drivername', $drivername);
        $stmt->bindParam(':phonenumber', $phonenumber);
        
        if ($stmt->execute()) {
            $message = "Car added successfully!";
            $messageType = 'success';
        }
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Fetch all cars
$query = "SELECT * FROM car ORDER BY PlateNumber";
$stmt = $db->prepare($query);
$stmt->execute();
$cars = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Car Management - CWSMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .form-container { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .btn-submit { background: #667eea; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-submit:hover { background: #5a67d8; }
        .table-container { background: white; padding: 20px; border-radius: 8px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f7fafc; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #ddd; }
        .message { padding: 10px; border-radius: 4px; margin-bottom: 15px; }
        .message.success { background: #c6f6d5; color: #22543d; }
        .message.error { background: #fed7d7; color: #742a2a; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand"><i class="fas fa-car-wash"></i> CWSMS</div>
        <ul class="nav-menu">
            <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="car.php" class="active"><i class="fas fa-car"></i> Cars</a></li>
            <li><a href="packages.php"><i class="fas fa-box"></i> Packages</a></li>
            <li><a href="service.php"><i class="fas fa-tools"></i> Services</a></li>
            <li><a href="payment.php"><i class="fas fa-credit-card"></i> Payments</a></li>
            <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
        </ul>
        <div class="user-info">
            <span><i class="fas fa-user-circle"></i> <?php echo SessionManager::getFullName() ?? SessionManager::getUsername(); ?></span>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>
    
    <div class="container">
        <h1><i class="fas fa-car"></i> Car Management</h1>
        
        <?php if($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <i class="fas fa-<?php echo $messageType == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <!-- Insert Form -->
        <div class="form-container">
            <h2>Register New Car</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="insert">
                <div class="form-group">
                    <label>Plate Number</label>
                    <input type="text" name="platenumber" required placeholder="e.g., RDF123A">
                </div>
                <div class="form-group">
                    <label>Car Type</label>
                    <input type="text" name="cartype" required placeholder="e.g., Toyota Camry">
                </div>
                <div class="form-group">
                    <label>Car Size</label>
                    <input type="text" name="carsize" placeholder="Small/Medium/Large">
                </div>
                <div class="form-group">
                    <label>Driver Name</label>
                    <input type="text" name="drivername" required placeholder="Full name">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phonenumber" required placeholder="e.g., 0788123456">
                </div>
                <button type="submit" class="btn-submit"><i class="fas fa-plus"></i> Add Car</button>
            </form>
        </div>
        
        <!-- Display Cars -->
        <div class="table-container">
            <h2>Registered Cars (<?php echo count($cars); ?>)</h2>
            <?php if(empty($cars)): ?>
                <p style="text-align: center; padding: 20px;">No cars registered yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Plate Number</th>
                            <th>Car Type</th>
                            <th>Car Size</th>
                            <th>Driver Name</th>
                            <th>Phone Number</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($cars as $car): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($car['PlateNumber']); ?></strong></td>
                            <td><?php echo htmlspecialchars($car['CarType']); ?></td>
                            <td><?php echo htmlspecialchars($car['CarSize'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($car['DriverName']); ?></td>
                            <td><?php echo htmlspecialchars($car['PhoneNumber']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Car Wash Sales Management System</p>
    </footer>
</body>
</html>