<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Handle GET request for bus search
        $from = isset($_GET['from']) ? sanitizeInput($_GET['from']) : '';
        $to = isset($_GET['to']) ? sanitizeInput($_GET['to']) : '';
        $date = isset($_GET['date']) ? $_GET['date'] : '';
        
        if (empty($from) || empty($to) || empty($date)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Missing required parameters: from, to, date'
            ]);
            exit();
        }
        
        // Search for buses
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
        $search_stmt->bindParam(':travel_date', $date);
        $search_stmt->execute();
        $results = $search_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format results
        $formatted_results = [];
        foreach ($results as $bus) {
            $available_seats = $bus['no_of_seats'] - $bus['booked_seats'];
            $formatted_results[] = [
                'schedule_id' => $bus['schedule_id'],
                'route' => [
                    'from' => $bus['from_location'],
                    'to' => $bus['to_location'],
                    'distance' => floatval($bus['distance'])
                ],
                'bus' => [
                    'id' => $bus['bus_id'],
                    'name' => $bus['bus_name'],
                    'number' => $bus['bus_number'],
                    'total_seats' => intval($bus['no_of_seats'])
                ],
                'schedule' => [
                    'departure_time' => $bus['departure_time'],
                    'price' => floatval($bus['amount'])
                ],
                'availability' => [
                    'available_seats' => $available_seats,
                    'booked_seats' => intval($bus['booked_seats'])
                ]
            ];
        }
        
        echo json_encode([
            'success' => true,
            'data' => $formatted_results,
            'total_results' => count($formatted_results)
        ]);
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Handle POST request for getting seat availability
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['schedule_id']) || !isset($input['date'])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Missing required parameters: schedule_id, date'
            ]);
            exit();
        }
        
        $schedule_id = intval($input['schedule_id']);
        $travel_date = $input['date'];
        
        // Get bus info
        $bus_query = "SELECT b.no_of_seats 
                     FROM schedules s
                     JOIN routes r ON s.route_id = r.route_id
                     JOIN buses b ON r.bus_id = b.bus_id
                     WHERE s.schedule_id = :schedule_id";
        
        $bus_stmt = $conn->prepare($bus_query);
        $bus_stmt->bindParam(':schedule_id', $schedule_id);
        $bus_stmt->execute();
        $bus_info = $bus_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$bus_info) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Schedule not found'
            ]);
            exit();
        }
        
        // Get booked seats
        $booked_query = "SELECT DISTINCT sr.seat_number 
                        FROM seat_reservations sr
                        JOIN bookings b ON sr.booking_id = b.booking_id
                        WHERE sr.schedule_id = :schedule_id 
                          AND sr.booking_date = :travel_date 
                          AND b.status = 'confirmed'";
        
        $booked_stmt = $conn->prepare($booked_query);
        $booked_stmt->bindParam(':schedule_id', $schedule_id);
        $booked_stmt->bindParam(':travel_date', $travel_date);
        $booked_stmt->execute();
        $booked_seats = $booked_stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Generate seat map
        $total_seats = intval($bus_info['no_of_seats']);
        $seat_map = [];
        
        for ($i = 1; $i <= $total_seats; $i++) {
            $seat_map[] = [
                'number' => $i,
                'status' => in_array($i, $booked_seats) ? 'booked' : 'available'
            ];
        }
        
        echo json_encode([
            'success' => true,
            'data' => [
                'total_seats' => $total_seats,
                'available_seats' => $total_seats - count($booked_seats),
                'booked_seats' => count($booked_seats),
                'seat_map' => $seat_map
            ]
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
?>