<?php
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/razorpay.php';

header('Content-Type: application/json');

function create_order_response(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    create_order_response([
        'success' => false,
        'message' => 'Invalid request method.',
    ], 405);
}

if (!is_logged_in() || !is_student()) {
    create_order_response([
        'success' => false,
        'message' => 'Please log in as a student before paying.',
    ], 401);
}

if (
    empty($_POST['csrf_token']) ||
    !hash_equals(csrf_token(), (string)$_POST['csrf_token'])
) {
    create_order_response([
        'success' => false,
        'message' => 'Invalid CSRF token. Refresh the page and try again.',
    ], 403);
}

if (!razorpay_secret_configured()) {
    create_order_response([
        'success' => false,
        'message' => 'Razorpay secret key is not configured yet. Update includes/razorpay.php first.',
    ], 500);
}

$userId = current_user_id();
$courseId = (int)($_POST['course_id'] ?? 0);
$couponCode = trim((string)($_POST['coupon'] ?? ''));

if ($courseId <= 0) {
    create_order_response([
        'success' => false,
        'message' => 'Invalid course selected.',
    ], 422);
}

$course = db_fetch_one(
    $conn,
    "SELECT id, title, price FROM courses WHERE id=? AND status='approved'",
    "i",
    [$courseId]
);

if (!$course) {
    create_order_response([
        'success' => false,
        'message' => 'Course not found.',
    ], 404);
}

if (is_enrolled($conn, $userId, $courseId)) {
    create_order_response([
        'success' => false,
        'message' => 'You are already enrolled in this course.',
    ], 409);
}

$amount = (float)$course['price'];
$couponApplied = '';

if ($couponCode !== '' && $amount > 0) {
    $couponResult = apply_coupon($conn, $couponCode, $amount);
    if (!$couponResult['valid']) {
        create_order_response([
            'success' => false,
            'message' => $couponResult['msg'] ?? 'Invalid coupon code.',
        ], 422);
    }

    $amount = (float)$couponResult['final'];
    $couponApplied = $couponCode;
}

if ($amount <= 0) {
    create_order_response([
        'success' => false,
        'message' => 'This course is free. No payment is required.',
    ], 422);
}

$amountPaise = (int)round($amount * 100);
$receipt = 'course_' . $courseId . '_user_' . $userId . '_' . time();

$apiResult = razorpay_api_request('POST', '/orders', [
    'amount' => $amountPaise,
    'currency' => 'INR',
    'receipt' => $receipt,
    'notes' => [
        'course_id' => (string)$courseId,
        'user_id' => (string)$userId,
        'coupon' => $couponApplied,
    ],
]);

if (!$apiResult['ok'] || empty($apiResult['body']['id'])) {
    error_log('Razorpay create order failed: ' . ($apiResult['curl_error'] ?: $apiResult['raw']));

    create_order_response([
        'success' => false,
        'message' => 'Unable to create Razorpay order.',
        'debug' => $apiResult['body']['error']['description'] ?? $apiResult['curl_error'] ?: 'Check your Razorpay credentials and endpoint path.',
    ], 502);
}

$orderId = $apiResult['body']['id'];

if (!isset($_SESSION['razorpay_orders']) || !is_array($_SESSION['razorpay_orders'])) {
    $_SESSION['razorpay_orders'] = [];
}

foreach ($_SESSION['razorpay_orders'] as $existingOrderId => $existingOrder) {
    $createdAt = (int)($existingOrder['created_at'] ?? 0);
    if ($createdAt && $createdAt < (time() - 3600)) {
        unset($_SESSION['razorpay_orders'][$existingOrderId]);
    }
}

$_SESSION['razorpay_orders'][$orderId] = [
    'user_id' => $userId,
    'course_id' => $courseId,
    'amount' => $amount,
    'amount_paise' => $amountPaise,
    'coupon' => $couponApplied,
    'created_at' => time(),
];

create_order_response([
    'success' => true,
    'key' => razorpay_key_id(),
    'order_id' => $orderId,
    'amount' => $amountPaise,
    'currency' => 'INR',
    'description' => 'Course Payment - ' . $course['title'],
]);
