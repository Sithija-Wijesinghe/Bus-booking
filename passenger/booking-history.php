<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a passenger
requireRole('passenger');

$db = new Database();
$conn = $db->getConnection();

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_filter = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Build query
$where_conditions = ["b.user_id = :user_id"];
$params = [':user_id' => $_SESSION['user_id']];

if (!empty($status_filter)) {
    $where_conditions[] = "b.status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($date_filter)) {
    $where_conditions[] = "DATE(b.booking_date) >= :date_from";
    $params[':date_from'] = $date_filter;
}

$where_clause = implode(' AND ', $where_conditions);

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total 
               FROM bookings b
               WHERE $where_clause";
$count_stmt = $conn->prepare($count_query);
foreach ($params as $key => $value) {
    $count_stmt->bindValue($key, $value);
}
$count_stmt->execute();
$total_bookings = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_bookings / $per_page);

// Get bookings with details
$bookings_query = "SELECT b.*, r.from_location, r.to_location, r.distance,
                         s.departure_time, s.amount as ticket_price,
                         bus.bus_name, bus.bus_number, bus.no_of_seats
                  FROM bookings b
                  JOIN schedules s ON b.schedule_id = s.schedule_id
                  JOIN routes r ON s.route_id = r.route_id
                  JOIN buses bus ON r.bus_id = bus.bus_id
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
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Bus Ticketing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .qr-container {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
        }
        
        #modalQrCode {
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .download-btn {
            margin-top: 15px;
        }
    </style>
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
                        <a class="nav-link" href="search-buses.php">Search Buses</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="booking-history.php">My Bookings</a>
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
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card stat-card h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2">🎫</div>
                        <h4><?php echo $stats['total_bookings']; ?></h4>
                        <small>Total Bookings</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card bg-success text-white h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2">✅</div>
                        <h4><?php echo $stats['confirmed_bookings']; ?></h4>
                        <small>Confirmed</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card bg-warning text-dark h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2">⏳</div>
                        <h4><?php echo $stats['pending_bookings']; ?></h4>
                        <small>Pending</small>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card bg-info text-white h-100">
                    <div class="card-body text-center">
                        <div class="display-4 mb-2">💰</div>
                        <h4><?php echo formatCurrency($stats['total_spent']); ?></h4>
                        <small>Total Spent</small>
                    </div>
                </div>
            </div>
        </div>

        <?php
        // Display any messages
        $session_message = displayMessage();
        if (!empty($session_message)) {
            echo $session_message;
        }
        ?>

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
                        <label class="form-label">From Date</label>
                        <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($date_filter); ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">Apply Filters</button>
                        <a href="booking-history.php" class="btn btn-outline-secondary">Clear</a>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <a href="search-buses.php" class="btn btn-success w-100">
                            <i class="fas fa-plus"></i> Book New Ticket
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bookings List -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">My Booking History</h5>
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
                                You haven't made any bookings yet. Start your journey by booking your first ticket!
                            <?php endif; ?>
                        </p>
                        <a href="search-buses.php" class="btn btn-primary">Book Your First Ticket</a>
                    </div>
                <?php else: ?>
                    <!-- Mobile-friendly card layout for smaller screens -->
                    <div class="d-md-none">
                        <?php foreach ($bookings as $booking): ?>
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h6 class="mb-0">
                                            <?php echo htmlspecialchars($booking['from_location']); ?> →
                                            <?php echo htmlspecialchars($booking['to_location']); ?>
                                        </h6>
                                        <?php echo getStatusBadge($booking['status']); ?>
                                    </div>

                                    <div class="row text-muted small mb-2">
                                        <div class="col-6">
                                            <strong>Booking ID:</strong> #<?php echo $booking['booking_id']; ?>
                                        </div>
                                        <div class="col-6">
                                            <strong>Bus:</strong> <?php echo htmlspecialchars($booking['bus_number']); ?>
                                        </div>
                                    </div>

                                    <div class="row text-muted small mb-2">
                                        <div class="col-6">
                                            <strong>Date:</strong> <?php echo formatDate($booking['booking_date'], 'M d, Y'); ?>
                                        </div>
                                        <div class="col-6">
                                            <strong>Time:</strong> <?php echo formatTime($booking['departure_time']); ?>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong>Seats:</strong>
                                            <?php
                                            $seats = json_decode($booking['seat_numbers'], true);
                                            foreach ($seats as $seat) {
                                                echo '<span class="badge bg-primary ms-1">' . $seat . '</span>';
                                            }
                                            ?>
                                        </div>
                                        <div>
                                            <strong class="text-success"><?php echo formatCurrency($booking['total_amount']); ?></strong>
                                        </div>
                                    </div>

                                    <div class="mt-2">
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewTicket(<?php echo htmlspecialchars(json_encode($booking)); ?>)">
                                            📱 View QR Ticket
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Desktop table layout -->
                    <div class="d-none d-md-block">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Booking ID</th>
                                        <th>Route</th>
                                        <th>Bus Details</th>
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
                                            <td><strong>#<?php echo $booking['booking_id']; ?></strong></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($booking['from_location']); ?></strong><br>
                                                <small class="text-muted">to <?php echo htmlspecialchars($booking['to_location']); ?></small>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($booking['bus_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($booking['bus_number']); ?></small>
                                            </td>
                                            <td><?php echo formatDate($booking['booking_date'], 'M d, Y'); ?></td>
                                            <td><?php echo formatTime($booking['departure_time']); ?></td>
                                            <td>
                                                <?php
                                                $seats = json_decode($booking['seat_numbers'], true);
                                                foreach ($seats as $seat) {
                                                    echo '<span class="badge bg-primary me-1">' . $seat . '</span>';
                                                }
                                                ?>
                                            </td>
                                            <td><strong class="text-success"><?php echo formatCurrency($booking['total_amount']); ?></strong></td>
                                            <td><?php echo getStatusBadge($booking['status']); ?></td>
                                            <td>
                                                <?php echo formatDate($booking['created_at'], 'M d, Y'); ?><br>
                                                <small class="text-muted"><?php echo formatTime($booking['created_at'], 'h:i A'); ?></small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-primary" onclick="viewTicket(<?php echo htmlspecialchars(json_encode($booking)); ?>)">
                                                        📱 QR Ticket
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="d-flex justify-content-center mt-4">
                            <?php echo createPagination($page, $total_pages, 'booking-history.php'); ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Ticket View Modal -->
    <div class="modal fade" id="ticketModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">🎫 Digital Ticket</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="ticketContent">
                        <!-- Ticket content will be loaded here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Load QR Code Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentQrCode = null;
        let currentBookingData = null;

        function viewTicket(booking) {
            currentBookingData = booking;
            
            // Create enhanced QR data
            const qrData = {
                passenger: '<?php echo $_SESSION['full_name'] ?? $_SESSION['username']; ?>',
                seats: JSON.parse(booking.seat_numbers),
                amount: booking.total_amount
            };

            const modalContent = `
                <div class="text-center mb-4">
                    <h4 class="text-primary">${booking.from_location} → ${booking.to_location}</h4>
                    <p class="text-muted">Booking Reference: <strong>#${booking.booking_id}</strong></p>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <strong>👤 Passenger:</strong> <?php echo $_SESSION['full_name'] ?? $_SESSION['username']; ?>
                        </div>
                        <div class="mb-3">
                            <strong>📱 Mobile:</strong> <?php echo $_SESSION['mobile_number']; ?>
                        </div>
                        <div class="mb-3">
                            <strong>🚌 Bus:</strong> ${booking.bus_name} (${booking.bus_number})
                        </div>
                        <div class="mb-3">
                            <strong>📅 Travel Date:</strong> ${new Date(booking.booking_date).toLocaleDateString()}
                        </div>
                        <div class="mb-3">
                            <strong>🕐 Departure Time:</strong> ${booking.departure_time}
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <strong>🪑 Seat Numbers:</strong><br>
                            ${JSON.parse(booking.seat_numbers).map(seat => `<span class="badge bg-primary me-1">${seat}</span>`).join('')}
                        </div>
                        <div class="mb-3">
                            <strong>💰 Total Amount:</strong> <span class="h5 text-success">Rs. ${parseFloat(booking.total_amount).toFixed(2)}</span>
                        </div>
                        <div class="mb-3">
                            <strong>📊 Status:</strong> ${getStatusBadge(booking.status)}
                        </div>
                        <div class="mb-3">
                            <strong>📅 Booked On:</strong> ${new Date(booking.created_at).toLocaleDateString()}
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-4 p-4 bg-light rounded">
                    <h6 class="mb-3">📱 Scan QR Code for Verification</h6>
                    <div class="qr-container">
                        <div id="modalQrCode" class="mb-3"></div>
                        <button class="btn btn-success download-btn" onclick="downloadQRCode()">
                            📥 Download QR Code
                        </button>
                    </div>
                    <p class="text-muted mt-2 mb-0">
                        <small>This QR code contains all passenger and booking details for conductor verification</small>
                    </p>
                </div>
                
                <div class="alert alert-info">
                    <h6>📋 Important Instructions:</h6>
                    <ul class="mb-0 small">
                        <li>🕐 Arrive 15 minutes before departure</li>
                        <li>🆔 Carry valid photo ID</li>
                        <li>📱 Show this QR code to conductor</li>
                        <li>🎫 Keep ticket until destination</li>
                    </ul>
                </div>
            `;

            document.getElementById('ticketContent').innerHTML = modalContent;

            // Clear previous QR code
            if (currentQrCode) {
                document.getElementById('modalQrCode').innerHTML = '';
            }

            // Generate QR code
            currentQrCode = new QRCode(document.getElementById('modalQrCode'), {
                text: JSON.stringify(qrData),
                width: 200,
                height: 200,
                colorDark: '#000000',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.H
            });

            const modal = new bootstrap.Modal(document.getElementById('ticketModal'));
            modal.show();
        }

        function downloadQRCode() {
            if (!currentQrCode || !currentBookingData) {
                alert('QR Code not generated yet!');
                return;
            }

            try {
                // Get the QR code canvas
                const qrCanvas = document.querySelector('#modalQrCode canvas');
                if (!qrCanvas) {
                    alert('QR Code canvas not found!');
                    return;
                }

                // Download the QR code directly
                const link = document.createElement('a');
                link.download = `ticket-qr-${currentBookingData.booking_id}.png`;
                link.href = qrCanvas.toDataURL('image/png');
                link.click();
                
            } catch (error) {
                console.error('Error downloading QR code:', error);
                alert('Error downloading QR code. Please try again.');
            }
        }

        function getStatusBadge(status) {
            switch (status) {
                case 'confirmed':
                    return '<span class="badge bg-success">Confirmed</span>';
                case 'pending':
                    return '<span class="badge bg-warning text-dark">Pending</span>';
                case 'cancelled':
                    return '<span class="badge bg-danger">Cancelled</span>';
                default:
                    return '<span class="badge bg-secondary">' + status + '</span>';
            }
        }
    </script>
</body>

</html>