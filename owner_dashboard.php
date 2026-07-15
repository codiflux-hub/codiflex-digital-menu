<?php
session_start();
require_once __DIR__ . '/sql_configration.php';

$role = strtolower((string)($_SESSION['role'] ?? ''));
if (empty($_SESSION['user_id']) || !in_array($role, ['owner', 'shop_owner'], true) || empty($_SESSION['owner_id'])) {
    header('Location: login.php');
    exit;
}

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

$owner_id = (int)$_SESSION['owner_id'];
error_log("Owner ID from session: $owner_id");
$shopStmt = $conn->prepare('SELECT shop_id, shop_name, shop_description, shop_contact, contact_email, address_line, area, city, state, country, logo_path, status FROM shops WHERE shop_id = ? ORDER BY shop_id DESC LIMIT 1');
$shopStmt->bind_param('i', $owner_id);
$shopStmt->execute();
$shopResult = $shopStmt->get_result();
$shop = $shopResult->fetch_assoc();
$shopStmt->close();

$shop_id = (int)($shop['shop_id'] ?? 0);
$shop_name = $shop['shop_name'] ?? 'My Shop';
$shop_status = $shop['status'] ?? 0;

$categoryCount = 0;
$itemCount = 0;
if ($shop_id > 0) {
    $categoryCount = (int)$conn->query("SELECT COUNT(*) as count FROM menu_categories WHERE shop_id = $shop_id AND status = 1")->fetch_assoc()['count'];
    $itemCount = (int)$conn->query("SELECT COUNT(*) as count FROM menu_items WHERE shop_id = $shop_id AND status = 1")->fetch_assoc()['count'];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard - Codeflex Digital Menu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%); box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .navbar-brand { font-weight: 700; font-size: 1.3rem; }
        .dashboard-header { padding: 30px 0; background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%); color: white; margin-bottom: 30px; }
        .stat-card { border-radius: 10px; padding: 20px; background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.08); margin-bottom: 20px; border-left: 5px solid #2ecc71; }
        .stat-card h5 { color: #666; font-size: 14px; margin-bottom: 10px; text-transform: uppercase; }
        .stat-value { font-size: 32px; font-weight: 700; color: #2ecc71; }
        .menu-section { background: white; border-radius: 10px; padding: 25px; margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .menu-section h3 { color: #333; margin-bottom: 20px; font-weight: 700; border-bottom: 2px solid #2ecc71; padding-bottom: 10px; }
        .menu-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; }
        .menu-item { text-align: center; padding: 20px; border-radius: 8px; background: #f0f9f6; text-decoration: none; color: #333; transition: all 0.3s; border: 2px solid transparent; }
        .menu-item:hover { border-color: #2ecc71; background: #e8f9f4; transform: translateY(-3px); }
        .menu-item i { font-size: 28px; color: #2ecc71; margin-bottom: 10px; }
        .menu-item p { font-weight: 600; font-size: 14px; }
        .shop-summary { background: #f0f9f6; border: 1px solid #d8f3e4; border-radius: 10px; padding: 18px; margin-bottom: 20px; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">🏢 <?= htmlspecialchars($shop_name); ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><span class="nav-link">👤 <?= htmlspecialchars($_SESSION['username']); ?> (Owner)</span></li>
                <li class="nav-item"><a class="nav-link" href="logout.php">🔓 Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="dashboard-header">
    <div class="container-fluid">
        <h1>Welcome, Owner! 👋</h1>
        <p>Manage only your shop and menu details.</p>
    </div>
</div>

<div class="container-fluid">
    <div class="shop-summary">
        <h4>🏪 Your Shop</h4>
        <?php if ($shop_id > 0): ?>
            <p><strong><?= htmlspecialchars($shop['shop_name'] ?? 'My Shop'); ?></strong></p>
            <p><?= htmlspecialchars($shop['address_line'] ?? ''); ?>, <?= htmlspecialchars($shop['city'] ?? ''); ?></p>
            <p>Status: <?= htmlspecialchars((string)$shop_status); ?></p>
        <?php else: ?>
            <p>No shop is linked to your owner account yet.</p>
        <?php endif; ?>
    </div>

    <div class="row mb-4">
        <div class="col-md-6 col-lg-4">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h5>Menu Categories</h5>
                        <div class="stat-value"><?= $categoryCount; ?></div>
                    </div>
                    <i class="fas fa-list" style="font-size: 32px; color: #2ecc71; opacity: 0.2;"></i>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h5>Menu Items</h5>
                        <div class="stat-value"><?= $itemCount; ?></div>
                    </div>
                    <i class="fas fa-utensils" style="font-size: 32px; color: #2ecc71; opacity: 0.2;"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="menu-section">
        <h3>🍽️ Menu Management</h3>
        <div class="menu-grid">
            <a href="categories.php<?php if ($shop_id > 0) echo '?shop_id=' . $shop_id; ?>" class="menu-item">
                <i class="fas fa-list"></i>
                <p>Categories</p>
            </a>
            <a href="bulk_import.php" class="menu-item">
                <i class="fas fa-file-import"></i>
                <p>Bulk Import</p>
            </a>
        </div>
        <div class="menu-grid mt-3">
            <a href="view_shop.php<?php if ($shop_id > 0) echo '?shop_id=' . $shop_id; ?>" class="menu-item">
                <i class="fas fa-list"></i>
                <p>View Shop</p>
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
