<?php
/**
 * Payment Page with QR Code Support
 * Displays course price and generates dynamic QR code for UPI payment
 */
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

require_role('student', '/lms/login.php');

$uid       = current_user_id();
$course_id = (int)($_GET['course_id'] ?? 0);
$coupon    = trim($_GET['coupon'] ?? '');

$course = db_fetch_one($conn, "SELECT * FROM courses WHERE id=? AND status='approved'", "i", [$course_id]);
if (!$course) { set_flash('error', 'Course not found.'); header('Location: /lms/courses.php'); exit; }

if (is_enrolled($conn, $uid, $course_id)) {
    set_flash('info', 'You are already enrolled!');
    header("Location: /lms/student/learn.php?course=$course_id"); exit;
}

// Get course price - ensure it's a valid positive number
$amount = (float)$course['price'];
if ($amount < 0) $amount = 0;

// Start with the course price
$discount = 0;
$final_amount = $amount;

// Apply coupon if provided
if ($coupon && $amount > 0) {
    $result = apply_coupon($conn, $coupon, $amount);
    if ($result['valid']) {
        $discount = $amount - $result['final'];
        $final_amount = $result['final'];
        // Ensure final amount is never negative
        if ($final_amount < 0) $final_amount = 0;
    }
}

// Debug: Log the amounts (remove in production if needed)
error_log("Payment Debug - Course ID: $course_id, Original Price: $amount, Final Amount: $final_amount, Coupon: $coupon");

// DEBUG: Display the actual values being used (remove in production)
// Uncomment below line to see debug info on the page
// echo "<div style='background:#f00;color:#fff;padding:10px;position:fixed;top:0;left:0;z-index:9999;'>DEBUG: Course Price: $amount, Final: $final_amount, Course DB Price: " . $course['price'] . "</div>";

// Generate UPI QR Code data
// UPI URL format: upi://pay?pa=UPI_ID&pn=NAME&am=AMOUNT&cu=INR&tn=TRANSACTION_NOTE
// You can change these to your actual UPI details
$upi_id = "learnhub@lms"; // Your business UPI ID (e.g., yourname@paytm, business@oksbi)
$upi_name = "LearnHub LMS"; // Your business name
$upi_note = "Course: " . $course['title'] . " - Order #" . uniqid();

// Format amount with 2 decimal places for UPI
$formatted_amount = number_format($final_amount, 2, '.', '');

// Build UPI URL with exact course price
$upi_url = "upi://pay?pa=" . urlencode($upi_id) . 
                    "&pn=" . urlencode($upi_name) . 
                    "&am=" . $formatted_amount . 
                    "&cu=INR" . 
                    "&tn=" . urlencode($upi_note);

// Generate QR Code using Google Charts API
// You can also use local libraries like phpqrcode for offline generation
$qr_code_url = "https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=" . urlencode($upi_url) . "&choe=UTF-8";

// Log for debugging
error_log("UPI QR Generated - Course: {$course['title']}, Amount: ₹$final_amount, UPI URL: $upi_url");

