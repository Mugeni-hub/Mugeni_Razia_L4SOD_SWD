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
                         CONCAT(ExitDate, ' ', ExitTime))) as AvgParkingHours
                  FROM parking_records
                  WHERE EntryDate BETWEEN :startDate AND :endDate
                  GROUP BY DATE(EntryDate)
                  ORDER BY ParkDate DESC
                  LIMIT 7";
$occStmt = $db->prepare($occupancyQuery);
$occStmt->bindParam(':startDate', $startDate);
$occStmt->bindParam(':endDate', $endDate);
$occStmt->execute();
$occupancyReports = $occStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch package popularity report
$packageQuery = "SELECT 
                    pkg.PackageName,
                    pkg.PackageDescription,
                    COUNT(pr.RecordNumber) as TimesUsed,
                    SUM(pr.TotalAmount) as TotalRevenue,
                    AVG(pr.TotalAmount) as AverageRevenue,
                    COUNT(CASE WHEN pr.Status = 'Active' THEN 1 END) as CurrentlyActive
                 FROM packages pkg
                 LEFT JOIN parking_records pr ON pkg.PackageNumber = pr.PackageNumber
                 WHERE pr.EntryDate BETWEEN :startDate AND :endDate OR pr.EntryDate IS NULL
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
                    v.OwnerName,
                    v.PhoneNumber,
                    COUNT(pr.RecordNumber) as TimesParked,
                    SUM(pr.TotalAmount) as TotalSpent,
                    AVG(pr.TotalAmount) as AverageSpent,
                    MAX(pr.TotalAmount) as MaxSpent
                 FROM vehicles v
                 LEFT JOIN parking_records pr ON v.PlateNumber = pr.PlateNumber
                 WHERE pr.EntryDate BETWEEN :startDate AND :endDate OR pr.EntryDate IS NULL
                 GROUP BY v.PlateNumber
                 HAVING TimesParked > 0
                 ORDER BY TotalSpent DESC
                 LIMIT 10";
