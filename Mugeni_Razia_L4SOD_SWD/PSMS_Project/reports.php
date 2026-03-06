<?php
// reports.php
require_once 'config/session.php';
require_once 'config/database.php';
SessionManager::startSession();

if (!SessionManager::isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get date range from request
$startDate = $_GET['start_date'] ?? date('Y-m-d');
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$reportType = $_GET['report_type'] ?? 'daily';

// Fetch daily revenue report
if ($reportType == 'daily') {
    $query = "SELECT 
                DATE(p.PaymentDate) as ReportDate,
                COUNT(DISTINCT p.RecordNumber) as TotalTransactions,
                COUNT(p.PaymentNumber) as TotalPayments,
                SUM(p.AmountPaid) as TotalRevenue,
                AVG(p.AmountPaid) as AverageTransaction,
                SUM(CASE WHEN p.PaymentMethod = 'Cash' THEN p.AmountPaid ELSE 0 END) as CashRevenue,
                SUM(CASE WHEN p.PaymentMethod = 'Card' THEN p.AmountPaid ELSE 0 END) as CardRevenue,
                SUM(CASE WHEN p.PaymentMethod = 'Mobile Money' THEN p.AmountPaid ELSE 0 END) as MobileRevenue
              FROM payments p
              WHERE DATE(p.PaymentDate) BETWEEN :startDate AND :endDate
              GROUP BY DATE(p.PaymentDate)
              ORDER BY ReportDate DESC";
} else {
    // Monthly report
    $query = "SELECT 
                DATE_FORMAT(p.PaymentDate, '%Y-%m') as ReportMonth,
                COUNT(DISTINCT p.RecordNumber) as TotalTransactions,
                COUNT(p.PaymentNumber) as TotalPayments,
                SUM(p.AmountPaid) as TotalRevenue,
                AVG(p.AmountPaid) as AverageTransaction,
                SUM(CASE WHEN p.PaymentMethod = 'Cash' THEN p.AmountPaid ELSE 0 END) as CashRevenue,
                SUM(CASE WHEN p.PaymentMethod = 'Card' THEN p.AmountPaid ELSE 0 END) as CardRevenue,
                SUM(CASE WHEN p.PaymentMethod = 'Mobile Money' THEN p.AmountPaid ELSE 0 END) as MobileRevenue
              FROM payments p
              WHERE p.PaymentDate BETWEEN :startDate AND :endDate
              GROUP BY DATE_FORMAT(p.PaymentDate, '%Y-%m')
              ORDER BY ReportMonth DESC";
}

$stmt = $db->prepare($query);
$stmt->bindParam(':startDate', $startDate);
$stmt->bindParam(':endDate', $endDate);
$stmt->execute();
$revenueReports = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch parking occupancy report
$occupancyQuery = "SELECT 
                    DATE(EntryDate) as ParkDate,
                    COUNT(CASE WHEN Status = 'Active' THEN 1 END) as ActiveParking,
                    COUNT(CASE WHEN Status = 'Completed' THEN 1 END) as CompletedParking,
                    COUNT(*) as TotalParking,
                    AVG(TIMESTAMPDIFF(HOUR, CONCAT(EntryDate, ' ', EntryTime), 
                         IF(ExitDate IS NOT NULL, CONCAT(ExitDate, ' ', ExitTime), NOW()))) as AvgParkingHours
                  FROM parking_records
                  WHERE EntryDate BETWEEN :startDate AND :endDate
                  GROUP BY DATE(EntryDate)
                  ORDER BY ParkDate DESC";
$occStmt = $db->prepare($occupancyQuery);
$occStmt->bindParam(':startDate', $startDate);
$occStmt->bindParam(':endDate', $endDate);
$occStmt->execute();
$occupancyReports = $occStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch package popularity report
$packageQuery = "SELECT 
                    pkg.PackageName,
                    pkg.PackageDescription,
                    pkg.Duration_hours,
                    pkg.Price,
                    COUNT(pr.RecordNumber) as TimesUsed,
                    SUM(pr.TotalAmount) as TotalRevenue,
                    AVG(pr.TotalAmount) as AverageRevenue,
                    COUNT(CASE WHEN pr.Status = 'Active' THEN 1 END) as CurrentlyActive
                 FROM packages pkg
                 LEFT JOIN parking_records pr ON pkg.PackageNumber = pr.PackageNumber
                    AND pr.EntryDate BETWEEN :startDate AND :endDate
                 GROUP BY pkg.PackageNumber
                 ORDER BY TimesUsed DESC";
$pkgStmt = $db->prepare($packageQuery);
$pkgStmt->bindParam(':startDate', $startDate);
$pkgStmt->bindParam(':endDate', $endDate);
$pkgStmt->execute();
$packageReports = $pkgStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch top vehicles by usage
$vehicleQuery = "SELECT 
                    v.PlateNumber,
                    v.VehicleType,
                    v.VehicleSize,
                    v.OwnerName,
                    v.PhoneNumber,
                    COUNT(pr.RecordNumber) as TimesParked,
                    SUM(pr.TotalAmount) as TotalSpent,
                    AVG(pr.TotalAmount) as AverageSpent,
                    MAX(pr.TotalAmount) as MaxSpent
                 FROM vehicles v
                 LEFT JOIN parking_records pr ON v.PlateNumber = pr.PlateNumber
                    AND pr.EntryDate BETWEEN :startDate AND :endDate
                 GROUP BY v.PlateNumber
                 HAVING TimesParked > 0
                 ORDER BY TotalSpent DESC
                 LIMIT 10";
$vehStmt = $db->prepare($vehicleQuery);
$vehStmt->bindParam(':startDate', $startDate);
$vehStmt->bindParam(':endDate', $endDate);
$vehStmt->execute();
$vehicleReports = $vehStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch daily activity summary
$activityQuery = "SELECT 
                    DATE(EntryDate) as ActivityDate,
                    COUNT(*) as NewParking,
                    COUNT(CASE WHEN Status = 'Completed' AND ExitDate = EntryDate THEN 1 END) as CompletedSameDay,
                    SUM(CASE WHEN Status = 'Completed' AND ExitDate = EntryDate THEN TotalAmount ELSE 0 END) as RevenueSameDay
                  FROM parking_records
                  WHERE EntryDate BETWEEN :startDate AND :endDate
                  GROUP BY DATE(EntryDate)
                  ORDER BY ActivityDate DESC";
$actStmt = $db->prepare($activityQuery);
$actStmt->bindParam(':startDate', $startDate);
$actStmt->bindParam(':endDate', $endDate);
$actStmt->execute();
$activityReports = $actStmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals for summary
$totalRevenue = 0;
$totalTransactions = 0;
$totalParking = 0;
$totalCash = 0;
$totalCard = 0;
$totalMobile = 0;

foreach($revenueReports as $r) {
    $totalRevenue += $r['TotalRevenue'];
    $totalTransactions += $r['TotalTransactions'];
    $totalCash += $r['CashRevenue'];
    $totalCard += $r['CardRevenue'];
    $totalMobile += $r['MobileRevenue'];
}

foreach($occupancyReports as $o) {
    $totalParking += $o['TotalParking'];
}

$averageTransaction = $totalTransactions > 0 ? $totalRevenue / $totalTransactions : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Parking Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f4f4;
        }
        
        /* Navbar */
        .navbar {
            background: #2c3e50;
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .nav-brand {
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .nav-menu {
            display: flex;
            list-style: none;
            flex-wrap: wrap;
        }
        
        .nav-menu li a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            margin: 0 0.25rem;
            border-radius: 4px;
        }
        
        .nav-menu li a:hover {
            background: #34495e;
        }
        
        .nav-menu li a.active {
            background: #3498db;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .logout-btn {
            background: #e74c3c;
            color: white;
            padding: 0.5rem 1rem;
            text-decoration: none;
            border-radius: 4px;
        }
        
        /* Container */
        .container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        h1 {
            color: #2c3e50;
            margin-bottom: 2rem;
        }
        
        /* Report Header */
        .report-header {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .filter-form {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: flex-end;
        }
        
        .filter-group {
            flex: 1;
            min-width: 150px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2c3e50;
            font-weight: bold;
        }
        
        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2980b9;
        }
        
        .btn-success {
            background: #27ae60;
            color: white;
        }
        
        .btn-success:hover {
            background: #229954;
        }
        
        .btn-info {
            background: #3498db;
            color: white;
        }
        
        .btn-info:hover {
            background: #2980b9;
        }
        
        /* Summary Cards */
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .summary-card {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
            border-left: 4px solid #3498db;
        }
        
        .summary-card.revenue {
            border-left-color: #27ae60;
        }
        
        .summary-card h3 {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }
        
        .summary-card .value {
            font-size: 2rem;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .summary-card .subtitle {
            color: #999;
            font-size: 0.8rem;
            margin-top: 0.5rem;
        }
        
        /* Report Sections */
        .report-section {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .report-section h2 {
            color: #2c3e50;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #3498db;
        }
        
        /* Tables */
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #f8f9fa;
            padding: 1rem;
            text-align: left;
            border-bottom: 2px solid #ddd;
        }
        
        td {
            padding: 1rem;
            border-bottom: 1px solid #ddd;
        }
        
        tr:hover {
            background: #f5f5f5;
        }
        
        tfoot {
            background: #f8f9fa;
            font-weight: bold;
        }
        
        /* Package Cards */
        .package-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .package-card {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            border-top: 4px solid #3498db;
        }
        
        .package-card h3 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        
        .package-stats {
            display: flex;
            justify-content: space-around;
            margin: 1rem 0;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #3498db;
        }
        
        .stat-label {
            font-size: 0.8rem;
            color: #666;
        }
        
        /* Badges */
        .badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.85rem;
        }
        
        .badge-active {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-completed {
            background: #cce5ff;
            color: #004085;
        }
        
        /* Payment Methods */
        .payment-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            text-align: center;
        }
        
        .payment-method {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
        }
        
        .payment-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .payment-cash { color: #27ae60; }
        .payment-card { color: #3498db; }
        .payment-mobile { color: #f39c12; }
        
        .payment-amount {
            font-size: 1.5rem;
            font-weight: bold;
            margin: 0.5rem 0;
        }
        
        .payment-percent {
            color: #666;
        }
        
        /* Footer */
        .footer {
            background: #2c3e50;
            color: white;
            text-align: center;
            padding: 1rem;
            margin-top: 2rem;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
        }
        
        /* Print Styles */
        @media print {
            .navbar, .footer, .filter-form, .action-buttons {
                display: none !important;
            }
            
            body {
                background: white;
            }
            
            .container {
                max-width: 100%;
                margin: 0;
                padding: 0.5in;
            }
            
            .report-section {
                break-inside: avoid;
                box-shadow: none;
                border: 1px solid #ddd;
            }
            
            .summary-card {
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-brand">
            <i class="fas fa-parking"></i> PSMS
        </div>
        <ul class="nav-menu">
            <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="vehicles.php"><i class="fas fa-car"></i> Vehicles</a></li>
            <li><a href="packages.php"><i class="fas fa-box"></i> Packages</a></li>
            <li><a href="parking.php"><i class="fas fa-clock"></i> Parking</a></li>
            <li><a href="payment.php"><i class="fas fa-credit-card"></i> Payments</a></li>
            <li><a href="reports.php" class="active"><i class="fas fa-chart-bar"></i> Reports</a></li>
        </ul>
        <div class="user-info">
            <span><i class="fas fa-user-circle"></i> <?php echo SessionManager::getFullName() ?? SessionManager::getUsername(); ?></span>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>
    
    <!-- Main Content -->
    <div class="container">
        <h1><i class="fas fa-chart-bar"></i> Reports & Analytics</h1>
        
        <!-- Filter Section -->
        <div class="report-header">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label><i class="fas fa-calendar"></i> Start Date</label>
                    <input type="date" name="start_date" value="<?php echo $startDate; ?>">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-calendar"></i> End Date</label>
                    <input type="date" name="end_date" value="<?php echo $endDate; ?>">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-chart-pie"></i> Report Type</label>
                    <select name="report_type">
                        <option value="daily" <?php echo $reportType == 'daily' ? 'selected' : ''; ?>>Daily Report</option>
                        <option value="monthly" <?php echo $reportType == 'monthly' ? 'selected' : ''; ?>>Monthly Report</option>
                    </select>
                </div>
                <div class="filter-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Generate
                    </button>
                </div>
                <div class="filter-group action-buttons">
                    <button type="button" onclick="window.print()" class="btn btn-success">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Summary Cards -->
        <div class="summary-cards">
            <div class="summary-card revenue">
                <h3>Total Revenue</h3>
                <div class="value"><?php echo number_format($totalRevenue); ?> RWF</div>
                <div class="subtitle">Selected period</div>
            </div>
            <div class="summary-card">
                <h3>Total Transactions</h3>
                <div class="value"><?php echo $totalTransactions; ?></div>
                <div class="subtitle">Parking sessions</div>
            </div>
            <div class="summary-card">
                <h3>Average Transaction</h3>
                <div class="value"><?php echo number_format($averageTransaction); ?> RWF</div>
                <div class="subtitle">Per parking session</div>
            </div>
            <div class="summary-card">
                <h3>Total Parking</h3>
                <div class="value"><?php echo $totalParking; ?></div>
                <div class="subtitle">Sessions in period</div>
            </div>
        </div>
        
        <!-- Revenue Report -->
        <div class="report-section">
            <h2><i class="fas fa-money-bill-wave"></i> Revenue Report (<?php echo $reportType == 'daily' ? 'Daily' : 'Monthly'; ?>)</h2>
            
            <?php if(empty($revenueReports)): ?>
                <p style="text-align: center; padding: 2rem; color: #666;">
                    <i class="fas fa-info-circle"></i> No revenue data found for the selected period.
                </p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th><?php echo $reportType == 'daily' ? 'Date' : 'Month'; ?></th>
                            <th>Transactions</th>
                            <th>Payments</th>
                            <th>Total Revenue</th>
                            <th>Average</th>
                            <th>Cash</th>
                            <th>Card</th>
                            <th>Mobile Money</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($revenueReports as $report): ?>
                        <tr>
                            <td><strong>
                                <?php 
                                if($reportType == 'daily') {
                                    echo date('d/m/Y', strtotime($report['ReportDate']));
                                } else {
                                    echo $report['ReportMonth'];
                                }
                                ?>
                            </strong></td>
                            <td><?php echo $report['TotalTransactions']; ?></td>
                            <td><?php echo $report['TotalPayments']; ?></td>
                            <td><strong style="color: #27ae60;"><?php echo number_format($report['TotalRevenue']); ?> RWF</strong></td>
                            <td><?php echo number_format($report['AverageTransaction']); ?> RWF</td>
                            <td><?php echo number_format($report['CashRevenue']); ?> RWF</td>
                            <td><?php echo number_format($report['CardRevenue']); ?> RWF</td>
                            <td><?php echo number_format($report['MobileRevenue']); ?> RWF</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3"><strong>Totals:</strong></td>
                            <td><strong><?php echo number_format($totalRevenue); ?> RWF</strong></td>
                            <td colspan="4"></td>
                        </tr>
                    </tfoot>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- Daily Activity Report -->
        <div class="report-section">
            <h2><i class="fas fa-calendar-day"></i> Daily Activity Summary</h2>
            
            <?php if(empty($activityReports)): ?>
                <p style="text-align: center; padding: 2rem; color: #666;">
                    <i class="fas fa-info-circle"></i> No activity data found.
                </p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>New Parking</th>
                            <th>Completed Same Day</th>
                            <th>Revenue Same Day</th>
                            <th>Completion Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($activityReports as $activity): ?>
                        <tr>
                            <td><strong><?php echo date('d/m/Y', strtotime($activity['ActivityDate'])); ?></strong></td>
                            <td><?php echo $activity['NewParking']; ?></td>
                            <td><?php echo $activity['CompletedSameDay']; ?></td>
                            <td><?php echo number_format($activity['RevenueSameDay']); ?> RWF</td>
                            <td>
                                <?php 
                                $rate = $activity['NewParking'] > 0 ? 
                                        ($activity['CompletedSameDay'] / $activity['NewParking']) * 100 : 0;
                                echo round($rate, 1) . '%';
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- Parking Occupancy Report -->
        <div class="report-section">
            <h2><i class="fas fa-parking"></i> Parking Occupancy</h2>
            
            <?php if(empty($occupancyReports)): ?>
                <p style="text-align: center; padding: 2rem; color: #666;">
                    <i class="fas fa-info-circle"></i> No occupancy data found.
                </p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Active Parking</th>
                            <th>Completed</th>
                            <th>Total Sessions</th>
                            <th>Avg. Duration</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($occupancyReports as $occ): ?>
                        <tr>
                            <td><strong><?php echo date('d/m/Y', strtotime($occ['ParkDate'])); ?></strong></td>
                            <td>
                                <span class="badge badge-active"><?php echo $occ['ActiveParking']; ?> active</span>
                            </td>
                            <td><?php echo $occ['CompletedParking']; ?></td>
                            <td><?php echo $occ['TotalParking']; ?></td>
                            <td><?php echo round($occ['AvgParkingHours'], 1); ?> hours</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- Package Popularity Report -->
        <div class="report-section">
            <h2><i class="fas fa-chart-pie"></i> Package Popularity</h2>
            
            <?php if(empty($packageReports)): ?>
                <p style="text-align: center; padding: 2rem; color: #666;">
                    <i class="fas fa-info-circle"></i> No package data found.
                </p>
            <?php else: ?>
                <div class="package-grid">
                    <?php foreach($packageReports as $pkg): ?>
                    <div class="package-card">
                        <h3><?php echo htmlspecialchars($pkg['PackageName']); ?></h3>
                        <p style="color: #666; font-size: 0.9rem;"><?php echo htmlspecialchars($pkg['PackageDescription']); ?></p>
                        
                        <div class="package-stats">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $pkg['TimesUsed']; ?></div>
                                <div class="stat-label">Times Used</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo number_format($pkg['Price']); ?></div>
                                <div class="stat-label">Price</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $pkg['Duration_hours']; ?>h</div>
                                <div class="stat-label">Duration</div>
                            </div>
                        </div>
                        
                        <div style="margin-top: 1rem;">
                            <strong>Revenue: <?php echo number_format($pkg['TotalRevenue']); ?> RWF</strong>
                        </div>
                        
                        <?php if($pkg['CurrentlyActive'] > 0): ?>
                        <div style="margin-top: 1rem;">
                            <span class="badge badge-active"><?php echo $pkg['CurrentlyActive']; ?> active now</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Top Vehicles Report -->
        <div class="report-section">
            <h2><i class="fas fa-trophy"></i> Top Vehicles by Revenue</h2>
            
            <?php if(empty($vehicleReports)): ?>
                <p style="text-align: center; padding: 2rem; color: #666;">
                    <i class="fas fa-info-circle"></i> No vehicle data found for this period.
                </p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Plate Number</th>
                            <th>Owner</th>
                            <th>Vehicle Type</th>
                            <th>Size</th>
                            <th>Times Parked</th>
                            <th>Total Spent</th>
                            <th>Average</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rank = 1; ?>
                        <?php foreach($vehicleReports as $vehicle): ?>
                        <tr>
                            <td><strong>#<?php echo $rank++; ?></strong></td>
                            <td><?php echo htmlspecialchars($vehicle['PlateNumber']); ?></td>
                            <td><?php echo htmlspecialchars($vehicle['OwnerName']); ?></td>
                            <td><?php echo htmlspecialchars($vehicle['VehicleType']); ?></td>
                            <td><?php echo htmlspecialchars($vehicle['VehicleSize']); ?></td>
                            <td><?php echo $vehicle['TimesParked']; ?> times</td>
                            <td><strong style="color: #27ae60;"><?php echo number_format($vehicle['TotalSpent']); ?> RWF</strong></td>
                            <td><?php echo number_format($vehicle['AverageSpent']); ?> RWF</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- Payment Method Breakdown -->
        <div class="report-section">
            <h2><i class="fas fa-chart-pie"></i> Payment Method Breakdown</h2>
            
            <div class="payment-grid">
                <div class="payment-method">
                    <div class="payment-icon payment-cash">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <h3>Cash</h3>
                    <div class="payment-amount"><?php echo number_format($totalCash); ?> RWF</div>
                    <div class="payment-percent">
                        <?php echo $totalRevenue > 0 ? round(($totalCash / $totalRevenue) * 100, 1) : 0; ?>%
                    </div>
                </div>
                
                <div class="payment-method">
                    <div class="payment-icon payment-card">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <h3>Card</h3>
                    <div class="payment-amount"><?php echo number_format($totalCard); ?> RWF</div>
                    <div class="payment-percent">
                        <?php echo $totalRevenue > 0 ? round(($totalCard / $totalRevenue) * 100, 1) : 0; ?>%
                    </div>
                </div>
                
                <div class="payment-method">
                    <div class="payment-icon payment-mobile">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h3>Mobile Money</h3>
                    <div class="payment-amount"><?php echo number_format($totalMobile); ?> RWF</div>
                    <div class="payment-percent">
                        <?php echo $totalRevenue > 0 ? round(($totalMobile / $totalRevenue) * 100, 1) : 0; ?>%
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Report Summary -->
        <div class="report-section">
            <h2><i class="fas fa-file-alt"></i> Report Summary</h2>
            
            <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px;">
                <p><strong>Report Period:</strong> <?php echo date('d/m/Y', strtotime($startDate)); ?> to <?php echo date('d/m/Y', strtotime($endDate)); ?></p>
                <p><strong>Report Type:</strong> <?php echo ucfirst($reportType); ?> Report</p>
                <p><strong>Generated On:</strong> <?php echo date('d/m/Y H:i:s'); ?></p>
                <p><strong>Generated By:</strong> <?php echo SessionManager::getFullName() ?? SessionManager::getUsername(); ?></p>
                <hr style="margin: 1rem 0;">
                <p><strong>Summary:</strong> During this period, there were <?php echo $totalTransactions; ?> parking transactions generating <?php echo number_format($totalRevenue); ?> RWF in revenue. The average transaction was <?php echo number_format($averageTransaction); ?> RWF.</p>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Parking Sales Management System. All rights reserved.</p>
    </footer>
</body>
</html>