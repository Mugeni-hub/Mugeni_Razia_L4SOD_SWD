<?php
// parking.php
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

// Helper function to calculate parking cost
function calculateParkingCost($entryDate, $entryTime, $exitDate, $exitTime, $packagePrice, $duration_hours) {
    $entry = strtotime($entryDate . ' ' . $entryTime);
    $exit = strtotime($exitDate . ' ' . $exitTime);
    $hoursParked = ceil(($exit - $entry) / 3600); // Round up to nearest hour
    
    // Calculate based on package
    if ($hoursParked <= $duration_hours) {
        return $packagePrice; // Within package duration
    } else {
        // Calculate additional hours
        $extraHours = $hoursParked - $duration_hours;
        $hourlyRate = $packagePrice / $duration_hours; // Average hourly rate
        return $packagePrice + ($extraHours * $hourlyRate);
    }
}

// Handle INSERT (Start Parking)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'insert') {
    $entrydate = $_POST['entrydate'];
    $entrytime = $_POST['entrytime'];
    $platenumber = $_POST['platenumber'];
    $packagenumber = $_POST['packagenumber'];
    
    try {
        // Check if vehicle is already parked
        $checkQuery = "SELECT * FROM parking_records WHERE PlateNumber = :plate AND Status = 'Active'";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':plate', $platenumber);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() > 0) {
            $message = "Error: Vehicle is already parked!";
            $messageType = 'error';
        } else {
            $query = "INSERT INTO parking_records (EntryDate, EntryTime, PlateNumber, PackageNumber, Status) 
                      VALUES (:entrydate, :entrytime, :platenumber, :packagenumber, 'Active')";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':entrydate', $entrydate);
            $stmt->bindParam(':entrytime', $entrytime);
            $stmt->bindParam(':platenumber', $platenumber);
            $stmt->bindParam(':packagenumber', $packagenumber);
            
            if ($stmt->execute()) {
                $message = "Parking started successfully!";
                $messageType = 'success';
            }
        }
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle UPDATE (Exit Parking)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'exit') {
    $recordnumber = $_POST['recordnumber'];
    $exitdate = $_POST['exitdate'];
    $exittime = $_POST['exittime'];
    
    try {
        // Get parking record details
        $recordQuery = "SELECT pr.*, p.Price, p.Duration_hours 
                       FROM parking_records pr
                       JOIN packages p ON pr.PackageNumber = p.PackageNumber
                       WHERE pr.RecordNumber = :recordnumber";
        $recordStmt = $db->prepare($recordQuery);
        $recordStmt->bindParam(':recordnumber', $recordnumber);
        $recordStmt->execute();
        $record = $recordStmt->fetch(PDO::FETCH_ASSOC);
        
        // Calculate total amount
        $totalAmount = calculateParkingCost(
            $record['EntryDate'], 
            $record['EntryTime'], 
            $exitdate, 
            $exittime, 
            $record['Price'],
            $record['Duration_hours']
        );
        
        // Update parking record
        $query = "UPDATE parking_records SET 
                  ExitDate = :exitdate,
                  ExitTime = :exittime,
                  TotalAmount = :totalamount,
                  Status = 'Completed'
                  WHERE RecordNumber = :recordnumber AND Status = 'Active'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':exitdate', $exitdate);
        $stmt->bindParam(':exittime', $exittime);
        $stmt->bindParam(':totalamount', $totalAmount);
        $stmt->bindParam(':recordnumber', $recordnumber);
        
        if ($stmt->execute()) {
            $message = "Exit recorded successfully! Amount: " . number_format($totalAmount) . " RWF";
            $messageType = 'success';
        }
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle DELETE
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $recordnumber = $_GET['id'];
    
    try {
        // Check if payment exists
        $checkQuery = "SELECT * FROM payments WHERE RecordNumber = :id";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':id', $recordnumber);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() > 0) {
            // Delete payment first
            $delPayment = "DELETE FROM payments WHERE RecordNumber = :id";
            $delStmt = $db->prepare($delPayment);
            $delStmt->bindParam(':id', $recordnumber);
            $delStmt->execute();
        }
        
        // Delete parking record
        $query = "DELETE FROM parking_records WHERE RecordNumber = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $recordnumber);
        
        if ($stmt->execute()) {
            $message = "Parking record deleted successfully!";
            $messageType = 'success';
        }
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Fetch all parking records
$query = "SELECT pr.*, 
          v.PlateNumber, v.VehicleType, v.OwnerName, v.PhoneNumber,
          pkg.PackageName, pkg.Price as PackagePrice, pkg.Duration_hours,
          CASE WHEN pay.PaymentNumber IS NOT NULL THEN 'Paid' ELSE 'Unpaid' END as payment_status
          FROM parking_records pr
          JOIN vehicles v ON pr.PlateNumber = v.PlateNumber
          JOIN packages pkg ON pr.PackageNumber = pkg.PackageNumber
          LEFT JOIN payments pay ON pr.RecordNumber = pay.RecordNumber
          ORDER BY pr.EntryDate DESC, pr.EntryTime DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch vehicles for dropdown
