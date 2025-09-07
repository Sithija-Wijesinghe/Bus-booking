<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    if ($_SESSION['role'] === 'conductor') {
        header('Location: conductor/dashboard.php');
    } else {
        header('Location: passenger/dashboard.php');
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bus Ticketing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">🚌 Bus Ticketing System</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="loginDropdown" role="button" data-bs-toggle="dropdown">
                            🚀 Login
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="auth/passenger-login.php">🎫 Passenger Login</a></li>
                            <li><a class="dropdown-item" href="auth/conductor-login.php">🚌 Conductor Login</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="auth/admin-login.php">👨‍💼 Admin Login</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="registerDropdown" role="button" data-bs-toggle="dropdown">
                            ➕ Register
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="auth/passenger-register.php">🎫 Register as Passenger</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <h1 class="display-4 fw-bold text-primary mb-4">🚌 Welcome to Bus Ticketing System</h1>
                <p class="lead mb-5">Book your bus tickets online with ease. Fast, secure, and convenient booking system for passengers and bus operators.</p>
                
                <!-- Quick Action Buttons -->
                <div class="row g-3 mb-5">
                    <div class="col-md-6">
                        <div class="card h-100 dashboard-card border-primary">
                            <div class="card-body text-center p-4">
                                <div class="display-1 text-primary mb-3">🎫</div>
                                <h4 class="text-primary">For Passengers</h4>
                                <p class="text-muted mb-4">Search buses, select seats, and book tickets online with secure payment</p>
                                
                                <div class="d-grid gap-2">
                                    <a href="auth/passenger-login.php" class="btn btn-primary btn-lg">
                                        🚀 Passenger Login
                                    </a>
                                    <a href="auth/passenger-register.php" class="btn btn-outline-primary">
                                        ✨ New Passenger? Register Here
                                    </a>
                                </div>
                                
                                <div class="mt-3">
                                    <small class="text-muted">
                                        <strong>✨ Enhanced Features:</strong><br>
                                        💳 Secure Payment • 📱 QR Tickets • 🪑 Seat Selection
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100 dashboard-card border-success">
                            <div class="card-body text-center p-4">
                                <div class="display-1 text-success mb-3">🚌</div>
                                <h4 class="text-success">For Conductors</h4>
                                <p class="text-muted mb-4">Manage your bus, routes, schedules and track all bookings</p>
                                
                                <div class="d-grid gap-2">
                                    <a href="auth/conductor-login.php" class="btn btn-success btn-lg">
                                        🚀 Conductor Login
                                    </a>
                                    <br /> <br /> <br />
                                </div>
                                
                                <div class="mt-3">
                                    <small class="text-muted">
                                        <strong>📊 Management Tools:</strong><br>
                                        🛣️ Routes • ⏰ Schedules • 🎫 Bookings • 📈 Reports
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Features Section -->
        <div class="row mt-5 pt-5">
            <div class="col-12">
                <h2 class="text-center mb-5">🌟 System Features</h2>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card text-center h-100 feature-card">
                    <div class="card-body">
                        <div class="display-4 text-success mb-3">🎫</div>
                        <h5>Easy Booking</h5>
                        <p class="text-muted">Simple and intuitive seat selection with real-time availability</p>
                        <div class="mt-3">
                            <span class="badge bg-light text-dark me-1">Visual Seat Map</span>
                            <span class="badge bg-light text-dark me-1">Real-time Updates</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card text-center h-100 feature-card">
                    <div class="card-body">
                        <div class="display-4 text-info mb-3">💳</div>
                        <h5>Secure Payment</h5>
                        <p class="text-muted">Multiple payment options with secure processing</p>
                        <div class="mt-3">
                            <span class="badge bg-light text-dark me-1">Credit Cards</span>
                            <span class="badge bg-light text-dark me-1">PayPal</span>
                            <span class="badge bg-light text-dark me-1">Digital Wallets</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card text-center h-100 feature-card">
                    <div class="card-body">
                        <div class="display-4 text-warning mb-3">📱</div>
                        <h5>QR Code Tickets</h5>
                        <p class="text-muted">Digital tickets with enhanced QR codes for verification</p>
                        <div class="mt-3">
                            <span class="badge bg-light text-dark me-1">Passenger Details</span>
                            <span class="badge bg-light text-dark me-1">Mobile Ready</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Section -->
        <div class="row mt-5 pt-5 bg-light rounded">
            <div class="col-12">
                <h3 class="text-center mb-4">📊 Why Choose Our Platform?</h3>
            </div>
            <div class="col-md-3 text-center mb-3">
                <div class="display-6 text-primary">🚌</div>
                <h4 class="text-primary">Easy Setup</h4>
                <p class="text-muted">Quick bus and route registration</p>
            </div>
            <div class="col-md-3 text-center mb-3">
                <div class="display-6 text-success">🔒</div>
                <h4 class="text-success">Secure</h4>
                <p class="text-muted">SSL encrypted transactions</p>
            </div>
            <div class="col-md-3 text-center mb-3">
                <div class="display-6 text-info">📱</div>
                <h4 class="text-info">Mobile Ready</h4>
                <p class="text-muted">Works on all devices</p>
            </div>
            <div class="col-md-3 text-center mb-3">
                <div class="display-6 text-warning">⚡</div>
                <h4 class="text-warning">Fast</h4>
                <p class="text-muted">Quick booking process</p>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white text-center py-5 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <h5>🚌 Bus Ticketing</h5>
                    <p class="text-muted">Modern, secure, and user-friendly bus booking platform</p>
                </div>
                <div class="col-md-4 mb-3">
                    <h6>Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="auth/passenger-login.php" class="text-light">🎫 Passenger Login</a></li>
                        <li><a href="auth/conductor-login.php" class="text-light">🚌 Conductor Login</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-3">
                    <h6>Features</h6>
                    <ul class="list-unstyled text-muted">
                        <li>💳 Secure Payment Processing</li>
                        <li>📱 Enhanced QR Tickets</li>
                        <li>🪑 Interactive Seat Selection</li>
                        <li>📊 Real-time Analytics</li>
                    </ul>
                </div>
            </div>
            <hr class="my-4">
            <p class="mb-0">&copy; 2025 Bus Ticketing System. All rights reserved. Made with ❤️</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add smooth animations
        document.addEventListener('DOMContentLoaded', function() {
            // Add fade-in animation to cards
            const cards = document.querySelectorAll('.dashboard-card, .feature-card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.classList.add('fade-in-up');
                    card.style.animation = 'fadeInUp 0.6s ease-out forwards';
                }, index * 150);
            });

            // Add hover effects
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                    this.style.transition = 'transform 0.3s ease';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });

        // Add CSS animations
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(30px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            .dashboard-card, .feature-card {
                transition: all 0.3s ease;
                cursor: pointer;
            }
            
            .dashboard-card:hover, .feature-card:hover {
                box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            }
            
            .feature-card {
                border: 1px solid #e9ecef;
            }
            
            .feature-card:hover {
                border-color: #007bff;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>