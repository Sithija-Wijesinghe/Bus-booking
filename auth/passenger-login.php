<?php
require_once '../includes/auth.php';

$message = '';

// Redirect if already logged in
if (Auth::isLoggedIn()) {
    if (Auth::hasRole('conductor')) {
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
        $auth = new Auth();
        $result = $auth->login($username, $password);
        
        if ($result['success']) {
            // Check if user is actually a passenger
            if ($result['role'] === 'passenger') {
                header('Location: ../passenger/dashboard.php');
                exit();
            } else {
                Auth::logout();
                $message = '<div class="alert alert-danger">This login is for passengers only. <a href="conductor-login.php">Conductor login here</a></div>';
            }
        } else {
            $message = '<div class="alert alert-danger">' . $result['message'] . '</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger Login - Bus Ticketing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow-sm mt-5">
                    <div class="card-header bg-primary text-white text-center">
                        <div class="display-4 mb-2">🎫</div>
                        <h4>Passenger Login</h4>
                        <p class="mb-0">Book your bus tickets easily</p>
                    </div>
                    <div class="card-body">
                        <?php echo $message; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label">
                                    👤 Username
                                </label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">
                                    🔒 Password
                                </label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    🚀 Login to Book Tickets
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center">
                            <p class="mb-2">Don't have an account?</p>
                            <a href="passenger-register.php" class="btn btn-outline-success">
                                ➕ Register as Passenger
                            </a>
                        </div>
                        
                        <hr>
                        
                        
                        
                        </div>
                </div>
                
                <!-- Back to Home -->
                <div class="text-center mt-3">
                    <a href="../index.php" class="btn btn-link">
                        🏠 Back to Home
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>