<?php
// This is an enhanced version of seat selection that redirects to payment
// You can use this to replace the existing one or keep both

require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a passenger
requireRole('passenger');

$schedule_id = isset($_GET['schedule_id']) ? intval($_GET['schedule_id']) : 0;
$travel_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

if (!$schedule_id) {
    redirect('search-buses.php', '<div class="alert alert-danger">Invalid schedule selected</div>');
}

$db = new Database();
$conn = $db->getConnection();

// Get schedule and bus information (same as original)
$schedule_query = "SELECT s.*, r.from_location, r.to_location, r.distance,
                          b.bus_id, b.bus_name, b.bus_number, b.no_of_seats
                   FROM schedules s
                   JOIN routes r ON s.route_id = r.route_id
                   JOIN buses b ON r.bus_id = b.bus_id
                   WHERE s.schedule_id = :schedule_id";

$schedule_stmt = $conn->prepare($schedule_query);
$schedule_stmt->bindParam(':schedule_id', $schedule_id);
$schedule_stmt->execute();
$schedule_info = $schedule_stmt->fetch(PDO::FETCH_ASSOC);

if (!$schedule_info) {
    redirect('search-buses.php', '<div class="alert alert-danger">Schedule not found</div>');
}

// Get booked seats for this schedule and date (same as original)
$booked_seats_query = "SELECT DISTINCT sr.seat_number 
                      FROM seat_reservations sr
                      JOIN bookings b ON sr.booking_id = b.booking_id
                      WHERE sr.schedule_id = :schedule_id 
                        AND sr.booking_date = :travel_date 
                        AND b.status = 'confirmed'";

