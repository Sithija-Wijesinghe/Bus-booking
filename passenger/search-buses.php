<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a passenger
requireRole('passenger');

$db = new Database();
$conn = $db->getConnection();

$from = isset($_GET['from']) ? sanitizeInput($_GET['from']) : '';
$to = isset($_GET['to']) ? sanitizeInput($_GET['to']) : '';
$travel_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

$search_results = [];
$search_performed = false;

if (!empty($from) && !empty($to) && !empty($travel_date)) {
    $search_performed = true;
    
    // Search for available buses
    $search_query = "SELECT r.route_id, r.from_location, r.to_location, r.distance,
                           s.schedule_id, s.departure_time, s.amount,
                           b.bus_id, b.bus_name, b.bus_number, b.no_of_seats,
                           COUNT(DISTINCT sr.seat_number) as booked_seats
                    FROM routes r
                    JOIN schedules s ON r.route_id = s.route_id
                    JOIN buses b ON r.bus_id = b.bus_id
                    LEFT JOIN seat_reservations sr ON s.schedule_id = sr.schedule_id 
                                                   AND sr.booking_date = :travel_date
                    LEFT JOIN bookings bk ON sr.booking_id = bk.booking_id 
                                          AND bk.status = 'confirmed'
                    WHERE LOWER(r.from_location) LIKE LOWER(:from)
                      AND LOWER(r.to_location) LIKE LOWER(:to)
                    GROUP BY s.schedule_id
                    ORDER BY s.departure_time ASC";
    
    $search_stmt = $conn->prepare($search_query);
    $search_stmt->bindValue(':from', "%$from%");
    $search_stmt->bindValue(':to', "%$to%");
    $search_stmt->bindParam(':travel_date', $travel_date);
    $search_stmt->execute();
    $search_results = $search_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get popular destinations for suggestions
$popular_destinations_query = "SELECT DISTINCT from_location, to_location 
                              FROM routes 
                              ORDER BY from_location, to_location";
$dest_stmt = $conn->prepare($popular_destinations_query);
$dest_stmt->execute();
$destinations = $dest_stmt->fetchAll(PDO::FETCH_ASSOC);

// Group destinations by from_location
$destinations_grouped = [];
foreach ($destinations as $dest) {
    $destinations_grouped[$dest['from_location']][] = $dest['to_location'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Buses - Bus Ticketing System</title>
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
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="search-buses.php">Search Buses</a>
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
        <!-- Search Form -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">🔍 Search Buses</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">From</label>
                                <input type="text" class="form-control" name="from" 
                                       value="<?php echo htmlspecialchars($from); ?>" 
                                       placeholder="Departure city" list="from-cities" required>
                                <datalist id="from-cities">
                                    <?php foreach (array_keys($destinations_grouped) as $city): ?>
                                        <option value="<?php echo htmlspecialchars($city); ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">To</label>
                                <input type="text" class="form-control" name="to" 
                                       value="<?php echo htmlspecialchars($to); ?>" 
                                       placeholder="Destination city" list="to-cities" required>
                                <datalist id="to-cities">
                                    <?php 
                                    $all_destinations = [];
                                    foreach ($destinations_grouped as $destinations_list) {
                                        $all_destinations = array_merge($all_destinations, $destinations_list);
                                    }
                                    $all_destinations = array_unique($all_destinations);
                                    foreach ($all_destinations as $city): 
                                    ?>
                                        <option value="<?php echo htmlspecialchars($city); ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Travel Date</label>
                                <input type="date" class="form-control" name="date" 
                                       value="<?php echo htmlspecialchars($travel_date); ?>" 
                                       min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-search"></i> Search Buses
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($search_performed): ?>
            <!-- Search Results -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                Search Results: <?php echo htmlspecialchars($from); ?> → <?php echo htmlspecialchars($to); ?>
                            </h5>
                            <span class="badge bg-primary"><?php echo count($search_results); ?> buses found</span>
                        </div>
                        <div class="card-body">
                            <?php if (empty($search_results)): ?>
                                <div class="text-center py-5">
                                    <div class="display-1 text-muted mb-3">🚌</div>
                                    <h4>No Buses Found</h4>
                                    <p class="text-muted">
                                        Sorry, no buses are available for the selected route and date.<br>
                                        Try searching for different cities or dates.
                                    </p>
                                    <div class="mt-3">
                                        <button type="button" class="btn btn-outline-primary" onclick="clearSearch()">
                                            Clear Search
                                        </button>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i>
                                    <strong>Travel Date:</strong> <?php echo formatDate($travel_date, 'l, F d, Y'); ?>
                                </div>
                                
                                <div class="row">
                                    <?php foreach ($search_results as $bus): ?>
                                        <div class="col-lg-6 col-xl-4 mb-4">
                                            <div class="card h-100 bus-card">
                                                <div class="card-header bg-light">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <h6 class="mb-0">
                                                            <strong><?php echo htmlspecialchars($bus['bus_name']); ?></strong>
                                                        </h6>
                                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($bus['bus_number']); ?></span>
                                                    </div>
                                                </div>
                                                <div class="card-body">
                                                    <div class="row mb-3">
                                                        <div class="col-12">
                                                            <div class="d-flex justify-content-between align-items-center">
                                                                <div>
                                                                    <strong><?php echo htmlspecialchars($bus['from_location']); ?></strong>
                                                                </div>
                                                                <div class="text-muted">
                                                                    <i class="fas fa-arrow-right"></i>
                                                                </div>
                                                                <div>
                                                                    <strong><?php echo htmlspecialchars($bus['to_location']); ?></strong>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-3">
                                                        <div class="col-6">
                                                            <small class="text-muted">Departure Time</small><br>
                                                            <strong class="text-primary"><?php echo formatTime($bus['departure_time']); ?></strong>
                                                        </div>
                                                        <div class="col-6">
                                                            <small class="text-muted">Distance</small><br>
                                                            <strong><?php echo number_format($bus['distance'], 1); ?> KM</strong>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mb-3">
                                                        <div class="col-6">
                                                            <small class="text-muted">Total Seats</small><br>
                                                            <strong><?php echo $bus['no_of_seats']; ?> seats</strong>
                                                        </div>
                                                        <div class="col-6">
                                                            <small class="text-muted">Available Seats</small><br>
                                                            <?php 
                                                            $available_seats = $bus['no_of_seats'] - $bus['booked_seats'];
                                                            $seat_class = $available_seats > 10 ? 'text-success' : ($available_seats > 0 ? 'text-warning' : 'text-danger');
                                                            ?>
                                                            <strong class="<?php echo $seat_class; ?>">
                                                                <?php echo $available_seats; ?> available
                                                            </strong>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div>
                                                            <small class="text-muted">Price per seat</small><br>
                                                            <h5 class="text-success mb-0"><?php echo formatCurrency($bus['amount']); ?></h5>
                                                        </div>
                                                        <div>
                                                            <?php if ($available_seats > 0): ?>
                                                                <a href="seat-selection.php?schedule_id=<?php echo $bus['schedule_id']; ?>&date=<?php echo urlencode($travel_date); ?>" 
                                                                   class="btn btn-primary">
                                                                    Select Seats
                                                                </a>
                                                            <?php else: ?>
                                                                <button class="btn btn-secondary" disabled>
                                                                    Fully Booked
                                                                </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <?php if ($available_seats <= 5 && $available_seats > 0): ?>
                                                    <div class="card-footer bg-warning text-dark">
                                                        <small><i class="fas fa-exclamation-triangle"></i> Only <?php echo $available_seats; ?> seats left!</small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Popular Routes Section -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Popular Routes</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php 
                                $popular_routes_display = array_slice($destinations, 0, 8);
                                foreach ($popular_routes_display as $route): 
                                ?>
                                    <div class="col-md-6 col-lg-3 mb-3">
                                        <div class="card dashboard-card h-100">
                                            <div class="card-body text-center">
                                                <h6 class="mb-2">
                                                    <?php echo htmlspecialchars($route['from_location']); ?>
                                                </h6>
                                                <div class="text-muted mb-2">
                                                    <i class="fas fa-arrow-down"></i>
                                                </div>
                                                <h6 class="mb-3">
                                                    <?php echo htmlspecialchars($route['to_location']); ?>
                                                </h6>
                                                <a href="?from=<?php echo urlencode($route['from_location']); ?>&to=<?php echo urlencode($route['to_location']); ?>&date=<?php echo date('Y-m-d'); ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    Search Buses
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function clearSearch() {
            window.location.href = 'search-buses.php';
        }

        // Add hover effects to bus cards
        document.addEventListener('DOMContentLoaded', function() {
            const busCards = document.querySelectorAll('.bus-card');
            busCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                    this.style.boxShadow = '0 8px 25px rgba(0,0,0,0.15)';
                    this.style.transition = 'all 0.3s ease';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = '0 2px 10px rgba(0,0,0,0.1)';
                });
            });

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