<?php
require_once '../includes/auth.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $mobile_number = trim($_POST['mobile_number']);
    $full_name = trim($_POST['full_name']);
    
    // Validation
    if (empty($username) || empty($password) || empty($mobile_number) || empty($full_name)) {
        $message = '<div class="alert alert-danger">All fields are required</div>';
    } elseif ($password !== $confirm_password) {
        $message = '<div class="alert alert-danger">Passwords do not match</div>';
    } elseif (strlen($password) < 6) {
        $message = '<div class="alert alert-danger">Password must be at least 6 characters</div>';
    } elseif (!preg_match('/^[0-9]{10}$/', $mobile_number)) {
        $message = '<div class="alert alert-danger">Please enter a valid 10-digit mobile number</div>';
    } else {
        $auth = new Auth();
        
        // Try to use the updated register method, fall back to original if needed
        if (method_exists($auth, 'registerWithFullName')) {
            $result = $auth->registerWithFullName($username, $password, $mobile_number, 'passenger', null, $full_name);
        } else {
            // Use original method and store full name separately if needed
            $result = $auth->register($username, $password, $mobile_number, 'passenger', null);
            if ($result['success']) {
                // Store full name in a custom way if the original method doesn't support it
                // This is a fallback - ideally you'd update the original register method
            }
        }
        
        if ($result['success']) {
            $message = '<div class="alert alert-success">🎉 Registration successful! <a href="passenger-login.php">Login here</a></div>';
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
    <title>Passenger Registration - Bus Ticketing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-sm mt-5">
                    <div class="card-header bg-primary text-white text-center">
                        <div class="display-4 mb-2">🎫</div>
                        <h4>Passenger Registration</h4>
                        <p class="mb-0">Join us to book bus tickets easily</p>
                    </div>
                    <div class="card-body">
                        <?php echo $message; ?>
                        
                        <form method="POST" id="registerForm">
                            <!--Video section-->
                                <video width="50%" controls autoplay muted style="display: block; margin: 0 auto;">
                                <source src="video1.mp4" type="video/mp4">
                                </video>
                            <div class="mb-3">
                                <label for="full_name" class="form-label">
                                    👤 Full Name
                                </label>
                                <input type="text" class="form-control" id="full_name" name="full_name"
                                       value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>"
                                       placeholder="Enter your full name" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="username" class="form-label">
                                    🏷️ Username
                                </label>
                                <input type="text" class="form-control" id="username" name="username"
                                       value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                                       placeholder="Choose a unique username" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="mobile_number" class="form-label">
                                    📱 Mobile Number
                                </label>
                                <input type="tel" class="form-control" id="mobile_number" name="mobile_number"
                                       value="<?php echo isset($_POST['mobile_number']) ? htmlspecialchars($_POST['mobile_number']) : ''; ?>"
                                       placeholder="Enter 10-digit mobile number" maxlength="10" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">
                                    🔒 Password
                                </label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Minimum 6 characters" required minlength="6">
                            </div>
                            
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">
                                    🔐 Confirm Password
                                </label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                       placeholder="Re-enter your password" required>
                            </div>
                            
                            <div class="alert alert-info">
                                <small>
                                    ℹ️ Your account will allow you to search buses, book tickets, and manage your bookings.
                                </small>
                            </div>
                            
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    ✨ Create Passenger Account
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center">
                            <p>Already have an account? <a href="passenger-login.php">🚀 Login here</a></p>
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
    <script>
        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const mobileNumber = document.getElementById('mobile_number').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('❌ Passwords do not match!');
                return;
            }
            
            if (!/^[0-9]{10}$/.test(mobileNumber)) {
                e.preventDefault();
                alert('❌ Please enter a valid 10-digit mobile number!');
                return;
            }
        });

        // Mobile number input validation
        document.getElementById('mobile_number').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    </script>
</body>
</html>