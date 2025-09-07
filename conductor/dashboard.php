<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a conductor
requireRole('conductor');

$db = new Database();
$conn = $db->getConnection();

// Get conductor's bus information and statistics
$bus_info = null;
$total_routes = 0;
$total_schedules = 0;
$total_bookings = 0;
$today_bookings = 0;
$total_revenue = 0;

if ($_SESSION['bus_id']) {
    // Get bus information
    $bus_query = "SELECT * FROM buses WHERE bus_id = :bus_id";
    $bus_stmt = $conn->prepare($bus_query);
    $bus_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
    $bus_stmt->execute();
    $bus_info = $bus_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get total routes
    $routes_query = "SELECT COUNT(*) as total FROM routes WHERE bus_id = :bus_id";
    $routes_stmt = $conn->prepare($routes_query);
    $routes_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
    $routes_stmt->execute();
    $total_routes = $routes_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get total schedules
    $schedules_query = "SELECT COUNT(*) as total FROM schedules s 
                      JOIN routes r ON s.route_id = r.route_id 
                      WHERE r.bus_id = :bus_id";
    $schedules_stmt = $conn->prepare($schedules_query);
    $schedules_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
    $schedules_stmt->execute();
    $total_schedules = $schedules_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get total bookings
    $bookings_query = "SELECT COUNT(*) as total, SUM(total_amount) as revenue 
                      FROM bookings b 
                      JOIN schedules s ON b.schedule_id = s.schedule_id
                      JOIN routes r ON s.route_id = r.route_id 
                      WHERE r.bus_id = :bus_id AND b.status = 'confirmed'";
    $bookings_stmt = $conn->prepare($bookings_query);
    $bookings_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
    $bookings_stmt->execute();
    $booking_data = $bookings_stmt->fetch(PDO::FETCH_ASSOC);
    $total_bookings = $booking_data['total'] ?: 0;
    $total_revenue = $booking_data['revenue'] ?: 0;
    
    // Get today's bookings
    $today_query = "SELECT COUNT(*) as today_total 
                   FROM bookings b 
                   JOIN schedules s ON b.schedule_id = s.schedule_id
                   JOIN routes r ON s.route_id = r.route_id 
                   WHERE r.bus_id = :bus_id AND DATE(b.created_at) = CURDATE()";
    $today_stmt = $conn->prepare($today_query);
    $today_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
    $today_stmt->execute();
    $today_bookings = $today_stmt->fetch(PDO::FETCH_ASSOC)['today_total'] ?: 0;
}

