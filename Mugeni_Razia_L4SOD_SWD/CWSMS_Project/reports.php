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

$selectedDate = $_GET['date'] ?? date('Y-m-d');

// Fetch daily report
$query = "SELECT 
            c.PlateNumber,
            p.PackageName,
            p.PackageDescription,
            pm.AmountPaid,
            pm.PaymentDate
          FROM 
            payment pm
            JOIN servicepackage sp ON pm.ServiceNumber = sp.ServiceNumber
            JOIN car c ON sp.PlateNumber = c.PlateNumber
            JOIN package p ON sp.PackageNumber = p.PackageNumber
          WHERE 
            DATE(pm.PaymentDate) = :selectedDate
          ORDER BY pm.PaymentDate DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':selectedDate', $selectedDate);
$stmt->execute();
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$totalAmount = 0;
$totalTransactions = count($reports);
foreach($reports as $report) {
    $totalAmount += $report['AmountPaid'];
}

// Fetch summary by package type
$summaryQuery = "SELECT 
                    p.PackageName,
                    COUNT(*) as transaction_count,
                    SUM(pm.AmountPaid) as total_amount
                  FROM 
                    payment pm
                    JOIN servicepackage sp ON pm.ServiceNumber = sp.ServiceNumber
                    JOIN package p ON sp.PackageNumber = p.PackageNumber
                  WHERE 
                    DATE(pm.PaymentDate) = :selectedDate
                  GROUP BY p.PackageName";

$summaryStmt = $db->prepare($summaryQuery);
$summaryStmt->bindParam(':selectedDate', $selectedDate);
$summaryStmt->execute();
$summary = $summaryStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Reports - CWSMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .date-picker {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .date-picker input {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .date-picker button {
            padding: 8px 15px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }
        .table-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            overflow-x: auto;
            margin-top: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #f7fafc;
            padding: 12px;
            text-align: left;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        .print-btn {
            background: #48bb78;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-left: 10px;
        }
        @media print {
            .navbar, .footer, .date-picker, .print-btn { display: none; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand"><i class="fas fa-car-wash"></i> CWSMS</div>
        <ul class="nav-menu">
            <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="car.php"><i class="fas fa-car"></i> Cars</a></li>
            <li><a href="packages.php"><i class="fas fa-box"></i> Packages</a></li>
            <li><a href="service.php"><i class="fas fa-tools"></i> Services</a></li>
            <li><a href="payment.php"><i class="fas fa-credit-card"></i> Payments</a></li>
            <li><a href="reports.php" class="active"><i class="fas fa-chart-bar"></i> Reports</a></li>
        </ul>
        <div class="user-info">
            <span><i class="fas fa-user-circle"></i> <?php echo SessionManager::getFullName() ?? SessionManager::getUsername(); ?></span>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>
    
    <div class="container">
        <div class="report-header">
            <h1><i class="fas fa-chart-bar"></i> Daily Reports</h1>
            <div class="date-picker">
                <form method="GET" action="">
                    <input type="date" name="date" value="<?php echo $selectedDate; ?>">
                    <button type="submit"><i class="fas fa-search"></i> View</button>
                </form>
                <button onclick="window.print()" class="print-btn"><i class="fas fa-print"></i> Print</button>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="stats-container">
            <div class="stat-card">
                <h3>Total Transactions</h3>
                <div class="stat-value"><?php echo $totalTransactions; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Revenue</h3>
                <div class="stat-value"><?php echo number_format($totalAmount); ?> RWF</div>
            </div>
            <div class="stat-card">
                <h3>Average Transaction</h3>
                <div class="stat-value">
                    <?php 
                    $avg = $totalTransactions > 0 ? $totalAmount / $totalTransactions : 0;
                    echo number_format($avg, 0); 
                    ?> RWF
                </div>
            </div>
            <div class="stat-card">
                <h3>Report Date</h3>
                <div class="stat-value"><?php echo date('d/m/Y', strtotime($selectedDate)); ?></div>
            </div>
        </div>
        
        <!-- Summary by Package -->
        <?php if(!empty($summary)): ?>
        <div class="table-container">
            <h2>Summary by Package</h2>
            <table>
                <thead>
                    <tr>
                        <th>Package Name</th>
                        <th>Transactions</th>
                        <th>Total Amount</th>
                        <th>Percentage</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($summary as $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['PackageName']); ?></td>
                        <td><?php echo $row['transaction_count']; ?></td>
                        <td><?php echo number_format($row['total_amount']); ?> RWF</td>
                        <td>
                            <?php 
                            $percentage = $totalAmount > 0 ? ($row['total_amount'] / $totalAmount) * 100 : 0;
                            echo number_format($percentage, 1) . '%';
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        
        <!-- Detailed Transactions -->
        <div class="table-container">
            <h2>Transactions for <?php echo date('F j, Y', strtotime($selectedDate)); ?></h2>
            
            <?php if(empty($reports)): ?>
                <p style="text-align: center; padding: 20px;">No transactions found for this date.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Plate Number</th>
                            <th>Package Name</th>
                            <th>Package Description</th>
                            <th>Amount Paid</th>
                            <th>Payment Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($reports as $report): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($report['PlateNumber']); ?></strong></td>
                            <td><?php echo htmlspecialchars($report['PackageName']); ?></td>
                            <td><?php echo htmlspecialchars($report['PackageDescription']); ?></td>
                            <td><?php echo number_format($report['AmountPaid']); ?> RWF</td>
                            <td><?php echo date('d/m/Y H:i', strtotime($report['PaymentDate'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background: #f7fafc; font-weight: bold;">
                            <td colspan="3" style="text-align: right;">Total:</td>
                            <td colspan="2"><?php echo number_format($totalAmount); ?> RWF</td>
                        </tr>
                    </tfoot>
                </table>
            <?php endif; ?>
        </div>
    </div>
    
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Car Wash Sales Management System</p>
    </footer>
</body>
</html>