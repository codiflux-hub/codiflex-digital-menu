<?php
require_once 'sql_configration.php';

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');
    ob_start();
}

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    if ($isAjax) {
        $buf = ob_get_clean();
        echo json_encode(['success' => false, 'error' => 'Database connection failed', 'details' => $conn->connect_error, 'debug' => $buf]);
        exit;
    }
    die('Database connection failed: ' . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shop_name = trim($_POST['shop_name'] ?? '');
    $shop_description = trim($_POST['shop_description'] ?? '');
    $shop_contact = trim($_POST['shop_contact'] ?? '');
    $shop_email = trim($_POST['shop_email'] ?? '');
    $shop_address_line = trim($_POST['shop_address'] ?? '');
    $shop_area = trim($_POST['shop_area'] ?? '');
    $shop_city = trim($_POST['shop_city'] ?? '');
    $shop_state = trim($_POST['shop_state'] ?? '');
    $shop_country = trim($_POST['shop_country'] ?? '');
    $shop_fssai = trim($_POST['shop_fssai'] ?? '');
    $shop_opening_time = trim($_POST['opening_time'] ?? '');
    $shop_closing_time = trim($_POST['closing_time'] ?? '');
    $shop_instagram = trim($_POST['instagram_url'] ?? '');
    $shop_facebook = trim($_POST['facebook_url'] ?? '');
    $brand_id = isset($_POST['brand_id']) && $_POST['brand_id'] !== '' ? intval($_POST['brand_id']) : null;
    $brand_name_new = trim($_POST['brand_name_new'] ?? '');

    $owner_username = trim($_POST['owner_username'] ?? '');
    $owner_password = trim($_POST['owner_password'] ?? '');
    $confirm_owner_password = trim($_POST['confirm_owner_password'] ?? '');

    if ($owner_username === '' || $owner_password === '' || $owner_password !== $confirm_owner_password) {
        if ($isAjax) {
            $buf = ob_get_clean();
            echo json_encode(['success' => false, 'error' => 'Owner credentials are required and passwords must match.']);
            exit;
        }
        die('Owner credentials are required and passwords must match.');
    }

    $shop_image_path = null;
    if (!empty($_FILES['shop_image']['name']) && $_FILES['shop_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/image/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $originalName = basename($_FILES['shop_image']['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedTypes = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($extension, $allowedTypes, true)) {
            $storedName = time() . '_' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $originalName);
            $destination = $uploadDir . $storedName;
            if (move_uploaded_file($_FILES['shop_image']['tmp_name'], $destination)) {
                $shop_image_path = 'image/' . $storedName;
            }
        }
    }

    if ($brand_name_new !== '') {
        $bStmt = $conn->prepare("INSERT INTO brands (brand_name) VALUES (?)");
        if ($bStmt) {
            $bStmt->bind_param('s', $brand_name_new);
            $bStmt->execute();
            $brand_id = $conn->insert_id ?: $brand_id;
            $bStmt->close();
        }
    } elseif (is_null($brand_id)) {
        $bStmt = $conn->prepare("INSERT INTO brands (brand_name) VALUES (?)");
        if ($bStmt) {
            $bStmt->bind_param('s', $shop_name);
            $bStmt->execute();
            $brand_id = $conn->insert_id;
            $bStmt->close();
        }
    }

    $created_user_id = null;
    $hashedPassword = password_hash($owner_password, PASSWORD_DEFAULT);
    $userStmt = $conn->prepare("INSERT INTO users (username, password_hash, role, status) VALUES (?, ?, ?, ?)");
    if ($userStmt) {
        $role = 'owner';
        $statusVal = 1;
        $userStmt->bind_param('sssi', $owner_username, $hashedPassword, $role, $statusVal);
        if ($userStmt->execute()) {
            $created_user_id = $conn->insert_id;
        }
        $userStmt->close();
    }

    if ($created_user_id === null) {
        if ($isAjax) {
            $buf = ob_get_clean();
            echo json_encode(['success' => false, 'error' => 'Unable to create owner account.']);
            exit;
        }
        die('Unable to create owner account.');
    }

    $sql = "INSERT INTO shops (
        brand_id,
        owner_id,
        shop_name,
        shop_description,
        shop_contact,
        fssai_license,
        contact_email,
        address_line,
        area,
        city,
        state,
        country,
        logo_path,
        instagram_url,
        facebook_url
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        if ($isAjax) {
            $buf = ob_get_clean();
            echo json_encode(['success' => false, 'error' => 'Prepare failed', 'details' => $conn->error, 'debug' => $buf]);
            exit;
        }
        die('Prepare failed: ' . $conn->error);
    }

    $stmt->bind_param(
        'iisssssssssssss',
        $brand_id,
        $created_user_id,
        $shop_name,
        $shop_description,
        $shop_contact,
        $shop_fssai,
        $shop_email,
        $shop_address_line,
        $shop_area,
        $shop_city,
        $shop_state,
        $shop_country,
        $shop_image_path,
        $shop_instagram,
        $shop_facebook
    );

    if ($stmt->execute()) {
        $shop_id = $conn->insert_id;

        if (!empty($shop_image_path)) {
            $imgSql = "INSERT INTO shop_images (shop_id, image_type, image_path, caption, sort_order) VALUES (?, ?, ?, ?, ?)";
            $imgStmt = $conn->prepare($imgSql);
            if ($imgStmt) {
                $imgType = 'logo';
                $imgCaption = '';
                $imgSort = 0;
                $imgStmt->bind_param('isssi', $shop_id, $imgType, $shop_image_path, $imgCaption, $imgSort);
                $imgStmt->execute();
                $imgStmt->close();
            }
        }

        if (!empty($_FILES['shop_images']) && isset($_FILES['shop_images']['name']) && is_array($_FILES['shop_images']['name'])) {
            $additionalType = trim($_POST['shop_image_type'] ?? 'gallery');
            $additionalCaption = trim($_POST['shop_image_caption'] ?? '');
            $files = $_FILES['shop_images'];
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
                $orig = basename($files['name'][$i]);
                $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
                $allowed = ['jpg','jpeg','png','webp'];
                if (!in_array($ext, $allowed, true)) continue;
                $stored = time() . '_' . $i . '_' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $orig);
                $destDir = __DIR__ . '/image/';
                if (!is_dir($destDir)) mkdir($destDir, 0755, true);
                $dest = $destDir . $stored;
                if (move_uploaded_file($files['tmp_name'][$i], $dest)) {
                    $path = 'image/' . $stored;
                    $imgSql = "INSERT INTO shop_images (shop_id, image_type, image_path, caption, sort_order) VALUES (?, ?, ?, ?, ?)";
                    $imgStmt = $conn->prepare($imgSql);
                    if ($imgStmt) {
                        $sort = 0;
                        $imgStmt->bind_param('isssi', $shop_id, $additionalType, $path, $additionalCaption, $sort);
                        $imgStmt->execute();
                        $imgStmt->close();
                    }
                }
            }
        }

        if ($isAjax) {
            $buf = ob_get_clean();
            $resp = ['success' => true, 'shop_id' => $shop_id, 'user_id' => $created_user_id];
            if ($buf) $resp['debug'] = $buf;
            echo json_encode($resp);
        } else {
            echo '<h2>Shop Saved Successfully!</h2>';
            echo '<p>Shop ID: ' . $shop_id . '</p>';
            echo '<p><a href="add_shop.php">Add another shop</a></p>';
            echo '<p><a href="index.php">Back to home</a></p>';
        }
    } else {
        if ($isAjax) {
            $buf = ob_get_clean();
            echo json_encode(['success' => false, 'error' => 'Execute failed', 'details' => $stmt->error, 'debug' => $buf]);
        } else {
            echo '<h2>Failed to save shop.</h2>';
            echo '<p>' . htmlspecialchars($stmt->error) . '</p>';
        }
    }

    $stmt->close();
    $conn->close();
} else {
    header('Location: add_shop.php');
    exit();
}
?>