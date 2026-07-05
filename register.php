<?php
session_start();
require_once __DIR__ . '/sql_configration.php';

// Check if there's a registration error/success
$error = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';

$errorMessages = [
    '1' => 'Username already exists.',
    '2' => 'Passwords do not match.',
    '3' => 'Please fill in all required fields.',
    '4' => 'Invalid user type.',
    '5' => 'Database error. Please try again.',
    '6' => 'Email already registered.',
];

$successMessages = [
    '1' => 'Registration successful! Please login with your credentials.',
];

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Register - Codeflex Digital Menu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 30px 0;
        }
        .register-container {
            max-width: 600px;
            margin: 0 auto;
        }
        .register-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .register-card .card-body {
            padding: 40px;
        }
        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .register-header h2 {
            color: #667eea;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .register-header p {
            color: #666;
            font-size: 14px;
        }
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 12px 15px;
            font-size: 15px;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-register {
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            font-size: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            margin-top: 10px;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        .nav-link-back {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        .nav-link-back a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        .nav-link-back a:hover {
            text-decoration: underline;
        }
        .user-type-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
        }
        .user-type-btn {
            flex: 1;
            padding: 10px;
            border: 2px solid #ddd;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        .user-type-btn.active {
            border-color: #667eea;
            background: #667eea;
            color: white;
        }
        .user-type-form {
            display: none;
        }
        .user-type-form.active {
            display: block;
        }
        .form-section {
            margin-bottom: 20px;
        }
        .form-section-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #f0f0f0;
        }
    </style>
</head>
<body>
<div class="register-container">
    <div class="card register-card">
        <div class="card-body">
            <div class="register-header">
                <h2>🍽️ Codeflex</h2>
                <p>Create Your Account</p>
            </div>

            <?php if ($error && isset($errorMessages[$error])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Error!</strong> <?= htmlspecialchars($errorMessages[$error]); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($success && isset($successMessages[$success])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>Success!</strong> <?= htmlspecialchars($successMessages[$success]); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="alert alert-info" role="alert">
                Register as a shop owner to create your account and later add shops from the master panel.
            </div>

            <form id="owner-form" class="user-type-form active" action="register_process.php" method="POST">
                <input type="hidden" name="user_type" value="1">

                <div class="form-section">
                    <div class="form-section-title">🏢 Business Details</div>
                    <div class="mb-3">
                        <label class="form-label">Business Name *</label>
                        <input type="text" name="business_name" class="form-control" placeholder="Your Business Name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address *</label>
                        <input type="email" name="email" class="form-control" placeholder="business@example.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number *</label>
                        <input type="tel" name="phone" class="form-control" placeholder="98765XXXXX" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">PAN Number</label>
                        <input type="text" name="pan_number" class="form-control" placeholder="12XXXXX0000X">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">GST Number</label>
                        <input type="text" name="gst_number" class="form-control" placeholder="27XXXXX0000X">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="3" placeholder="Full business address"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control" placeholder="City">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">State</label>
                            <input type="text" name="state" class="form-control" placeholder="State">
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-title">🔐 Login Credentials</div>
                    <div class="mb-3">
                        <label class="form-label">Username *</label>
                        <input type="text" name="username" class="form-control" placeholder="Choose a username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password *</label>
                        <input type="password" name="password" class="form-control" placeholder="At least 6 characters" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm Password *</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Confirm your password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-register w-100">Register as Owner</button>
            </form>

            <div class="nav-link-back">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
