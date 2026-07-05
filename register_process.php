<?php
require_once __DIR__ . '/sql_configration.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.php');
    exit;
}

$user_type = isset($_POST['user_type']) ? (int)$_POST['user_type'] : -1;
$form_username = trim($_POST['username'] ?? '');
$form_password = trim($_POST['password'] ?? '');
$form_confirm_password = trim($_POST['confirm_password'] ?? '');
$form_email = trim($_POST['email'] ?? '');

// Validation
if (empty($form_username) || empty($form_password) || empty($form_confirm_password)) {
    header('Location: register.php?error=3');
    exit;
}

if ($form_password !== $form_confirm_password) {
    header('Location: register.php?error=2');
    exit;
}

if (strlen($form_password) < 6) {
    header('Location: register.php?error=3');
    exit;
}

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    header('Location: register.php?error=5');
    exit;
}

// Check if username already exists
$checkStmt = $conn->prepare('SELECT user_id FROM users WHERE username = ? LIMIT 1');
$checkStmt->bind_param('s', $username);
$checkStmt->execute();
$checkStmt->store_result();
if ($checkStmt->num_rows > 0) {
    $checkStmt->close();
    $conn->close();
    header('Location: register.php?error=1');
    exit;
}
$checkStmt->close();

// Check email if provided
if (!empty($email)) {
    $emailCheck = $conn->prepare('SELECT user_id FROM users WHERE LOWER(CONCAT(users.owner_id, users.user_id)) LIKE LOWER(?) LIMIT 1');
    // For simpler email check, we'll use a basic check
}

$hashedPassword = password_hash($form_password, PASSWORD_DEFAULT);

if ($user_type === 1) {
    // OWNER REGISTRATION
    $business_name = trim($_POST['business_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pan_number = trim($_POST['pan_number'] ?? '');
    $gst_number = trim($_POST['gst_number'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');

    if (empty($business_name) || empty($phone)) {
        $conn->close();
        header('Location: register.php?error=3');
        exit;
    }

    // Create user account
    $userStmt = $conn->prepare('INSERT INTO users (username, password_hash, role, status) VALUES (?, ?, ?, ?)');
    $role = 'owner';
    $status = 1;
    $userStmt->bind_param('sssi', $form_username, $hashedPassword, $role, $status);
    
    if (!$userStmt->execute()) {
        $userStmt->close();
        $conn->close();
        header('Location: register.php?error=5');
        exit;
    }
    
    $user_id = $conn->insert_id;
    $userStmt->close();

    // Create owner profile
    $ownerStmt = $conn->prepare('INSERT INTO owners (user_id, business_name, phone, email, pan_number, gst_number, address, city, state, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $ownerStmt->bind_param('issssssssi', $user_id, $business_name, $phone, $form_email, $pan_number, $gst_number, $address, $city, $state, $status);
    
    if (!$ownerStmt->execute()) {
        $ownerStmt->close();
        $conn->close();
        header('Location: register.php?error=5');
        exit;
    }
    
    $ownerStmt->close();

} else {
    $conn->close();
    header('Location: register.php?error=4');
    exit;
}

$conn->close();
header('Location: register.php?success=1');
exit;
?>
