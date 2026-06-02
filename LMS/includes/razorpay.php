<?php
/**
 * Razorpay configuration and helper functions.
 *
 * Replace the secret below with your real Razorpay secret key.
 * Never expose the secret key in JavaScript.
 */

if (!defined('RAZORPAY_KEY_ID')) {
    define('RAZORPAY_KEY_ID', getenv('RAZORPAY_KEY_ID') ?: 'rzp_test_SVsCaBwpIU97K6');
}

if (!defined('RAZORPAY_KEY_SECRET')) {
    define('RAZORPAY_KEY_SECRET', getenv('RAZORPAY_KEY_SECRET') ?: 'IdM2BqfwADdyQ6FyPyf0kM93');
}

function razorpay_key_id(): string
{
    return RAZORPAY_KEY_ID;
}

function razorpay_secret_configured(): bool
{
    return RAZORPAY_KEY_SECRET !== ''
        && !str_contains(RAZORPAY_KEY_SECRET, 'PASTE_YOUR_REAL')
        && !str_contains(RAZORPAY_KEY_SECRET, 'YOUR_SECRET_KEY');
}

function razorpay_verify_signature(string $orderId, string $paymentId, string $signature): bool
{
    $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, RAZORPAY_KEY_SECRET);
    return hash_equals($expected, $signature);
}

function razorpay_api_request(string $method, string $endpoint, ?array $payload = null): array
{
    $url = 'https://api.razorpay.com/v1/' . ltrim($endpoint, '/');
    $ch = curl_init($url);

    $headers = ['Accept: application/json'];
    if ($payload !== null) {
        $headers[] = 'Content-Type: application/json';
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_USERPWD => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);

    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }

    $raw = curl_exec($ch);
    $curlError = curl_error($ch);
    $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $body = json_decode($raw ?: '', true);

    return [
        'ok' => $curlError === '' && $statusCode >= 200 && $statusCode < 300 && is_array($body),
        'status' => $statusCode,
        'body' => is_array($body) ? $body : null,
        'raw' => $raw ?: '',
        'curl_error' => $curlError,
    ];
}
