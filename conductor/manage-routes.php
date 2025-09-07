<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a conductor
requireRole('conductor');

$db = new Database();
$conn = $db->getConnection();
$message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'add_route') {
            $from_location = sanitizeInput($_POST['from_location']);
            $to_location = sanitizeInput($_POST['to_location']);
            $distance = floatval($_POST['distance']);
            
            if (empty($from_location) || empty($to_location) || $distance <= 0) {
                $message = '<div class="alert alert-danger">All fields are required and distance must be greater than 0</div>';
            } else {
                try {
                    $query = "INSERT INTO routes (bus_id, from_location, to_location, distance) 
                             VALUES (:bus_id, :from_location, :to_location, :distance)";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':bus_id', $_SESSION['bus_id']);
                    $stmt->bindParam(':from_location', $from_location);
                    $stmt->bindParam(':to_location', $to_location);
                    $stmt->bindParam(':distance', $distance);
                    
                    if ($stmt->execute()) {
                        $message = '<div class="alert alert-success">Route added successfully!</div>';
                    } else {
                        $message = '<div class="alert alert-danger">Failed to add route</div>';
                    }
                } catch (PDOException $e) {
                    $message = '<div class="alert alert-danger">Database error: ' . $e->getMessage() . '</div>';
                }
            }
        } elseif ($action === 'edit_route') {
            $route_id = intval($_POST['route_id']);
            $from_location = sanitizeInput($_POST['from_location']);
            $to_location = sanitizeInput($_POST['to_location']);
            $distance = floatval($_POST['distance']);
            
            if (empty($from_location) || empty($to_location) || $distance <= 0) {
                $message = '<div class="alert alert-danger">All fields are required and distance must be greater than 0</div>';
            } else {
                try {
                    $query = "UPDATE routes SET from_location = :from_location, to_location = :to_location, 
                             distance = :distance WHERE route_id = :route_id AND bus_id = :bus_id";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':from_location', $from_location);
                    $stmt->bindParam(':to_location', $to_location);
                    $stmt->bindParam(':distance', $distance);
                    $stmt->bindParam(':route_id', $route_id);
                    $stmt->bindParam(':bus_id', $_SESSION['bus_id']);
                    
                    if ($stmt->execute()) {
                        $message = '<div class="alert alert-success">Route updated successfully!</div>';
                    } else {
                        $message = '<div class="alert alert-danger">Failed to update route</div>';
                    }
                } catch (PDOException $e) {
                    $message = '<div class="alert alert-danger">Database error: ' . $e->getMessage() . '</div>';
                }
            }
        } elseif ($action === 'delete_route') {
            $route_id = intval($_POST['route_id']);
            
            try {
                // First check if route has any schedules
                $check_query = "SELECT COUNT(*) as count FROM schedules WHERE route_id = :route_id";
                $check_stmt = $conn->prepare($check_query);
                $check_stmt->bindParam(':route_id', $route_id);
                $check_stmt->execute();
                $schedule_count = $check_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                
                if ($schedule_count > 0) {
                    $message = '<div class="alert alert-warning">Cannot delete route. Please remove all schedules for this route first.</div>';
                } else {
                    $delete_query = "DELETE FROM routes WHERE route_id = :route_id AND bus_id = :bus_id";
                    $delete_stmt = $conn->prepare($delete_query);
                    $delete_stmt->bindParam(':route_id', $route_id);
                    $delete_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
                    
                    if ($delete_stmt->execute()) {
                        $message = '<div class="alert alert-success">Route deleted successfully!</div>';
                    } else {
                        $message = '<div class="alert alert-danger">Failed to delete route</div>';
                    }
                }
            } catch (PDOException $e) {
                $message = '<div class="alert alert-danger">Database error: ' . $e->getMessage() . '</div>';
            }
        }
    }
}

// Get all routes for this bus
$routes_query = "SELECT r.*, COUNT(s.schedule_id) as schedule_count
                FROM routes r
                LEFT JOIN schedules s ON r.route_id = s.route_id
                WHERE r.bus_id = :bus_id
                GROUP BY r.route_id
                ORDER BY r.created_at DESC";
