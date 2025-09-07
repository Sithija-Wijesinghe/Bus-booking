<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/admin-login.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();



$selected_date = isset($_GET['selected_date']) ? $_GET['selected_date'] : date('Y-m-d');
// Today revenue query
$today_revenue_query = "
    SELECT SUM(total_amount) as revenue
    FROM bookings
    WHERE status = 'confirmed' AND DATE(created_at) = :selected_date
";
$today_revenue_stmt = $conn->prepare($today_revenue_query);
$today_revenue_stmt->bindParam(':selected_date', $selected_date);
$today_revenue_stmt->execute();
$today_revenue = $today_revenue_stmt->fetch(PDO::FETCH_ASSOC);
$today_revenue_amount = $today_revenue['revenue'] ?? 0;




// Get system statistics
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM users WHERE role = 'passenger') as total_passengers,
    (SELECT COUNT(*) FROM users WHERE role = 'conductor') as total_conductors,
    (SELECT COUNT(*) FROM users) as total_users,
    (SELECT COUNT(*) FROM buses) as total_buses,
    (SELECT COUNT(*) FROM routes) as total_routes,
    (SELECT COUNT(*) FROM schedules) as total_schedules,
    (SELECT COUNT(*) FROM bookings) as total_bookings,
    (SELECT COUNT(*) FROM bookings WHERE status = 'confirmed') as confirmed_bookings,
    (SELECT SUM(total_amount) FROM bookings WHERE status = 'confirmed') as total_revenue,
    (SELECT COUNT(*) FROM bookings WHERE DATE(created_at) = CURDATE()) as today_bookings";

$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get all users (passengers and conductors)
$users_query = "SELECT u.*, b.bus_name, b.bus_number 
                FROM users u 
                LEFT JOIN buses b ON u.bus_id = b.bus_id 
                ORDER BY u.created_at DESC";
$users_stmt = $conn->prepare($users_query);
$users_stmt->execute();
$all_users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Separate users by role
$passengers = array_filter($all_users, function($user) { return $user['role'] === 'passenger'; });
$conductors = array_filter($all_users, function($user) { return $user['role'] === 'conductor'; });

// Get recent bookings
$recent_bookings_query = "SELECT b.*, u.username, u.mobile_number, r.from_location, r.to_location, 
                                 bus.bus_name, bus.bus_number
                         FROM bookings b
                         JOIN users u ON b.user_id = u.id
                         JOIN schedules s ON b.schedule_id = s.schedule_id
                         JOIN routes r ON s.route_id = r.route_id
                         JOIN buses bus ON r.bus_id = bus.bus_id
                         ORDER BY b.created_at DESC
                         LIMIT 10";
