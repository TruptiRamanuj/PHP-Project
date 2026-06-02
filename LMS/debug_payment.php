<?php
/**
 * Complete Payment Debug Tool
 * Shows exactly what values are being used at each step
 */
require_once 'includes/db.php';

// Set headers to prevent caching
header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 1;

// Fetch course from database
$course = db_fetch_one($conn, 
    "SELECT id, title, price FROM courses WHERE id = ? AND status = 'approved'", 
    "i", 
    [$course_id]
);

if (!$course) {
    die("Course not found or not approved. Try course_id=1");
}

// Calculate amounts
$db_price = $course['price'];
$php_float = (float)$db_price;
$razorpay_paise = round($php_float * 100);
$razorpay_rupees = $razorpay_paise / 100;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Debug - Course <?php echo $course_id; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 20px; background: #f8f9fa; }
        .debug-box { 
            background: #fff; 
            border: 2px solid #dee2e6; 
            border-radius: 8px; 
            padding: 20px; 
            margin-bottom: 20px; 
        }
        .debug-value { 
            font-family: 'Courier New', monospace; 
            background: #f8f9fa; 
            padding: 10px; 
            border-radius: 4px; 
            font-size: 1.1em; 
        }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .warning { color: #ffc107; font-weight: bold; }
    </style>
</head>
<body>
<div class="container">
    <h1 class="mb-4">🔍 Payment Debug Tool</h1>
    
    <div class="debug-box">
        <h4>Step 1: Database Fetch</h4>
        <p><strong>Course ID:</strong> <?php echo $course['id']; ?></p>
        <p><strong>Course Title:</strong> <?php echo htmlspecialchars($course['title']); ?></p>
        <p><strong>Database Price (raw):</strong> <span class="debug-value"><?php echo $db_price; ?></span></p>
        <p><strong>Database Price (type):</strong> <span class="debug-value"><?php echo gettype($db_price); ?></span></p>
    </div>
    
    <div class="debug-box">
        <h4>Step 2: PHP Processing</h4>
        <p><strong>PHP Float Cast:</strong> <span class="debug-value"><?php echo $php_float; ?></span></p>
        <p><strong>PHP Float Type:</strong> <span class="debug-value"><?php echo gettype($php_float); ?></span></p>
        <p><strong>Razorpay Amount (Paise):</strong> <span class="debug-value"><?php echo $razorpay_paise; ?></span></p>
        <p><strong>Razorpay Amount (Rupees):</strong> <span class="debug-value">₹<?php echo $razorpay_rupees; ?></span></p>
    </div>
    
    <div class="debug-box">
        <h4>Step 3: JavaScript Output</h4>
        <p><strong>PHP outputs this JavaScript:</strong></p>
        <pre class="debug-value">var coursePrice = <?= $php_float ?>;
var razorpayAmount = Math.round(coursePrice * 100);
console.log("Course Price: ₹" + coursePrice);
console.log("Razorpay Amount (paise): " + razorpayAmount);</pre>
        
        <p><strong>Expected JavaScript values:</strong></p>
        <ul>
            <li><code>coursePrice</code> = <strong><?php echo $php_float; ?></strong></li>
            <li><code>razorpayAmount</code> = <strong><?php echo $razorpay_paise; ?></strong> paise</li>
            <li>Razorpay should show: <strong>₹<?php echo number_format($razorpay_rupees, 2); ?></strong></li>
        </ul>
    </div>
    
    <div class="debug-box">
        <h4>Step 4: Test Razorpay Popup</h4>
        <button id="testRazorpayBtn" class="btn btn-primary btn-lg">
            Test Razorpay with Correct Amount
        </button>
        <p class="mt-2 text-muted">Click to see if Razorpay shows the correct amount</p>
    </div>
    
    <div class="debug-box">
        <h4>Step 5: Verification</h4>
        <?php if ($razorpay_paise > 100): ?>
            <p class="success">✅ Amount is CORRECT! Should show ₹<?php echo number_format($razorpay_rupees, 2); ?> in Razorpay</p>
        <?php else: ?>
            <p class="error">❌ Amount is WRONG! Shows only ₹<?php echo number_format($razorpay_rupees, 2); ?></p>
        <?php endif; ?>
        
        <?php if ($db_price == 1): ?>
            <p class="error">⚠️ WARNING: Database price is ₹1! This is the root cause.</p>
        <?php endif; ?>
    </div>
    
    <div class="debug-box">
        <h4>Quick Links</h4>
        <ul>
            <li><a href="course.php?id=<?php echo $course_id; ?>">Go to Course Page</a></li>
            <li><a href="student/payment.php?course_id=<?php echo $course_id; ?>">Go to Payment Page</a></li>
            <li><a href="check_prices.php">Check All Course Prices</a></li>
        </ul>
    </div>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
// Show the actual values in console
var coursePrice = <?= $php_float ?>;
var razorpayAmount = Math.round(coursePrice * 100);
console.log("=== PAYMENT DEBUG ===");
console.log("Course Price: ₹" + coursePrice);
console.log("Razorpay Amount (paise): " + razorpayAmount);
console.log("Razorpay Amount (rupees): ₹" + (razorpayAmount / 100));

document.getElementById('testRazorpayBtn').onclick = function() {
    console.log("Opening Razorpay with amount:", razorpayAmount, "paise");
    
    var options = {
        "key": "rzp_test_SVsCaBwpIU97K6",
        "amount": razorpayAmount,
        "currency": "INR",
        "name": "LearnHub LMS",
        "description": "Debug Test - <?php echo addslashes($course['title']); ?>",
        "handler": function(response) {
            alert("Payment ID: " + response.razorpay_payment_id);
        },
        "prefill": {
            "name": "Test User",
            "email": "test@example.com",
            "contact": "9999999999"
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
};
</script>
</body>
</html>