// Get recent bookings
$recent_bookings = [];
if ($_SESSION['bus_id']) {
    $recent_query = "SELECT b.*, u.username, u.mobile_number, r.from_location, r.to_location, s.departure_time
                    FROM bookings b
                    JOIN users u ON b.user_id = u.id
                    JOIN schedules s ON b.schedule_id = s.schedule_id
                    JOIN routes r ON s.route_id = r.route_id
                    WHERE r.bus_id = :bus_id
                    ORDER BY b.created_at DESC
                    LIMIT 10";
    $recent_stmt = $conn->prepare($recent_query);
    $recent_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
    $recent_stmt->execute();
    $recent_bookings = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conductor Dashboard - Bus Ticketing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">🚌 Conductor Dashboard</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage-routes.php">Routes</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage-schedules.php">Schedules</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="bookings.php">Bookings</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../auth/logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <?php 
        // Display any messages
        $session_message = displayMessage();
        if (!empty($session_message)) {
            echo $session_message;
        }
        ?>
        
        <?php if (!$bus_info): ?>
            <!-- No Bus Assigned -->
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="alert alert-warning text-center">
                        <h4>No Bus Assigned</h4>
                        <p>You don't have a bus assigned to your account yet. Please contact the administrator or register a new bus.</p>
                        <a href="add-bus.php" class="btn btn-primary">Register New Bus</a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Bus Information Header -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h3 class="mb-1"><?php echo htmlspecialchars($bus_info['bus_name']); ?></h3>
                                    <p class="text-muted mb-0">
                                        Bus Number: <strong><?php echo htmlspecialchars($bus_info['bus_number']); ?></strong> | 
                                        Total Seats: <strong><?php echo $bus_info['no_of_seats']; ?></strong>
                                    </p>
                                </div>
                                <div class="col-md-4 text-end">
                                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editBusModal">
                                        Edit Bus Details
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card stat-card h-100">
                        <div class="card-body text-center">
                            <div class="display-4 mb-2">🛣️</div>
                            <h3><?php echo $total_routes; ?></h3>
                            <p class="mb-0">Total Routes</p>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card bg-info text-white h-100">
                        <div class="card-body text-center">
                            <div class="display-4 mb-2">⏰</div>
                            <h3><?php echo $total_schedules; ?></h3>
                            <p class="mb-0">Active Schedules</p>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card bg-success text-white h-100">
                        <div class="card-body text-center">
                            <div class="display-4 mb-2">🎫</div>
                            <h3><?php echo $total_bookings; ?></h3>
                            <p class="mb-0">Total Bookings</p>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card bg-warning text-dark h-100">
                        <div class="card-body text-center">
                            <div class="display-4 mb-2">💰</div>
                            <h3><?php echo formatCurrency($total_revenue); ?></h3>
                            <p class="mb-0">Total Revenue</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-2">
                                    <a href="manage-routes.php" class="btn btn-primary w-100">
                                        <i class="fas fa-route"></i> Manage Routes
                                    </a>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <a href="manage-schedules.php" class="btn btn-info w-100">
                                        <i class="fas fa-clock"></i> Manage Schedules
                                    </a>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <a href="bookings.php" class="btn btn-success w-100">
                                        <i class="fas fa-ticket-alt"></i> View Bookings
                                    </a>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <a href="reports.php" class="btn btn-secondary w-100">
                                        <i class="fas fa-chart-bar"></i> Reports
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Bookings -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Recent Bookings</h5>
                            <a href="bookings.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <?php if (empty($recent_bookings)): ?>
                                <div class="text-center py-4">
                                    <p class="text-muted">No bookings yet. Start by adding routes and schedules!</p>
                                    <a href="manage-routes.php" class="btn btn-primary">Add Your First Route</a>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Booking ID</th>
                                                <th>Passenger</th>
                                                <th>Route</th>
                                                <th>Departure</th>
                                                <th>Seats</th>
                                                <th>Amount</th>
                                                <th>Status</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recent_bookings as $booking): ?>
                                                <tr>
                                                    <td>#<?php echo $booking['booking_id']; ?></td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($booking['username']); ?></strong><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($booking['mobile_number']); ?></small>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars($booking['from_location']); ?> → 
                                                        <?php echo htmlspecialchars($booking['to_location']); ?>
                                                    </td>
                                                    <td><?php echo formatTime($booking['departure_time']); ?></td>
                                                    <td>
                                                        <?php 
                                                        $seats = json_decode($booking['seat_numbers'], true);
                                                        echo implode(', ', $seats);
                                                        ?>
                                                    </td>
                                                    <td><?php echo formatCurrency($booking['total_amount']); ?></td>
                                                    <td><?php echo getStatusBadge($booking['status']); ?></td>
                                                    <td><?php echo formatDate($booking['created_at'], 'M d, Y'); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Edit Bus Modal -->
    <div class="modal fade" id="editBusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Bus Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="update-bus.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Bus Name</label>
                            <input type="text" class="form-control" name="bus_name" 
                                   value="<?php echo htmlspecialchars($bus_info['bus_name'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Bus Number</label>
                            <input type="text" class="form-control" name="bus_number" 
                                   value="<?php echo htmlspecialchars($bus_info['bus_number'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Number of Seats</label>
                            <select class="form-select" name="no_of_seats" required>
                                <option value="20" <?php echo ($bus_info['no_of_seats'] ?? 0) == 20 ? 'selected' : ''; ?>>20 Seats</option>
                                <option value="30" <?php echo ($bus_info['no_of_seats'] ?? 0) == 30 ? 'selected' : ''; ?>>30 Seats</option>
                                <option value="40" <?php echo ($bus_info['no_of_seats'] ?? 0) == 40 ? 'selected' : ''; ?>>40 Seats</option>
                                <option value="50" <?php echo ($bus_info['no_of_seats'] ?? 0) == 50 ? 'selected' : ''; ?>>50 Seats</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>