$page_title = "Checkout - " . $course['title'];
include dirname(__DIR__) . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card border-0 shadow-lg overflow-hidden" style="border-radius: 20px;">
                <div class="row g-0">
                    <!-- Left Side: Order Summary -->
                    <div class="col-md-5 bg-light p-4 p-lg-5">
                        <h4 class="fw-bold mb-4">Order Summary</h4>
                        <div class="d-flex gap-3 mb-4">
                            <img src="/lms/uploads/courses/<?= e($course['thumbnail']) ?>" 
                                 onerror="this.src='https://placehold.co/600x400?text=<?= urlencode($course['title']) ?>'"
                                 class="rounded shadow-sm" style="width: 80px; height: 60px; object-fit: cover;">
                            <div>
                                <h6 class="fw-bold mb-1"><?= e($course['title']) ?></h6>
                                <p class="text-muted small mb-0">by Learning Hub</p>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex justify-content-between mb-2">
                            <span>Original Price</span>
                            <span class="fw-semibold">₹<?= number_format($course['price'], 2) ?></span>
                        </div>
                        
                        <?php if ($discount > 0): ?>
                        <div class="d-flex justify-content-between mb-2 text-success">
                            <span>Coupon Discount (<?= e($coupon) ?>)</span>
                            <span>-₹<?= number_format($discount, 2) ?></span>
                        </div>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between mt-4">
                            <h5 class="fw-bold">Total</h5>
                            <h4 class="fw-bold text-accent">₹<?= number_format($final_amount, 2) ?></h4>
                        </div>
                        
                        <div class="mt-5 p-3 rounded bg-white shadow-sm small border-start border-4 border-warning">
                            <i class="bi bi-info-circle-fill text-warning me-2"></i>
                            <strong>Payment Amount:</strong> ₹<?= number_format($final_amount, 2) ?> will be charged
                        </div>
                    </div>

                    <!-- Right Side: Payment Methods -->
                    <div class="col-md-7 p-4 p-lg-5">
                        <h4 class="fw-bold mb-4">Choose Payment Method</h4>

                        <ul class="nav nav-pills mb-4 bg-light p-1 rounded-pill" id="payment-method-tab" role="tablist">
                            <li class="nav-item flex-fill" role="presentation">
                                <button class="nav-link active rounded-pill w-100" data-bs-toggle="pill" data-bs-target="#upi-qr" type="button">
                                    <i class="bi bi-qr-code me-1"></i> UPI QR Code
                                </button>
                            </li>
                            <li class="nav-item flex-fill" role="presentation">
                                <button class="nav-link rounded-pill w-100" data-bs-toggle="pill" data-bs-target="#card" type="button">
                                    <i class="bi bi-credit-card me-1"></i> Card
                                </button>
                            </li>
                            <li class="nav-item flex-fill" role="presentation">
                                <button class="nav-link rounded-pill w-100" data-bs-toggle="pill" data-bs-target="#upi-id" type="button">
                                    <i class="bi bi-phone me-1"></i> UPI ID
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content">
                            <!-- UPI QR Code Payment -->
                            <div class="tab-pane fade show active" id="upi-qr">
                                <div class="text-center py-3">
                                    <h5 class="fw-bold mb-3">Scan to Pay ₹<?= number_format($final_amount, 2) ?></h5>
                                    <p class="text-muted small mb-4">Open any UPI app (Google Pay, PhonePe, Paytm) and scan the QR code</p>
                                    
                                    <div class="d-flex justify-content-center mb-4">
                                        <div class="p-3 bg-white rounded shadow" style="display: inline-block;">
                                            <img src="<?= $qr_code_url ?>" 
                                                 alt="UPI Payment QR Code" 
                                                 class="img-fluid" 
                                                 style="width: 250px; height: 250px; object-fit: contain;">
                                        </div>
                                    </div>
                                    
                                    <div class="alert alert-info small">
                                        <i class="bi bi-check-circle-fill me-1"></i>
                                        <strong>QR Code Details:</strong><br>
                                        UPI ID: <?= e($upi_id) ?><br>
                                        Amount: ₹<?= number_format($final_amount, 2) ?><br>
                                        Note: <?= e($upi_note) ?>
                                    </div>

                                    <div class="mt-4">
                                        <p class="text-muted small mb-2">After scanning and paying, enter your transaction ID:</p>
                                        <form action="process_payment.php" method="POST" class="row g-2 justify-content-center">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="course_id" value="<?= $course_id ?>">
                                            <input type="hidden" name="amount" value="<?= $final_amount ?>">
                                            <div class="col-auto">
                                                <input type="text" name="payment_id" class="form-control" placeholder="Transaction ID (e.g., T123456789)" required style="min-width: 250px;">
                                            </div>
                                            <div class="col-auto">
                                                <button type="submit" class="btn btn-success fw-bold">Verify Payment</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- Card Payment (Razorpay) -->
                            <div class="tab-pane fade" id="card">
                                <div class="text-center py-4">
                                    <div class="d-flex justify-content-center gap-2 mb-4">
                                        <img src="https://upload.wikimedia.org/wikipedia/commons/b/b5/PayPal.svg" height="24" alt="PayPal">
                                        <img src="https://upload.wikimedia.org/wikipedia/commons/2/2a/Mastercard-logo.svg" height="24" alt="Mastercard">
                                        <img src="https://upload.wikimedia.org/wikipedia/commons/5/5e/Visa_Inc._logo.svg" height="24" alt="Visa">
                                    </div>
                                    
                                    <button
                                        id="razorpay-btn"
                                        type="button"
                                        class="btn btn-accent btn-lg w-100 shadow-sm py-3 fw-bold"
                                        data-razorpay-checkout="1"
                                        data-course-id="<?= $course_id ?>"
                                        data-coupon="<?= e($coupon) ?>"
                                        data-csrf-token="<?= e(csrf_token()) ?>"
                                        data-user-name="<?= e($_SESSION['user_name'] ?? '') ?>"
                                        data-user-email="<?= e($_SESSION['user_email'] ?? '') ?>"
                                        data-description="<?= e('Course Payment - ' . $course['title']) ?>"
                                    >
                                        <i class="bi bi-lock me-2"></i>Pay ₹<?= number_format($final_amount, 2) ?> via Card/Netbanking
                                    </button>
                                    
                                    <p class="text-muted small mt-3">
                                        <i class="bi bi-shield-check me-1"></i> Secured by Razorpay
                                    </p>
                                </div>
                            </div>

                            <!-- UPI ID Payment -->
                            <div class="tab-pane fade" id="upi-id">
                                <div class="text-center py-4">
                                    <img src="https://upload.wikimedia.org/wikipedia/commons/e/e1/UPI-Logo-vector.svg" class="mb-4" height="40">
                                    <p class="text-muted mb-4">Send ₹<?= number_format($final_amount, 2) ?> to the UPI ID below:</p>
                                    
                                    <div class="card bg-light p-3 mb-4" style="max-width: 300px; margin: 0 auto;">
                                        <div class="text-center">
                                            <small class="text-muted">UPI ID</small>
                                            <h5 class="fw-bold mb-0"><?= e($upi_id) ?></h5>
                                            <small class="text-muted">Name: <?= e($upi_name) ?></small>
                                        </div>
                                    </div>
                                    
                                    <div class="alert alert-warning small text-start" style="max-width: 400px; margin: 0 auto;">
                                        <strong>Important:</strong> Include this note when paying:
                                        <code class="d-block mt-2"><?= e($upi_note) ?></code>
                                    </div>

                                    <div class="mt-4">
                                        <p class="text-muted small mb-2">After paying, enter your transaction ID:</p>
                                        <form action="process_payment.php" method="POST" class="row g-2 justify-content-center">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="course_id" value="<?= $course_id ?>">
                                            <input type="hidden" name="amount" value="<?= $final_amount ?>">
                                            <div class="col-auto">
                                                <input type="text" name="payment_id" class="form-control" placeholder="Transaction ID" required style="min-width: 250px;">
                                            </div>
                                            <div class="col-auto">
                                                <button type="submit" class="btn btn-success fw-bold">Verify Payment</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <p class="text-muted small mb-0"><i class="bi bi-shield-lock-fill text-success me-1"></i> Secure 256-bit SSL Encrypted Payment</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Razorpay Integration -->
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>/*
document.getElementById('razorpay-btn').onclick = function() {
    // First create an order
    fetch("/lms/payments/create_order.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "course_id=<?= $course_id ?>"
    })
    .then(res => res.json())
    .then(orderData => {
        if (orderData.status !== "success") {
            alert("Failed to create order: " + (orderData.message || "Unknown error"));
            return;
        }

        var options = {
            "key": "rzp_test_SVsCaBwpIU97K6",
            "amount": orderData.amount,
            "currency": orderData.currency,
            "name": "LearnHub LMS",
            "description": "<?= e($course['title']) ?>",
            "order_id": orderData.order_id,
            "handler": function(response) {
                // Calculate signature for verification
                var crypto = require('crypto');
                var key_secret = "YOUR_SECRET_KEY";
                var generated_signature = crypto
                    .createHmac('sha256', key_secret)
                    .update(orderData.order_id + "|" + response.razorpay_payment_id)
                    .digest('hex');

                // Send payment verification with all required parameters
                fetch("/lms/student/process_payment.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded"
                    },
                    body: "payment_id=" + response.razorpay_payment_id + 
                          "&order_id=" + orderData.order_id +
                          "&signature=" + generated_signature +
                          "&course_id=<?= $course_id ?>"
                })
                .then(res => res.text())
                .then(data => {
                    if (data.trim() === "success") {
                        window.location.href = "/lms/student/success.php";
                    } else {
                        alert("Payment failed: " + data);
                    }
                })
                .catch(err => {
                    console.error("Payment error:", err);
                    alert("Payment failed. Please try again.");
                });
            },
            "prefill": {
                "name": "<?= e($_SESSION['user_name'] ?? '') ?>",
                "email": "<?= e($_SESSION['user_email'] ?? '') ?>",
                "contact": ""
            },
            "theme": {
                "color": "#a435f0"
            }
        };
        
        var rzp = new Razorpay(options);
        rzp.on('payment.failed', function(response) {
            alert("Payment Failed: " + response.error.description);
        });
        rzp.open();
    })
    .catch(err => {
        console.error("Order creation error:", err);
        alert("Failed to create order. Please try again.");
    });
};
*/</script>

<style>
.nav-pills .nav-link { color: #666; font-weight: 600; }
.nav-pills .nav-link.active { background-color: var(--accent); color: white; }
.form-control:focus { border-color: var(--accent); box-shadow: 0 0 0 0.25rem rgba(164, 53, 240, 0.25); }
</style>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
