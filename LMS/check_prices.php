<?php
/**
 * Diagnostic Script to Check Course Prices in Database
 * Use this to verify that course prices are correctly set
 * 
 * Access: http://localhost/lms/check_prices.php
 */

require_once 'includes/db.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Course Price Diagnostic</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css' rel='stylesheet'>
    <style>
        body { padding: 20px; background: #f8f9fa; }
        .card { margin-bottom: 20px; }
        .price-ok { color: green; font-weight: bold; }
        .price-zero { color: orange; font-weight: bold; }
        .price-wrong { color: red; font-weight: bold; }
        pre { background: #f0f0f0; padding: 15px; border-radius: 5px; }
    </style>
</head>
<body>
<div class='container'>
    <h1 class='mb-4'>🔍 Course Price Diagnostic Tool</h1>
    
    <div class='card'>
        <div class='card-body'>
            <h5 class='card-title'>Database Connection</h5>
            <p class='card-text'>";

// Test database connection
try {
    echo "✅ Connected to database: <strong>" . ($conn->host_info ?? 'Unknown') . "</strong><br>";
    echo "✅ Database name: <strong>lms_db</strong><br>";
} catch (Exception $e) {
    echo "❌ Connection failed: " . $e->getMessage();
}

echo "</p>
        </div>
    </div>
    
    <div class='card'>
        <div class='card-body'>
            <h5 class='card-title'>📚 All Courses and Their Prices</h5>
            <table class='table table-striped'>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Course Title</th>
                        <th>Price (DB)</th>
                        <th>Price (Formatted)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>";

// Fetch all courses
$courses = db_fetch_all($conn, "SELECT id, title, price, status FROM courses ORDER BY id");

foreach ($courses as $course) {
    $price = (float)$course['price'];
    $formatted = '₹' . number_format($price, 2);
    
    // Determine status
    if ($price == 0) {
        $status = "<span class='price-zero'>FREE Course</span>";
    } elseif ($price == 1) {
        $status = "<span class='price-wrong'>❌ WRONG PRICE (₹1)</span>";
    } elseif ($price < 0) {
        $status = "<span class='price-wrong'>❌ NEGATIVE PRICE</span>";
    } elseif ($price < 100) {
        $status = "<span class='price-wrong'>⚠️ SUSPICIOUSLY LOW</span>";
    } else {
        $status = "<span class='price-ok'>✅ OK</span>";
    }
    
    echo "<tr>
            <td>{$course['id']}</td>
            <td>" . htmlspecialchars($course['title']) . "</td>
            <td>{$course['price']}</td>
            <td>$formatted</td>
            <td>$status</td>
          </tr>";
}

echo "</tbody>
            </table>
        </div>
    </div>
    
    <div class='card'>
        <div class='card-body'>
            <h5 class='card-title'>🔧 Test Price Calculation</h5>
            <p>Testing how prices are calculated in payment.php:</p>";

// Test with a few courses
$test_courses = db_fetch_all($conn, "SELECT id, title, price FROM courses WHERE status='approved' LIMIT 3");

foreach ($test_courses as $course) {
    $amount = (float)$course['price'];
    if ($amount < 0) $amount = 0;
    $final_amount = $amount;
    $razorpay_amount = round($final_amount * 100);
    
    echo "<div class='mb-3'>
            <strong>Course:</strong> " . htmlspecialchars($course['title']) . "<br>
            <strong>Database Price:</strong> {$course['price']}<br>
            <strong>PHP (float) cast:</strong> $amount<br>
            <strong>Razorpay Amount (paise):</strong> $razorpay_amount<br>
            <strong>Final Display:</strong> ₹" . number_format($final_amount, 2) . "
          </div>";
}

echo "</div>
    </div>
    
    <div class='card'>
        <div class='card-body'>
            <h5 class='card-title'>📊 Price Statistics</h5>";

$stats = db_fetch_one($conn, "SELECT 
    COUNT(*) as total_courses,
    COUNT(CASE WHEN price = 0 THEN 1 END) as free_courses,
    COUNT(CASE WHEN price = 1 THEN 1 END) as one_rupee_courses,
    MIN(price) as min_price,
    MAX(price) as max_price,
    AVG(price) as avg_price
FROM courses WHERE status='approved'");

echo "<ul class='list-group'>
        <li class='list-group-item'>Total Approved Courses: <strong>{$stats['total_courses']}</strong></li>
        <li class='list-group-item'>Free Courses: <strong>{$stats['free_courses']}</strong></li>
        <li class='list-group-item'>Courses with ₹1 Price: <strong>{$stats['one_rupee_courses']}</strong></li>
        <li class='list-group-item'>Minimum Price: <strong>₹" . number_format($stats['min_price'], 2) . "</strong></li>
        <li class='list-group-item'>Maximum Price: <strong>₹" . number_format($stats['max_price'], 2) . "</strong></li>
        <li class='list-group-item'>Average Price: <strong>₹" . number_format($stats['avg_price'], 2) . "</strong></li>
      </ul>";

echo "</div>
    </div>
    
    <div class='card'>
        <div class='card-body'>
            <h5 class='card-title'>💡 Recommendations</h5>
            <div class='alert alert-info'>
                <strong>If you see courses with ₹1 price:</strong><br>
                1. Your database may not have been updated with the correct prices<br>
                2. Re-import the database.sql file to restore correct prices<br>
                3. Or manually update prices using this SQL:<br>
                <code>UPDATE courses SET price = 1499 WHERE id = 1;</code> (adjust as needed)<br><br>
                <strong>Expected prices from database.sql:</strong><br>
                - Course 1 (PHP): ₹1,499<br>
                - Course 2 (Python DS): ₹1,999<br>
                - Course 3 (HTML/CSS/JS): ₹999<br>
                - Course 4 (React): ₹1,799<br>
                - Course 5 (UI/UX): ₹1,299<br>
                - Course 6 (Intro): FREE<br>
                - Course 7 (Node.js): ₹1,599<br>
                - Course 8 (MySQL): ₹899<br>
                - Course 9 (ML): ₹2,499<br>
                - Course 10 (DSA): ₹1,999<br>
                - Course 11 (Django): ₹1,799
            </div>
        </div>
    </div>
    
    <div class='text-center mt-4'>
        <a href='student/payment.php?course_id=1' class='btn btn-primary'>Test Payment Page (Course 1)</a>
        <a href='course.php?id=1' class='btn btn-secondary ms-2'>View Course 1</a>
    </div>
</div>
</body>
</html>";
