<?php
// payment.php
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
    $amountpaid = $_POST['amountpaid'];
    $paymentdate = $_POST['paymentdate'];
    $servicenumber = $_POST['servicenumber'];
    
    try {
        // Check if payment already exists for this service
        $checkQuery = "SELECT * FROM payment WHERE ServiceNumber = :servicenumber";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':servicenumber', $servicenumber);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() > 0) {
            $message = "Payment already exists for this service!";
            $messageType = 'error';
        } else {
            $query = "INSERT INTO payment (AmountPaid, PaymentDate, ServiceNumber) 
                      VALUES (:amountpaid, :paymentdate, :servicenumber)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':amountpaid', $amountpaid);
            $stmt->bindParam(':paymentdate', $paymentdate);
            $stmt->bindParam(':servicenumber', $servicenumber);
            
            if ($stmt->execute()) {
                $message = "Payment recorded successfully!";
                $messageType = 'success';
            }
        }
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Fetch unpaid services
$serviceQuery = "SELECT sp.ServiceNumber, sp.ServiceDate, c.PlateNumber, c.DriverName, 
                        p.PackageName, p.PackagePrice
                 FROM servicepackage sp
                 JOIN car c ON sp.PlateNumber = c.PlateNumber
                 JOIN package p ON sp.PackageNumber = p.PackageNumber
                 LEFT JOIN payment pm ON sp.ServiceNumber = pm.ServiceNumber
                 WHERE pm.ServiceNumber IS NULL
                 ORDER BY sp.ServiceDate DESC";
$serviceStmt = $db->prepare($serviceQuery);
$serviceStmt->execute();
$unpaidServices = $serviceStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all payments with details
$paymentQuery = "SELECT p.*, sp.ServiceDate, c.PlateNumber, c.DriverName, pk.PackageName, pk.PackagePrice
                FROM payment p
                JOIN servicepackage sp ON p.ServiceNumber = sp.ServiceNumber
                JOIN car c ON sp.PlateNumber = c.PlateNumber
                JOIN package pk ON sp.PackageNumber = pk.PackageNumber
                ORDER BY p.PaymentDate DESC";
