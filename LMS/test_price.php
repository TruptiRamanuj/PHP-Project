<?php
/**
 * Simple test to check course price fetching
 */

require_once 'includes/db.php';

$course_id = 1; // Test with first course

echo "<h2>Testing Course Price Fetching</h2>";

// Test the exact query used in course.php
$course = db_fetch_one($conn, "SELECT price FROM courses WHERE id=?", "i", [$course_id]);

if ($course) {
    echo "<p>✅ Course found</p>";
    echo "<p>Database price: " . $course['price'] . "</p>";
    echo "<p>PHP float cast: " . (float)$course['price'] . "</p>";
    echo "<p>Razorpay amount (paise): " . ($course['price'] * 100) . "</p>";
    echo "<p>Formatted: ₹" . number_format($course['price'], 2) . "</p>";
} else {
    echo "<p>❌ Course not found</p>";
}

// Test the exact query used in student/payment.php
$course2 = db_fetch_one($conn, "SELECT * FROM courses WHERE id=? AND status='approved'", "i", [$course_id]);

if ($course2) {
    echo "<p>✅ Course found (with status check)</p>";
    echo "<p>Database price: " . $course2['price'] . "</p>";
    echo "<p>PHP float cast: " . (float)$course2['price'] . "</p>";
    echo "<p>Razorpay amount (paise): " . ($course2['price'] * 100) . "</p>";
    echo "<p>Formatted: ₹" . number_format($course2['price'], 2) . "</p>";
} else {
    echo "<p>❌ Course not found (with status check)</p>";
}

echo "<h3>Debug Info:</h3>";
echo "<p>Course ID: $course_id</p>";
echo "<p>Current time: " . date('Y-m-d H:i:s') . "</p>";
echo "<p>Database host: " . ($conn->host_info ?? 'Unknown') . "</p>";