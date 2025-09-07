<?php
session_start();

$message = '';

// Redirect if already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: ../admin/dashboard.php');
    } elseif ($_SESSION['role'] === 'conductor') {
        header('Location: ../conductor/dashboard.php');
    } else {
        header('Location: ../passenger/dashboard.php');
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $message = '<div class="alert alert-danger">Please fill in all fields</div>';
    } else {
        // Check admin credentials
        if ($username === 'admin' && $password === 'admin123') {
            // Set admin session
            $_SESSION['user_id'] = 0; // Special admin ID
            $_SESSION['username'] = 'admin';
            $_SESSION['full_name'] = 'System Administrator';
            $_SESSION['role'] = 'admin';
            $_SESSION['logged_in'] = true;
            
            header('Location: ../admin/dashboard.php');
            exit();
        } else {
            $message = '<div class="alert alert-danger">Invalid admin credentials</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Bus Ticketing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .admin-login {
            background: linear-gradient(135deg,rgb(242, 243, 247) 0%,rgb(166, 100, 232) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        
        .admin-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: none;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        
        .admin-header {
            background: linear-gradient(135deg,rgb(145, 84, 225) 0%,rgb(253, 20, 237) 100%);
            color: white;
            border-radius: 15px 15px 0 0;
        }
    </style>
</head>
<body class="admin-login">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card admin-card shadow-lg">
                    <div class="admin-header text-center p-4">
                        <div class="display-4 mb-2">👨‍💼</div>
                        <h4>Admin Login</h4>
                        <p class="mb-0">System Administration Panel</p>
                    </div>
                    <div class="card-body p-4">
                        <?php echo $message; ?>
                        
                        <div class="alert alert-warning">
                            <small>
                                <strong>⚠️ Restricted Access:</strong><br>
                                This area is for system administrators only.
                            </small>
                        </div>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label">
                                    👨‍💼 Admin Username
                                </label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" 
                                       placeholder="Enter admin username" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">
                                    🔐 Admin Password
                                </label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Enter admin password" required>
                            </div>
                            
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-danger btn-lg">
                                    🚀 Access Admin Panel
                                </button>
                            </div>
                        </form>
                        
                        <hr>
                        
                        <div class="text-center">
                            <h6 class="mb-3">🔗 Other Login Options</h6>
                            <div class="btn-group-vertical w-100" role="group">
                                <a href="passenger-login.php" class="btn btn-outline-primary btn-sm mb-2">
                                    🎫 Passenger Login
                                </a>
                                <a href="conductor-login.php" class="btn btn-outline-success btn-sm">
                                    🚌 Conductor Login
                                </a>
                            </div>
                        </div>
                        
                        <div class="text-center mt-3">
                            <small class="text-muted">
                                <strong>🔒 Security Notice:</strong><br>
                                All admin activities are logged and monitored.
                            </small>
                        </div>
                    </div>
                </div>
                
                <!-- Back to Home -->
                <div class="text-center mt-3">
                    <a href="../index.php" class="btn btn-link text-white">
                        🏠 Back to Home
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>