$paymentStmt = $db->prepare($paymentQuery);
$paymentStmt->execute();
$payments = $paymentStmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total revenue
$totalRevenue = 0;
foreach($payments as $payment) {
    $totalRevenue += $payment['AmountPaid'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Management - CWSMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
        }
        
        /* Navbar */
        .navbar {
            background: #333;
            color: white;
            padding: 1rem;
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
            background: #555;
        }
        
        .nav-menu li a.active {
            background: #667eea;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .logout-btn {
            background: #e53e3e;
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
            color: #333;
            margin-bottom: 1.5rem;
        }
        
        h2 {
            color: #333;
            margin-bottom: 1rem;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            background: #667eea;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }
        
        .stat-info h3 {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #333;
        }
        
        .stat-desc {
            color: #999;
            font-size: 0.8rem;
        }
        
        /* Forms */
        .form-container {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: bold;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            font-size: 1rem;
            cursor: pointer;
            text-decoration: none;
            margin-right: 0.5rem;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a67d8;
        }
        
        .btn-success {
            background: #48bb78;
            color: white;
        }
        
        .btn-success:hover {
            background: #38a169;
        }
        
        /* Tables */
        .table-container {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #f7fafc;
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
        
        /* Messages */
        .message {
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        
        .message.success {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .message.error {
            background: #fed7d7;
            color: #742a2a;
        }
        
        /* Status badges */
        .badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: bold;
        }
        
        .badge-paid {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .badge-unpaid {
            background: #fed7d7;
            color: #742a2a;
        }
        
        /* Footer */
        .footer {
            background: #333;
            color: white;
            text-align: center;
            padding: 1rem;
            margin-top: 2rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                text-align: center;
            }
            
            .nav-menu {
                margin-top: 1rem;
                justify-content: center;
            }
            
            .user-info {
                margin-top: 1rem;
                flex-direction: column;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-brand"><i class="fas fa-car-wash"></i> CWSMS</div>
        <ul class="nav-menu">
            <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="car.php"><i class="fas fa-car"></i> Cars</a></li>
            <li><a href="packages.php"><i class="fas fa-box"></i> Packages</a></li>
            <li><a href="service.php"><i class="fas fa-tools"></i> Services</a></li>
            <li><a href="payment.php" class="active"><i class="fas fa-credit-card"></i> Payments</a></li>
            <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
        </ul>
        <div class="user-info">
            <span><i class="fas fa-user-circle"></i> <?php echo SessionManager::getFullName() ?? SessionManager::getUsername(); ?></span>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>
    
    <!-- Main Content -->
    <div class="container">
        <h1><i class="fas fa-credit-card"></i> Payment Management</h1>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-info">
                    <h3>Total Revenue</h3>
                    <div class="stat-number"><?php echo number_format($totalRevenue); ?> RWF</div>
                    <div class="stat-desc">All time</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-info">
                    <h3>Pending Payments</h3>
                    <div class="stat-number"><?php echo count($unpaidServices); ?></div>
                    <div class="stat-desc">Unpaid services</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-info">
                    <h3>Completed Payments</h3>
                    <div class="stat-number"><?php echo count($payments); ?></div>
                    <div class="stat-desc">Total transactions</div>
                </div>
            </div>
        </div>
        
        <!-- Messages -->
        <?php if($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <i class="fas fa-<?php echo $messageType == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <!-- Payment Form -->
        <div class="form-container">
            <h2><i class="fas fa-plus-circle"></i> Record New Payment</h2>
            <?php if(empty($unpaidServices)): ?>
                <p style="text-align: center; color: #48bb78; padding: 20px;">
                    <i class="fas fa-check-circle"></i> All services have been paid! ✓
                </p>
            <?php else: ?>
            <form method="POST" action="">
                <input type="hidden" name="action" value="insert">
                <div class="form-group">
                    <label><i class="fas fa-tools"></i> Select Unpaid Service</label>
                    <select name="servicenumber" required>
                        <option value="">-- Choose a service to pay --</option>
                        <?php foreach($unpaidServices as $service): ?>
                        <option value="<?php echo $service['ServiceNumber']; ?>" <?php echo (isset($_GET['service']) && $_GET['service'] == $service['ServiceNumber']) ? 'selected' : ''; ?>>
                            #<?php echo $service['ServiceNumber']; ?> - 
                            <?php echo $service['PlateNumber']; ?> - 
                            <?php echo $service['PackageName']; ?> - 
                            <?php echo number_format($service['PackagePrice']); ?> RWF
                            (<?php echo date('d/m/Y', strtotime($service['ServiceDate'])); ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Amount Paid (RWF)</label>
                    <input type="number" name="amountpaid" step="0.01" required placeholder="Enter amount">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Payment Date</label>
                    <input type="date" name="paymentdate" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Record Payment
                </button>
            </form>
            <?php endif; ?>
        </div>
        
        <!-- Payment History -->
        <div class="table-container">
            <h2><i class="fas fa-history"></i> Payment History</h2>
            <?php if(empty($payments)): ?>
                <p style="text-align: center; padding: 20px; color: #666;">
                    <i class="fas fa-info-circle"></i> No payments recorded yet.
                </p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Payment #</th>
                            <th>Service #</th>
                            <th>Plate Number</th>
                            <th>Driver</th>
                            <th>Package</th>
                            <th>Amount</th>
                            <th>Payment Date</th>
                            <th>Service Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($payments as $payment): ?>
                        <tr>
                            <td><strong>#<?php echo $payment['PaymentNumber']; ?></strong></td>
                            <td>#<?php echo $payment['ServiceNumber']; ?></td>
                            <td><?php echo htmlspecialchars($payment['PlateNumber']); ?></td>
                            <td><?php echo htmlspecialchars($payment['DriverName']); ?></td>
                            <td><?php echo htmlspecialchars($payment['PackageName']); ?></td>
                            <td><strong style="color: #48bb78;"><?php echo number_format($payment['AmountPaid']); ?> RWF</strong></td>
                            <td><?php echo date('d/m/Y', strtotime($payment['PaymentDate'])); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($payment['ServiceDate'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background: #f7fafc; font-weight: bold;">
                            <td colspan="5" style="text-align: right;">Total Revenue:</td>
                            <td colspan="3"><?php echo number_format($totalRevenue); ?> RWF</td>
                        </tr>
                    </tfoot>
                </table>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Car Wash Sales Management System</p>
    </footer>
</body>
</html>