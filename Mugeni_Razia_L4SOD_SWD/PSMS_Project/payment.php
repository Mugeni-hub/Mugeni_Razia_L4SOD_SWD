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

// Handle Insert Payment
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'insert') {
    $recordnumber = $_POST['recordnumber'];
    $amountpaid = $_POST['amountpaid'];
    $paymentdate = $_POST['paymentdate'];
    $paymenttime = $_POST['paymenttime'];
    $paymentmethod = $_POST['paymentmethod'];
    
    try {
        // Check if payment already exists
        $checkQuery = "SELECT * FROM payments WHERE RecordNumber = :recordnumber";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':recordnumber', $recordnumber);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() > 0) {
            $message = "Payment already exists for this parking session!";
            $messageType = 'error';
        } else {
            $query = "INSERT INTO payments (AmountPaid, PaymentDate, PaymentTime, RecordNumber, PaymentMethod) 
                      VALUES (:amountpaid, :paymentdate, :paymenttime, :recordnumber, :paymentmethod)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':amountpaid', $amountpaid);
            $stmt->bindParam(':paymentdate', $paymentdate);
            $stmt->bindParam(':paymenttime', $paymenttime);
            $stmt->bindParam(':recordnumber', $recordnumber);
            $stmt->bindParam(':paymentmethod', $paymentmethod);
            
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

// Handle Delete Payment
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $paymentnumber = $_GET['id'];
    
    try {
        $query = "DELETE FROM payments WHERE PaymentNumber = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $paymentnumber);
        
        if ($stmt->execute()) {
            $message = "Payment deleted successfully!";
            $messageType = 'success';
        }
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Fetch unpaid parking records
$unpaidQuery = "SELECT pr.*, 
                v.PlateNumber, v.VehicleType, v.OwnerName,
                pkg.PackageName, pkg.Price as PackagePrice
                FROM parking_records pr
                JOIN vehicles v ON pr.PlateNumber = v.PlateNumber
                JOIN packages pkg ON pr.PackageNumber = pkg.PackageNumber
                LEFT JOIN payments pay ON pr.RecordNumber = pay.RecordNumber
                WHERE pr.Status = 'Completed' AND pay.RecordNumber IS NULL
                ORDER BY pr.ExitDate DESC, pr.ExitTime DESC";
$unpaidStmt = $db->prepare($unpaidQuery);
$unpaidStmt->execute();
$unpaidRecords = $unpaidStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all payments with details
$paymentQuery = "SELECT p.*, 
                pr.EntryDate, pr.ExitDate,
                v.PlateNumber, v.OwnerName,
                pkg.PackageName
                FROM payments p
                JOIN parking_records pr ON p.RecordNumber = pr.RecordNumber
                JOIN vehicles v ON pr.PlateNumber = v.PlateNumber
                JOIN packages pkg ON pr.PackageNumber = pkg.PackageNumber
                ORDER BY p.PaymentDate DESC, p.PaymentTime DESC";
$paymentStmt = $db->prepare($paymentQuery);
$paymentStmt->execute();
$payments = $paymentStmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$totalRevenue = 0;
foreach($payments as $p) {
    $totalRevenue += $p['AmountPaid'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Processing - PSMS</title>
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
            <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
            <li><a href="vehicles.php"><i class="fas fa-car"></i> Vehicles</a></li>
            <li><a href="packages.php"><i class="fas fa-box"></i> Packages</a></li>
            <li><a href="parking.php"><i class="fas fa-clock"></i> Parking</a></li>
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
        <h1><i class="fas fa-credit-card"></i> Payment Processing</h1>
        
        <!-- Messages -->
        <?php if($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <i class="fas fa-<?php echo $messageType == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <!-- Statistics -->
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
                    <div class="stat-number"><?php echo count($unpaidRecords); ?></div>
                    <div class="stat-desc">Unpaid sessions</div>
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
        
        <!-- Payment Form -->
        <div class="form-container">
            <h2><i class="fas fa-plus-circle"></i> Record New Payment</h2>
            
            <?php if(empty($unpaidRecords)): ?>
                <p style="text-align: center; padding: 2rem; color: var(--success);">
                    <i class="fas fa-check-circle"></i> All completed parking sessions have been paid!
                </p>
            <?php else: ?>
            <form method="POST" action="">
                <input type="hidden" name="action" value="insert">
                
                <div class="form-group">
                    <label><i class="fas fa-parking"></i> Select Parking Record</label>
                    <select name="recordnumber" required>
                        <option value="">-- Choose unpaid parking session --</option>
                        <?php foreach($unpaidRecords as $record): ?>
                        <option value="<?php echo $record['RecordNumber']; ?>" <?php echo (isset($_GET['record']) && $_GET['record'] == $record['RecordNumber']) ? 'selected' : ''; ?>>
                            #<?php echo $record['RecordNumber']; ?> - 
                            <?php echo $record['PlateNumber']; ?> - 
                            <?php echo $record['OwnerName']; ?> - 
                            <?php echo $record['PackageName']; ?> - 
                            <?php echo number_format($record['TotalAmount']); ?> RWF
                            (Exited: <?php echo date('d/m/Y', strtotime($record['ExitDate'])); ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-dollar-sign"></i> Amount (RWF)</label>
                        <input type="number" name="amountpaid" step="100" required placeholder="Enter amount">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-credit-card"></i> Payment Method</label>
                        <select name="paymentmethod" required>
                            <option value="Cash">Cash</option>
                            <option value="Card">Card</option>
                            <option value="Mobile Money">Mobile Money</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Payment Date</label>
                        <input type="date" name="paymentdate" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Payment Time</label>
                        <input type="time" name="paymenttime" required value="<?php echo date('H:i'); ?>">
                    </div>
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
                <p style="text-align: center; padding: 2rem; color: #666;">
                    <i class="fas fa-info-circle"></i> No payments recorded yet.
                </p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Payment #</th>
                            <th>Record #</th>
                            <th>Plate Number</th>
                            <th>Owner</th>
                            <th>Package</th>
                            <th>Amount</th>
                            <th>Payment Date</th>
                            <th>Method</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($payments as $payment): ?>
                        <tr>
                            <td><strong>#<?php echo $payment['PaymentNumber']; ?></strong></td>
                            <td>#<?php echo $payment['RecordNumber']; ?></td>
                            <td><?php echo $payment['PlateNumber']; ?></td>
                            <td><?php echo $payment['OwnerName']; ?></td>
                            <td><?php echo $payment['PackageName']; ?></td>
                            <td><strong style="color: var(--success);"><?php echo number_format($payment['AmountPaid']); ?> RWF</strong></td>
                            <td><?php echo date('d/m/Y', strtotime($payment['PaymentDate'])); ?> <?php echo date('H:i', strtotime($payment['PaymentTime'])); ?></td>
                            <td><?php echo $payment['PaymentMethod']; ?></td>
                            <td>
                                <a href="?action=delete&id=<?php echo $payment['PaymentNumber']; ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Delete this payment record?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background: #f8f9fa; font-weight: bold;">
                            <td colspan="5" style="text-align: right;">Total Revenue:</td>
                            <td colspan="4"><?php echo number_format($totalRevenue); ?> RWF</td>
                        </tr>
                    </tfoot>
                </table>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Parking Sales Management System</p>
    </footer>
</body>
</html>