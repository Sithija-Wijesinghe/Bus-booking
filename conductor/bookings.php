<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a conductor
requireRole('conductor');

$db = new Database();
$conn = $db->getConnection();
$message = '';

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $booking_id = intval($_POST['booking_id']);
        $new_status = $_POST['status'];
        
        try {
            $update_query = "UPDATE bookings b
                           JOIN schedules s ON b.schedule_id = s.schedule_id
                           JOIN routes r ON s.route_id = r.route_id
                           SET b.status = :status
                           WHERE b.booking_id = :booking_id AND r.bus_id = :bus_id";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bindParam(':status', $new_status);
            $update_stmt->bindParam(':booking_id', $booking_id);
            $update_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
            
            if ($update_stmt->execute()) {
                $message = '<div class="alert alert-success">Booking status updated successfully!</div>';
            } else {
                $message = '<div class="alert alert-danger">Failed to update booking status</div>';
            }
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Database error: ' . $e->getMessage() . '</div>';
        }
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Build query
$where_conditions = ["r.bus_id = :bus_id"];
$params = [':bus_id' => $_SESSION['bus_id']];

if (!empty($status_filter)) {
    $where_conditions[] = "b.status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($date_filter)) {
    $where_conditions[] = "DATE(b.booking_date) = :booking_date";
    $params[':booking_date'] = $date_filter;
}

$where_clause = implode(' AND ', $where_conditions);

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total 
               FROM bookings b
               JOIN schedules s ON b.schedule_id = s.schedule_id
               JOIN routes r ON s.route_id = r.route_id
               WHERE $where_clause";
$count_stmt = $conn->prepare($count_query);
foreach ($params as $key => $value) {
    $count_stmt->bindValue($key, $value);
}
$count_stmt->execute();
$total_bookings = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_bookings / $per_page);

// Get bookings
$bookings_query = "SELECT b.*, u.username, u.mobile_number, 
                         r.from_location, r.to_location, r.distance,
                         s.departure_time, s.amount as ticket_price
                  FROM bookings b
                  JOIN users u ON b.user_id = u.id
                  JOIN schedules s ON b.schedule_id = s.schedule_id
                  JOIN routes r ON s.route_id = r.route_id
                  WHERE $where_clause
                  ORDER BY b.created_at DESC
                  LIMIT :offset, :per_page";

