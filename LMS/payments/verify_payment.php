<?php
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/razorpay.php';

header('Content-Type: application/json');

function verify_payment_response(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    verify_payment_response([
        'success' => false,
        'message' => 'Invalid request method.',
    ], 405);
}

if (!is_logged_in() || !is_student()) {
    verify_payment_response([
        'success' => false,
        'message' => 'Your login session has expired. Please log in again.',
    ], 401);
}

if (
    empty($_POST['csrf_token']) ||
    !hash_equals(csrf_token(), (string)$_POST['csrf_token'])
) {
    verify_payment_response([
        'success' => false,
        'message' => 'Invalid CSRF token. Refresh the page and try again.',
    ], 403);
}

if (!razorpay_secret_configured()) {
    verify_payment_response([
        'success' => false,
        'message' => 'Razorpay secret key is not configured yet. Update includes/razorpay.php first.',
    ], 500);
}

$userId = current_user_id();
$paymentId = trim((string)($_POST['razorpay_payment_id'] ?? $_POST['payment_id'] ?? ''));
$orderId = trim((string)($_POST['razorpay_order_id'] ?? $_POST['order_id'] ?? ''));
$signature = trim((string)($_POST['razorpay_signature'] ?? $_POST['signature'] ?? ''));

if ($paymentId === '' || $orderId === '' || $signature === '') {
    verify_payment_response([
        'success' => false,
        'message' => 'Missing Razorpay payment data.',
    ], 422);
}

$pendingOrders = $_SESSION['razorpay_orders'] ?? [];
$pendingOrder = $pendingOrders[$orderId] ?? null;

if (!$pendingOrder || (int)$pendingOrder['user_id'] !== $userId) {
    verify_payment_response([
        'success' => false,
        'message' => 'Order session not found. Please create a new order and try again.',
    ], 409);
}

if (!razorpay_verify_signature($orderId, $paymentId, $signature)) {
    error_log("Razorpay signature mismatch for order {$orderId} and payment {$paymentId}");

    verify_payment_response([
        'success' => false,
        'message' => 'Signature verification failed. Check that your Razorpay secret key matches the key id.',
    ], 400);
}

$paymentResult = razorpay_api_request('GET', '/payments/' . rawurlencode($paymentId));

if (!$paymentResult['ok'] || empty($paymentResult['body'])) {
    error_log('Razorpay payment fetch failed: ' . ($paymentResult['curl_error'] ?: $paymentResult['raw']));

    verify_payment_response([
        'success' => false,
        'message' => 'Could not verify payment with Razorpay.',
        'debug' => $paymentResult['body']['error']['description'] ?? $paymentResult['curl_error'] ?: 'Check your payment id and Razorpay credentials.',
    ], 502);
}

$payment = $paymentResult['body'];
$paymentOrderId = (string)($payment['order_id'] ?? '');
$paymentStatus = (string)($payment['status'] ?? '');
$paidAmountPaise = (int)($payment['amount'] ?? 0);
$courseId = (int)$pendingOrder['course_id'];
$amount = (float)$pendingOrder['amount'];
$expectedAmountPaise = (int)$pendingOrder['amount_paise'];
$couponCode = trim((string)($pendingOrder['coupon'] ?? ''));

if ($paymentOrderId !== $orderId) {
    verify_payment_response([
        'success' => false,
        'message' => 'Order id mismatch.',
    ], 400);
}

if ($paymentStatus !== 'captured') {
    verify_payment_response([
        'success' => false,
        'message' => 'Payment is not captured yet. Enable auto-capture in Razorpay or retry after a moment.',
    ], 400);
}

if ($paidAmountPaise !== $expectedAmountPaise) {
    verify_payment_response([
        'success' => false,
        'message' => 'Paid amount does not match the order amount.',
    ], 400);
}

$course = db_fetch_one(
    $conn,
    "SELECT id, title, price FROM courses WHERE id=? AND status='approved'",
    "i",
    [$courseId]
);

if (!$course) {
    verify_payment_response([
        'success' => false,
        'message' => 'Course no longer exists.',
    ], 404);
}

$existingPayment = db_fetch_one(
    $conn,
    "SELECT id, enrollment_id FROM payments WHERE transaction_id=?",
    "s",
    [$paymentId]
);

if ($existingPayment) {
    $_SESSION['last_enrollment'] = [
        'course_id' => $courseId,
        'amount' => $amount,
        'payment_id' => $paymentId,
    ];
    unset($_SESSION['razorpay_orders'][$orderId]);

    verify_payment_response([
        'success' => true,
        'message' => 'Payment already verified.',
        'redirect_url' => '/lms/student/success.php',
    ]);
}

$paymentMethod = (string)($payment['method'] ?? 'card');
if (!in_array($paymentMethod, ['upi', 'card', 'netbanking', 'wallet', 'cash'], true)) {
    $paymentMethod = 'card';
}

$conn->begin_transaction();

try {
    $existingEnrollment = db_fetch_one(
        $conn,
        "SELECT id, coupon_code FROM enrollments WHERE user_id=? AND course_id=?",
        "ii",
        [$userId, $courseId]
    );

    if ($existingEnrollment) {
        $enrollmentId = (int)$existingEnrollment['id'];

        if ($couponCode !== '' && empty($existingEnrollment['coupon_code'])) {
            db_query(
                $conn,
                "UPDATE enrollments SET amount_paid=?, coupon_code=? WHERE id=?",
                "dsi",
                [$amount, $couponCode, $enrollmentId]
            );
        } else {
            db_query(
                $conn,
                "UPDATE enrollments SET amount_paid=? WHERE id=?",
                "di",
                [$amount, $enrollmentId]
            );
        }
    } else {
        if ($couponCode !== '') {
            db_query(
                $conn,
                "INSERT INTO enrollments (user_id, course_id, amount_paid, coupon_code, enrolled_at) VALUES (?, ?, ?, ?, NOW())",
                "iids",
                [$userId, $courseId, $amount, $couponCode]
            );
        } else {
            db_query(
                $conn,
                "INSERT INTO enrollments (user_id, course_id, amount_paid, enrolled_at) VALUES (?, ?, ?, NOW())",
                "iid",
                [$userId, $courseId, $amount]
            );
        }

        $enrollmentId = (int)$conn->insert_id;

        if ($couponCode !== '') {
            db_query(
                $conn,
                "UPDATE coupons SET used_count = used_count + 1 WHERE code=?",
                "s",
                [$couponCode]
            );
        }
    }

    db_query(
        $conn,
        "INSERT INTO payments
        (user_id, course_id, enrollment_id, amount, payment_method, payment_status, transaction_id, paid_at)
        VALUES (?, ?, ?, ?, ?, 'success', ?, NOW())",
        "iiidss",
        [$userId, $courseId, $enrollmentId, $amount, $paymentMethod, $paymentId]
    );

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    error_log('Payment verification DB failure: ' . $e->getMessage());

    verify_payment_response([
        'success' => false,
        'message' => 'Payment was captured, but the LMS could not save the enrollment.',
    ], 500);
}

$_SESSION['last_enrollment'] = [
    'course_id' => $courseId,
    'amount' => $amount,
    'payment_id' => $paymentId,
];

unset($_SESSION['razorpay_orders'][$orderId]);

verify_payment_response([
    'success' => true,
    'message' => 'Payment verified successfully.',
    'redirect_url' => '/lms/student/success.php',
]);
