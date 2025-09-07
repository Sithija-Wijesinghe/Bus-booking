<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a passenger
requireRole('passenger');

// Check if payment was successful
if (!isset($_SESSION['payment_success']) || $_SESSION['payment_success'] !== true) {
    redirect('search-buses.php', '<div class="alert alert-danger">Payment not completed</div>');
}

// Check if payment data exists
if (!isset($_SESSION['payment_data'])) {
    redirect('search-buses.php', '<div class="alert alert-danger">No booking data found</div>');
}

$payment_data = $_SESSION['payment_data'];
$schedule_id = $payment_data['schedule_id'];
$travel_date = $payment_data['travel_date'];
$selected_seats = $payment_data['selected_seats'];
$total_amount = $payment_data['total_amount'];

$db = new Database();
$conn = $db->getConnection();

try {
    // Begin transaction
    $conn->beginTransaction();
    
    // Verify schedule exists and get schedule info
    $schedule_query = "SELECT s.*, r.from_location, r.to_location, b.bus_name, b.bus_number, b.no_of_seats
                      FROM schedules s
                      JOIN routes r ON s.route_id = r.route_id
                      JOIN buses b ON r.bus_id = b.bus_id
                      WHERE s.schedule_id = :schedule_id";
    
    $schedule_stmt = $conn->prepare($schedule_query);
    $schedule_stmt->bindParam(':schedule_id', $schedule_id);
    $schedule_stmt->execute();
    $schedule_info = $schedule_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$schedule_info) {
        throw new Exception('Schedule not found');
    }
    
    // Final check for seat availability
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
        throw new Exception('Some selected seats are no longer available: ' . implode(', ', $already_booked));
    }
    
    // Generate booking reference and QR data
    $booking_reference = generateBookingReference();
    
    // Enhanced QR code data with user details
    $qr_data = [
        'booking_reference' => $booking_reference,
        'passenger_name' => $_SESSION['full_name'] ?? $_SESSION['username'],
        'passenger_mobile' => $_SESSION['mobile_number'],
        'route' => $schedule_info['from_location'] . ' → ' . $schedule_info['to_location'],
        'bus_name' => $schedule_info['bus_name'],
        'bus_number' => $schedule_info['bus_number'],
        'travel_date' => $travel_date,
        'departure_time' => $schedule_info['departure_time'],
        'seats' => $selected_seats,
        'total_amount' => $total_amount,
        'booking_time' => date('Y-m-d H:i:s'),
        'status' => 'confirmed',
        'payment_status' => 'paid'
    ];
    
    $qr_code_data = json_encode($qr_data);
    
    // Create booking record
    $booking_query = "INSERT INTO bookings (user_id, schedule_id, seat_numbers, total_amount, booking_date, status, qr_code) 
                     VALUES (:user_id, :schedule_id, :seat_numbers, :total_amount, :booking_date, 'confirmed', :qr_code)";
    
    $booking_stmt = $conn->prepare($booking_query);
    $booking_stmt->bindParam(':user_id', $_SESSION['user_id']);
    $booking_stmt->bindParam(':schedule_id', $schedule_id);
    $booking_stmt->bindValue(':seat_numbers', json_encode($selected_seats));
    $booking_stmt->bindParam(':total_amount', $total_amount);
    $booking_stmt->bindParam(':booking_date', $travel_date);
    $booking_stmt->bindParam(':qr_code', $qr_code_data);
    $booking_stmt->execute();
    
    $booking_id = $conn->lastInsertId();
    
    // Create seat reservations
    $reservation_query = "INSERT INTO seat_reservations (schedule_id, booking_date, seat_number, booking_id) 
                         VALUES (:schedule_id, :booking_date, :seat_number, :booking_id)";
    $reservation_stmt = $conn->prepare($reservation_query);
    
    foreach ($selected_seats as $seat_number) {
        $reservation_stmt->bindParam(':schedule_id', $schedule_id);
        $reservation_stmt->bindParam(':booking_date', $travel_date);
        $reservation_stmt->bindParam(':seat_number', $seat_number);
        $reservation_stmt->bindParam(':booking_id', $booking_id);
        $reservation_stmt->execute();
    }
    
    // Commit transaction
    $conn->commit();
    
    // Store booking info in session for confirmation page
    $_SESSION['booking_success'] = [
        'booking_id' => $booking_id,
        'booking_reference' => $booking_reference,
        'route' => $schedule_info['from_location'] . ' → ' . $schedule_info['to_location'],
        'bus_name' => $schedule_info['bus_name'],
        'bus_number' => $schedule_info['bus_number'],
        'travel_date' => $travel_date,
        'departure_time' => $schedule_info['departure_time'],
        'seats' => $selected_seats,
        'total_amount' => $total_amount,
        'qr_data' => $qr_data,
        'passenger_name' => $_SESSION['full_name'] ?? $_SESSION['username'],
        'passenger_mobile' => $_SESSION['mobile_number']
    ];
    
    // Clear payment session data
    unset($_SESSION['payment_data']);
    unset($_SESSION['payment_success']);
    
    // Redirect to confirmation page
    redirect('booking-confirmation-new.php', '');
    
} catch (Exception $e) {
    // Rollback transaction
    if ($conn->inTransaction()) {
        $conn->rollback();
    }
    
    // Clear payment session data
    unset($_SESSION['payment_data']);
    unset($_SESSION['payment_success']);
    
    // Redirect back to search with error
    redirect('search-buses.php', 
             '<div class="alert alert-danger">Booking failed: ' . $e->getMessage() . '</div>');
}
?>