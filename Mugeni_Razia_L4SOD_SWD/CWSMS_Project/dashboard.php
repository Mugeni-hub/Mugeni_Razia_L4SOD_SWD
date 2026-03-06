<?php
// dashboard.php
require_once 'config/session.php';
require_once 'config/database.php';
SessionManager::startSession();

if (!SessionManager::isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$userRole = SessionManager::getUserRole();
$fullname = SessionManager::getFullName() ?? SessionManager::getUsername();

// Get statistics
$database = new Database();
$db = $database->getConnection();

// Today's stats - FIXED: Added table aliases to avoid ambiguity
$todayStats = $db->query("
    SELECT 
        COUNT(DISTINCT sp.ServiceNumber) as today_services,
        COUNT(p.PaymentNumber) as today_payments,
        COALESCE(SUM(p.AmountPaid), 0) as today_revenue
    FROM servicepackage sp
    LEFT JOIN payment p ON sp.ServiceNumber = p.ServiceNumber
    WHERE DATE(sp.ServiceDate) = CURDATE()
")->fetch(PDO::FETCH_ASSOC);

// Total stats - FIXED
$totalStats = $db->query("
    SELECT 
        COUNT(DISTINCT sp.PlateNumber) as total_cars,
        COUNT(sp.ServiceNumber) as total_services,
        COALESCE(SUM(p.AmountPaid), 0) as total_revenue
    FROM servicepackage sp
    LEFT JOIN payment p ON sp.ServiceNumber = p.ServiceNumber
")->fetch(PDO::FETCH_ASSOC);

// Recent services - FIXED: Added table aliases for all columns
$recentServices = $db->query("
    SELECT 
        sp.ServiceNumber,
        sp.ServiceDate,
        c.PlateNumber,
        c.DriverName,
        pkg.PackageName,
        CASE WHEN pm.PaymentNumber IS NOT NULL THEN 'Paid' ELSE 'Unpaid' END as status
    FROM servicepackage sp
    JOIN car c ON sp.PlateNumber = c.PlateNumber
    JOIN package pkg ON sp.PackageNumber = pkg.PackageNumber
    LEFT JOIN payment pm ON sp.ServiceNumber = pm.ServiceNumber
    ORDER BY sp.ServiceDate DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Package popularity - NEW
$popularPackage = $db->query("
    SELECT 
        p.PackageName,
        COUNT(sp.ServiceNumber) as usage_count,
        p.PackagePrice
    FROM package p
    LEFT JOIN servicepackage sp ON p.PackageNumber = sp.PackageNumber
    GROUP BY p.PackageNumber, p.PackageName, p.PackagePrice
    ORDER BY usage_count DESC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CWSMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }
        .stat-info h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 5px;
        }
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }
        .card-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        .card-icon {
            font-size: 40px;
            color: #667eea;
            margin-bottom: 15px;
        }
        .card h3 {
            color: #333;
            margin-bottom: 10px;
        }
        .card p {
            color: #666;
            margin-bottom: 20px;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #5a67d8;
        }
        .table-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow-x: auto;
            margin: 30px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #f7fafc;
            padding: 12px;
            text-align: left;
            color: #333;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-paid {
            background: #c6f6d5;
            color: #22543d;
        }
        .status-unpaid {
            background: #fed7d7;
            color: #742a2a;
        }
        .btn-view {
            background: #48bb78;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 12px;
        }
        .footer {
            text-align: center;
            padding: 20px;
            background: #333;
            color: white;
            margin-top: 40px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-brand"><i class="fas fa-car-wash"></i> CWSMS</div>
        <ul class="nav-menu">
            <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="car.php"><i class="fas fa-car"></i> Cars</a></li>
            <li><a href="packages.php"><i class="fas fa-box"></i> Packages</a></li>
            <li><a href="service.php"><i class="fas fa-tools"></i> Services</a></li>
            <li><a href="payment.php"><i class="fas fa-credit-card"></i> Payments</a></li>
            <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
        </ul>
        <div class="user-info">
            <span><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($fullname); ?></span>
            <span class="user-role"><?php echo htmlspecialchars($userRole); ?></span>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>
    
    <!-- Main Content -->
    <div class="container">
        <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-calendar-day"></i></div>
                <div class="stat-info">
                    <h3>Today's Services</h3>
                    <div class="stat-number"><?php echo $todayStats['today_services'] ?? 0; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-info">
                    <h3>Today's Revenue</h3>
                    <div class="stat-number"><?php echo number_format($todayStats['today_revenue'] ?? 0); ?> RWF</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-car"></i></div>
                <div class="stat-info">
                    <h3>Total Cars</h3>
                    <div class="stat-number"><?php echo $totalStats['total_cars'] ?? 0; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                <div class="stat-info">
                    <h3>Total Revenue</h3>
                    <div class="stat-number"><?php echo number_format($totalStats['total_revenue'] ?? 0); ?> RWF</div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card-container">
            <div class="card">
                <div class="card-icon"><i class="fas fa-car-side"></i></div>
                <h3>Register New Car</h3>
                <p>Add a new vehicle to the system</p>
                <a href="car.php" class="btn"><i class="fas fa-plus"></i> Add Car</a>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fas fa-soap"></i></div>
                <h3>Create Service</h3>
                <p>Book a new car wash service</p>
                <a href="service.php" class="btn"><i class="fas fa-plus"></i> New Service</a>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fas fa-hand-holding-usd"></i></div>
                <h3>Process Payment</h3>
                <p>Record payment for services</p>
                <a href="payment.php" class="btn"><i class="fas fa-credit-card"></i> Make Payment</a>
            </div>
            <div class="card">
                <div class="card-icon"><i class="fas fa-file-alt"></i></div>
                <h3>View Reports</h3>
                <p>Generate daily reports</p>
                <a href="reports.php" class="btn"><i class="fas fa-chart-bar"></i> View Reports</a>
            </div>
        </div>
        
        <!-- Recent Services -->
        <div class="table-container">
            <h2><i class="fas fa-history"></i> Recent Services</h2>
            <?php if (empty($recentServices)): ?>
                <p style="text-align: center; padding: 20px;">No recent services found</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Service #</th>
                            <th>Date</th>
                            <th>Plate Number</th>
                            <th>Driver</th>
                            <th>Package</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recentServices as $service): ?>
                        <tr>
                            <td>#<?php echo $service['ServiceNumber']; ?></td>
                            <td><?php echo date('d/m/Y', strtotime($service['ServiceDate'])); ?></td>
                            <td><?php echo htmlspecialchars($service['PlateNumber']); ?></td>
                            <td><?php echo htmlspecialchars($service['DriverName']); ?></td>
                            <td><?php echo htmlspecialchars($service['PackageName']); ?></td>
                            <td>
                                <span class="status-badge <?php echo $service['status'] == 'Paid' ? 'status-paid' : 'status-unpaid'; ?>">
                                    <?php echo $service['status']; ?>
                                </span>
                            </td>
                            <td>
                                <a href="service.php?view=<?php echo $service['ServiceNumber']; ?>" class="btn-view">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- Popular Package -->
        <?php if($popularPackage): ?>
        <div class="card-container">
            <div class="card">
                <h3><i class="fas fa-crown"></i> Most Popular Package</h3>
                <div style="font-size: 24px; color: #667eea; margin: 15px 0;">
                    <?php echo htmlspecialchars($popularPackage['PackageName']); ?>
                </div>
                <p>Used <?php echo $popularPackage['usage_count']; ?> times</p>
                <p>Price: <?php echo number_format($popularPackage['PackagePrice']); ?> RWF</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Footer -->
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Car Wash Sales Management System</p>
    </footer>
</body>
</html>