$vehicles = $db->query("SELECT * FROM vehicles ORDER BY PlateNumber")->fetchAll(PDO::FETCH_ASSOC);

// Fetch packages for dropdown
$packages = $db->query("SELECT * FROM packages ORDER BY Price")->fetchAll(PDO::FETCH_ASSOC);

// Get record for exit
$exitRecord = null;
if (isset($_GET['exit'])) {
    foreach($records as $r) {
        if($r['RecordNumber'] == $_GET['exit'] && $r['Status'] == 'Active') {
            $exitRecord = $r;
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parking Records - PSMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: bold;
        }
        .badge-active {
            background: #d4edda;
            color: #155724;
        }
        .badge-completed {
            background: #cce5ff;
            color: #004085;
        }
        .badge-paid {
            background: #d1e7dd;
            color: #0f5132;
        }
        .badge-unpaid {
            background: #f8d7da;
            color: #842029;
        }
        .duration-badge {
            background: #e2e3e5;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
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
            <li><a href="parking.php" class="active"><i class="fas fa-clock"></i> Parking</a></li>
            <li><a href="payment.php"><i class="fas fa-credit-card"></i> Payments</a></li>
            <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
        </ul>
        <div class="user-info">
            <span><i class="fas fa-user-circle"></i> <?php echo SessionManager::getFullName() ?? SessionManager::getUsername(); ?></span>
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>
    
    <!-- Main Content -->
    <div class="container">
        <h1><i class="fas fa-clock"></i> Parking Records Management</h1>
        
        <!-- Messages -->
        <?php if($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <i class="fas fa-<?php echo $messageType == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <!-- Exit Parking Form -->
        <?php if($exitRecord): ?>
        <div class="form-container" style="border-left: 4px solid var(--success);">
            <h2><i class="fas fa-sign-out-alt"></i> Process Exit for #<?php echo $exitRecord['RecordNumber']; ?></h2>
            
            <div style="background: #f8f9fa; padding: 1rem; border-radius: 5px; margin-bottom: 1.5rem;">
                <div class="form-row">
                    <div class="form-group">
                        <label>Vehicle:</label>
                        <div><strong><?php echo $exitRecord['PlateNumber']; ?></strong> - <?php echo $exitRecord['VehicleType']; ?></div>
                    </div>
                    <div class="form-group">
                        <label>Owner:</label>
                        <div><?php echo $exitRecord['OwnerName']; ?></div>
                    </div>
                    <div class="form-group">
                        <label>Package:</label>
                        <div><?php echo $exitRecord['PackageName']; ?> (<?php echo $exitRecord['Duration_hours']; ?> hours)</div>
                    </div>
                    <div class="form-group">
                        <label>Entry Time:</label>
                        <div><?php echo date('d/m/Y H:i', strtotime($exitRecord['EntryDate'] . ' ' . $exitRecord['EntryTime'])); ?></div>
                    </div>
                </div>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="action" value="exit">
                <input type="hidden" name="recordnumber" value="<?php echo $exitRecord['RecordNumber']; ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Exit Date</label>
                        <input type="date" name="exitdate" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Exit Time</label>
                        <input type="time" name="exittime" required value="<?php echo date('H:i'); ?>">
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check-circle"></i> Complete Exit & Calculate Payment
                    </button>
                    <a href="parking.php" class="btn btn-danger">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
        <?php endif; ?>
        
        <!-- Start Parking Form -->
        <div class="form-container">
            <h2><i class="fas fa-play-circle"></i> Start New Parking Session</h2>
            
            <form method="POST" action="">
                <input type="hidden" name="action" value="insert">
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Entry Date</label>
                        <input type="date" name="entrydate" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Entry Time</label>
                        <input type="time" name="entrytime" required value="<?php echo date('H:i'); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-car"></i> Select Vehicle</label>
                        <select name="platenumber" required>
                            <option value="">-- Choose Vehicle --</option>
                            <?php foreach($vehicles as $vehicle): ?>
                            <option value="<?php echo $vehicle['PlateNumber']; ?>" <?php echo (isset($_GET['plate']) && $_GET['plate'] == $vehicle['PlateNumber']) ? 'selected' : ''; ?>>
                                <?php echo $vehicle['PlateNumber']; ?> - <?php echo $vehicle['OwnerName']; ?> (<?php echo $vehicle['VehicleType']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-box"></i> Select Package</label>
                        <select name="packagenumber" required>
                            <option value="">-- Choose Package --</option>
                            <?php foreach($packages as $package): ?>
                            <option value="<?php echo $package['PackageNumber']; ?>">
                                <?php echo $package['PackageName']; ?> - <?php echo number_format($package['Price']); ?> RWF (<?php echo $package['Duration_hours']; ?> hrs)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-play"></i> Start Parking
                </button>
            </form>
        </div>
        
        <!-- Parking Records Table -->
        <div class="table-container">
            <h2><i class="fas fa-list"></i> Parking History</h2>
            
            <table>
                <thead>
                    <tr>
                        <th>Record #</th>
                        <th>Vehicle</th>
                        <th>Owner</th>
                        <th>Package</th>
                        <th>Entry</th>
                        <th>Exit</th>
                        <th>Duration</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($records as $record): 
                        $entry = strtotime($record['EntryDate'] . ' ' . $record['EntryTime']);
                        $exit = ($record['ExitDate'] && $record['ExitTime']) ? strtotime($record['ExitDate'] . ' ' . $record['ExitTime']) : null;
                        $duration = $exit ? ceil(($exit - $entry) / 3600) : 'Active';
                    ?>
                    <tr>
                        <td><strong>#<?php echo $record['RecordNumber']; ?></strong></td>
                        <td><?php echo $record['PlateNumber']; ?><br><small><?php echo $record['VehicleType']; ?></small></td>
                        <td><?php echo $record['OwnerName']; ?></td>
                        <td><?php echo $record['PackageName']; ?></td>
                        <td><?php echo date('d/m H:i', $entry); ?></td>
                        <td><?php echo $exit ? date('d/m H:i', $exit) : '---'; ?></td>
                        <td>
                            <?php if(is_numeric($duration)): ?>
                                <span class="duration-badge"><?php echo $duration; ?> hrs</span>
                            <?php else: ?>
                                <span class="badge badge-active">Active</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($record['TotalAmount']): ?>
                                <strong><?php echo number_format($record['TotalAmount']); ?> RWF</strong>
                            <?php else: ?>
                                ---
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?php echo $record['Status'] == 'Active' ? 'badge-active' : 'badge-completed'; ?>">
                                <?php echo $record['Status']; ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?php echo $record['payment_status'] == 'Paid' ? 'badge-paid' : 'badge-unpaid'; ?>">
                                <?php echo $record['payment_status']; ?>
                            </span>
                        </td>
                        <td class="action-group">
                            <?php if($record['Status'] == 'Active'): ?>
                                <a href="?exit=<?php echo $record['RecordNumber']; ?>" class="btn btn-success btn-sm">
                                    <i class="fas fa-sign-out-alt"></i> Exit
                                </a>
                                <a href="payment.php?record=<?php echo $record['RecordNumber']; ?>" class="btn btn-warning btn-sm">
                                    <i class="fas fa-credit-card"></i> Pay
                                </a>
                            <?php endif; ?>
                            
                            <?php if($record['Status'] == 'Completed' && $record['payment_status'] == 'Unpaid'): ?>
                                <a href="payment.php?record=<?php echo $record['RecordNumber']; ?>" class="btn btn-warning btn-sm">
                                    <i class="fas fa-credit-card"></i> Pay
                                </a>
                            <?php endif; ?>
                            
                            <a href="?action=delete&id=<?php echo $record['RecordNumber']; ?>" 
                               class="btn btn-danger btn-sm"
                               onclick="return confirm('Delete this record? This will also delete any associated payments.')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Parking Sales Management System</p>
    </footer>
</body>
</html>