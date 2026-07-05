```php
<?php
session_start();

require_once __DIR__ . '/sql_configration.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$username_login = trim($_POST['username'] ?? '');
$password_login = trim($_POST['password'] ?? '');

if ($username_login === '' || $password_login === '') {
    header('Location: login.php?error=1');
    exit;
}

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    header('Location: login.php?error=2');
    exit;
}

$stmt = $conn->prepare("SELECT user_id, password_hash, role, status, owner_id FROM users WHERE username = ? LIMIT 1");
$stmt->bind_param('s', $username_login);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    header('Location: login.php?error=1');
    exit;
}

$user = $result->fetch_assoc();
error_log("User fetched: " . print_r($user, true));
error_log("Password provided: " . $password_login);
error_log("Password hash from DB: " . $user['password_hash']);
error_log("Password verification result: " . (password_verify($password_login, $user['password_hash']) ? 'true' : 'false'));


$hash = password_hash("123", PASSWORD_DEFAULT);

error_log("Hash: $hash\n");

error_log("Password verification result for generated hash: " . (password_verify("123", $hash) ? 'true' : 'false'));

if (!password_verify($password_login, $user['password_hash'])) {
    $stmt->close();
    $conn->close();
    header('Location: login.php?error=1');
    exit;
}

if ((int)$user['status'] !== 1) {
    $stmt->close();
    $conn->close();
    header('Location: login.php?error=3');
    exit;
}

$_SESSION['user_id'] = (int)$user['user_id'];
$_SESSION['username'] = $username_login;
$_SESSION['role'] = $user['role'];
$_SESSION['user_type'] = 0;
$_SESSION['is_master'] = false;
$_SESSION['is_owner'] = false;
$_SESSION['is_employee'] = false;
error_log("Owner ID: " . $user['owner_id']);
unset($_SESSION['employee_id'], $_SESSION['owner_id'], $_SESSION['shop_id']);

$role = strtolower((string)($user['role'] ?? ''));

switch ($role) {
    case 'master':
        $_SESSION['role'] = 'master';
        $_SESSION['is_master'] = true;
        $_SESSION['user_type'] = 0;
        header('Location: master_dashboard.php');
        break;

    case 'owner':
    case 'shop_owner':
        $_SESSION['role'] = 'owner';
        $_SESSION['owner_id'] = (int)$user['owner_id'];
        $_SESSION['is_owner'] = true;
        $_SESSION['user_type'] = 1;
        
        error_log("Owner ID: " . $user['owner_id']);
        $shopStmt = $conn->prepare("SELECT shop_id FROM shops WHERE shop_id = ? LIMIT 1");
        if ($shopStmt) {
            $shopStmt->bind_param('i', $user['owner_id']);
            $shopStmt->execute();
            $shopResult = $shopStmt->get_result();
            $shopData = $shopResult->fetch_assoc();
            error_log("Shop Result: " . print_r($shopResult->fetch_all(MYSQLI_ASSOC), true));
            error_log("Shop Data: " . print_r($shopData, true));
            if ($shopResult->num_rows > 0) {
                $shopData = $shopResult->fetch_assoc();
                $_SESSION['shop_id'] = (int)$shopData['shop_id'];
            }
        }

        header('Location: owner_dashboard.php?shop_id=' . ($_SESSION['shop_id']));
        $shopStmt->close();
        break;

    default:
        header('Location: login.php?error=4');
        break;
}

$stmt->close();
$conn->close();
exit;
?>