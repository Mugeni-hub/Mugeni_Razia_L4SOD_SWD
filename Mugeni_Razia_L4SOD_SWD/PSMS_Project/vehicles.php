<?php
// vehicles.php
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
    $platenumber = strtoupper($_POST['platenumber']);
    $vehicletype = $_POST['vehicletype'];
    $vehiclesize = $_POST['vehiclesize'];
    $ownername = $_POST['ownername'];
    $phonenumber = $_POST['phonenumber'];
    
    try {
        $query = "INSERT INTO vehicles (PlateNumber, VehicleType, VehicleSize, OwnerName, PhoneNumber) 
                  VALUES (:platenumber, :vehicletype, :vehiclesize, :ownername, :phonenumber)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':platenumber', $platenumber);
        $stmt->bindParam(':vehicletype', $vehicletype);
        $stmt->bindParam(':vehiclesize', $vehiclesize);
        $stmt->bindParam(':ownername', $ownername);
        $stmt->bindParam(':phonenumber', $phonenumber);
        
        if ($stmt->execute()) {
            $message = "Vehicle registered successfully!";
            $messageType = 'success';
        }
    } catch(PDOException $e) {
        if ($e->errorInfo[1] == 1062) {
            $message = "Error: Plate number already exists!";
        } else {
            $message = "Error: " . $e->getMessage();
        }
        $messageType = 'error';
    }
}

