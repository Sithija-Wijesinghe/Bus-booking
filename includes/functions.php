<?php
// Common utility functions for the Bus Ticketing System

// Redirect function
function redirect($url, $message = null) {
    if ($message !== null) {
        $_SESSION['message'] = $message;
    }
    header("Location: $url");
    exit();
}

// Display flash messages
function displayMessage() {
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        unset($_SESSION['message']);
        return $message;
    }
    return '';
}

// Sanitize input
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Format currency
function formatCurrency($amount) {
    return 'Rs. ' . number_format($amount, 2);
}

// Format date
function formatDate($date, $format = 'Y-m-d') {
    return date($format, strtotime($date));
}

// Format time
function formatTime($time, $format = 'h:i A') {
    return date($format, strtotime($time));
}

// Check if user is authorized for specific role
function requireRole($required_role) {
    if (!Auth::isLoggedIn()) {
        redirect('../auth/login.php', '<div class="alert alert-warning">Please login to access this page</div>');
    }
    
    if (!Auth::hasRole($required_role)) {
        redirect('../index.php', '<div class="alert alert-danger">Access denied. Insufficient permissions.</div>');
    }
}

// Generate random booking reference
function generateBookingReference() {
    return 'BUS' . date('Ymd') . mt_rand(1000, 9999);
}

// Validate mobile number
function isValidMobile($mobile) {
    return preg_match('/^[0-9]{10}$/', $mobile);
}

// Validate email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Calculate distance between two coordinates (if needed for future features)
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371; // Earth's radius in kilometers
    
    $lat_diff = deg2rad($lat2 - $lat1);
    $lon_diff = deg2rad($lon2 - $lon1);
    
    $a = sin($lat_diff/2) * sin($lat_diff/2) + 
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * 
         sin($lon_diff/2) * sin($lon_diff/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earth_radius * $c;
}

// Debug function (remove in production)
function debug($data, $die = false) {
    echo '<pre>';
    print_r($data);
    echo '</pre>';
    if ($die) die();
}

// Get user's full name or username
function getUserDisplayName() {
    return isset($_SESSION['full_name']) ? $_SESSION['full_name'] : $_SESSION['username'];
}

// Check if string contains only letters and spaces
function isValidName($name) {
    return preg_match('/^[a-zA-Z\s]+$/', $name);
}

// Generate secure random token
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Time ago function
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31536000) return floor($time/2592000) . ' months ago';
    
    return floor($time/31536000) . ' years ago';
}

// Pagination helper
function createPagination($current_page, $total_pages, $base_url) {
    $pagination = '';
    
    if ($total_pages > 1) {
        $pagination .= '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';
        
        // Previous button
        if ($current_page > 1) {
            $pagination .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . ($current_page - 1) . '">Previous</a></li>';
        }
        
        // Page numbers
        for ($i = 1; $i <= $total_pages; $i++) {
            $active = ($i == $current_page) ? 'active' : '';
            $pagination .= '<li class="page-item ' . $active . '"><a class="page-link" href="' . $base_url . '?page=' . $i . '">' . $i . '</a></li>';
        }
        
        // Next button
        if ($current_page < $total_pages) {
            $pagination .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . ($current_page + 1) . '">Next</a></li>';
        }
        
        $pagination .= '</ul></nav>';
    }
    
    return $pagination;
}

// Status badge helper
function getStatusBadge($status) {
    switch (strtolower($status)) {
        case 'confirmed':
            return '<span class="badge bg-success">Confirmed</span>';
        case 'pending':
            return '<span class="badge bg-warning text-dark">Pending</span>';
        case 'cancelled':
            return '<span class="badge bg-danger">Cancelled</span>';
        default:
            return '<span class="badge bg-secondary">' . ucfirst($status) . '</span>';
    }
}
?>