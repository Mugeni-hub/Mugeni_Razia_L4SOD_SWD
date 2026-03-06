<?php
// packages.php
require_once 'config/session.php';
require_once 'config/database.php';
SessionManager::startSession();

if (!SessionManager::isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Fetch all packages
$query = "SELECT * FROM package ORDER BY PackagePrice";
$stmt = $db->prepare($query);
$stmt->execute();
$packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wash Packages - CWSMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .package-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .package-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        .package-card h3 {
            color: #333;
            margin-bottom: 10px;
        }
        .price {
            font-size: 24px;
            color: #667eea;
            font-weight: bold;
            margin: 15px 0;
        }
        .description {
            color: #666;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand"><i class="fas fa-car-wash"></i> CWSMS</div>
        <ul class="nav-menu">
            <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="car.php"><i class="fas fa-car"></i> Cars</a></li>
            <li><a href="packages.php" class="active"><i class="fas fa-box"></i> Packages</a></li>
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
        <h1><i class="fas fa-box"></i> Wash Packages</h1>
        
        <div class="package-grid">
            <?php foreach($packages as $package): ?>
            <div class="package-card">
                <h3><?php echo htmlspecialchars($package['PackageName']); ?></h3>
                <div class="price"><?php echo number_format($package['PackagePrice']); ?> RWF</div>
                <div class="description"><?php echo htmlspecialchars($package['PackageDescription']); ?></div>
                <a href="service.php?package=<?php echo $package['PackageNumber']; ?>" class="btn btn-primary">
                    <i class="fas fa-calendar-plus"></i> Book Now
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Car Wash Sales Management System</p>
    </footer>
</body>
</html>