<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a conductor
requireRole('conductor');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php', '<div class="alert alert-danger">Invalid request method</div>');
}

$db = new Database();
$conn = $db->getConnection();

$bus_name = sanitizeInput($_POST['bus_name']);
$bus_number = sanitizeInput($_POST['bus_number']);
$no_of_seats = intval($_POST['no_of_seats']);

if (empty($bus_name) || empty($bus_number) || $no_of_seats < 1) {
    redirect('dashboard.php', '<div class="alert alert-danger">All fields are required and seats must be greater than 0</div>');
}

try {
    // Check if bus number is already taken by another bus
    $check_query = "SELECT bus_id FROM buses WHERE bus_number = :bus_number AND bus_id != :bus_id";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bindParam(':bus_number', $bus_number);
    $check_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() > 0) {
        redirect('dashboard.php', '<div class="alert alert-danger">Bus number already exists. Please choose a different number.</div>');
    }
    
    // Update bus details
    $update_query = "UPDATE buses SET bus_name = :bus_name, bus_number = :bus_number, no_of_seats = :no_of_seats 
                    WHERE bus_id = :bus_id";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bindParam(':bus_name', $bus_name);
    $update_stmt->bindParam(':bus_number', $bus_number);
    $update_stmt->bindParam(':no_of_seats', $no_of_seats);
    $update_stmt->bindParam(':bus_id', $_SESSION['bus_id']);
    
    if ($update_stmt->execute()) {
        // Update session data
        $_SESSION['bus_name'] = $bus_name;
        $_SESSION['bus_number'] = $bus_number;
        
        redirect('dashboard.php', '<div class="alert alert-success">Bus details updated successfully!</div>');
    } else {
        redirect('dashboard.php', '<div class="alert alert-danger">Failed to update bus details</div>');
    }
    
} catch (PDOException $e) {
    redirect('dashboard.php', '<div class="alert alert-danger">Database error: ' . $e->getMessage() . '</div>');
}
?>