$booked_stmt = $conn->prepare($booked_seats_query);
$booked_stmt->bindParam(':schedule_id', $schedule_id);
$booked_stmt->bindParam(':travel_date', $travel_date);
$booked_stmt->execute();
$booked_seats = $booked_stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Seats - Enhanced Bus Ticketing</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <!-- Same CSS as original seat-selection.php -->
    <style>
        .bus-layout {
            max-width: 400px;
            margin: 0 auto;
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            border: 2px solid #dee2e6;
        }
        
        .driver-section {
            background: #343a40;
            color: white;
            padding: 10px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .seat-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            align-items: center;
        }
        
        .seat {
            width: 45px;
            height: 45px;
            border: 2px solid #28a745;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-weight: bold;
            font-size: 12px;
            transition: all 0.3s ease;
            background: white;
            color: #28a745;
        }
        
        .seat.available:hover {
            background: #28a745;
            color: white;
            transform: scale(1.1);
        }
        
        .seat.selected {
            background: #007bff;
            color: white;
            border-color: #007bff;
            transform: scale(1.05);
        }
        
        .seat.booked {
            background: #dc3545;
            color: white;
            border-color: #dc3545;
            cursor: not-allowed;
            opacity: 0.7;
        }
        
        .aisle {
            width: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-size: 12px;
        }
        
        .seat-legend {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 20px;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
        }
        
        .legend-seat {
            width: 20px;
            height: 20px;
            border-radius: 4px;
        }
        
        .booking-summary {
            position: sticky;
            top: 20px;
        }
        
        @media (max-width: 768px) {
            .seat {
                width: 40px;
                height: 40px;
                font-size: 11px;
            }
            
            .bus-layout {
                padding: 15px;
            }
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">🎫 Passenger Dashboard</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text">
                    Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?>
                </span>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <!-- Trip Information -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h4 class="mb-2">
                                    🛣️ <?php echo htmlspecialchars($schedule_info['from_location']); ?> → 
                                    <?php echo htmlspecialchars($schedule_info['to_location']); ?>
                                </h4>
                                <div class="row">
                                    <div class="col-sm-6 col-lg-3 mb-2">
                                        <small class="text-muted">🚌 Bus</small><br>
                                        <strong><?php echo htmlspecialchars($schedule_info['bus_name']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($schedule_info['bus_number']); ?></small>
                                    </div>
                                    <div class="col-sm-6 col-lg-3 mb-2">
                                        <small class="text-muted">📅 Travel Date</small><br>
                                        <strong><?php echo formatDate($travel_date, 'M d, Y'); ?></strong>
                                    </div>
                                    <div class="col-sm-6 col-lg-3 mb-2">
                                        <small class="text-muted">🕐 Departure Time</small><br>
                                        <strong><?php echo formatTime($schedule_info['departure_time']); ?></strong>
                                    </div>
                                    <div class="col-sm-6 col-lg-3 mb-2">
                                        <small class="text-muted">📏 Distance</small><br>
                                        <strong><?php echo number_format($schedule_info['distance'], 1); ?> KM</strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-end">
                                <a href="search-buses.php" class="btn btn-outline-secondary">
                                    ⬅️ Back to Search
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Seat Selection -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">🪑 Select Your Seats</h5>
                    </div>
                    <div class="card-body">
                        <div class="bus-layout">
                            <!-- Driver Section -->
                            <div class="driver-section">
                                🚗 Driver
                            </div>
                            
                            <!-- Seats Layout (Same as original) -->
                            <div id="seatMap">
                                <?php
                                $total_seats = $schedule_info['no_of_seats'];
                                $seats_per_row = 4; // 2 seats on each side
                                $total_rows = ceil($total_seats / $seats_per_row);
                                
                                for ($row = 1; $row <= $total_rows; $row++) {
                                    echo '<div class="seat-row">';
                                    
                                    // Left side seats
                                    for ($left = 1; $left <= 2; $left++) {
                                        $seat_number = (($row - 1) * $seats_per_row) + $left;
                                        if ($seat_number <= $total_seats) {
                                            $is_booked = in_array($seat_number, $booked_seats);
                                            $seat_class = $is_booked ? 'booked' : 'available';
                                            $onclick = $is_booked ? '' : "onclick='toggleSeat($seat_number)'";
                                            
                                            echo "<div class='seat $seat_class' id='seat-$seat_number' $onclick>$seat_number</div>";
                                        }
                                    }
                                    
                                    // Aisle
                                    echo '<div class="aisle">||</div>';
                                    
                                    // Right side seats
                                    for ($right = 3; $right <= 4; $right++) {
                                        $seat_number = (($row - 1) * $seats_per_row) + $right;
                                        if ($seat_number <= $total_seats) {
                                            $is_booked = in_array($seat_number, $booked_seats);
                                            $seat_class = $is_booked ? 'booked' : 'available';
                                            $onclick = $is_booked ? '' : "onclick='toggleSeat($seat_number)'";
                                            
                                            echo "<div class='seat $seat_class' id='seat-$seat_number' $onclick>$seat_number</div>";
                                        }
                                    }
                                    
                                    echo '</div>';
                                }
                                ?>
                            </div>
                            
                            <!-- Legend -->
                            <div class="seat-legend">
                                <div class="legend-item">
                                    <div class="legend-seat" style="background: white; border: 2px solid #28a745;"></div>
                                    <span>Available</span>
                                </div>
                                <div class="legend-item">
                                    <div class="legend-seat" style="background: #007bff;"></div>
                                    <span>Selected</span>
                                </div>
                                <div class="legend-item">
                                    <div class="legend-seat" style="background: #dc3545;"></div>
                                    <span>Booked</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Booking Summary -->
            <div class="col-lg-4">
                <div class="booking-summary">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">💰 Booking Summary</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <strong>💵 Price per seat:</strong>
                                <span class="float-end"><?php echo formatCurrency($schedule_info['amount']); ?></span>
                            </div>
                            
                            <div class="mb-3">
                                <strong>🪑 Selected seats:</strong>
                                <div id="selectedSeats" class="mt-2">
                                    <span class="text-muted">No seats selected</span>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between">
                                    <span>📊 Number of seats:</span>
                                    <strong id="seatCount">0</strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>💰 Total amount:</span>
                                    <strong id="totalAmount"><?php echo formatCurrency(0); ?></strong>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-success btn-lg" id="proceedPayment" disabled>
                                    💳 Proceed to Payment
                                </button>
                                <button type="button" class="btn btn-outline-secondary" id="clearSelection" disabled>
                                    🗑️ Clear Selection
                                </button>
                            </div>
                            
                            <div class="mt-3">
                                <small class="text-muted">
                                    ℹ️ You can select multiple seats. Maximum 6 seats per booking.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let selectedSeats = [];
        const maxSeats = 6;
        const seatPrice = <?php echo $schedule_info['amount']; ?>;
        
        function toggleSeat(seatNumber) {
            const seat = document.getElementById(`seat-${seatNumber}`);
            
            if (seat.classList.contains('booked')) {
                return; // Can't select booked seats
            }
            
            if (seat.classList.contains('selected')) {
                // Deselect seat
                seat.classList.remove('selected');
                seat.classList.add('available');
                selectedSeats = selectedSeats.filter(s => s !== seatNumber);
            } else {
                // Select seat
                if (selectedSeats.length >= maxSeats) {
                    alert(`❌ You can select maximum ${maxSeats} seats per booking.`);
                    return;
                }
                
                seat.classList.remove('available');
                seat.classList.add('selected');
                selectedSeats.push(seatNumber);
            }
            
            updateBookingSummary();
        }
        
        function updateBookingSummary() {
            const seatCount = selectedSeats.length;
            const totalAmount = seatCount * seatPrice;
            
            // Update seat count and total
            document.getElementById('seatCount').textContent = seatCount;
            document.getElementById('totalAmount').textContent = formatCurrency(totalAmount);
            
            // Update selected seats display
            const selectedSeatsDiv = document.getElementById('selectedSeats');
            if (seatCount === 0) {
                selectedSeatsDiv.innerHTML = '<span class="text-muted">No seats selected</span>';
            } else {
                const seatBadges = selectedSeats.sort((a, b) => a - b).map(seat => 
                    `<span class="badge bg-primary me-1">${seat}</span>`
                ).join('');
                selectedSeatsDiv.innerHTML = seatBadges;
            }
            
            // Enable/disable buttons
            const proceedBtn = document.getElementById('proceedPayment');
            const clearBtn = document.getElementById('clearSelection');
            
            if (seatCount > 0) {
                proceedBtn.disabled = false;
                clearBtn.disabled = false;
            } else {
                proceedBtn.disabled = true;
                clearBtn.disabled = true;
            }
        }
        
        function clearSelection() {
            selectedSeats.forEach(seatNumber => {
                const seat = document.getElementById(`seat-${seatNumber}`);
                seat.classList.remove('selected');
                seat.classList.add('available');
            });
            
            selectedSeats = [];
            updateBookingSummary();
        }
        
        function formatCurrency(amount) {
            return 'Rs. ' + amount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
        
        // Event listeners
        document.getElementById('clearSelection').addEventListener('click', clearSelection);
        
        document.getElementById('proceedPayment').addEventListener('click', function() {
            if (selectedSeats.length === 0) {
                alert('❌ Please select at least one seat.');
                return;
            }
            
            // Create form and submit to payment preparation
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'prepare-payment.php';
            
            // Add form fields
            const fields = {
                'schedule_id': <?php echo $schedule_id; ?>,
                'travel_date': '<?php echo $travel_date; ?>',
                'selected_seats': JSON.stringify(selectedSeats),
                'total_amount': selectedSeats.length * seatPrice
            };
            
            for (const [key, value] of Object.entries(fields)) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = value;
                form.appendChild(input);
            }
            
            document.body.appendChild(form);
            form.submit();
        });
        
        // Initialize
        updateBookingSummary();
        
        // Add animation effects
        document.addEventListener('DOMContentLoaded', function() {
            const seats = document.querySelectorAll('.seat.available');
            seats.forEach((seat, index) => {
                setTimeout(() => {
                    seat.style.opacity = '0';
                    seat.style.opacity = '1';
                    seat.style.transition = 'opacity 0.3s ease';
                }, index * 20);
            });
        });
    </script>
</body>
</html>