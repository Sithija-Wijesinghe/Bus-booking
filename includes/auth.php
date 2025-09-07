<?php
require_once '../config/database.php';

class Auth {
    private $conn;
    
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }
    
    // Register new user (original method for backward compatibility)
    public function register($username, $password, $mobile_number, $role, $bus_id = null) {
        try {
            // Check if username already exists
            $check_query = "SELECT id FROM users WHERE username = :username";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->bindParam(':username', $username);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Username already exists'];
            }
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new user
            $query = "INSERT INTO users (username, password, mobile_number, role, bus_id) 
                     VALUES (:username, :password, :mobile_number, :role, :bus_id)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':mobile_number', $mobile_number);
            $stmt->bindParam(':role', $role);
            $stmt->bindParam(':bus_id', $bus_id);
            
            if ($stmt->execute()) {
                return ['success' => true, 'message' => 'Registration successful'];
            } else {
                return ['success' => false, 'message' => 'Registration failed'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Register new user with full name and registration date
    public function registerWithFullName($username, $password, $mobile_number, $role, $bus_id = null, $full_name = null, $registration_date = null) {
        try {
            // Check if username already exists
            $check_query = "SELECT id FROM users WHERE username = :username";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->bindParam(':username', $username);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Username already exists'];
            }
            
            // Check if mobile number already exists
            $mobile_check_query = "SELECT id FROM users WHERE mobile_number = :mobile_number";
            $mobile_check_stmt = $this->conn->prepare($mobile_check_query);
            $mobile_check_stmt->bindParam(':mobile_number', $mobile_number);
            $mobile_check_stmt->execute();
            
            if ($mobile_check_stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Mobile number already registered'];
            }
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Set default registration date if not provided
            if (empty($registration_date)) {
                $registration_date = date('Y-m-d');
            }
            
            // Insert new user with full name and registration date
            $query = "INSERT INTO users (username, password, mobile_number, role, bus_id, full_name, registration_date, created_at) 
                     VALUES (:username, :password, :mobile_number, :role, :bus_id, :full_name, :registration_date, NOW())";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':mobile_number', $mobile_number);
            $stmt->bindParam(':role', $role);
            $stmt->bindParam(':bus_id', $bus_id);
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':registration_date', $registration_date);
            
            if ($stmt->execute()) {
                return ['success' => true, 'message' => 'Registration successful'];
            } else {
                return ['success' => false, 'message' => 'Registration failed'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Login user (updated to include full_name and registration_date in session)
    public function login($username, $password) {
        try {
            $query = "SELECT u.*, b.bus_name, b.bus_number 
                     FROM users u 
                     LEFT JOIN buses b ON u.bus_id = b.bus_id 
                     WHERE u.username = :username";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            
            if ($stmt->rowCount() == 1) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($password, $user['password'])) {
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['mobile_number'] = $user['mobile_number'];
                    $_SESSION['bus_id'] = $user['bus_id'];
                    $_SESSION['bus_name'] = $user['bus_name'];
                    $_SESSION['bus_number'] = $user['bus_number'];
                    $_SESSION['full_name'] = $user['full_name'] ?? $user['username']; // Fallback to username if no full name
                    $_SESSION['registration_date'] = $user['registration_date'] ?? null;
                    $_SESSION['logged_in'] = true;
                    
                    return ['success' => true, 'role' => $user['role']];
                } else {
                    return ['success' => false, 'message' => 'Invalid password'];
                }
            } else {
                return ['success' => false, 'message' => 'User not found'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Check if user is logged in
    public static function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    // Check user role
    public static function hasRole($role) {
        return isset($_SESSION['role']) && $_SESSION['role'] === $role;
    }
    
    // Logout user
    public static function logout() {
        session_unset();
        session_destroy();
    }
    
    // Get all buses for conductor registration (only available buses)
    public function getAllBuses() {
        try {
            $query = "SELECT bus_id, bus_name, bus_number FROM buses WHERE conductor_id IS NULL ORDER BY bus_name";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }
    
    // Update bus conductor
    public function assignBusToConductor($bus_id, $conductor_id) {
        try {
            $query = "UPDATE buses SET conductor_id = :conductor_id WHERE bus_id = :bus_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':conductor_id', $conductor_id);
            $stmt->bindParam(':bus_id', $bus_id);
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }
    
    // Get user profile information
    public function getUserProfile($user_id) {
        try {
            $query = "SELECT u.*, b.bus_name, b.bus_number 
                     FROM users u 
                     LEFT JOIN buses b ON u.bus_id = b.bus_id 
                     WHERE u.id = :user_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            if ($stmt->rowCount() == 1) {
                return $stmt->fetch(PDO::FETCH_ASSOC);
            }
            return null;
            
        } catch (PDOException $e) {
            return null;
        }
    }
    
    // Update user profile
    public function updateProfile($user_id, $full_name, $mobile_number) {
        try {
            // Check if mobile number is already used by another user
            $check_query = "SELECT id FROM users WHERE mobile_number = :mobile_number AND id != :user_id";
            $check_stmt = $this->conn->prepare($check_query);
            $check_stmt->bindParam(':mobile_number', $mobile_number);
            $check_stmt->bindParam(':user_id', $user_id);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'Mobile number already registered'];
            }
            
            $query = "UPDATE users SET full_name = :full_name, mobile_number = :mobile_number WHERE id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':mobile_number', $mobile_number);
            $stmt->bindParam(':user_id', $user_id);
            
            if ($stmt->execute()) {
                // Update session variables
                $_SESSION['full_name'] = $full_name;
                $_SESSION['mobile_number'] = $mobile_number;
                return ['success' => true, 'message' => 'Profile updated successfully'];
            } else {
                return ['success' => false, 'message' => 'Profile update failed'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
}
?>