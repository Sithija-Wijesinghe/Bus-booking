<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a passenger
requireRole('passenger');

// Check if booking success data exists
if (!isset($_SESSION['booking_success'])) {
    redirect('dashboard.php', '<div class="alert alert-warning">No booking information found</div>');
}

$booking_data = $_SESSION['booking_success'];
// Clear the session data after retrieving it
unset($_SESSION['booking_success']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed - Bus Ticketing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .success-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .success-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            animation: bounceIn 1s ease-out;
        }
        
        @keyframes bounceIn {
            0% { transform: scale(0.3); opacity: 0; }
            50% { transform: scale(1.05); }
            70% { transform: scale(0.9); }
            100% { transform: scale(1); opacity: 1; }
        }
        
        .ticket-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        
        .ticket-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            text-align: center;
        }
        
        .ticket-body {
            padding: 2rem;
        }
        
        .qr-section {
            text-align: center;
            padding: 2rem;
            background: #f8f9fa;
            border-radius: 10px;
            margin: 1rem 0;
        }
        
        .booking-detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #eee;
        }
        
        .booking-detail-row:last-child {
            border-bottom: none;
        }
        
        .route-display {
            font-size: 1.5rem;
            font-weight: bold;
            margin: 1rem 0;
            text-align: center;
        }
        
        .payment-success-badge {
            background: #28a745;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
    </style>
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark no-print">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">🎫 Passenger Dashboard</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text">
                    Welcome, <?php echo htmlspecialchars($booking_data['passenger_name']); ?>
                </span>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Success Header -->
        <div class="success-header">
            <div class="success-icon">🎉</div>
            <h1>Payment Successful!</h1>
            <p class="mb-2">Your bus ticket has been booked and paid for successfully!</p>
            <div class="payment-success-badge mt-3">
                💳 Payment Completed
            </div>
        </div>

        <!-- Ticket -->
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="ticket-card">
                    <div class="ticket-header">
                        <h3>🎫 Digital Bus Ticket</h3>
                        <p class="mb-0">Booking Reference: <strong><?php echo htmlspecialchars($booking_data['booking_reference']); ?></strong></p>
                    </div>
                    
                    <div class="ticket-body">
                        <!-- Route Display -->
                        <div class="route-display text-primary">
                            <?php echo htmlspecialchars($booking_data['route']); ?>
                        </div>
                        
                        <!-- Booking Details -->
                        <div class="booking-detail-row">
                            <span><strong>👤 Passenger Name:</strong></span>
                            <span><?php echo htmlspecialchars($booking_data['passenger_name']); ?></span>
                        </div>
                        
                        <div class="booking-detail-row">
                            <span><strong>📱 Mobile Number:</strong></span>
                            <span><?php echo htmlspecialchars($booking_data['passenger_mobile']); ?></span>
                        </div>
                        
                        <div class="booking-detail-row">
                            <span><strong>🚌 Bus Details:</strong></span>
                            <span><?php echo htmlspecialchars($booking_data['bus_name']); ?> (<?php echo htmlspecialchars($booking_data['bus_number']); ?>)</span>
                        </div>
                        
                        <div class="booking-detail-row">
                            <span><strong>📅 Travel Date:</strong></span>
                            <span><?php echo formatDate($booking_data['travel_date'], 'l, F d, Y'); ?></span>
                        </div>
                        
                        <div class="booking-detail-row">
                            <span><strong>🕐 Departure Time:</strong></span>
                            <span><?php echo formatTime($booking_data['departure_time']); ?></span>
                        </div>
                        
                        <div class="booking-detail-row">
                            <span><strong>🪑 Seat Numbers:</strong></span>
                            <span>
                                <?php 
                                foreach ($booking_data['seats'] as $seat) {
                                    echo '<span class="badge bg-primary me-1">' . $seat . '</span>';
                                }
                                ?>
                            </span>
                        </div>
                        
                        <div class="booking-detail-row">
                            <span><strong>💰 Total Amount:</strong></span>
                            <span class="h5 text-success mb-0"><?php echo formatCurrency($booking_data['total_amount']); ?></span>
                        </div>
                        
                        <div class="booking-detail-row">
                            <span><strong>✅ Status:</strong></span>
                            <span><span class="badge bg-success">Confirmed & Paid</span></span>
                        </div>
                        
                        <!-- QR Code Section -->
                        <div class="qr-section">
                            <h5>📱 Your Digital Ticket</h5>
                            <p class="text-muted mb-3">Enhanced QR Code with complete verification data</p>
                            <div id="qrcode" class="mb-3"></div>
                            <div class="alert alert-primary">
                                <h6>🔍 QR Code Contains:</h6>
                                <div class="row small">
                                    <div class="col-md-6">
                                        <ul class="mb-0">
                                            <li>👤 Passenger Name & Mobile</li>
                                            <li>🚌 Bus & Route Details</li>
                                            <li>🪑 Seat Numbers</li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <ul class="mb-0">
                                            <li>💰 Payment Status</li>
                                            <li>📅 Travel Date & Time</li>
                                            <li>🔒 Security Verification</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <p class="text-success mb-0">
                                <strong>✅ Ready for Conductor Verification</strong><br>
                                <small>Show this QR code when boarding - it contains all necessary passenger and booking information</small>
                            </p>
                        </div>
                        
                        <!-- Important Instructions -->
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle"></i> 📋 Important Instructions:</h6>
                            <ul class="mb-0 small">
                                <li>✅ <strong>Payment completed successfully</strong> - Your booking is confirmed</li>
                                <li>🕐 Please arrive at the boarding point at least 15 minutes before departure</li>
                                <li>🆔 Carry a valid photo ID along with this ticket</li>
                                <li>📱 Show the QR code to the conductor for verification</li>
                                <li>🎫 Keep this digital ticket until you reach your destination</li>
                                <li>📧 A copy of this ticket has been saved to your booking history</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="text-center mb-4 no-print">
                    <a href="booking-history.php" class="btn btn-primary btn-lg me-3">
                        📚 View All Bookings
                    </a>
                    <a href="search-buses.php" class="btn btn-success btn-lg me-3">
                        🎫 Book Another Ticket
                    </a>
                    <a href="dashboard.php" class="btn btn-outline-secondary btn-lg">
                        🏠 Back to Dashboard
                    </a>
                </div>
                
                <!-- QR Instructions -->
                <div class="alert alert-success">
                    <h6 class="mb-3">📱 How to Use Your QR Ticket:</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <ul class="mb-0">
                                <li><strong>📱 Show to Conductor:</strong> Present QR code when boarding</li>
                                <li><strong>🔍 Easy Scanning:</strong> Any QR scanner can read the details</li>
                                <li><strong>✅ Instant Verification:</strong> All passenger info included</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <ul class="mb-0">
                                <li><strong>💾 Auto-Saved:</strong> Available in your booking history</li>
                                <li><strong>📧 Backup:</strong> Take screenshot for offline access</li>
                                <li><strong>🔒 Secure:</strong> Contains encrypted booking data</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
    <script>
        // Generate Enhanced QR Code with full user data
        const qrData = <?php echo json_encode($booking_data['qr_data']); ?>;
        
        QRCode.toCanvas(document.getElementById('qrcode'), JSON.stringify(qrData), {
            width: 220,
            height: 220,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.H
        }, function (error) {
            if (error) {
                document.getElementById('qrcode').innerHTML = '<p class="text-danger">❌ Error generating QR code</p>';
            } else {
                console.log('✅ Enhanced QR code generated successfully with passenger details');
            }
        });
        
        // Enhanced celebration effect
        document.addEventListener('DOMContentLoaded', function() {
            // Create payment success confetti
            for (let i = 0; i < 75; i++) {
                createConfetti();
            }
            
            // Show QR success message
            setTimeout(() => {
                console.log('🎉 Payment completed successfully! QR code generated with complete passenger verification data.');
                
                // Add QR information display
                const qrSection = document.querySelector('.qr-section');
                if (qrSection) {
                    const infoDiv = document.createElement('div');
                    infoDiv.className = 'alert alert-info mt-3';
                    infoDiv.innerHTML = `
                        <h6>🔍 QR Code Information:</h6>
                        <ul class="mb-0 small">
                            <li><strong>Contains:</strong> Complete passenger details, booking info, payment status</li>
                            <li><strong>Security:</strong> Encrypted data with booking verification</li>
                            <li><strong>Usage:</strong> Show to conductor for instant verification</li>
                            <li><strong>Backup:</strong> Also available in your booking history</li>
                        </ul>
                    `;
                    qrSection.appendChild(infoDiv);
                }
            }, 1000);
        });
        
        function createConfetti() {
            const confetti = document.createElement('div');
            confetti.style.position = 'fixed';
            confetti.style.left = Math.random() * 100 + 'vw';
            confetti.style.top = '-10px';
            confetti.style.width = '12px';
            confetti.style.height = '12px';
            confetti.style.backgroundColor = ['#28a745', '#007bff', '#ffc107', '#dc3545', '#17a2b8'][Math.floor(Math.random() * 5)];
            confetti.style.pointerEvents = 'none';
            confetti.style.zIndex = '1000';
            confetti.style.borderRadius = '50%';
            
            document.body.appendChild(confetti);
            
            let pos = 0;
            const fall = setInterval(() => {
                pos += Math.random() * 4 + 2;
                confetti.style.top = pos + 'px';
                confetti.style.transform = `rotate(${pos * 2}deg)`;
                
                if (pos > window.innerHeight) {
                    clearInterval(fall);
                    confetti.remove();
                }
            }, 15);
            
            setTimeout(() => {
                if (confetti.parentNode) {
                    confetti.remove();
                }
            }, 4000);
        }
    </script>
</body>
</html>