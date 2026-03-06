<?php
// service.php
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

// Handle INSERT (Create)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'insert') {
    $servicedate = $_POST['servicedate'];
    $platenumber = $_POST['platenumber'];
    $packagenumber = $_POST['packagenumber'];
    
    try {
        $query = "INSERT INTO servicepackage (ServiceDate, PlateNumber, PackageNumber) 
                  VALUES (:servicedate, :platenumber, :packagenumber)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':servicedate', $servicedate);
        $stmt->bindParam(':platenumber', $platenumber);
        $stmt->bindParam(':packagenumber', $packagenumber);
        
        if ($stmt->execute()) {
            $message = "Service record added successfully!";
            $messageType = 'success';
        }
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle UPDATE
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update') {
    $servicenumber = $_POST['servicenumber'];
    $servicedate = $_POST['servicedate'];
    $platenumber = $_POST['platenumber'];
    $packagenumber = $_POST['packagenumber'];
    
    try {
        $query = "UPDATE servicepackage SET 
                  ServiceDate = :servicedate, 
                  PlateNumber = :platenumber, 
                  PackageNumber = :packagenumber 
                  WHERE ServiceNumber = :servicenumber";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':servicenumber', $servicenumber);
        $stmt->bindParam(':servicedate', $servicedate);
        $stmt->bindParam(':platenumber', $platenumber);
        $stmt->bindParam(':packagenumber', $packagenumber);
        
        if ($stmt->execute()) {
            $message = "Service record updated successfully!";
            $messageType = 'success';
        }
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle DELETE
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $servicenumber = $_GET['id'];
    
    try {
        // Start transaction
        $db->beginTransaction();
        
        // First delete any payments linked to this service
        $deletePayment = "DELETE FROM payment WHERE ServiceNumber = :servicenumber";
        $stmt1 = $db->prepare($deletePayment);
        $stmt1->bindParam(':servicenumber', $servicenumber);
        $stmt1->execute();
        
        // Then delete the service
        $query = "DELETE FROM servicepackage WHERE ServiceNumber = :servicenumber";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':servicenumber', $servicenumber);
        $stmt->execute();
        
        // Commit transaction
        $db->commit();
        
        $message = "Service record deleted successfully!";
        $messageType = 'success';
        
    } catch(PDOException $e) {
        // Rollback if error
        $db->rollBack();
        $message = "Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Fetch all service records with joins
$query = "SELECT 
            sp.ServiceNumber,
            sp.ServiceDate,
            sp.PlateNumber,
            sp.PackageNumber,
            c.DriverName,
            c.PhoneNumber,
            p.PackageName,
            p.PackageDescription,
            p.PackagePrice,
            CASE WHEN pm.PaymentNumber IS NOT NULL THEN 'Paid' ELSE 'Unpaid' END as payment_status
          FROM servicepackage sp
          JOIN car c ON sp.PlateNumber = c.PlateNumber
          JOIN package p ON sp.PackageNumber = p.PackageNumber
          LEFT JOIN payment pm ON sp.ServiceNumber = pm.ServiceNumber
          ORDER BY sp.ServiceDate DESC, sp.ServiceNumber DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch cars for dropdown
$carQuery = "SELECT PlateNumber, DriverName, CarType FROM car ORDER BY PlateNumber";
$carStmt = $db->prepare($carQuery);
$carStmt->execute();
$cars = $carStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch packages for dropdown
$packageQuery = "SELECT PackageNumber, PackageName, PackagePrice, PackageDescription FROM package ORDER BY PackagePrice";
$packageStmt = $db->prepare($packageQuery);
$packageStmt->execute();
$packages = $packageStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Records - CWSMS</title>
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
        
        /* Form Container */
        .form-container {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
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
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        /* Buttons */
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
        
        .btn-edit {
            background: #4299e1;
            color: white;
            padding: 0.4rem 0.8rem;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            margin-right: 0.25rem;
        }
        
        .btn-delete {
            background: #e53e3e;
            color: white;
            padding: 0.4rem 0.8rem;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .btn-pay {
            background: #48bb78;
            color: white;
            padding: 0.4rem 0.8rem;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        /* Table */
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
        
        /* Status Badges */
        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: bold;
            display: inline-block;
        }
        
        .status-paid {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .status-unpaid {
            background: #fed7d7;
            color: #742a2a;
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
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }
        
        .modal-content {
            background: white;
            width: 600px;
            max-width: 90%;
            margin: 50px auto;
            padding: 2rem;
            border-radius: 8px;
            position: relative;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
        }
        
        .modal-close:hover {
            color: #e53e3e;
        }
        
        /* Footer */
        .footer {
            background: #333;
            color: white;
            text-align: center;
            padding: 1rem;
            margin-top: 2rem;
        }
        
        /* Action buttons group */
        .action-group {
            display: flex;
            gap: 0.25rem;
            flex-wrap: wrap;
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
            
            .action-group {
                flex-direction: column;
            }
            
            .btn-edit, .btn-delete, .btn-pay {
                display: block;
                margin: 0.25rem 0;
                text-align: center;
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
            <li><a href="service.php" class="active"><i class="fas fa-tools"></i> Services</a></li>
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
        <h1><i class="fas fa-tools"></i> Service Records Management</h1>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
                <div class="stat-info">
                    <h3>Total Services</h3>
                    <div class="stat-number"><?php echo count($services); ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-info">
                    <h3>Paid Services</h3>
                    <div class="stat-number">
                        <?php 
                        $paidCount = 0;
                        foreach($services as $s) {
                            if($s['payment_status'] == 'Paid') $paidCount++;
                        }
                        echo $paidCount;
                        ?>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-info">
                    <h3>Unpaid Services</h3>
                    <div class="stat-number">
                        <?php echo count($services) - $paidCount; ?>
                    </div>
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
        
        <!-- Create New Service Form (INSERT) -->
        <div class="form-container">
            <h2><i class="fas fa-plus-circle"></i> Create New Service Record</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="insert">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i> Service Date</label>
                        <input type="date" name="servicedate" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-car"></i> Select Car</label>
                        <select name="platenumber" required>
                            <option value="">-- Choose a car --</option>
                            <?php foreach($cars as $car): ?>
                            <option value="<?php echo $car['PlateNumber']; ?>">
                                <?php echo $car['PlateNumber']; ?> - <?php echo $car['DriverName']; ?> (<?php echo $car['CarType']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-box"></i> Select Package</label>
                        <select name="packagenumber" required>
                            <option value="">-- Choose a package --</option>
                            <?php foreach($packages as $package): ?>
                            <option value="<?php echo $package['PackageNumber']; ?>">
                                <?php echo $package['PackageName']; ?> - <?php echo number_format($package['PackagePrice']); ?> RWF
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Create Service Record
                </button>
            </form>
        </div>
        
        <!-- Service Records Table (READ) -->
        <div class="table-container">
            <h2><i class="fas fa-list"></i> Service Records</h2>
            
            <?php if(empty($services)): ?>
                <p style="text-align: center; padding: 2rem; color: #666;">
                    <i class="fas fa-info-circle"></i> No service records found. Create your first service above!
                </p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Service #</th>
                            <th>Date</th>
                            <th>Plate Number</th>
                            <th>Driver</th>
                            <th>Package</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($services as $service): ?>
                        <tr>
                            <td><strong>#<?php echo $service['ServiceNumber']; ?></strong></td>
                            <td><?php echo date('d/m/Y', strtotime($service['ServiceDate'])); ?></td>
                            <td><?php echo htmlspecialchars($service['PlateNumber']); ?></td>
                            <td><?php echo htmlspecialchars($service['DriverName']); ?></td>
                            <td><?php echo htmlspecialchars($service['PackageName']); ?></td>
                            <td><strong><?php echo number_format($service['PackagePrice']); ?> RWF</strong></td>
                            <td>
                                <span class="status-badge <?php echo $service['payment_status'] == 'Paid' ? 'status-paid' : 'status-unpaid'; ?>">
                                    <?php echo $service['payment_status']; ?>
                                </span>
                            </td>
                            <td class="action-group">
                                <!-- Edit Button - opens modal -->
                                <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($service)); ?>)" class="btn-edit">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                
                                <!-- Delete Button with confirmation -->
                                <a href="?action=delete&id=<?php echo $service['ServiceNumber']; ?>" 
                                   class="btn-delete"
                                   onclick="return confirm('Are you sure you want to delete this service?\nThis will also delete any associated payments.')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                                
                                <!-- Payment button (only if unpaid) -->
                                <?php if($service['payment_status'] == 'Unpaid'): ?>
                                <a href="payment.php?service=<?php echo $service['ServiceNumber']; ?>" class="btn-pay">
                                    <i class="fas fa-credit-card"></i> Pay
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Edit Modal (UPDATE) -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Service Record</h2>
                <button class="modal-close" onclick="closeEditModal()">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="servicenumber" id="edit_servicenumber">
                
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Service Date</label>
                    <input type="date" name="servicedate" id="edit_servicedate" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-car"></i> Select Car</label>
                    <select name="platenumber" id="edit_platenumber" required>
                        <option value="">-- Choose a car --</option>
                        <?php foreach($cars as $car): ?>
                        <option value="<?php echo $car['PlateNumber']; ?>">
                            <?php echo $car['PlateNumber']; ?> - <?php echo $car['DriverName']; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-box"></i> Select Package</label>
                    <select name="packagenumber" id="edit_packagenumber" required>
                        <option value="">-- Choose a package --</option>
                        <?php foreach($packages as $package): ?>
                        <option value="<?php echo $package['PackageNumber']; ?>">
                            <?php echo $package['PackageName']; ?> - <?php echo number_format($package['PackagePrice']); ?> RWF
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Service
                    </button>
                    <button type="button" onclick="closeEditModal()" class="btn btn-delete">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Car Wash Sales Management System</p>
    </footer>
    
    <!-- JavaScript for Modal -->
    <script>
        function openEditModal(service) {
            document.getElementById('edit_servicenumber').value = service.ServiceNumber;
            document.getElementById('edit_servicedate').value = service.ServiceDate;
            document.getElementById('edit_platenumber').value = service.PlateNumber;
            document.getElementById('edit_packagenumber').value = service.PackageNumber;
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            var modal = document.getElementById('editModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>