<?php
// packages.php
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
    $packagename = $_POST['packagename'];
    $packagedescription = $_POST['packagedescription'];
    $duration_hours = $_POST['duration_hours'];
    $price = $_POST['price'];
    
    try {
        $query = "INSERT INTO packages (PackageName, PackageDescription, Duration_hours, Price) 
                  VALUES (:packagename, :packagedescription, :duration_hours, :price)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':packagename', $packagename);
        $stmt->bindParam(':packagedescription', $packagedescription);
        $stmt->bindParam(':duration_hours', $duration_hours);
        $stmt->bindParam(':price', $price);
        
        if ($stmt->execute()) {
            $message = "Package added successfully!";
            $messageType = 'success';
        }
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle Update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update') {
    $packagenumber = $_POST['packagenumber'];
    $packagename = $_POST['packagename'];
    $packagedescription = $_POST['packagedescription'];
    $duration_hours = $_POST['duration_hours'];
    $price = $_POST['price'];
    
    try {
        $query = "UPDATE packages SET 
                  PackageName = :packagename,
                  PackageDescription = :packagedescription,
                  Duration_hours = :duration_hours,
                  Price = :price
                  WHERE PackageNumber = :packagenumber";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':packagenumber', $packagenumber);
        $stmt->bindParam(':packagename', $packagename);
        $stmt->bindParam(':packagedescription', $packagedescription);
        $stmt->bindParam(':duration_hours', $duration_hours);
        $stmt->bindParam(':price', $price);
        
        if ($stmt->execute()) {
            $message = "Package updated successfully!";
            $messageType = 'success';
        }
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Handle Delete
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $packagenumber = $_GET['id'];
    
    try {
        // Check if package is being used
        $checkQuery = "SELECT COUNT(*) as count FROM parking_records WHERE PackageNumber = :id";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':id', $packagenumber);
        $checkStmt->execute();
        $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $message = "Cannot delete: Package is being used in parking records!";
            $messageType = 'error';
        } else {
            $query = "DELETE FROM packages WHERE PackageNumber = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $packagenumber);
            
            if ($stmt->execute()) {
                $message = "Package deleted successfully!";
                $messageType = 'success';
            }
        }
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Fetch all packages
$query = "SELECT p.*, 
          COUNT(pr.RecordNumber) as usage_count,
          COALESCE(SUM(pr.TotalAmount), 0) as total_revenue
          FROM packages p
          LEFT JOIN parking_records pr ON p.PackageNumber = pr.PackageNumber
          GROUP BY p.PackageNumber
          ORDER BY p.Price";
$stmt = $db->prepare($query);
$stmt->execute();
$packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get package for editing
$editPackage = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    foreach($packages as $p) {
        if($p['PackageNumber'] == $_GET['id']) {
            $editPackage = $p;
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
    <title>Parking Packages - PSMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .package-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin: 2rem 0;
        }
        .package-card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
            border-top: 4px solid var(--accent);
        }
        .package-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.2);
        }
        .package-icon {
            font-size: 3rem;
            color: var(--accent);
            margin-bottom: 1rem;
        }
        .package-name {
            font-size: 1.5rem;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }
        .package-duration {
            color: #666;
            margin-bottom: 0.5rem;
        }
        .package-price {
            font-size: 2rem;
            color: var(--success);
            font-weight: bold;
            margin: 1rem 0;
        }
        .package-description {
            color: #666;
            margin-bottom: 1.5rem;
        }
        .package-stats {
            display: flex;
            justify-content: space-around;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e0e0e0;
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
            <li><a href="packages.php" class="active"><i class="fas fa-box"></i> Packages</a></li>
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
        <h1><i class="fas fa-box"></i> Parking Packages Management</h1>
        
        <!-- Messages -->
        <?php if($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <i class="fas fa-<?php echo $messageType == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <!-- Package Form (Insert/Edit) -->
        <div class="form-container">
            <h2>
                <?php if($editPackage): ?>
                    <i class="fas fa-edit"></i> Edit Package: <?php echo $editPackage['PackageName']; ?>
                <?php else: ?>
                    <i class="fas fa-plus-circle"></i> Add New Parking Package
                <?php endif; ?>
            </h2>
            
            <form method="POST" action="">
                <input type="hidden" name="action" value="<?php echo $editPackage ? 'update' : 'insert'; ?>">
                <?php if($editPackage): ?>
                    <input type="hidden" name="packagenumber" value="<?php echo $editPackage['PackageNumber']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Package Name</label>
                        <input type="text" name="packagename" required 
                               value="<?php echo $editPackage ? htmlspecialchars($editPackage['PackageName']) : ''; ?>"
                               placeholder="e.g., Hourly, Daily, Weekly">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-clock"></i> Duration (Hours)</label>
                        <input type="number" name="duration_hours" required 
                               value="<?php echo $editPackage ? $editPackage['Duration_hours'] : ''; ?>"
                               placeholder="Number of hours" min="1">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Description</label>
                    <textarea name="packagedescription" rows="3" required 
                              placeholder="Describe what this package offers"><?php echo $editPackage ? htmlspecialchars($editPackage['PackageDescription']) : ''; ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-dollar-sign"></i> Price (RWF)</label>
                        <input type="number" name="price" required 
                               value="<?php echo $editPackage ? $editPackage['Price'] : ''; ?>"
                               placeholder="Amount in RWF" min="0" step="100">
                    </div>
                    
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <div style="display: flex; gap: 1rem;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> <?php echo $editPackage ? 'Update Package' : 'Add Package'; ?>
                            </button>
                            
                            <?php if($editPackage): ?>
                                <a href="packages.php" class="btn btn-danger">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Package Cards Display -->
        <div class="package-grid">
            <?php foreach($packages as $package): ?>
            <div class="package-card">
                <div class="package-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="package-name"><?php echo htmlspecialchars($package['PackageName']); ?></div>
                <div class="package-duration">
                    <i class="fas fa-hourglass-half"></i> <?php echo $package['Duration_hours']; ?> hours
                </div>
                <div class="package-price"><?php echo number_format($package['Price']); ?> RWF</div>
                <div class="package-description"><?php echo htmlspecialchars($package['PackageDescription']); ?></div>
                
                <div class="package-stats">
                    <div>
                        <i class="fas fa-parking"></i>
                        <div><?php echo $package['usage_count']; ?> uses</div>
                    </div>
                    <div>
                        <i class="fas fa-coins"></i>
                        <div><?php echo number_format($package['total_revenue']); ?> RWF</div>
                    </div>
                </div>
                
                <div class="action-group" style="justify-content: center; margin-top: 1rem;">
                    <a href="?action=edit&id=<?php echo $package['PackageNumber']; ?>" class="btn btn-warning btn-sm">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    
                    <?php if($package['usage_count'] == 0): ?>
                    <a href="?action=delete&id=<?php echo $package['PackageNumber']; ?>" 
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Are you sure you want to delete this package?')">
                        <i class="fas fa-trash"></i> Delete
                    </a>
                    <?php else: ?>
                    <button class="btn btn-danger btn-sm" disabled title="Cannot delete: Package is in use">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Footer -->
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> Parking Sales Management System</p>
    </footer>
</body>
</html>