<?php
require_once '../includes/auth.php';

$auth = new Auth();
$message = '';
$available_buses = $auth->getAllBuses();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $mobile_number = trim($_POST['mobile_number']);
    $full_name = trim($_POST['full_name']);
    $registration_date = trim($_POST['registration_date']);
    $bus_id = isset($_POST['bus_id']) ? $_POST['bus_id'] : null;
    
    // Validation
    if (empty($username) || empty($password) || empty($mobile_number) || empty($full_name) || empty($registration_date)) {
        $message = '<div class="alert alert-danger">All fields are required</div>';
    } elseif ($password !== $confirm_password) {
        $message = '<div class="alert alert-danger">Passwords do not match</div>';
    } elseif (strlen($password) < 6) {
        $message = '<div class="alert alert-danger">Password must be at least 6 characters</div>';
    } elseif (!preg_match('/^[0-9]{10}$/', $mobile_number)) {
        $message = '<div class="alert alert-danger">Please enter a valid 10-digit mobile number</div>';
    } elseif (empty($bus_id)) {
        $message = '<div class="alert alert-danger">Please select a bus or register a new one first</div>';
    } elseif (!DateTime::createFromFormat('Y-m-d', $registration_date)) {
        $message = '<div class="alert alert-danger">Please enter a valid registration date</div>';
    } elseif (strtotime($registration_date) > time()) {
        $message = '<div class="alert alert-danger">Registration date cannot be in the future</div>';
    } else {
        // Try to use the updated register method, fall back to original if needed
        if (method_exists($auth, 'registerWithFullName')) {
            $result = $auth->registerWithFullName($username, $password, $mobile_number, 'conductor', $bus_id, $full_name, $registration_date);
        } else {
            // Use original method
            $result = $auth->register($username, $password, $mobile_number, 'conductor', $bus_id);
        }
        
        if ($result['success']) {
            // Assign bus to conductor
            $login_result = $auth->login($username, $password);
            if ($login_result['success']) {
                $auth->assignBusToConductor($bus_id, $_SESSION['user_id']);
                Auth::logout(); // Logout after registration
            }
            $message = '<div class="alert alert-success">🎉 Registration successful! <a href="conductor-login.php">Login here</a></div>';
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
    <title>Conductor Registration - Bus Ticketing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-sm mt-5">
                    <div class="card-header bg-success text-white text-center">
                        <div class="display-4 mb-2">🚌</div>
                        <h4>Conductor Registration</h4>
                        <p class="mb-0">Manage your bus operations</p>
                    </div>
                    <div class="card-body">
                        <?php echo $message; ?>
                        
                        <form method="POST" id="registerForm">
                            <div class="mb-3">
                                <label for="full_name" class="form-label">
                                    👨‍✈️ Full Name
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
                                <label for="registration_date" class="form-label">
                                    📅 Registration Date
                                </label>
                                <input type="date" class="form-control" id="registration_date" name="registration_date"
                                       value="<?php echo isset($_POST['registration_date']) ? htmlspecialchars($_POST['registration_date']) : date('Y-m-d'); ?>"
                                       max="<?php echo date('Y-m-d'); ?>" required>
                                <div class="form-text">
                                    <small>📌 Select the date you want to register as a conductor</small>
                                </div>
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
                            
                            <div class="mb-3">
                                <label for="bus_id" class="form-label">
                                    🚌 Select Your Bus
                                </label>
                                <select class="form-select" id="bus_id" name="bus_id" required>
                                    <option value="">Choose a bus to manage</option>
                                    <?php foreach ($available_buses as $bus): ?>
                                        <option value="<?php echo $bus['bus_id']; ?>" 
                                                <?php echo (isset($_POST['bus_id']) && $_POST['bus_id'] == $bus['bus_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($bus['bus_name'] . ' - ' . $bus['bus_number']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">
                                    <small>
                                        ℹ️ Don't see your bus? <a href="../conductor/add-bus.php" target="_blank">🆕 Register a new bus first</a>
                                    </small>
                                </div>
                            </div>
                            
                            <div class="alert alert-info">
                                <small>
                                    ℹ️ As a conductor, you can manage routes, schedules, bookings, and track your bus operations.
                                </small>
                            </div>
                            
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-success btn-lg">
                                    ✨ Create Conductor Account
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center">
                            <p>Already have an account? <a href="conductor-login.php">🚀 Login here</a></p>
                        </div>
                        
                        <hr>
                        
                        <div class="text-center">
                            <p class="mb-2">Are you a passenger?</p>
                            <a href="passenger-register.php" class="btn btn-outline-primary btn-sm">
                                🎫 Register as Passenger
                            </a>
                        </div>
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
            const busId = document.getElementById('bus_id').value;
            const registrationDate = document.getElementById('registration_date').value;
            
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
            
            if (!busId) {
                e.preventDefault();
                alert('❌ Please select a bus to manage!');
                return;
            }
            
            // Validate registration date
            if (!registrationDate) {
                e.preventDefault();
                alert('❌ Please select a registration date!');
                return;
            }
            
            const selectedDate = new Date(registrationDate);
            const today = new Date();
            today.setHours(0, 0, 0, 0); // Reset time to compare dates only
            
            if (selectedDate > today) {
                e.preventDefault();
                alert('❌ Registration date cannot be in the future!');
                return;
            }
        });

        // Mobile number input validation
        document.getElementById('mobile_number').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
        
        // Set default date to today if not already set
        document.addEventListener('DOMContentLoaded', function() {
            const dateInput = document.getElementById('registration_date');
            if (!dateInput.value) {
                dateInput.value = new Date().toISOString().split('T')[0];
            }
        });
    </script>
</body>
</html>