$bookings_stmt = $conn->prepare($bookings_query);
foreach ($params as $key => $value) {
    $bookings_stmt->bindValue($key, $value);
}
$bookings_stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$bookings_stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
$bookings_stmt->execute();
$bookings = $bookings_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get summary statistics
$stats_query = "SELECT 
                    COUNT(*) as total_bookings,
                    COUNT(CASE WHEN b.status = 'confirmed' THEN 1 END) as confirmed_bookings,
                    COUNT(CASE WHEN b.status = 'pending' THEN 1 END) as pending_bookings,
                    COUNT(CASE WHEN b.status = 'cancelled' THEN 1 END) as cancelled_bookings,
                    SUM(CASE WHEN b.status = 'confirmed' THEN b.total_amount ELSE 0 END) as total_revenue,
                    COUNT(CASE WHEN DATE(b.created_at) = CURDATE() THEN 1 END) as today_bookings
               FROM bookings b
               JOIN schedules s ON b.schedule_id = s.schedule_id
               JOIN routes r ON s.route_id = r.route_id
               WHERE r.bus_id = :bus_id";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings Management - Conductor Dashboard</title>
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
                        <a class="nav-link" href="manage-schedules.php">Schedules</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="bookings.php">Bookings</a>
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
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                <div class="card stat-card h-100">
                    <div class="card-body text-center">
                        <div class="h4 mb-2">🎫</div>
                        <h4><?php echo $stats['total_bookings']; ?></h4>
                        <small>Total Bookings</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-success text-white h-100">
                    <div class="card-body text-center">
                        <div class="h4 mb-2">✅</div>
                        <h4><?php echo $stats['confirmed_bookings']; ?></h4>
                        <small>Confirmed</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-warning text-dark h-100">
                    <div class="card-body text-center">
                        <div class="h4 mb-2">⏳</div>
                        <h4><?php echo $stats['pending_bookings']; ?></h4>
                        <small>Pending</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-danger text-white h-100">
                    <div class="card-body text-center">
                        <div class="h4 mb-2">❌</div>
                        <h4><?php echo $stats['cancelled_bookings']; ?></h4>
                        <small>Cancelled</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-info text-white h-100">
                    <div class="card-body text-center">
                        <div class="h4 mb-2">💰</div>
                        <h4><?php echo formatCurrency($stats['total_revenue']); ?></h4>
                        <small>Total Revenue</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-secondary text-white h-100">
                    <div class="card-body text-center">
                        <div class="h4 mb-2">📅</div>
                        <h4><?php echo $stats['today_bookings']; ?></h4>
                        <small>Today's Bookings</small>
                    </div>
                </div>
            </div>
        </div>

        <?php echo $message; ?>

        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Filter by Status</label>
                        <select class="form-select" name="status">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo ($status_filter === 'pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo ($status_filter === 'confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="cancelled" <?php echo ($status_filter === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Filter by Date</label>
                        <input type="date" class="form-control" name="date" value="<?php echo htmlspecialchars($date_filter); ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">Apply Filters</button>
                        <a href="bookings.php" class="btn btn-outline-secondary">Clear</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bookings Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Booking Management</h5>
            </div>
            <div class="card-body">
                <?php if (empty($bookings)): ?>
                    <div class="text-center py-5">
                        <div class="display-1 text-muted mb-3">🎫</div>
                        <h4>No Bookings Found</h4>
                        <p class="text-muted">
                            <?php if (!empty($status_filter) || !empty($date_filter)): ?>
                                No bookings match your current filters. Try adjusting your search criteria.
                            <?php else: ?>
                                No bookings yet. Passengers will be able to book tickets once you have set up routes and schedules.
                            <?php endif; ?>
                        </p>
                        <?php if (empty($status_filter) && empty($date_filter)): ?>
                            <a href="manage-schedules.php" class="btn btn-primary">Manage Schedules</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Passenger</th>
                                    <th>Route</th>
                                    <th>Travel Date</th>
                                    <th>Departure</th>
                                    <th>Seats</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Booked On</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookings as $booking): ?>
                                    <tr>
                                        <td>
                                            <strong>#<?php echo $booking['booking_id']; ?></strong>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($booking['username']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($booking['mobile_number']); ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($booking['from_location']); ?></strong><br>
                                            <small class="text-muted">to <?php echo htmlspecialchars($booking['to_location']); ?></small>
                                        </td>
                                        <td><?php echo formatDate($booking['booking_date'], 'M d, Y'); ?></td>
                                        <td>
                                            <strong><?php echo formatTime($booking['departure_time']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?php 
                                                $seats = json_decode($booking['seat_numbers'], true);
                                                echo implode(', ', $seats);
                                                ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong><?php echo formatCurrency($booking['total_amount']); ?></strong>
                                        </td>
                                        <td><?php echo getStatusBadge($booking['status']); ?></td>
                                        <td>
                                            <?php echo formatDate($booking['created_at'], 'M d, Y'); ?><br>
                                            <small class="text-muted"><?php echo formatTime($booking['created_at'], 'h:i A'); ?></small>
                                        </td>
                                        <td>
                                            <?php if ($booking['status'] === 'pending'): ?>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-success" onclick="updateStatus(<?php echo $booking['booking_id']; ?>, 'confirmed')">
                                                        Confirm
                                                    </button>
                                                    <button class="btn btn-danger" onclick="updateStatus(<?php echo $booking['booking_id']; ?>, 'cancelled')">
                                                        Cancel
                                                    </button>
                                                </div>
                                            <?php elseif ($booking['status'] === 'confirmed'): ?>
                                                <button class="btn btn-sm btn-outline-danger" onclick="updateStatus(<?php echo $booking['booking_id']; ?>, 'cancelled')">
                                                    Cancel
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-outline-success" onclick="updateStatus(<?php echo $booking['booking_id']; ?>, 'confirmed')">
                                                    Restore
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="d-flex justify-content-center mt-4">
                            <?php echo createPagination($page, $total_pages, 'bookings.php'); ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Status Update Form (Hidden) -->
    <form id="statusForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="booking_id" id="status_booking_id">
        <input type="hidden" name="status" id="status_value">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateStatus(bookingId, status) {
            if (confirm('Are you sure you want to update this booking status?')) {
                document.getElementById('status_booking_id').value = bookingId;
                document.getElementById('status_value').value = status;
                document.getElementById('statusForm').submit();
            }
        }

        // Auto refresh every 30 seconds for real-time updates
        setTimeout(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>