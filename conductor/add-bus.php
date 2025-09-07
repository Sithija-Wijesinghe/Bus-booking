<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bus_name = sanitizeInput($_POST['bus_name']);
    $bus_number = sanitizeInput($_POST['bus_number']);
    $no_of_seats = (int)$_POST['no_of_seats'];
    
    if (empty($bus_name) || empty($bus_number) || $no_of_seats < 1) {
        $message = '<div class="alert alert-danger">All fields are required and seats must be greater than 0</div>';
    } else {
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            // Check if bus number already exists
            $check_query = "SELECT bus_id FROM buses WHERE bus_number = :bus_number";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bindParam(':bus_number', $bus_number);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() > 0) {
                $message = '<div class="alert alert-danger">Bus number already exists</div>';
            } else {
                // Insert new bus
                $query = "INSERT INTO buses (bus_name, bus_number, no_of_seats) VALUES (:bus_name, :bus_number, :no_of_seats)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':bus_name', $bus_name);
                $stmt->bindParam(':bus_number', $bus_number);
                $stmt->bindParam(':no_of_seats', $no_of_seats);
                
                if ($stmt->execute()) {
                    $message = '<div class="alert alert-success">Bus registered successfully! You can now register as a conductor and select this bus.</div>';
                    // Clear form
                    $_POST = array();
                } else {
                    $message = '<div class="alert alert-danger">Failed to register bus</div>';
                }
            }
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Database error: ' . $e->getMessage() . '</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register New Bus - Bus Ticketing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm mt-5">
                    <div class="card-header bg-success text-white text-center">
                        <h4>Register New Bus</h4>
                        <p class="mb-0">Add bus details to the system</p>
                    </div>
                    <div class="card-body">
                        <?php echo $message; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="bus_name" class="form-label">Bus Name</label>
                                <input type="text" class="form-control" id="bus_name" name="bus_name" 
                                       value="<?php echo isset($_POST['bus_name']) ? htmlspecialchars($_POST['bus_name']) : ''; ?>" 
                                       placeholder="e.g., Luxury Express" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="bus_number" class="form-label">Bus Number</label>
                                <input type="text" class="form-control" id="bus_number" name="bus_number" 
                                       value="<?php echo isset($_POST['bus_number']) ? htmlspecialchars($_POST['bus_number']) : ''; ?>" 
                                       placeholder="e.g., ABC-1234" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="no_of_seats" class="form-label">Number of Seats</label>
                                <select class="form-select" id="no_of_seats" name="no_of_seats" required>
                                    <option value="">Select number of seats</option>
                                    <option value="20" <?php echo (isset($_POST['no_of_seats']) && $_POST['no_of_seats'] == '20') ? 'selected' : ''; ?>>20 Seats</option>
                                    <option value="30" <?php echo (isset($_POST['no_of_seats']) && $_POST['no_of_seats'] == '30') ? 'selected' : ''; ?>>30 Seats</option>
                                    <option value="40" <?php echo (isset($_POST['no_of_seats']) && $_POST['no_of_seats'] == '40') ? 'selected' : ''; ?>>40 Seats</option>
                                    <option value="50" <?php echo (isset($_POST['no_of_seats']) && $_POST['no_of_seats'] == '50') ? 'selected' : ''; ?>>50 Seats</option>
                                </select>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success">Register Bus</button>
                                <a href="../auth/conductor-register.php" class="btn btn-outline-secondary">Back to Registration</a>
                            </div>
                        </form>
                        
                        <div class="text-center mt-3">
                            <small class="text-muted">
                                After registering the bus, you can register as a conductor and select this bus.
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>