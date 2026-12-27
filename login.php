<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$error = '';
$success = '';

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    header("Location: " . BASE_URL . "dashboard.php");
    exit();
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username and password are required.';
    } else {
        // Check credentials
        $result = $conn->query("SELECT * FROM users WHERE username = '$username'");
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (verifyPassword($password, $user['password'])) {
                // Valid credentials
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['login_time'] = time();
                
                // Update last login
                $conn->query("UPDATE users SET last_login = NOW() WHERE id = {$user['id']}");
                
                header("Location: " . BASE_URL . "dashboard.php");
                exit();
            } else {
                $error = 'Invalid password.';
            }
        } else {
            $error = 'Username not found.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Personal App</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="login-page">
        <div class="login-container">
        <div class="login-header">
            <h1 class="login-title mb-0"><i class="fas fa-tasks me-2"></i>Personal App</h1>
            <p class="text-muted mb-0 mt-2">Sign in to your account</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-4">
                <div class="form-floating">
                    <input type="text" class="form-control" id="username" name="username" 
                           placeholder="Enter username" required autofocus>
                    <label for="username" class="form-label">Username</label>
                </div>
                <small class="text-muted d-block mt-2 ms-1">Demo: admin</small>
            </div>

            <div class="mb-4">
                <div class="form-floating">
                    <input type="password" class="form-control" id="password" name="password" 
                           placeholder="Enter password" required>
                    <label for="password" class="form-label">Password</label>
                </div>
                <small class="text-muted d-block mt-2 ms-1">Demo: admin</small>
            </div>

            <button type="submit" class="btn btn-login mb-3">
                <i class="fas fa-sign-in-alt me-2"></i>Sign In
            </button>
        </form>

        <div class="demo-credentials">
            <h6 class="mb-3"><i class="fas fa-info-circle me-2"></i>Demo Credentials</h6>
            <div class="row text-center">
                <div class="col-6">
                    <strong>Username:</strong><br>
                    <code class="bg-white bg-opacity-20 px-2 py-1 rounded">admin</code>
                </div>
                <div class="col-6">
                    <strong>Password:</strong><br>
                    <code class="bg-white bg-opacity-20 px-2 py-1 rounded">admin</code>
                </div>
            </div>
        </div>
    </div>
    </div>

    <script src="<?php echo BASE_URL; ?>assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
