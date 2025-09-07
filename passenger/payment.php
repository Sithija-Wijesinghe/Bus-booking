<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a passenger
requireRole('passenger');

// Check if payment data exists in session
if (!isset($_SESSION['payment_data'])) {
    redirect('search-buses.php', '<div class="alert alert-danger">No booking data found</div>');
}

$payment_data = $_SESSION['payment_data'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'];
    $card_number = isset($_POST['card_number']) ? $_POST['card_number'] : '';
    $card_name = isset($_POST['card_name']) ? $_POST['card_name'] : '';
    $card_expiry = isset($_POST['card_expiry']) ? $_POST['card_expiry'] : '';
    $card_cvv = isset($_POST['card_cvv']) ? $_POST['card_cvv'] : '';
    
    // Simulate payment processing
    if ($payment_method === 'card') {
        if (empty($card_number) || empty($card_name) || empty($card_expiry) || empty($card_cvv)) {
            $error_message = 'Please fill in all card details';
        } elseif (strlen($card_number) < 16) {
            $error_message = 'Please enter a valid card number';
        } else {
            // Simulate successful payment
            sleep(2); // Simulate processing time
            $_SESSION['payment_success'] = true;
            header('Location: process-booking-new.php');
            exit();
        }
    } else {
        // Digital wallet or other payment methods
        sleep(1);
        $_SESSION['payment_success'] = true;
        header('Location: process-booking-new.php');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Bus Ticketing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .payment-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .payment-method {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .payment-method:hover {
            border-color: #007bff;
            background-color: #f8f9ff;
        }
        
        .payment-method.selected {
            border-color: #007bff;
            background-color: #e7f3ff;
        }
        
        .payment-method input[type="radio"] {
            display: none;
        }
        
        .card-input {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 12px 15px;
        }
        
        .secure-badge {
            background: #28a745;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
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

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Payment Header -->
                <div class="payment-card text-center">
                    <div class="display-4 mb-3">💳</div>
                    <h2>Complete Your Payment</h2>
                    <p class="mb-0">Secure payment processing for your bus ticket</p>
                    <div class="secure-badge mt-3">
                        🔒 SSL Secured
                    </div>
                </div>

                <div class="row">
                    <!-- Booking Summary -->
                    <div class="col-md-5 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">📋 Booking Summary</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <strong>🛣️ Route:</strong><br>
                                    <span class="text-primary"><?php echo htmlspecialchars($payment_data['route']); ?></span>
                                </div>
                                
                                <div class="mb-3">
                                    <strong>🚌 Bus:</strong><br>
                                    <?php echo htmlspecialchars($payment_data['bus_name'] . ' (' . $payment_data['bus_number'] . ')'); ?>
                                </div>
                                
                                <div class="mb-3">
                                    <strong>📅 Travel Date:</strong><br>
                                    <?php echo formatDate($payment_data['travel_date'], 'l, M d, Y'); ?>
                                </div>
                                
                                <div class="mb-3">
                                    <strong>🕐 Departure:</strong><br>
                                    <?php echo formatTime($payment_data['departure_time']); ?>
                                </div>
                                
                                <div class="mb-3">
                                    <strong>🪑 Seats:</strong><br>
                                    <?php 
                                    foreach ($payment_data['seats'] as $seat) {
                                        echo '<span class="badge bg-primary me-1">' . $seat . '</span>';
                                    }
                                    ?>
                                </div>
                                
                                <hr>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong>💰 Total Amount:</strong>
                                    <h4 class="text-success mb-0"><?php echo formatCurrency($payment_data['total_amount']); ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Form -->
                    <div class="col-md-7">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">💳 Payment Method</h5>
                            </div>
                            <div class="card-body">
                                <?php if (isset($error_message)): ?>
                                    <div class="alert alert-danger">❌ <?php echo $error_message; ?></div>
                                <?php endif; ?>

                                <form method="POST" id="paymentForm">
                                    <!-- Payment Methods -->
                                    <div class="mb-4">
                                        <div class="payment-method" onclick="selectPayment('card')">
                                            <input type="radio" name="payment_method" value="card" id="card" checked>
                                            <div class="d-flex align-items-center">
                                                <div class="me-3">💳</div>
                                                <div>
                                                    <strong>Credit/Debit Card</strong>
                                                    <br><small class="text-muted">Visa, Mastercard, American Express</small>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="payment-method" onclick="selectPayment('paypal')">
                                            <input type="radio" name="payment_method" value="paypal" id="paypal">
                                            <div class="d-flex align-items-center">
                                                <div class="me-3">💰</div>
                                                <div>
                                                    <strong>PayPal</strong>
                                                    <br><small class="text-muted">Pay with your PayPal account</small>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="payment-method" onclick="selectPayment('wallet')">
                                            <input type="radio" name="payment_method" value="wallet" id="wallet">
                                            <div class="d-flex align-items-center">
                                                <div class="me-3">📱</div>
                                                <div>
                                                    <strong>Digital Wallet</strong>
                                                    <br><small class="text-muted">Apple Pay, Google Pay, Samsung Pay</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Card Details (shown by default) -->
                                    <div id="cardDetails">
                                        <h6 class="mb-3">💳 Card Details</h6>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Card Number</label>
                                            <input type="text" class="form-control card-input" name="card_number" 
                                                   placeholder="1234 5678 9012 3456" maxlength="19" id="cardNumber">
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Cardholder Name</label>
                                            <input type="text" class="form-control card-input" name="card_name" 
                                                   placeholder="John Doe" value="<?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']); ?>">
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-6">
                                                <label class="form-label">Expiry Date</label>
                                                <input type="text" class="form-control card-input" name="card_expiry" 
                                                       placeholder="MM/YY" maxlength="5" id="cardExpiry">
                                            </div>
                                            <div class="col-6">
                                                <label class="form-label">CVV</label>
                                                <input type="text" class="form-control card-input" name="card_cvv" 
                                                       placeholder="123" maxlength="4" id="cardCVV">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Other Payment Details (hidden initially) -->
                                    <div id="otherPaymentDetails" style="display: none;">
                                        <div class="alert alert-info">
                                            <p class="mb-0">🔄 You will be redirected to complete payment securely.</p>
                                        </div>
                                    </div>

                                    <div class="d-grid gap-2 mt-4">
                                        <button type="submit" class="btn btn-success btn-lg" id="payButton">
                                            <span id="payButtonText">💳 Pay <?php echo formatCurrency($payment_data['total_amount']); ?></span>
                                            <span id="processingText" style="display: none;">⏳ Processing...</span>
                                        </button>
                                        <a href="seat-selection.php?schedule_id=<?php echo $payment_data['schedule_id']; ?>&date=<?php echo $payment_data['travel_date']; ?>" 
                                           class="btn btn-outline-secondary">
                                            ⬅️ Back to Seat Selection
                                        </a>
                                    </div>
                                </form>

                                <!-- Security Notice -->
                                <div class="mt-4 p-3 bg-light rounded">
                                    <small class="text-muted">
                                        🔒 <strong>Your payment is secure:</strong> We use industry-standard encryption to protect your information. 
                                        Your card details are never stored on our servers.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectPayment(method) {
            // Remove selected class from all payment methods
            document.querySelectorAll('.payment-method').forEach(el => {
                el.classList.remove('selected');
            });
            
            // Add selected class to clicked method
            event.currentTarget.classList.add('selected');
            
            // Check the radio button
            document.getElementById(method).checked = true;
            
            // Show/hide card details
            if (method === 'card') {
                document.getElementById('cardDetails').style.display = 'block';
                document.getElementById('otherPaymentDetails').style.display = 'none';
            } else {
                document.getElementById('cardDetails').style.display = 'none';
                document.getElementById('otherPaymentDetails').style.display = 'block';
            }
        }

        // Card number formatting
        document.getElementById('cardNumber').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            let formattedValue = value.match(/.{1,4}/g)?.join(' ') || value;
            if (formattedValue.length <= 19) {
                e.target.value = formattedValue;
            }
        });

        // Expiry date formatting
        document.getElementById('cardExpiry').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            e.target.value = value;
        });

        // CVV validation
        document.getElementById('cardCVV').addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/[^0-9]/g, '');
        });

        // Form submission
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const payButton = document.getElementById('payButton');
            const payButtonText = document.getElementById('payButtonText');
            const processingText = document.getElementById('processingText');
            
            // Show processing state
            payButton.disabled = true;
            payButtonText.style.display = 'none';
            processingText.style.display = 'inline';
            
            // Let the form submit normally - PHP will handle the rest
        });

        // Initialize first payment method as selected
        document.querySelector('.payment-method').classList.add('selected');
    </script>
</body>
</html>