<?php
session_start();
require_once __DIR__ . '/sql_configration.php';

// Check if user is logged in and is employee
if (empty($_SESSION['user_id']) || $_SESSION['user_type'] != 2) {
    header('Location: login.php');
    exit;
}

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

// Get employee details
$empStmt = $conn->prepare('SELECT employee_id, employee_name, designation, shop_id FROM employees WHERE user_id = ? LIMIT 1');
$empStmt->bind_param('i', $_SESSION['user_id']);
$empStmt->execute();
$empResult = $empStmt->get_result();
$employee = $empResult->fetch_assoc();
$empStmt->close();

$shop_id = $employee['shop_id'] ?? null;
$employee_name = $employee['employee_name'] ?? 'Employee';
$designation = $employee['designation'] ?? 'Staff';

// Get shop name if available
$shop_name = 'Shop';
if ($shop_id) {
    $shopStmt = $conn->prepare('SELECT shop_name FROM shops WHERE shop_id = ? LIMIT 1');
    $shopStmt->bind_param('i', $shop_id);
    $shopStmt->execute();
    $shopResult = $shopStmt->get_result();
    if ($shopResult->num_rows > 0) {
        $shop = $shopResult->fetch_assoc();
        $shop_name = $shop['shop_name'];
    }
    $shopStmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard - Codeflex Digital Menu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.3rem;
        }
        .dashboard-header {
            padding: 30px 0;
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            margin-bottom: 30px;
        }
        .info-card {
            border-radius: 10px;
            padding: 20px;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            border-left: 5px solid #3498db;
        }
        .info-card h5 {
            color: #666;
            font-size: 12px;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .info-value {
            font-size: 20px;
            font-weight: 700;
            color: #3498db;
        }
        .menu-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .menu-section h3 {
            color: #333;
            margin-bottom: 20px;
            font-weight: 700;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }
        .menu-item {
            text-align: center;
            padding: 20px;
            border-radius: 8px;
            background: #ecf0f7;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        .menu-item:hover {
            border-color: #3498db;
            background: #e3eaf8;
            transform: translateY(-3px);
        }
        .menu-item i {
            font-size: 28px;
            color: #3498db;
            margin-bottom: 10px;
        }
        .menu-item p {
            font-weight: 600;
            font-size: 14px;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">👤 <?= htmlspecialchars($shop_name); ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <span class="nav-link">👤 <?= htmlspecialchars($_SESSION['username']); ?> (Employee)</span>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="logout.php">🔓 Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="dashboard-header">
    <div class="container-fluid">
        <h1>Welcome, <?= htmlspecialchars($employee_name); ?>! 👋</h1>
        <p><?= htmlspecialchars($designation); ?> at <?= htmlspecialchars($shop_name); ?></p>
    </div>
</div>

<div class="container-fluid">
    <!-- Profile Information -->
    <div class="row mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="info-card">
                <h5>Your Name</h5>
                <div class="info-value"><?= htmlspecialchars($employee_name); ?></div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="info-card">
                <h5>Designation</h5>
                <div class="info-value"><?= htmlspecialchars($designation); ?></div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="info-card">
                <h5>Shop</h5>
                <div class="info-value"><?= htmlspecialchars($shop_name); ?></div>
            </div>
        </div>
    </div>

    <!-- Quick Actions Section -->
    <div class="menu-section">
        <h3>📋 Quick Actions</h3>
        <div class="menu-grid">
            <a href="view_menu.php<?php if ($shop_id) echo '?shop_id=' . $shop_id; ?>" class="menu-item">
                <i class="fas fa-utensils"></i>
                <p>View Menu</p>
            </a>
            <a href="edit_profile.php" class="menu-item">
                <i class="fas fa-user-edit"></i>
                <p>Edit Profile</p>
            </a>
            <a href="view_orders.php" class="menu-item">
                <i class="fas fa-list"></i>
                <p>Orders</p>
            </a>
        </div>
    </div>

    <!-- Help Section -->
    <div class="menu-section">
        <h3>ℹ️ Information</h3>
        <p>Your employee account has been successfully created. You can view the shop menu and perform other assigned duties from this dashboard.</p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
