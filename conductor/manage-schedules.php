<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a conductor
requireRole('conductor');

$db = new Database();
$conn = $db->getConnection();
$message = '';

// Get route filter
$selected_route = isset($_GET['route_id']) ? intval($_GET['route_id']) : null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'add_schedule') {
            $route_id = intval($_POST['route_id']);
            $departure_time = $_POST['departure_time'];
            $amount = floatval($_POST['amount']);
            
            if (empty($route_id) || empty($departure_time) || $amount <= 0) {
                $message = '<div class="alert alert-danger">All fields are required and amount must be greater than 0</div>';
            } else {
                try {
                    // Verify route belongs to this conductor's bus
                    $verify_query = "SELECT route_id FROM routes WHERE route_id = :route_id AND bus_id = :bus_id";
                    $verify_stmt = $conn->prepare($verify_query);
                    $verify_stmt->bindParam(':route_id', $route_id);
                    $verify_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
                    $verify_stmt->execute();
                    
                    if ($verify_stmt->rowCount() === 0) {
                        $message = '<div class="alert alert-danger">Invalid route selected</div>';
                    } else {
                        // Check for duplicate schedule
                        $duplicate_query = "SELECT schedule_id FROM schedules WHERE route_id = :route_id AND departure_time = :departure_time";
                        $duplicate_stmt = $conn->prepare($duplicate_query);
                        $duplicate_stmt->bindParam(':route_id', $route_id);
                        $duplicate_stmt->bindParam(':departure_time', $departure_time);
                        $duplicate_stmt->execute();
                        
                        if ($duplicate_stmt->rowCount() > 0) {
                            $message = '<div class="alert alert-warning">A schedule with this departure time already exists for this route</div>';
                        } else {
                            $query = "INSERT INTO schedules (route_id, departure_time, amount) 
                                     VALUES (:route_id, :departure_time, :amount)";
                            $stmt = $conn->prepare($query);
                            $stmt->bindParam(':route_id', $route_id);
                            $stmt->bindParam(':departure_time', $departure_time);
                            $stmt->bindParam(':amount', $amount);
                            
                            if ($stmt->execute()) {
                                $message = '<div class="alert alert-success">Schedule added successfully!</div>';
                            } else {
                                $message = '<div class="alert alert-danger">Failed to add schedule</div>';
                            }
                        }
                    }
                } catch (PDOException $e) {
                    $message = '<div class="alert alert-danger">Database error: ' . $e->getMessage() . '</div>';
                }
            }
        } elseif ($action === 'edit_schedule') {
            $schedule_id = intval($_POST['schedule_id']);
            $departure_time = $_POST['departure_time'];
            $amount = floatval($_POST['amount']);
            
            if (empty($departure_time) || $amount <= 0) {
                $message = '<div class="alert alert-danger">All fields are required and amount must be greater than 0</div>';
            } else {
                try {
                    $query = "UPDATE schedules s 
                             JOIN routes r ON s.route_id = r.route_id 
                             SET s.departure_time = :departure_time, s.amount = :amount 
                             WHERE s.schedule_id = :schedule_id AND r.bus_id = :bus_id";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':departure_time', $departure_time);
                    $stmt->bindParam(':amount', $amount);
                    $stmt->bindParam(':schedule_id', $schedule_id);
                    $stmt->bindParam(':bus_id', $_SESSION['bus_id']);
                    
                    if ($stmt->execute()) {
                        $message = '<div class="alert alert-success">Schedule updated successfully!</div>';
                    } else {
                        $message = '<div class="alert alert-danger">Failed to update schedule</div>';
                    }
                } catch (PDOException $e) {
                    $message = '<div class="alert alert-danger">Database error: ' . $e->getMessage() . '</div>';
                }
            }
        } elseif ($action === 'delete_schedule') {
            $schedule_id = intval($_POST['schedule_id']);
            
            try {
                // Check if schedule has any bookings
                $check_query = "SELECT COUNT(*) as count FROM bookings WHERE schedule_id = :schedule_id";
                $check_stmt = $conn->prepare($check_query);
                $check_stmt->bindParam(':schedule_id', $schedule_id);
                $check_stmt->execute();
                $booking_count = $check_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                
                if ($booking_count > 0) {
                    $message = '<div class="alert alert-warning">Cannot delete schedule. There are existing bookings for this schedule.</div>';
                } else {
                    $delete_query = "DELETE s FROM schedules s 
                                   JOIN routes r ON s.route_id = r.route_id 
                                   WHERE s.schedule_id = :schedule_id AND r.bus_id = :bus_id";
                    $delete_stmt = $conn->prepare($delete_query);
                    $delete_stmt->bindParam(':schedule_id', $schedule_id);
                    $delete_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
                    
                    if ($delete_stmt->execute()) {
                        $message = '<div class="alert alert-success">Schedule deleted successfully!</div>';
                    } else {
                        $message = '<div class="alert alert-danger">Failed to delete schedule</div>';
                    }
                }
            } catch (PDOException $e) {
                $message = '<div class="alert alert-danger">Database error: ' . $e->getMessage() . '</div>';
            }
        }
    }
}

// Get all routes for this bus
$routes_query = "SELECT * FROM routes WHERE bus_id = :bus_id ORDER BY from_location, to_location";
$routes_stmt = $conn->prepare($routes_query);
$routes_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
$routes_stmt->execute();
$routes = $routes_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get schedules with route information
$schedules_query = "SELECT s.*, r.from_location, r.to_location, r.distance, 
                          COUNT(b.booking_id) as booking_count
                   FROM schedules s
                   JOIN routes r ON s.route_id = r.route_id
                   LEFT JOIN bookings b ON s.schedule_id = b.schedule_id AND b.status = 'confirmed'
                   WHERE r.bus_id = :bus_id";

