<?php
require_once __DIR__ . '/sql_configration.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: add_menu.php');
    exit;
}

$shopId = isset($_POST['shop_id']) ? (int)$_POST['shop_id'] : 0;
$brandId = isset($_POST['brand_id']) ? (int)$_POST['brand_id'] : 0;
$editCatId = isset($_POST['edit_cat_id']) ? (int)$_POST['edit_cat_id'] : 0;
$categoryEn = trim($_POST['category_name_en'] ?? '');
$categoryTa = trim($_POST['category_name_ta'] ?? '');
$categoryHi = trim($_POST['category_name_hi'] ?? '');
$itemNamesEn = isset($_POST['item_names_en']) && is_array($_POST['item_names_en']) ? $_POST['item_names_en'] : [];
$itemNamesTa = isset($_POST['item_names_ta']) && is_array($_POST['item_names_ta']) ? $_POST['item_names_ta'] : [];
$itemNamesHi = isset($_POST['item_names_hi']) && is_array($_POST['item_names_hi']) ? $_POST['item_names_hi'] : [];
$itemPrices = isset($_POST['item_prices']) && is_array($_POST['item_prices']) ? $_POST['item_prices'] : [];
$itemStatuses = isset($_POST['item_statuses']) && is_array($_POST['item_statuses']) ? $_POST['item_statuses'] : [];
$categoryStatus = isset($_POST['category_status']) ? (int)$_POST['category_status'] : 1;

$items = [];
foreach ($itemNamesEn as $index => $itemNameEn) {
    $itemNameEn = trim($itemNameEn);
    if ($itemNameEn === '') {
        continue;
    }
    $itemNameTa = isset($itemNamesTa[$index]) ? trim($itemNamesTa[$index]) : '';
    $itemNameHi = isset($itemNamesHi[$index]) ? trim($itemNamesHi[$index]) : '';
    $itemPriceRaw = isset($itemPrices[$index]) ? trim($itemPrices[$index]) : '';
    $itemPrice = $itemPriceRaw === '' ? 0.00 : (float) str_replace(',', '.', $itemPriceRaw);
    $status = isset($itemStatuses[$index]) ? (int)$itemStatuses[$index] : 1;
    $items[] = [
        'name_en' => $itemNameEn,
        'name_ta' => $itemNameTa,
        'name_hi' => $itemNameHi,
        'price' => $itemPrice,
        'status' => $status,
    ];
}

if (!$shopId || $categoryEn === '' || count($items) === 0) {
    $error = 'Missing required fields. Please provide a shop, category name, and at least one item.';
    header('Location: add_menu.php?shop_id=' . $shopId . '&error=' . urlencode($error));
    exit;
}

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

$stmt = $conn->prepare('SELECT shop_id FROM shops WHERE shop_id = ? LIMIT 1');
$stmt->bind_param('i', $shopId);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    $stmt->close();
    $conn->close();
    $error = 'Shop not found.';
    header('Location: add_menu.php?shop_id=' . $shopId . '&error=' . urlencode($error));
    exit;
}
$stmt->close();

if ($editCatId > 0) {
    $stmt = $conn->prepare('SELECT cat_id FROM menu_categories WHERE cat_id = ? AND shop_id = ? LIMIT 1');
    $stmt->bind_param('ii', $editCatId, $shopId);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows === 0) {
        $stmt->close();
        $conn->close();
        $error = 'Category not found for this shop.';
        header('Location: add_menu.php?shop_id=' . $shopId . '&error=' . urlencode($error));
        exit;
    }
    $stmt->close();

    $stmt = $conn->prepare('UPDATE menu_categories SET category_name_en = ?, category_name_ta = ?, category_name_hi = ?, status = ?, brand_id = ? WHERE cat_id = ?');
    $stmt->bind_param('sssiii', $categoryEn, $categoryTa, $categoryHi, $categoryStatus, $brandId, $editCatId);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare('DELETE FROM menu_items WHERE cat_id = ?');
    $stmt->bind_param('i', $editCatId);
    $stmt->execute();
    $stmt->close();

    $catId = $editCatId;
} else {
    $stmt = $conn->prepare('INSERT INTO menu_categories (shop_id, brand_id, category_name_en, category_name_ta, category_name_hi, status) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('iisssi', $shopId, $brandId, $categoryEn, $categoryTa, $categoryHi, $categoryStatus);
    $stmt->execute();
    $catId = $conn->insert_id;
    $stmt->close();
}

$itemStmt = $conn->prepare('INSERT INTO menu_items (shop_id, brand_id, cat_id, item_name_en, item_name_ta, item_name_hi, price, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
$price = 0.00;
$itemNameEn = '';
$itemNameTa = '';
$itemNameHi = '';
$itemStatus = 1;
$itemStmt->bind_param('iiisssdi', $shopId, $brandId, $catId, $itemNameEn, $itemNameTa, $itemNameHi, $price, $itemStatus);

$priceStmt = $conn->prepare('INSERT INTO menu_item_prices (shop_id, brand_id, cat_id, item_id, price) VALUES (?, ?, ?, ?, ?)');
$priceItemId = 0;
$priceValue = 0.00;
$priceStmt->bind_param('iiiid', $shopId, $brandId, $catId, $priceItemId, $priceValue);

foreach ($items as $item) {
    $itemNameEn = $item['name_en'];
    $itemNameTa = $item['name_ta'];
    $itemNameHi = $item['name_hi'];
    $price = $item['price'];
    $itemStatus = $item['status'];
    $itemStmt->execute();
    $priceItemId = $conn->insert_id;
    $priceValue = $price;
    if ($priceItemId > 0) {
        $priceStmt->execute();
    }
}
$itemStmt->close();
$priceStmt->close();
$conn->close();

header('Location: add_menu.php?shop_id=' . $shopId . '&success=1');
exit;
