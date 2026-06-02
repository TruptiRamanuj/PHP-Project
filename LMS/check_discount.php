<?php
require_once 'includes/db.php';

$course = db_fetch_one($conn, "SELECT id, title, price, discount_price FROM courses WHERE id=1");
echo "<h2>Course 1 Details</h2>";
echo "<p><strong>ID:</strong> " . $course['id'] . "</p>";
echo "<p><strong>Title:</strong> " . $course['title'] . "</p>";
echo "<p><strong>Price:</strong> " . $course['price'] . "</p>";
echo "<p><strong>Discount Price:</strong> " . ($course['discount_price'] ?? 'NULL') . "</p>";

// Check all courses
echo "<h2>All Courses</h2>";
$courses = db_fetch_all($conn, "SELECT id, title, price, discount_price FROM courses ORDER BY id");
echo "<table border='1'><tr><th>ID</th><th>Title</th><th>Price</th><th>Discount Price</th></tr>";
foreach ($courses as $c) {
    echo "<tr><td>{$c['id']}</td><td>{$c['title']}</td><td>{$c['price']}</td><td>" . ($c['discount_price'] ?? 'NULL') . "</td></tr>";
}
echo "</table>";
?>