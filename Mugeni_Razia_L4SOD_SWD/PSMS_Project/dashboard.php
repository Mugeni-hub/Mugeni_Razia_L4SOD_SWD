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

$database = new Database();
$db = $database->getConnection();

// Today's stats
$todayStats = $db->query("
    SELECT 
        COUNT(CASE WHEN Status = 'Active' THEN 1 END) as active_parking,
        COUNT(CASE WHEN Status = 'Completed' AND EntryDate = CURDATE() THEN 1 END) as completed_today,
        COALESCE(SUM(CASE WHEN Status = 'Completed' AND EntryDate = CURDATE() THEN TotalAmount END), 0) as revenue_today
    FROM parking_records
")->fetch(PDO::FETCH_ASSOC);

// Total stats
$totalStats = $db->query("
    SELECT 
        COUNT(DISTINCT PlateNumber) as total_vehicles,
        COUNT(*) as total_parking_sessions,
        COALESCE(SUM(TotalAmount), 0) as total_revenue
    FROM parking_records
")->fetch(PDO::FETCH_ASSOC);

// Currently parked vehicles
$activeParking = $db->query("
    SELECT 
        pr.RecordNumber,
        pr.EntryDate,
        pr.EntryTime,
        v.PlateNumber,
        v.VehicleType,
        v.OwnerName,
        pkg.PackageName,
        TIMESTAMPDIFF(HOUR, CONCAT(pr.EntryDate, ' ', pr.EntryTime), NOW()) as hours_parked
    FROM parking_records pr
    JOIN vehicles v ON pr.PlateNumber = v.PlateNumber
    JOIN packages pkg ON pr.PackageNumber = pkg.PackageNumber
    WHERE pr.Status = 'Active'
    ORDER BY pr.EntryDate DESC, pr.EntryTime DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Recent completed parking
$recentCompleted = $db->query("
    SELECT 
        pr.RecordNumber,
        pr.EntryDate,
        pr.EntryTime,
        pr.ExitDate,
        pr.ExitTime,
        v.PlateNumber,
        v.OwnerName,
        pkg.PackageName,
        pr.TotalAmount
    FROM parking_records pr
    JOIN vehicles v ON pr.PlateNumber = v.PlateNumber
    JOIN packages pkg ON pr.PackageNumber = pkg.PackageNumber
    WHERE pr.Status = 'Completed'
    ORDER BY pr.ExitDate DESC, pr.ExitTime DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Popular packages
$popularPackages = $db->query("
    SELECT 
        pkg.PackageName,
        COUNT(pr.RecordNumber) as usage_count,
        SUM(pr.TotalAmount) as revenue
    FROM packages pkg
    LEFT JOIN parking_records pr ON pkg.PackageNumber = pr.PackageNumber
    GROUP BY pkg.PackageNumber
    ORDER BY usage_count DESC
    LIMIT 3
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Parking Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-brand">
            <i class="fas fa-parking"></i> PSMS
        </div>
        <ul class="nav-menu">
            <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="vehicles.php"><i class="fas fa-car"></i> Vehicles</a></li>
            <li><a href="packages.php"><i class="fas fa-box"></i> Packages</a></li>
            <li><a href="parking.php"><i class="fas fa-clock"></i> Parking</a></li>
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
        <h1><i class="fas fa-tachometer-alt"></i> Dashboard Overview</h1>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-car"></i></div>
                <div class="stat-info">
                    <h3>Active Parking</h3>
                    <div class="stat-number"><?php echo $todayStats['active_parking'] ?? 0; ?></div>
                    <div class="stat-desc">Currently parked</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-info">
                    <h3>Completed Today</h3>
                    <div class="stat-number"><?php echo $todayStats['completed_today'] ?? 0; ?></div>
                    <div class="stat-desc">Sessions ended</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-info">
                    <h3>Today's Revenue</h3>
                    <div class="stat-number"><?php echo number_format($todayStats['revenue_today'] ?? 0); ?> RWF</div>
                    <div class="stat-desc">Collected today</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                <div class="stat-info">
                    <h3>Total Revenue</h3>
                    <div class="stat-number"><?php echo number_format($totalStats['total_revenue'] ?? 0); ?> RWF</div>
                    <div class="stat-desc">All time earnings</div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card-container">
            <div class="card">
                <div class="card-icon"><i class="fas fa-car-side"></i></div>
                <h3>Register Vehicle</h3>
                <p>Add new vehicle to the system</p>
                <a href="vehicles.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Vehicle</a>
            </div>
            
            <div class="card">
                <div class="card-icon"><i class="fas fa-clock"></i></div>
                <h3>Start Parking</h3>
                <p>Record new parking session</p>
                <a href="parking.php" class="btn btn-primary"><i class="fas fa-play"></i> Start Parking</a>
            </div>
            
            <div class="card">
                <div class="card-icon"><i class="fas fa-credit-card"></i></div>
                <h3>Process Payment</h3>
                <p>Complete parking payment</p>
                <a href="payment.php" class="btn btn-primary"><i class="fas fa-cash-register"></i> Process</a>
            </div>
            
            <div class="card">
                <div class="card-icon"><i class="fas fa-file-alt"></i></div>
                <h3>Daily Report</h3>
                <p>View today's transactions</p>
                <a href="reports.php" class="btn btn-primary"><i class="fas fa-chart-bar"></i> View</a>
            </div>
        </div>
        
        <!-- Currently Parked Vehicles -->
        <div class="table-container">
            <h2><i class="fas fa-car"></i> Currently Parked Vehicles</h2>
            
            <?php if(empty($activeParking)): ?>
                <p style="text-align: center; padding: 2rem; color: #666;">
                    <i class="fas fa-info-circle"></i> No vehicles currently parked.
                </p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Record #</th>
                            <th>Plate Number</th>
                            <th>Vehicle Type</th>
                            <th>Owner</th>
                            <th>Package</th>
                            <th>Entry Time</th>
                            <th>Duration</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($activeParking as $parking): ?>
                        <tr>
                            <td>#<?php echo $parking['RecordNumber']; ?></td>
                            <td><strong><?php echo $parking['PlateNumber']; ?></strong></td>
                            <td><?php echo $parking['VehicleType']; ?></td>
                            <td><?php echo $parking['OwnerName']; ?></td>
                            <td><?php echo $parking['PackageName']; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($parking['EntryDate'] . ' ' . $parking['EntryTime'])); ?></td>
                            <td><?php echo $parking['hours_parked']; ?> hours</td>
                            <td class="action-group">
                                <a href="parking.php?exit=<?php echo $parking['RecordNumber']; ?>" class="btn btn-success btn-sm">
                                    <i class="fas fa-check"></i> Exit
                                </a>
                                <a href="payment.php?record=<?php echo $parking['RecordNumber']; ?>" class="btn btn-warning btn-sm">
                                    <i class="fas fa-credit-card"></i> Pay
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- Recent Completed Parking -->
        <div class="table-container">
            <h2><i class="fas fa-history"></i> Recent Completed Parking</h2>
            
            <?php if(empty($recentCompleted)): ?>
                <p style="text-align: center; padding: 2rem; color: #666;">
                    <i class="fas fa-info-circle"></i> No completed parking sessions.
                </p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Record #</th>
                            <th>Plate Number</th>
                            <th>Owner</th>
                            <th>Package</th>
                            <th>Entry</th>
                            <th>Exit</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recentCompleted as $parking): ?>
                        <tr>
                            <td>#<?php echo $parking['RecordNumber']; ?></td>
                            <td><?php echo $parking['PlateNumber']; ?></td>
                            <td><?php echo $parking['OwnerName']; ?></td>
                            <td><?php echo $parking['PackageName']; ?></td>
                            <td><?php echo date('d/m H:i', strtotime($parking['EntryDate'] . ' ' . $parking['EntryTime'])); ?></td>
                            <td><?php echo date('d/m H:i', strtotime($parking['ExitDate'] . ' ' . $parking['ExitTime'])); ?></td>
                            <td><strong><?php echo number_format($parking['TotalAmount']); ?> RWF</strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- Popular Packages -->
        <?php if(!empty($popularPackages)): ?>
        <div class="card-container">
            <?php foreach($popularPackages as $package): ?>
            <div class="card">
                <div class="card-icon"><i class="fas fa-crown"></i></div>
                <h3><?php echo $package['PackageName']; ?></h3>
                <p>Used <?php echo $package['usage_count']; ?> times</p>
                <p>Revenue: <?php echo number_format($package['revenue'] ?? 0); ?> RWF</p>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Footer -->
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Parking Sales Management System. All rights reserved.</p>
    </footer>
</body>
</html>