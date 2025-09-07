<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a passenger
requireRole('passenger');

$db = new Database();
$conn = $db->getConnection();

// Get user's booking statistics
$stats_query = "SELECT 
                    COUNT(*) as total_bookings,
                    COUNT(CASE WHEN status = 'confirmed' THEN 1 END) as confirmed_bookings,
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_bookings,
                    COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_bookings,
                    SUM(CASE WHEN status = 'confirmed' THEN total_amount ELSE 0 END) as total_spent
               FROM bookings 
               WHERE user_id = :user_id";
$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bindParam(':user_id', $_SESSION['user_id']);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get recent bookings
$recent_query = "SELECT b.*, r.from_location, r.to_location, s.departure_time, 
                        bus.bus_name, bus.bus_number
                FROM bookings b
                JOIN schedules s ON b.schedule_id = s.schedule_id
                JOIN routes r ON s.route_id = r.route_id
                JOIN buses bus ON r.bus_id = bus.bus_id
                WHERE b.user_id = :user_id
                ORDER BY b.created_at DESC
                LIMIT 5";
$recent_stmt = $conn->prepare($recent_query);
$recent_stmt->bindParam(':user_id', $_SESSION['user_id']);
$recent_stmt->execute();
$recent_bookings = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get popular routes for quick booking
$popular_query = "SELECT r.from_location, r.to_location, COUNT(*) as booking_count,
                         MIN(s.amount) as min_price
                 FROM routes r
                 JOIN schedules s ON r.route_id = s.route_id
                 JOIN bookings b ON s.schedule_id = b.schedule_id
                 WHERE b.status = 'confirmed'
                 GROUP BY r.from_location, r.to_location
                 ORDER BY booking_count DESC
                 LIMIT 6";
$popular_stmt = $conn->prepare($popular_query);
$popular_stmt->execute();
$popular_routes = $popular_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger Dashboard - Bus Ticketing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">🎫 Passenger Dashboard</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="search-buses.php">Search Buses</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="booking-history.php">My Bookings</a>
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

        <!-- Welcome Section -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h2 class="mb-1">Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>! 👋</h2>
                                <p class="text-muted mb-0">Ready to book your next journey? Search for buses and book your tickets easily.</p>
                            </div>
                            <div class="col-md-4 text-end">
                                <a href="search-buses.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-search"></i> Book New Ticket
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Search Section -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">🚌 Quick Bus Search</h5>
                    </div>
                    <div class="card-body">
                        <form action="search-buses.php" method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">From</label>
                                <input type="text" class="form-control" name="from" placeholder="Departure city" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">To</label>
                                <input type="text" class="form-control" name="to" placeholder="Destination city" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Travel Date</label>
                                <input type="date" class="form-control" name="date" 
                                       value="<?php echo date('Y-m-d'); ?>" min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">Search Buses</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card stat-card h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2">🎫</div>
                        <h3><?php echo $stats['total_bookings']; ?></h3>
                        <p class="mb-0">Total Bookings</p>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card bg-success text-white h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2">✅</div>
                        <h3><?php echo $stats['confirmed_bookings']; ?></h3>
                        <p class="mb-0">Confirmed Trips</p>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card bg-warning text-dark h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2">⏳</div>
                        <h3><?php echo $stats['pending_bookings']; ?></h3>
                        <p class="mb-0">Pending Bookings</p>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card bg-info text-white h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2">💰</div>
                        <h3><?php echo formatCurrency($stats['total_spent']); ?></h3>
                        <p class="mb-0">Total Spent</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Recent Bookings -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Recent Bookings</h5>
                        <a href="booking-history.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_bookings)): ?>
                            <div class="text-center py-4">
                                <div class="display-1 text-muted mb-3">🎫</div>
                                <h5>No Bookings Yet</h5>
                                <p class="text-muted">Start your journey by booking your first ticket!</p>
                                <a href="search-buses.php" class="btn btn-primary">Book Your First Ticket</a>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($recent_bookings as $booking): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <div>
                                                <h6 class="mb-1">
                                                    <?php echo htmlspecialchars($booking['from_location']); ?> → 
                                                    <?php echo htmlspecialchars($booking['to_location']); ?>
                                                </h6>
                                                <p class="mb-1">
                                                    <strong><?php echo htmlspecialchars($booking['bus_name']); ?></strong> 
                                                    (<?php echo htmlspecialchars($booking['bus_number']); ?>)
                                                </p>
                                                <small class="text-muted">
                                                    Travel Date: <?php echo formatDate($booking['booking_date'], 'M d, Y'); ?> | 
                                                    Departure: <?php echo formatTime($booking['departure_time']); ?>
                                                </small>
                                            </div>
                                            <div class="text-end">
                                                <?php echo getStatusBadge($booking['status']); ?>
                                                <br>
                                                <strong><?php echo formatCurrency($booking['total_amount']); ?></strong>
                                            </div>
                                        </div>
                                        <div class="mt-2">
                                            <small class="text-muted">
                                                Seats: 
                                                <?php 
                                                $seats = json_decode($booking['seat_numbers'], true);
                                                echo implode(', ', $seats);
                                                ?>
                                            </small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Popular Routes -->
            <div class="col-lg-4 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Popular Routes</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($popular_routes)): ?>
                            <div class="text-center py-4">
                                <div class="h2 text-muted mb-3">🚌</div>
                                <p class="text-muted">No popular routes yet. Be the first to book!</p>
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($popular_routes as $route): ?>
                                    <div class="list-group-item px-0">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1">
                                                    <?php echo htmlspecialchars($route['from_location']); ?> → 
                                                    <?php echo htmlspecialchars($route['to_location']); ?>
                                                </h6>
                                                <small class="text-muted">
                                                    <?php echo $route['booking_count']; ?> bookings | 
                                                    From <?php echo formatCurrency($route['min_price']); ?>
                                                </small>
                                            </div>
                                            <div>
                                                <a href="search-buses.php?from=<?php echo urlencode($route['from_location']); ?>&to=<?php echo urlencode($route['to_location']); ?>&date=<?php echo date('Y-m-d'); ?>" 
                                                   class="btn btn-sm btn-outline-primary">Book</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Features Section -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Why Choose Our Bus Booking Service?</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="text-center">
                                    <div class="display-4 text-primary mb-2">🎫</div>
                                    <h6>Easy Booking</h6>
                                    <p class="text-muted small">Simple seat selection with real-time availability</p>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="text-center">
                                    <div class="display-4 text-success mb-2">📱</div>
                                    <h6>Digital Tickets</h6>
                                    <p class="text-muted small">QR code tickets for easy verification</p>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="text-center">
                                    <div class="display-4 text-info mb-2">🔄</div>
                                    <h6>Real-time Updates</h6>
                                    <p class="text-muted small">Live seat availability and booking confirmations</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set minimum date to today
        document.addEventListener('DOMContentLoaded', function() {
            const dateInput = document.querySelector('input[name="date"]');
            const today = new Date().toISOString().split('T')[0];
            dateInput.setAttribute('min', today);
            
            // Add fade-in animation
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