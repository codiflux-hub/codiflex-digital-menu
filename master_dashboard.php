<?php
session_start();
require_once __DIR__ . '/sql_configration.php';

// Check if user is logged in and is master
if (empty($_SESSION['user_id']) || $_SESSION['user_type'] != 0) {
    header('Location: login.php');
    exit;
}

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

// Get statistics
$userCount = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$shopCount = $conn->query("SELECT COUNT(*) as count FROM shops WHERE status = 1")->fetch_assoc()['count'];
$brandCount = $conn->query("SELECT COUNT(*) as count FROM brands")->fetch_assoc()['count'];
$ownerCount = $conn->query("SELECT COUNT(*) as count FROM owners WHERE status = 1")->fetch_assoc()['count'];
$employeeCount = $conn->query("SELECT COUNT(*) as count FROM employees WHERE status = 1")->fetch_assoc()['count'];

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Dashboard - Codeflex Digital Menu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.3rem;
        }
        .dashboard-header {
            padding: 30px 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            margin-bottom: 30px;
        }
        .stat-card {
            border-radius: 10px;
            padding: 20px;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            border-left: 5px solid #667eea;
        }
        .stat-card h5 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #667eea;
        }
        .stat-icon {
            font-size: 32px;
            color: #667eea;
            opacity: 0.2;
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
            border-bottom: 2px solid #667eea;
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
            background: #f8f9fa;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        .menu-item:hover {
            border-color: #667eea;
            background: #f0f4ff;
            transform: translateY(-3px);
        }
        .menu-item i {
            font-size: 28px;
            color: #667eea;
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
        <a class="navbar-brand" href="#">🍽️ Codeflex Master Control</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <span class="nav-link">👤 <?= htmlspecialchars($_SESSION['username']); ?> (Master)</span>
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
        <h1>Welcome, Master Admin! 👋</h1>
        <p>System Administration & Management Dashboard</p>
    </div>
</div>

<div class="container-fluid">
    <!-- Statistics Section -->
    <div class="row mb-4">
        <div class="col-md-6 col-lg-4">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h5>Total Users</h5>
                        <div class="stat-value"><?= $userCount; ?></div>
                    </div>
                    <i class="fas fa-users stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="stat-card" style="border-left-color: #2ecc71;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h5>Total Shops</h5>
                        <div class="stat-value" style="color: #2ecc71;"><?= $shopCount; ?></div>
                    </div>
                    <i class="fas fa-store stat-icon" style="color: #2ecc71;"></i>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="stat-card" style="border-left-color: #e74c3c;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h5>Total Brands</h5>
                        <div class="stat-value" style="color: #e74c3c;"><?= $brandCount; ?></div>
                    </div>
                    <i class="fas fa-tag stat-icon" style="color: #e74c3c;"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 col-lg-4">
            <div class="stat-card" style="border-left-color: #f39c12;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h5>Active Owners</h5>
                        <div class="stat-value" style="color: #f39c12;"><?= $ownerCount; ?></div>
                    </div>
                    <i class="fas fa-handshake stat-icon" style="color: #f39c12;"></i>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="stat-card" style="border-left-color: #3498db;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h5>Active Employees</h5>
                        <div class="stat-value" style="color: #3498db;"><?= $employeeCount; ?></div>
                    </div>
                    <i class="fas fa-id-badge stat-icon" style="color: #3498db;"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Management Section -->
    <div class="menu-section">
        <h3>📊 System Management</h3>
        <div class="menu-grid">
            <a href="view_shop.php" class="menu-item">
                <i class="fas fa-store"></i>
                <p>View Shops</p>
            </a>
            <a href="add_shop.php" class="menu-item">
                <i class="fas fa-plus-circle"></i>
                <p>Add Shop</p>
            </a>
            <a href="edit_menu.php" class="menu-item">
                <i class="fas fa-list"></i>
                <p>Categories</p>
            </a>
            <!-- <a href="add_.php" class="menu-item">
                <i class="fas fa-utensils"></i>
                <p>Add Menu</p>
            </a> -->
        </div>
    </div>

    <!-- User Management Section -->
    <!-- <div class="menu-section">
        <h3>👥 User Management</h3>
        <div class="menu-grid">
            <a href="register.php" class="menu-item">
                <i class="fas fa-user-plus"></i>
                <p>Register User</p>
            </a>
            <a href="view_users.php" class="menu-item">
                <i class="fas fa-users"></i>
                <p>Manage Users</p>
            </a>
            <a href="view_owners.php" class="menu-item">
                <i class="fas fa-users-cog"></i>
                <p>Manage Owners</p>
            </a>
            <a href="view_employees.php" class="menu-item">
                <i class="fas fa-clipboard-list"></i>
                <p>Manage Employees</p>
            </a>
        </div>
    </div> -->
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
