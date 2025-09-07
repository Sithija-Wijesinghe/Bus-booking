<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a passenger
requireRole('passenger');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('search-buses.php', '<div class="alert alert-danger">Invalid request method</div>');
}

$db = new Database();
$conn = $db->getConnection();

// Get form data
$schedule_id = intval($_POST['schedule_id']);
$travel_date = $_POST['travel_date'];
$selected_seats = json_decode($_POST['selected_seats'], true);
$total_amount = floatval($_POST['total_amount']);

// Validation
if (!$schedule_id || !$travel_date || !$selected_seats || !$total_amount) {
    redirect('search-buses.php', '<div class="alert alert-danger">Invalid booking data</div>');
}

if (count($selected_seats) > 6) {
    redirect("seat-selection.php?schedule_id=$schedule_id&date=$travel_date", 
             '<div class="alert alert-danger">Maximum 6 seats allowed per booking</div>');
}

try {
    // Get schedule and bus information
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
    
    // Verify travel date is not in the past
    if (strtotime($travel_date) < strtotime(date('Y-m-d'))) {
        redirect("seat-selection.php?schedule_id=$schedule_id&date=$travel_date", 
                 '<div class="alert alert-danger">Cannot book for past dates</div>');
    }
    
    // Verify total amount calculation
    $expected_amount = count($selected_seats) * $schedule_info['amount'];
    if (abs($total_amount - $expected_amount) > 0.01) {
        redirect("seat-selection.php?schedule_id=$schedule_id&date=$travel_date", 
                 '<div class="alert alert-danger">Invalid total amount calculation</div>');
    }
    
    // Check if any selected seats are already booked
    $placeholders = implode(',', array_fill(0, count($selected_seats), '?'));
    $seat_check_query = "SELECT DISTINCT sr.seat_number 
                        FROM seat_reservations sr
                        JOIN bookings b ON sr.booking_id = b.booking_id
                        WHERE sr.schedule_id = ? 
                          AND sr.booking_date = ? 
                          AND b.status = 'confirmed'
                          AND sr.seat_number IN ($placeholders)";
    
    $seat_check_stmt = $conn->prepare($seat_check_query);
    $params = array_merge([$schedule_id, $travel_date], $selected_seats);
    $seat_check_stmt->execute($params);
    $already_booked = $seat_check_stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!empty($already_booked)) {
        redirect("seat-selection.php?schedule_id=$schedule_id&date=$travel_date", 
                 '<div class="alert alert-danger">Some selected seats are no longer available: ' . implode(', ', $already_booked) . '</div>');
    }
    
    // Store payment data in session
    $_SESSION['payment_data'] = [
        'schedule_id' => $schedule_id,
        'travel_date' => $travel_date,
        'selected_seats' => $selected_seats,
        'seats' => $selected_seats, // Alias for compatibility
        'total_amount' => $total_amount,
        'route' => $schedule_info['from_location'] . ' → ' . $schedule_info['to_location'],
        'bus_name' => $schedule_info['bus_name'],
        'bus_number' => $schedule_info['bus_number'],
        'departure_time' => $schedule_info['departure_time'],
        'seat_price' => $schedule_info['amount']
    ];
    
    // Redirect to payment page
    redirect('payment.php', '');
    
} catch (Exception $e) {
    redirect("seat-selection.php?schedule_id=$schedule_id&date=$travel_date", 
             '<div class="alert alert-danger">Booking preparation failed: ' . $e->getMessage() . '</div>');
}
?>