if ($selected_route) {
    $schedules_query .= " AND r.route_id = :route_id";
}

$schedules_query .= " GROUP BY s.schedule_id ORDER BY r.from_location, r.to_location, s.departure_time";

$schedules_stmt = $conn->prepare($schedules_query);
$schedules_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
if ($selected_route) {
    $schedules_stmt->bindParam(':route_id', $selected_route);
}
$schedules_stmt->execute();
$schedules = $schedules_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Schedules - Conductor Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">🚌 Conductor Dashboard</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage-routes.php">Routes</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="manage-schedules.php">Schedules</a>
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
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Manage Schedules</h2>
                    <div>
                        <?php if (!empty($routes)): ?>
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
                                <i class="fas fa-plus"></i> Add New Schedule
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <?php echo $message; ?>

                <?php if (empty($routes)): ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <div class="display-1 text-muted mb-3">🛣️</div>
                            <h4>No Routes Available</h4>
                            <p class="text-muted">You need to add routes before you can create schedules.</p>
                            <a href="manage-routes.php" class="btn btn-primary">Add Your First Route</a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Filter -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label">Filter by Route</label>
                                    <select class="form-select" name="route_id" onchange="this.form.submit()">
                                        <option value="">All Routes</option>
                                        <?php foreach ($routes as $route): ?>
                                            <option value="<?php echo $route['route_id']; ?>" 
                                                    <?php echo ($selected_route == $route['route_id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($route['from_location'] . ' → ' . $route['to_location']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <a href="manage-schedules.php" class="btn btn-outline-secondary">Clear Filter</a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Schedules List -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Bus Schedules</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($schedules)): ?>
                                <div class="text-center py-5">
                                    <div class="display-1 text-muted mb-3">⏰</div>
                                    <h4>No Schedules Yet</h4>
                                    <p class="text-muted">Add departure times and pricing for your routes to start accepting bookings.</p>
                                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
                                        Add Your First Schedule
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Schedule ID</th>
                                                <th>Route</th>
                                                <th>Distance</th>
                                                <th>Departure Time</th>
                                                <th>Price</th>
                                                <th>Bookings</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($schedules as $schedule): ?>
                                                <tr>
                                                    <td>#<?php echo $schedule['schedule_id']; ?></td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($schedule['from_location']); ?></strong>
                                                        <br>
                                                        <small class="text-muted">to <?php echo htmlspecialchars($schedule['to_location']); ?></small>
                                                    </td>
                                                    <td><?php echo number_format($schedule['distance'], 1); ?> KM</td>
                                                    <td>
                                                        <strong><?php echo formatTime($schedule['departure_time']); ?></strong>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-success fs-6"><?php echo formatCurrency($schedule['amount']); ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-info"><?php echo $schedule['booking_count']; ?> Bookings</span>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <button type="button" class="btn btn-outline-success" 
                                                                    onclick="editSchedule(<?php echo htmlspecialchars(json_encode($schedule)); ?>)" 
                                                                    title="Edit Schedule">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <?php if ($schedule['booking_count'] == 0): ?>
                                                                <button type="button" class="btn btn-outline-danger" 
                                                                        onclick="deleteSchedule(<?php echo $schedule['schedule_id']; ?>)" 
                                                                        title="Delete Schedule">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Schedule Modal -->
    <div class="modal fade" id="addScheduleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="add_schedule">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Select Route</label>
                            <select class="form-select" name="route_id" required>
                                <option value="">Choose a route</option>
                                <?php foreach ($routes as $route): ?>
                                    <option value="<?php echo $route['route_id']; ?>">
                                        <?php echo htmlspecialchars($route['from_location'] . ' → ' . $route['to_location'] . ' (' . $route['distance'] . ' KM)'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Departure Time</label>
                            <input type="time" class="form-control" name="departure_time" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Ticket Price (Rs.)</label>
                            <input type="number" class="form-control" name="amount" 
                                   step="0.01" min="0.01" placeholder="250.00" required>
                        </div>
                        <div class="alert alert-info">
                            <small>
                                <i class="fas fa-info-circle"></i>
                                Set competitive prices based on distance and service quality. You can always modify these later.
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Schedule Modal -->
    <div class="modal fade" id="editScheduleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="edit_schedule">
                    <input type="hidden" name="schedule_id" id="edit_schedule_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Route</label>
                            <input type="text" class="form-control" id="edit_route_display" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Departure Time</label>
                            <input type="time" class="form-control" name="departure_time" id="edit_departure_time" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Ticket Price (Rs.)</label>
                            <input type="number" class="form-control" name="amount" id="edit_amount" 
                                   step="0.01" min="0.01" required>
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

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteScheduleModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this schedule? This action cannot be undone.</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Warning:</strong> You can only delete schedules that don't have any bookings.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="delete_schedule">
                        <input type="hidden" name="schedule_id" id="delete_schedule_id">
                        <button type="submit" class="btn btn-danger">Delete Schedule</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editSchedule(schedule) {
            document.getElementById('edit_schedule_id').value = schedule.schedule_id;
            document.getElementById('edit_route_display').value = schedule.from_location + ' → ' + schedule.to_location;
            document.getElementById('edit_departure_time').value = schedule.departure_time;
            document.getElementById('edit_amount').value = schedule.amount;
            
            var editModal = new bootstrap.Modal(document.getElementById('editScheduleModal'));
            editModal.show();
        }

        function deleteSchedule(scheduleId) {
            document.getElementById('delete_schedule_id').value = scheduleId;
            
            var deleteModal = new bootstrap.Modal(document.getElementById('deleteScheduleModal'));
            deleteModal.show();
        }
    </script>
</body>
</html>