// Handle Delete
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['plate'])) {
    $platenumber = $_GET['plate'];
    
    try {
        // Check if vehicle has parking records
        $checkQuery = "SELECT COUNT(*) as count FROM parking_records WHERE PlateNumber = :plate";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':plate', $platenumber);
        $checkStmt->execute();
        $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $message = "Cannot delete: Vehicle has parking history!";
            $messageType = 'error';
        } else {
            $query = "DELETE FROM vehicles WHERE PlateNumber = :plate";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':plate', $platenumber);
            
            if ($stmt->execute()) {
                $message = "Vehicle deleted successfully!";
                $messageType = 'success';
            }
        }
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle Edit - Get vehicle data for editing
$editVehicle = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['plate'])) {
    $platenumber = $_GET['plate'];
    $query = "SELECT * FROM vehicles WHERE PlateNumber = :plate";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':plate', $platenumber);
    $stmt->execute();
    $editVehicle = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle Update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update') {
    $platenumber = strtoupper($_POST['platenumber']);
    $vehicletype = $_POST['vehicletype'];
    $vehiclesize = $_POST['vehiclesize'];
    $ownername = $_POST['ownername'];
    $phonenumber = $_POST['phonenumber'];
    $original_plate = $_POST['original_plate'];
    
    try {
        // If plate number is being changed, need to handle carefully due to foreign keys
        if ($platenumber != $original_plate) {
            $message = "Plate number cannot be changed. Please delete and re-register.";
            $messageType = 'error';
        } else {
            $query = "UPDATE vehicles SET 
                      VehicleType = :vehicletype,
                      VehicleSize = :vehiclesize,
                      OwnerName = :ownername,
                      PhoneNumber = :phonenumber
                      WHERE PlateNumber = :platenumber";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':vehicletype', $vehicletype);
            $stmt->bindParam(':vehiclesize', $vehiclesize);
            $stmt->bindParam(':ownername', $ownername);
            $stmt->bindParam(':phonenumber', $phonenumber);
            $stmt->bindParam(':platenumber', $platenumber);
            
            if ($stmt->execute()) {
                $message = "Vehicle updated successfully!";
                $messageType = 'success';
                $editVehicle = null; // Clear edit mode
            }
        }
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Fetch all vehicles
$query = "SELECT v.*, 
          COUNT(pr.RecordNumber) as parking_count,
          SUM(CASE WHEN pr.Status = 'Active' THEN 1 ELSE 0 END) as currently_parked
          FROM vehicles v
          LEFT JOIN parking_records pr ON v.PlateNumber = pr.PlateNumber
          GROUP BY v.PlateNumber
          ORDER BY v.PlateNumber";
$stmt = $db->prepare($query);
$stmt->execute();
$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Management - Parking System</title>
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
            <li><a href="vehicles.php" class="active"><i class="fas fa-car"></i> Vehicles</a></li>
            <li><a href="packages.php"><i class="fas fa-box"></i> Packages</a></li>
            <li><a href="parking.php"><i class="fas fa-clock"></i> Parking</a></li>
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
        <h1><i class="fas fa-car"></i> Vehicle Management</h1>
        
        <!-- Messages -->
        <?php if($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <i class="fas fa-<?php echo $messageType == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <!-- Vehicle Form (Insert or Edit) -->
        <div class="form-container">
            <h2>
                <?php if($editVehicle): ?>
                    <i class="fas fa-edit"></i> Edit Vehicle: <?php echo $editVehicle['PlateNumber']; ?>
                <?php else: ?>
                    <i class="fas fa-plus-circle"></i> Register New Vehicle
                <?php endif; ?>
            </h2>
            
            <form method="POST" action="">
                <input type="hidden" name="action" value="<?php echo $editVehicle ? 'update' : 'insert'; ?>">
                <?php if($editVehicle): ?>
                    <input type="hidden" name="original_plate" value="<?php echo $editVehicle['PlateNumber']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> Plate Number</label>
                        <input type="text" name="platenumber" required 
                               value="<?php echo $editVehicle ? htmlspecialchars($editVehicle['PlateNumber']) : ''; ?>"
                               <?php echo $editVehicle ? 'readonly style="background:#f5f5f5;"' : ''; ?>
                               placeholder="e.g., RDF123A">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Vehicle Type</label>
                        <input type="text" name="vehicletype" required 
                               value="<?php echo $editVehicle ? htmlspecialchars($editVehicle['VehicleType']) : ''; ?>"
                               placeholder="e.g., Toyota Camry">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-arrows-alt"></i> Vehicle Size</label>
                        <select name="vehiclesize" required>
                            <option value="">Select Size</option>
                            <option value="Small" <?php echo ($editVehicle && $editVehicle['VehicleSize'] == 'Small') ? 'selected' : ''; ?>>Small</option>
                            <option value="Medium" <?php echo ($editVehicle && $editVehicle['VehicleSize'] == 'Medium') ? 'selected' : ''; ?>>Medium</option>
                            <option value="Large" <?php echo ($editVehicle && $editVehicle['VehicleSize'] == 'Large') ? 'selected' : ''; ?>>Large</option>
                            <option value="Extra Large" <?php echo ($editVehicle && $editVehicle['VehicleSize'] == 'Extra Large') ? 'selected' : ''; ?>>Extra Large</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Owner Name</label>
                        <input type="text" name="ownername" required 
                               value="<?php echo $editVehicle ? htmlspecialchars($editVehicle['OwnerName']) : ''; ?>"
                               placeholder="Full name">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Phone Number</label>
                        <input type="text" name="phonenumber" required 
                               value="<?php echo $editVehicle ? htmlspecialchars($editVehicle['PhoneNumber']) : ''; ?>"
                               placeholder="e.g., 0788123456">
                    </div>
                    
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <div style="display: flex; gap: 1rem;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> <?php echo $editVehicle ? 'Update Vehicle' : 'Register Vehicle'; ?>
                            </button>
                            
                            <?php if($editVehicle): ?>
                                <a href="vehicles.php" class="btn btn-danger">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Vehicles List -->
        <div class="table-container">
            <h2><i class="fas fa-list"></i> Registered Vehicles (<?php echo count($vehicles); ?>)</h2>
            
            <?php if(empty($vehicles)): ?>
                <p style="text-align: center; padding: 2rem; color: #666;">
                    <i class="fas fa-info-circle"></i> No vehicles registered yet.
                </p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Plate Number</th>
                            <th>Vehicle Type</th>
                            <th>Size</th>
                            <th>Owner Name</th>
                            <th>Phone Number</th>
                            <th>Parking History</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($vehicles as $vehicle): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($vehicle['PlateNumber']); ?></strong></td>
                            <td><?php echo htmlspecialchars($vehicle['VehicleType']); ?></td>
                            <td><?php echo htmlspecialchars($vehicle['VehicleSize']); ?></td>
                            <td><?php echo htmlspecialchars($vehicle['OwnerName']); ?></td>
                            <td><?php echo htmlspecialchars($vehicle['PhoneNumber']); ?></td>
                            <td><?php echo $vehicle['parking_count']; ?> session(s)</td>
                            <td>
                                <?php if($vehicle['currently_parked'] > 0): ?>
                                    <span class="badge badge-active">Currently Parked</span>
                                <?php else: ?>
                                    <span class="badge badge-completed">Not Parked</span>
                                <?php endif; ?>
                            </td>
                            <td class="action-group">
                                <a href="?action=edit&plate=<?php echo urlencode($vehicle['PlateNumber']); ?>" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i>
                                </a>
                                
                                <?php if($vehicle['parking_count'] == 0): ?>
                                <a href="?action=delete&plate=<?php echo urlencode($vehicle['PlateNumber']); ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Are you sure you want to delete this vehicle?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <?php else: ?>
                                <button class="btn btn-danger btn-sm" disabled title="Cannot delete: Vehicle has parking history">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                                
                                <a href="parking.php?plate=<?php echo urlencode($vehicle['PlateNumber']); ?>" class="btn btn-success btn-sm">
                                    <i class="fas fa-play"></i> Park
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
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