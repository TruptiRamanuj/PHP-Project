<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

verify_csrf();
require_role('student', '/lms/login.php');

$uid = current_user_id();

/* ───────── INPUT ───────── */
$course_id  = (int)($_POST['course_id'] ?? 0);
$payment_id = $_POST['payment_id'] ?? '';
$order_id   = $_POST['order_id'] ?? '';
$signature  = $_POST['signature'] ?? '';

if (!$course_id || !$payment_id || !$order_id || !$signature) {
    exit("error: missing data");
}

/* ───────── VERIFY SIGNATURE ───────── */
$key_secret = "rzp_test_YOUR_SECRET_KEY"; // 🔥 PUT YOUR SECRET

$generated_signature = hash_hmac(
    "sha256",
    $order_id . "|" . $payment_id,
    $key_secret
);

if (!hash_equals($generated_signature, $signature)) {
    exit("error: signature mismatch");
}

/* ───────── VERIFY PAYMENT WITH RAZORPAY ───────── */
$ch = curl_init("https://api.razorpay.com/v1/payments/" . $payment_id);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, "rzp_test_YOUR_KEY:rzp_test_YOUR_SECRET_KEY");

$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

if (!$data || $data['status'] !== 'captured') {
    exit("error: payment not captured");
}

/* ───────── GET COURSE ───────── */
$course = db_fetch_one($conn,
    "SELECT price FROM courses WHERE id=?",
    "i",
    [$course_id]
);

if (!$course) exit("error: course not found");

$amount = (float)$course['price'];
$paid_amount = $data['amount'] / 100;

if ($paid_amount != $amount) {
    exit("error: amount mismatch");
}

/* ───────── CHECK DUPLICATE PAYMENT ───────── */
$exists = db_fetch_one($conn,
    "SELECT id FROM payments WHERE transaction_id=?",
    "s",
    [$payment_id]
);

if ($exists) {
    echo "success";
    exit;
}

/* ───────── ENROLL USER ───────── */
$already = db_fetch_one($conn,
    "SELECT id FROM enrollments WHERE user_id=? AND course_id=?",
    "ii",
    [$uid, $course_id]
);

if (!$already) {
    db_query($conn,
        "INSERT INTO enrollments (user_id, course_id, enrolled_at)
         VALUES (?, ?, NOW())",
        "ii",
        [$uid, $course_id]
    );
    $enrollment_id = $conn->insert_id;
} else {
    $enrollment_id = $already['id'];
}

/* ───────── SAVE PAYMENT ───────── */
db_query($conn,
    "INSERT INTO payments 
    (user_id, course_id, enrollment_id, amount, payment_method, payment_status, transaction_id, paid_at)
    VALUES (?, ?, ?, ?, 'razorpay', 'success', ?, NOW())",
    "iiids",
    [$uid, $course_id, $enrollment_id, $amount, $payment_id]
);

/* ───────── SUCCESS ───────── */
$_SESSION['last_enrollment'] = [
    'course_id'  => $course_id,
    'amount'     => $amount,
    'payment_id' => $payment_id
];

echo "success";
exit;