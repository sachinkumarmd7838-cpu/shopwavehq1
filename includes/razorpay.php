<?php

declare(strict_types=1);

/**
 * Razorpay integration helpers
 * - create_order: server-side order creation
 * - verify_signature: server-side verification after payment
 */

function razorpay_create_order(float $amount, string $receipt): array
{
    $keyId = defined('RAZORPAY_KEY_ID') ? (string)RAZORPAY_KEY_ID : '';
    $keySecret = defined('RAZORPAY_KEY_SECRET') ? (string)RAZORPAY_KEY_SECRET : '';

    if ($keyId === '' || $keySecret === '') {
        throw new RuntimeException('Razorpay credentials not configured.');
    }

    $url = 'https://api.razorpay.com/v1/orders';
    $payload = [
        'amount' => (int)round($amount * 100), // paise
        'currency' => 'INR',
        'receipt' => $receipt,
        'payment_capture' => 1,
    ];

    $headers = [
        'Content-Type: application/json',
        'Authorization: Basic ' . base64_encode($keyId . ':' . $keySecret),
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_SLASHES));

    $resp = curl_exec($ch);
    $errNo = curl_errno($ch);
    $err = curl_error($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errNo !== 0 || $http !== 200) {
        throw new RuntimeException('Razorpay order creation failed: http=' . $http . ' err=' . $err);
    }

    $data = json_decode($resp, true);
    if (!is_array($data) || empty($data['id'])) {
        throw new RuntimeException('Invalid Razorpay order response.');
    }

    return $data;
}

function razorpay_verify_signature(string $orderId, string $paymentId, string $signature): bool
{
    $keySecret = defined('RAZORPAY_KEY_SECRET') ? (string)RAZORPAY_KEY_SECRET : '';
    if ($keySecret === '') {
        return false;
    }

    $generated = hash_hmac('sha256', $orderId . '|' . $paymentId, $keySecret);
    return hash_equals($generated, $signature);
}
