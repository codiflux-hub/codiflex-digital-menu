<?php
session_start();
require_once __DIR__ . '/sql_configration.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: add_menu.php');
    exit;
}

$shopId = isset($_POST['shop_id']) ? (int)$_POST['shop_id'] : 0;
$brandId = isset($_POST['brand_id']) ? (int)$_POST['brand_id'] : 0;
$editCatId = isset($_POST['edit_cat_id']) ? (int)$_POST['edit_cat_id'] : 0;
$selectedCatId = isset($_POST['selected_cat_id']) ? (int)$_POST['selected_cat_id'] : 0;
$source = trim($_POST['source'] ?? 'add_menu');

// Dynamic Category Selection Flow
$categoryMode = trim($_POST['category_mode'] ?? 'new'); 
$categoryEn = trim($_POST['category_name_en'] ?? '');
$categoryTa = trim($_POST['category_name_ta'] ?? '');
$categoryHi = trim($_POST['category_name_hi'] ?? '');
$categoryStatus = isset($_POST['category_status']) ? (int)$_POST['category_status'] : 1;

// Arrays from form
$itemIds = $_POST['item_ids'] ?? [];
$itemNamesEn = $_POST['item_names_en'] ?? [];
$itemNamesTa = $_POST['item_names_ta'] ?? [];
$itemNamesHi = $_POST['item_names_hi'] ?? [];
$itemDescriptions = $_POST['item_descriptions'] ?? [];
$existingImages = $_POST['item_existing_images'] ?? [];
$itemPrices = $_POST['item_prices'] ?? [];
$itemPortionNames = $_POST['item_portion_names'] ?? [];
$itemPortionValues = $_POST['item_portion_values'] ?? [];
$itemPortionUnits = $_POST['item_portion_units'] ?? [];
$itemSortOrders = $_POST['item_sort_orders'] ?? [];
$itemIsVegs = $_POST['item_is_vegs'] ?? [];
$itemStatuses = $_POST['item_statuses'] ?? [];

function redirectError($shopId, $error, $source, $editCatId = 0) {
    $dest = ($source === 'edit_menu') 
        ? "edit_menu.php?shop_id={$shopId}&edit_category={$editCatId}" 
        : "add_menu.php?shop_id={$shopId}";
    header('Location: ' . $dest . '&error=' . urlencode($error));
    exit;
}

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die('Database connection failure: ' . $conn->connect_error);
}

// 1. Resolve Active Category ID context
if ($source === 'edit_menu') {
    $catId = $editCatId;
    $updateCat = $conn->prepare('UPDATE menu_categories SET category_name_en = ?, category_name_ta = ?, category_name_hi = ?, status = ? WHERE cat_id = ? AND shop_id = ?');
    $updateCat->bind_param('sssiii', $categoryEn, $categoryTa, $categoryHi, $categoryStatus, $catId, $shopId);
    $updateCat->execute();
    $updateCat->close();
} else {
    // Mode switcher rules on creation engine
    if ($categoryMode === 'existing' && $selectedCatId > 0) {
        $catId = $selectedCatId;
    } else {
        if (empty($categoryEn)) {
            redirectError($shopId, 'Category Name is mandatory when building a new category listing.', $source);
        }
        $ins = $conn->prepare('INSERT INTO menu_categories (shop_id, brand_id, category_name_en, category_name_ta, category_name_hi, status) VALUES (?, ?, ?, ?, ?, ?)');
        $ins->bind_param('iisssi', $shopId, $brandId, $categoryEn, $categoryTa, $categoryHi, $categoryStatus);
        $ins->execute();
        $catId = $conn->insert_id;
        $ins->close();
    }
}

if (!$catId) {
    redirectError($shopId, 'Failed to map structural category framework scope.', $source, $editCatId);
}

