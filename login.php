<?php
session_start();

if (!empty($_SESSION['user_id'])) {
    $role = strtolower((string)($_SESSION['role'] ?? ''));
    if ($role === 'master') {
        header('Location: master_dashboard.php');
        exit;
    }

    if ($role === 'owner' || $role === 'shop_owner') {
        header('Location: owner_dashboard.php');
        exit;
    }

    $userType = (int)($_SESSION['user_type'] ?? -1);
    if ($userType === 0) {
        header('Location: master_dashboard.php');
        exit;
    }

    if ($userType === 1) {
        header('Location: owner_dashboard.php');
        exit;
    }
}

$error = $_GET['error'] ?? '';
$errorMessages = [
    '1' => 'Invalid username or password.',
    '2' => 'Database connection error. Please try again.',
    '3' => 'Your account is inactive. Contact administrator.',
    '4' => 'Invalid user role. Contact administrator.',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Codeflex Digital Menu - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-container {
            max-width: 450px;
            width: 100%;
        }
        .login-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .login-card .card-body {
            padding: 40px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h2 {
            color: #667eea;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .login-header p {
            color: #666;
            font-size: 14px;
        }
        .form-control {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 12px 15px;
            font-size: 15px;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-login {
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            font-size: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            margin-top: 10px;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        .register-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        .register-link p {
            margin: 0;
            font-size: 14px;
            color: #666;
        }
        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .register-link a:hover {
            text-decoration: underline;
        }
        .error-msg {
            border-radius: 8px;
        }
        .user-type-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #666;
        }
        .user-type-info strong {
            color: #333;
        }
    </style>
</head>
<body>
<div class="login-container">
    <div class="card login-card">
        <div class="card-body">
            <div class="login-header">
                <h2>🍽️ Codeflex</h2>
                <p>Digital Menu Management System</p>
            </div>

            <?php if ($error && isset($errorMessages[$error])): ?>
                <div class="alert alert-danger error-msg" role="alert">
                    <strong>Login Failed!</strong><br>
                    <?= htmlspecialchars($errorMessages[$error]); ?>
                </div>
            <?php endif; ?>

            <div class="user-type-info">
                <strong>👤 Login as:</strong><br>
                • Master/Admin - System Administration<br>
                • Owner - Shop Management
            </div>

            <form action="login_process.php" method="POST" novalidate>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" id="username" name="username" class="form-control"
                           placeholder="Enter your username" required autofocus>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="Enter your password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-login w-100">
                    🔓 Login
                </button>
            </form>

            <div class="register-link">
                <p>Don't have an account?<br>
                    <a href="view_shop.php">View Shops</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
