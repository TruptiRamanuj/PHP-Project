<?php
require_once __DIR__ . '/../includes/db.php';

$webhookSecret = "YOUR_WEBHOOK_SECRET";

$payload = file_get_contents("php://input");
$signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';

// Verify webhook
$expected = hash_hmac('sha256', $payload, $webhookSecret);

if ($expected !== $signature) {
    http_response_code(400);
    exit("Invalid signature");
}

$data = json_decode($payload, true);

// Payment success event
if ($data['event'] === 'payment.captured') {

    $payment = $data['payload']['payment']['entity'];

    $order_id = $payment['order_id'];
    $payment_id = $payment['id'];
    $amount = $payment['amount'] / 100;

    // TODO: find course by order_id
    // then enroll user automatically
}

http_response_code(200);
echo "OK";