// 2. Line Items Process Parser
foreach ($itemNamesEn as $index => $nameEn) {
    $nameEn = trim($nameEn);
    if ($nameEn === '') continue;

    $itemIdValue   = isset($itemIds[$index]) ? trim($itemIds[$index]) : '';
    $nameTa        = isset($itemNamesTa[$index]) ? trim($itemNamesTa[$index]) : '';
    $nameHi        = isset($itemNamesHi[$index]) ? trim($itemNamesHi[$index]) : '';
    $description   = isset($itemDescriptions[$index]) ? trim($itemDescriptions[$index]) : '';
    $existingImg   = isset($existingImages[$index]) ? trim($existingImages[$index]) : '';
    $itemImage     = $existingImg;
    
    $priceRaw      = isset($itemPrices[$index]) ? trim($itemPrices[$index]) : '0';
    $price         = (float)str_replace(',', '.', $priceRaw);
    
    $portionName   = isset($itemPortionNames[$index]) ? trim($itemPortionNames[$index]) : 'Full';
    $portionValRaw = isset($itemPortionValues[$index]) ? trim($itemPortionValues[$index]) : '';
    $portionValue  = $portionValRaw === '' ? null : (float)str_replace(',', '.', $portionValRaw);
    $portionUnit   = isset($itemPortionUnits[$index]) ? trim($itemPortionUnits[$index]) : '';
    
    $sortOrder     = isset($itemSortOrders[$index]) ? (int)$itemSortOrders[$index] : 0;
    $isVeg         = isset($itemIsVegs[$index]) ? (int)$itemIsVegs[$index] : 1;
    $status        = isset($itemStatuses[$index]) ? (int)$itemStatuses[$index] : 1;

    // Standard File system management
    if (isset($_FILES['item_images_files']['name'][$index]) && $_FILES['item_images_files']['error'][$index] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['item_images_files']['error'][$index] === UPLOAD_ERR_OK) {
            $tmpName  = $_FILES['item_images_files']['tmp_name'][$index];
            $origName = $_FILES['item_images_files']['name'][$index];
            $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                $uploadDir = __DIR__ . '/image/menu';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $uniqueName = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $destPath   = $uploadDir . '/' . $uniqueName;
                
                if (move_uploaded_file($tmpName, $destPath)) {
                    if (!empty($existingImg) && is_file(__DIR__ . '/' . $existingImg)) {
                        @unlink(__DIR__ . '/' . $existingImg);
                    }
                    $itemImage = 'image/menu/' . $uniqueName;
                }
            }
        }
    }

    if (!empty($itemIdValue) && is_numeric($itemIdValue)) {
        // UPDATE statement mapped cleanly against your updated layout sequence
        $stmt = $conn->prepare('UPDATE menu_items SET item_name_en = ?, item_name_ta = ?, item_name_hi = ?, description = ?, image_path = ?, sort_order = ?, is_veg = ?, portion_name = ?, portion_value = ?, portion_unit = ?, price = ?, status = ? WHERE item_id = ? AND cat_id = ?');
        if (!$stmt) { die("SQL Debug Update Compilation Failure: " . $conn->error); }
        
        $stmt->bind_param('sssssiisdsdiii', $nameEn, $nameTa, $nameHi, $description, $itemImage, $sortOrder, $isVeg, $portionName, $portionValue, $portionUnit, $price, $status, $itemIdValue, $catId);
        $stmt->execute();
        $stmt->close();
    } else {
        // MATCHED STABLE COLUMN ASSIGNMENTS: Columns count (15 elements) matches values list mapping!
        $stmt = $conn->prepare('INSERT INTO menu_items (brand_id, shop_id, cat_id, item_name_en, item_name_ta, item_name_hi, description, image_path, sort_order, is_veg, portion_name, portion_value, portion_unit, price, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if (!$stmt) { die("SQL Debug Insert Compilation Failure: " . $conn->error); }
        
        $stmt->bind_param('iiisssssiisdsdi', $brandId, $shopId, $catId, $nameEn, $nameTa, $nameHi, $description, $itemImage, $sortOrder, $isVeg, $portionName, $portionValue, $portionUnit, $price, $status);
        $stmt->execute();
        $stmt->close();
    }
}

$conn->close();

$redirectUrl = ($source === 'edit_menu') 
    ? "edit_menu.php?shop_id={$shopId}&edit_category={$catId}&success=1" 
    : "add_menu.php?shop_id={$shopId}&success=1";

header('Location: ' . $redirectUrl);
exit;