$vehStmt = $db->prepare($vehicleQuery);
$vehStmt->bindParam(':startDate', $startDate);
$vehStmt->bindParam(':endDate', $endDate);
$vehStmt->execute();
$vehicleReports = $vehStmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals for summary
$totalRevenue = 0;
$totalTransactions = 0;
$totalParking = 0;
foreach($revenueReports as $r) {
    $totalRevenue += $r['TotalRevenue'];
    $totalTransactions += $r['TotalTransactions'];
}
foreach($occupancyReports as $o) {
    $totalParking += $o['TotalParking'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Parking Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .report-header {
            background: white;
            padding: 2rem;
            border-radius: 10px;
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
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .summary-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
        }
        .summary-card h3 {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-bottom: 0.5rem;
        }
        .summary-card .value {
            font-size: 2rem;
            font-weight: bold;
        }
        .chart-container {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        .print-btn {
            background: var(--success);
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .print-btn:hover {
            background: #229954;
        }
        .export-btn {
            background: var(--accent);
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .export-btn:hover {
            background: #2980b9;
        }
        .report-section {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .report-section h2 {
            color: var(--dark);
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--accent);
        }
        @media print {
            .navbar, .footer, .filter-form, .print-btn, .export-btn {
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
                    <input type="date" name="start_date" value="<?php echo $startDate; ?>" class="form-control">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-calendar"></i> End Date</label>
                    <input type="date" name="end_date" value="<?php echo $endDate; ?>" class="form-control">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-chart-pie"></i> Report Type</label>
                    <select name="report_type" class="form-control">
                        <option value="daily" <?php echo $reportType == 'daily' ? 'selected' : ''; ?>>Daily Report</option>
                        <option value="monthly" <?php echo $reportType == 'monthly' ? 'selected' : ''; ?>>Monthly Report</option>
                    </select>
                </div>
                <div class="filter-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Generate
                    </button>
                </div>
                <div class="filter-group">
                    <button type="button" onclick="window.print()" class="print-btn">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
                <div class="filter-group">
                    <button type="button" onclick="exportToCSV()" class="export-btn">
                        <i class="fas fa-file-excel"></i> Export
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Summary Cards -->
        <div class="summary-cards">
            <div class="summary-card">
                <h3>Total Revenue</h3>
                <div class="value"><?php echo number_format($totalRevenue); ?> RWF</div>
                <small><?php echo $reportType == 'daily' ? 'Selected period' : 'Monthly total'; ?></small>
            </div>
            <div class="summary-card" style="background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);">
                <h3>Total Transactions</h3>
                <div class="value"><?php echo $totalTransactions; ?></div>
                <small>Parking sessions</small>
            </div>
            <div class="summary-card" style="background: linear-gradient(135deg, #27ae60 0%, #229954 100%);">
                <h3>Average Transaction</h3>
                <div class="value"><?php echo $totalTransactions > 0 ? number_format($totalRevenue / $totalTransactions) : 0; ?> RWF</div>
                <small>Per parking session</small>
            </div>
            <div class="summary-card" style="background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);">
                <h3>Total Parking</h3>
                <div class="value"><?php echo $totalParking; ?></div>
                <small>Sessions in period</small>
            </div>
        </div>
        
        <!-- Revenue Report -->
        <div class="report-section">
            <h2><i class="fas fa-money-bill-wave"></i> Revenue Report</h2>
            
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
                            <td><strong><?php echo $reportType == 'daily' ? date('d/m/Y', strtotime($report['ReportDate'])) : $report['ReportMonth']; ?></strong></td>
                            <td><?php echo $report['TotalTransactions']; ?></td>
                            <td><?php echo $report['TotalPayments']; ?></td>
                            <td><strong style="color: var(--success);"><?php echo number_format($report['TotalRevenue']); ?> RWF</strong></td>
                            <td><?php echo number_format($report['AverageTransaction']); ?> RWF</td>
                            <td><?php echo number_format($report['CashRevenue']); ?> RWF</td>
                            <td><?php echo number_format($report['CardRevenue']); ?> RWF</td>
                            <td><?php echo number_format($report['MobileRevenue']); ?> RWF</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background: #f8f9fa; font-weight: bold;">
                            <td colspan="3">Totals:</td>
                            <td><?php echo number_format($totalRevenue); ?> RWF</td>
                            <td colspan="4"></td>
                        </tr>
                    </tfoot>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- Parking Occupancy Report -->
        <div class="report-section">
            <h2><i class="fas fa-parking"></i> Parking Occupancy (Last 7 Days)</h2>
            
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
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                <?php foreach($packageReports as $pkg): ?>
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; text-align: center;">
                    <div style="font-size: 2rem; color: var(--accent); margin-bottom: 0.5rem;">
                        <i class="fas fa-crown"></i>
                    </div>
                    <h3 style="color: var(--dark); margin-bottom: 0.5rem;"><?php echo $pkg['PackageName']; ?></h3>
                    <p style="color: #666; margin-bottom: 1rem;"><?php echo $pkg['PackageDescription']; ?></p>
                    
                    <div style="display: flex; justify-content: space-around; margin-top: 1rem;">
                        <div>
                            <div style="font-size: 1.5rem; font-weight: bold; color: var(--accent);"><?php echo $pkg['TimesUsed']; ?></div>
                            <div style="font-size: 0.8rem; color: #666;">Times Used</div>
                        </div>
                        <div>
                            <div style="font-size: 1.5rem; font-weight: bold; color: var(--success);"><?php echo number_format($pkg['TotalRevenue']); ?></div>
                            <div style="font-size: 0.8rem; color: #666;">Revenue</div>
                        </div>
                    </div>
                    
                    <?php if($pkg['CurrentlyActive'] > 0): ?>
                    <div style="margin-top: 1rem;">
                        <span class="badge badge-active"><?php echo $pkg['CurrentlyActive']; ?> active now</span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Top Vehicles Report -->
        <div class="report-section">
            <h2><i class="fas fa-trophy"></i> Top Vehicles by Revenue</h2>
            
            <?php if(empty($vehicleReports)): ?>
                <p style="text-align: center; padding: 2rem; color: #666;">
                    <i class="fas fa-info-circle"></i> No vehicle data found.
                </p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Plate Number</th>
                            <th>Owner</th>
                            <th>Vehicle Type</th>
                            <th>Times Parked</th>
                            <th>Total Spent</th>
                            <th>Average</th>
                            <th>Max Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rank = 1; ?>
                        <?php foreach($vehicleReports as $vehicle): ?>
                        <tr>
                            <td><strong>#<?php echo $rank++; ?></strong></td>
                            <td><?php echo $vehicle['PlateNumber']; ?></td>
                            <td><?php echo $vehicle['OwnerName']; ?></td>
                            <td><?php echo $vehicle['VehicleType']; ?></td>
                            <td><?php echo $vehicle['TimesParked']; ?> times</td>
                            <td><strong style="color: var(--success);"><?php echo number_format($vehicle['TotalSpent']); ?> RWF</strong></td>
                            <td><?php echo number_format($vehicle['AverageSpent']); ?> RWF</td>
                            <td><?php echo number_format($vehicle['MaxSpent']); ?> RWF</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        
        <!-- Payment Method Breakdown -->
        <div class="report-section">
            <h2><i class="fas fa-chart-pie"></i> Payment Method Breakdown</h2>
            
            <?php
            $cashTotal = 0;
            $cardTotal = 0;
            $mobileTotal = 0;
            foreach($revenueReports as $r) {
                $cashTotal += $r['CashRevenue'];
                $cardTotal += $r['CardRevenue'];
                $mobileTotal += $r['MobileRevenue'];
            }
            $grandTotal = $cashTotal + $cardTotal + $mobileTotal;
            ?>
            
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; text-align: center;">
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px;">
                    <div style="font-size: 2rem; color: #27ae60; margin-bottom: 0.5rem;">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <h3>Cash</h3>
                    <div style="font-size: 1.5rem; font-weight: bold;"><?php echo number_format($cashTotal); ?> RWF</div>
                    <div><?php echo $grandTotal > 0 ? round(($cashTotal / $grandTotal) * 100, 1) : 0; ?>%</div>
                </div>
                
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px;">
                    <div style="font-size: 2rem; color: #3498db; margin-bottom: 0.5rem;">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <h3>Card</h3>
                    <div style="font-size: 1.5rem; font-weight: bold;"><?php echo number_format($cardTotal); ?> RWF</div>
                    <div><?php echo $grandTotal > 0 ? round(($cardTotal / $grandTotal) * 100, 1) : 0; ?>%</div>
                </div>
                
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px;">
                    <div style="font-size: 2rem; color: #f39c12; margin-bottom: 0.5rem;">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h3>Mobile Money</h3>
                    <div style="font-size: 1.5rem; font-weight: bold;"><?php echo number_format($mobileTotal); ?> RWF</div>
                    <div><?php echo $grandTotal > 0 ? round(($mobileTotal / $grandTotal) * 100, 1) : 0; ?>%</div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Parking Sales Management System. All rights reserved.</p>
    </footer>
    
    <script>
    function exportToCSV() {
        // Get current date for filename
        const date = new Date();
        const filename = `parking_report_${date.getFullYear()}_${date.getMonth()+1}_${date.getDate()}.csv`;
        
        // Collect data from tables
        let csv = [];
        
        // Add header
        csv.push('Parking Sales Management System - Report');
        csv.push('Generated on: ' + date.toLocaleString());
        csv.push('');
        
        // Add revenue data
        csv.push('REVENUE REPORT');
        <?php if(!empty($revenueReports)): ?>
        csv.push('Date,Transactions,Payments,Total Revenue,Average,Cash,Card,Mobile Money');
        <?php foreach($revenueReports as $r): ?>
        csv.push('<?php echo $reportType == 'daily' ? date('Y-m-d', strtotime($r['ReportDate'])) : $r['ReportMonth']; ?>,<?php echo $r['TotalTransactions']; ?>,<?php echo $r['TotalPayments']; ?>,<?php echo $r['TotalRevenue']; ?>,<?php echo $r['AverageTransaction']; ?>,<?php echo $r['CashRevenue']; ?>,<?php echo $r['CardRevenue']; ?>,<?php echo $r['MobileRevenue']; ?>');
        <?php endforeach; ?>
        <?php endif; ?>
        
        csv.push('');
        csv.push('TOTALS:');
        csv.push('Total Revenue,<?php echo $totalRevenue; ?> RWF');
        csv.push('Total Transactions,<?php echo $totalTransactions; ?>');
        csv.push('');
        
        // Create download link
        const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.setAttribute('href', url);
        a.setAttribute('download', filename);
        a.click();
    }
    </script>
</body>
</html>