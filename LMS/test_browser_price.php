<?php
/**
 * Simple test to show what price the browser receives
 * This bypasses all caching
 */
require_once 'includes/db.php';

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$course_id = 1;
$course = db_fetch_one($conn, "SELECT id, title, price FROM courses WHERE id=?", "i", [$course_id]);

$html = '<!DOCTYPE html>
<html>
<head>
    <title>Price Test - No Cache</title>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
</head>
<body>
    <h1>Direct Price Test</h1>
    <p><strong>Course ID:</strong> ' . $course['id'] . '</p>
    <p><strong>Course Title:</strong> ' . htmlspecialchars($course['title']) . '</p>
    <p><strong>Database Price:</strong> &#8377;' . $course['price'] . '</p>
    <p><strong>PHP Float:</strong> &#8377;' . (float)$course['price'] . '</p>
    <p><strong>Formatted:</strong> &#8377;' . number_format($course['price'], 2) . '</p>
    <p><strong>Razorpay Amount:</strong> ' . ($course['price'] * 100) . ' paise</p>
    
    <h2>JavaScript Test</h2>
    <div id="js-price"></div>
    <script>
        var price = ' . (float)$course['price'] . ';
        var jsContent = "<p><strong>JS Price:</strong> &#8377;" + price + "</p>";
        jsContent += "<p><strong>JS Razorpay:</strong> " + Math.round(price * 100) + " paise</p>";
        document.getElementById("js-price").innerHTML = jsContent;
        console.log("Price from PHP:", price);
        console.log("Razorpay amount:", Math.round(price * 100));
    </script>
    
    <h2>Links to Test</h2>
    <ul>
        <li><a href="course.php?id=1">Go to Course 1 Page</a></li>
        <li><a href="student/payment.php?course_id=1">Go to Payment Page</a></li>
        <li><a href="check_prices.php">Check All Prices</a></li>
    </ul>
    
    <div style="background: #f0f0f0; padding: 20px; margin-top: 20px;">
        <h3>If you see &#8377;1 on course page but correct price here:</h3>
        <ol>
            <li>Clear browser cache (Ctrl+Shift+Delete)</li>
            <li>Try incognito/private mode</li>
            <li>Restart Apache in XAMPP</li>
            <li>Check if there is any JavaScript overriding the price</li>
        </ol>
    </div>
</body>
</html>';

echo $html;