$routes_stmt = $conn->prepare($routes_query);
$routes_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
$routes_stmt->execute();
$routes = $routes_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Routes - Conductor Dashboard</title>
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
                        <a class="nav-link active" href="manage-routes.php">Routes</a>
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
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Manage Routes</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRouteModal">
                        <i class="fas fa-plus"></i> Add New Route
                    </button>
                </div>

                <?php echo $message; ?>

                <!-- Routes List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Your Bus Routes</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($routes)): ?>
                            <div class="text-center py-5">
                                <div class="display-1 text-muted mb-3">🛣️</div>
                                <h4>No Routes Added Yet</h4>
                                <p class="text-muted">Start by adding your first route to begin accepting bookings.</p>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addRouteModal">
                                    Add Your First Route
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Route ID</th>
                                            <th>From</th>
                                            <th>To</th>
                                            <th>Distance (KM)</th>
                                            <th>Schedules</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($routes as $route): ?>
                                            <tr>
                                                <td>#<?php echo $route['route_id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($route['from_location']); ?></strong>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($route['to_location']); ?></strong>
                                                </td>
                                                <td><?php echo number_format($route['distance'], 1); ?> KM</td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo $route['schedule_count']; ?> Schedules</span>
                                                </td>
                                                <td><?php echo formatDate($route['created_at'], 'M d, Y'); ?></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="manage-schedules.php?route_id=<?php echo $route['route_id']; ?>" 
                                                           class="btn btn-outline-primary" title="Manage Schedules">
                                                            <i class="fas fa-clock"></i>
                                                        </a>
                                                        <button type="button" class="btn btn-outline-success" 
                                                                onclick="editRoute(<?php echo htmlspecialchars(json_encode($route)); ?>)" 
                                                                title="Edit Route">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <?php if ($route['schedule_count'] == 0): ?>
                                                            <button type="button" class="btn btn-outline-danger" 
                                                                    onclick="deleteRoute(<?php echo $route['route_id']; ?>)" 
                                                                    title="Delete Route">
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
            </div>
        </div>
    </div>

    <!-- Add Route Modal -->
    <div class="modal fade" id="addRouteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Route</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="add_route">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">From Location</label>
                            <input type="text" class="form-control" name="from_location" 
                                   placeholder="e.g., Colombo" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">To Location</label>
                            <input type="text" class="form-control" name="to_location" 
                                   placeholder="e.g., Kandy" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Distance (KM)</label>
                            <input type="number" class="form-control" name="distance" 
                                   step="0.1" min="0.1" placeholder="115.5" required>
                        </div>
                        <div class="alert alert-info">
                            <small>
                                <i class="fas fa-info-circle"></i>
                                After adding a route, you can set up schedules with departure times and pricing.
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Route</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Route Modal -->
    <div class="modal fade" id="editRouteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Route</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="edit_route">
                    <input type="hidden" name="route_id" id="edit_route_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">From Location</label>
                            <input type="text" class="form-control" name="from_location" id="edit_from_location" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">To Location</label>
                            <input type="text" class="form-control" name="to_location" id="edit_to_location" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Distance (KM)</label>
                            <input type="number" class="form-control" name="distance" id="edit_distance" 
                                   step="0.1" min="0.1" required>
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
    <div class="modal fade" id="deleteRouteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this route? This action cannot be undone.</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Warning:</strong> You can only delete routes that don't have any schedules.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="delete_route">
                        <input type="hidden" name="route_id" id="delete_route_id">
                        <button type="submit" class="btn btn-danger">Delete Route</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editRoute(route) {
            document.getElementById('edit_route_id').value = route.route_id;
            document.getElementById('edit_from_location').value = route.from_location;
            document.getElementById('edit_to_location').value = route.to_location;
            document.getElementById('edit_distance').value = route.distance;
            
            var editModal = new bootstrap.Modal(document.getElementById('editRouteModal'));
            editModal.show();
        }

        function deleteRoute(routeId) {
            document.getElementById('delete_route_id').value = routeId;
            
            var deleteModal = new bootstrap.Modal(document.getElementById('deleteRouteModal'));
            deleteModal.show();
        }

        // Add some animation to newly added rows
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('tbody tr');
            rows.forEach((row, index) => {
                setTimeout(() => {
                    row.classList.add('fade-in-up');
                }, index * 50);
            });
        });
    </script>
</body>
</html>