$recent_bookings_stmt = $conn->prepare($recent_bookings_query);
$recent_bookings_stmt->execute();
$recent_bookings = $recent_bookings_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Bus Ticketing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .admin-nav {
            background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
        }
        
        .admin-stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            transition: transform 0.3s ease;
        }
        
        .admin-stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
            font-size: 14px;
        }
        
        .passenger-avatar {
            background: linear-gradient(135deg, #007bff, #0056b3);
        }
        
        .conductor-avatar {
            background: linear-gradient(135deg, #28a745, #1e7e34);
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark admin-nav">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">👨‍💼 Admin Dashboard</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">📊 Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#usersSection">👥 Users</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#conductorsSection">🚌 Conductors</a>
                    </li>
                    <li>
                        <a class="nav-link" href="../auth/conductor-register.php">🎫 Register as Conductor</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            👨‍💼 Admin
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../auth/logout.php">🚪 Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <!-- Welcome Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h2 class="mb-1">👨‍💼 Welcome, System Administrator!</h2>
                                <p class="text-muted mb-0">Monitor and manage your bus ticketing system</p>
                            </div>
                            <div class="col-md-4 text-end">
                                <span class="badge bg-success fs-6">🟢 System Online</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>



<!-- Date Filter Form -->
<form method="get" class="mb-3">
    <label for="selected_date">Select Date:</label>
    <input type="date" id="selected_date" name="selected_date" value="<?php echo htmlspecialchars($_GET['selected_date'] ?? date('Y-m-d')); ?>">
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
</form>



        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                <div class="card admin-stat-card h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2">👥</div>
                        <h3><?php echo $stats['total_users']; ?></h3>
                        <small>Total Users</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-primary text-white h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2">🎫</div>
                        <h3><?php echo $stats['total_passengers']; ?></h3>
                        <small>Passengers</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-success text-white h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2">🚌</div>
                        <h3><?php echo $stats['total_conductors']; ?></h3>
                        <small>Conductors</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-info text-white h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2">🚍</div>
                        <h3><?php echo $stats['total_buses']; ?></h3>
                        <small>Buses</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-warning text-dark h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2">📋</div>
                        <h3><?php echo $stats['total_bookings']; ?></h3>
                        <small>Total Bookings</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                <div class="card bg-danger text-white h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2">💰</div>
                        <h3><?php echo formatCurrency($stats['total_revenue'] ?? 0); ?></h3>
                        <small>Total Revenue</small>
                    </div>
                </div>
            </div>




<!-- 🔥 ADD YOUR NEW CARD HERE -->
    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
        <div class="card bg-secondary text-white h-100">
            <div class="card-body text-center">
                <div class="display-4 mb-2">📅💰</div>
                <h3><?php echo formatCurrency($today_revenue_amount); ?></h3>
                <small>Revenue on <?php echo htmlspecialchars($selected_date); ?></small>
            </div>
        </div>
    </div>








        </div>

        <!-- Recent Bookings -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">📋 Recent Bookings</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_bookings)): ?>
                            <div class="text-center py-4">
                                <div class="display-4 text-muted mb-3">📋</div>
                                <h5>No Bookings Yet</h5>
                                <p class="text-muted">Bookings will appear here once passengers start booking tickets.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Passenger</th>
                                            <th>Route</th>
                                            <th>Bus</th>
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
                                                    <div class="d-flex align-items-center">
                                                        <div class="user-avatar passenger-avatar me-2">
                                                            <?php echo strtoupper(substr($booking['username'], 0, 2)); ?>
                                                        </div>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($booking['username']); ?></strong><br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($booking['mobile_number']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php echo htmlspecialchars($booking['from_location']); ?> → 
                                                    <?php echo htmlspecialchars($booking['to_location']); ?>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($booking['bus_name']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($booking['bus_number']); ?></small>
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
        <!-- Users Section -->
        <div class="row mb-4" id="usersSection">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">🎫 Passengers (<?php echo count($passengers); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($passengers)): ?>
                            <div class="text-center py-4">
                                <div class="display-4 text-muted mb-3">🎫</div>
                                <h5>No Passengers Yet</h5>
                                <p class="text-muted">Passengers will appear here once they register.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>User</th>
                                            <th>Username</th>
                                            <th>Mobile</th>
                                            <th>Registered</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($passengers as $user): ?>
                                            <tr>
                                                <td>#<?php echo $user['id']; ?></td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="user-avatar passenger-avatar me-2">
                                                            <?php echo strtoupper(substr($user['username'], 0, 2)); ?>
                                                        </div>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></strong><br>
                                                            <small class="text-muted">Passenger</small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                                <td><?php echo htmlspecialchars($user['mobile_number']); ?></td>
                                                <td><?php echo formatDate($user['created_at'], 'M d, Y'); ?></td>
                                                <td><span class="badge bg-primary">Active</span></td>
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

        <!-- Conductors Section -->
        <div class="row mb-4" id="conductorsSection">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">🚌 Conductors (<?php echo count($conductors); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($conductors)): ?>
                            <div class="text-center py-4">
                                <div class="display-4 text-muted mb-3">🚌</div>
                                <h5>No Conductors Yet</h5>
                                <p class="text-muted">Conductors will appear here once they register.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Conductor</th>
                                            <th>Username</th>
                                            <th>Mobile</th>
                                            <th>Bus Assigned</th>
                                            <th>Registered</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($conductors as $user): ?>
                                            <tr>
                                                <td>#<?php echo $user['id']; ?></td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="user-avatar conductor-avatar me-2">
                                                            <?php echo strtoupper(substr($user['username'], 0, 2)); ?>
                                                        </div>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></strong><br>
                                                            <small class="text-muted">Conductor</small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                                <td><?php echo htmlspecialchars($user['mobile_number']); ?></td>
                                                <td>
                                                    <?php if ($user['bus_name']): ?>
                                                        <strong><?php echo htmlspecialchars($user['bus_name']); ?></strong><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($user['bus_number']); ?></small>
                                                    <?php else: ?>
                                                        <span class="text-muted">No Bus Assigned</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo formatDate($user['created_at'], 'M d, Y'); ?></td>
                                                <td>
                                                    <?php if ($user['bus_name']): ?>
                                                        <span class="badge bg-success">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning text-dark">Pending</span>
                                                    <?php endif; ?>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add smooth scrolling to navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Add fade-in animation to cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.classList.add('fade-in-up');
                }, index * 100);
            });
        });
    </script>
</body>
</html>