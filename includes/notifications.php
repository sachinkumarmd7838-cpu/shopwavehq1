<?php

declare(strict_types=1);

function notification_log(PDO $pdo, string $channel, string $event, string $recipient, string $status, string $message, ?string $provider = null, ?string $providerResponse = null): void
{
    $stmt = $pdo->prepare('INSERT INTO notifications (channel, event, recipient, status, message, provider, provider_response) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$channel, $event, $recipient, $status, $message, $provider, $providerResponse]);
}

function send_admin_email_order_alert(PDO $pdo, string $subject, string $message): void
{
    $to = ADMIN_ALERT_EMAIL;
    $provider = 'PHP_MAIL';

    $headers = [];
    $headers[] = 'From: ' . APP_NAME . ' <no-reply@localhost>';
    $headers[] = 'Content-Type: text/plain; charset=UTF-8';

    $sent = false;
    $providerResponse = null;

    if (function_exists('mail')) {
        $sent = @mail($to, $subject, $message, implode("\r\n", $headers));
        $providerResponse = $sent ? 'mail():sent' : 'mail():failed_or_disabled';
    } else {
        $providerResponse = 'mail():not_available';
    }

    if ($sent) {
        notification_log($pdo, 'EMAIL', 'ORDER_PLACED', $to, 'SENT', $message, $provider, $providerResponse);
        return;
    }

    notification_log($pdo, 'EMAIL', 'ORDER_PLACED', $to, 'LOGGED_ONLY', $message, $provider, $providerResponse);
}

function send_admin_whatsapp_order_alert(PDO $pdo, string $message): void
{
    $to = ADMIN_WHATSAPP_NUMBER;

    $token = defined('WHATSAPP_TOKEN') ? (string)WHATSAPP_TOKEN : '';
    $phoneNumberId = defined('WHATSAPP_PHONE_NUMBER_ID') ? (string)WHATSAPP_PHONE_NUMBER_ID : '';

    $provider = 'WHATSAPP_CLOUD_API';

    if ($token === '' || $phoneNumberId === '') {
        notification_log($pdo, 'WHATSAPP', 'ORDER_PLACED', $to, 'LOGGED_ONLY', $message, $provider, 'not_configured');
        return;
    }

    $url = 'https://graph.facebook.com/v20.0/' . rawurlencode($phoneNumberId) . '/messages';
    $payload = [
        'messaging_product' => 'whatsapp',
        'to' => $to,
        'type' => 'text',
        'text' => ['body' => $message],
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_SLASHES));

    $resp = curl_exec($ch);
    $errNo = curl_errno($ch);
    $err = curl_error($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errNo === 0 && $http >= 200 && $http < 300) {
        notification_log($pdo, 'WHATSAPP', 'ORDER_PLACED', $to, 'SENT', $message, $provider, (string)$resp);
        return;
    }

    $providerResponse = 'http=' . $http . '; errno=' . $errNo . '; err=' . $err . '; resp=' . (string)$resp;
    notification_log($pdo, 'WHATSAPP', 'ORDER_PLACED', $to, 'FAILED', $message, $provider, $providerResponse);
}

function notify_admin_order_placed(PDO $pdo, int $orderId): void
{
    $stmt = $pdo->prepare(
        "SELECT o.order_number, o.total_amount,
                u.name AS customer_name,
                pay.method AS payment_method
         FROM orders o
         INNER JOIN users u ON u.id = o.user_id
         LEFT JOIN payments pay ON pay.order_id = o.id
         WHERE o.id = ?
         LIMIT 1"
    );
    $stmt->execute([$orderId]);
    $row = $stmt->fetch();

    if (!$row) {
        return;
    }

    $orderNumber = (string)$row['order_number'];
    $customerName = (string)$row['customer_name'];
    $totalAmount = (float)$row['total_amount'];
    $paymentMethod = (string)($row['payment_method'] ?? 'N/A');

    $msg = "Order Placed\n";
    $msg .= "Order ID: {$orderNumber}\n";
    $msg .= "Customer: {$customerName}\n";
    $msg .= 'Total amount: ₹' . number_format($totalAmount, 2) . "\n";
    $msg .= "Payment method: {$paymentMethod}";

    send_admin_whatsapp_order_alert($pdo, $msg);
    send_admin_email_order_alert($pdo, APP_NAME . ' - New Order ' . $orderNumber, $msg);
}

function send_user_sms_order_confirmation(PDO $pdo, string $toPhone, string $message): void
{
    $provider = defined('SMS_PROVIDER') ? (string)SMS_PROVIDER : 'LOG_ONLY';
    $apiKey = defined('SMS_API_KEY') ? (string)SMS_API_KEY : '';
    $senderId = defined('SMS_SENDER_ID') ? (string)SMS_SENDER_ID : '';

    if ($toPhone === '') {
        notification_log($pdo, 'SMS', 'ORDER_CONFIRMED', $toPhone, 'LOGGED_ONLY', $message, $provider, 'missing_phone');
        return;
    }

    if ($provider === 'LOG_ONLY' || $apiKey === '') {
        notification_log($pdo, 'SMS', 'ORDER_CONFIRMED', $toPhone, 'LOGGED_ONLY', $message, $provider, 'not_configured');
        return;
    }

    // Provider-ready: implement your preferred SMS gateway here.
    // Current implementation supports a generic HTTP JSON POST using cURL.
    $url = '';
    $payload = [];
    $headers = [];

    if ($provider === 'FAST2SMS') {
        $url = 'https://www.fast2sms.com/dev/bulkV2';
        $payload = [
            'route' => 'q',
            'message' => $message,
            'language' => 'english',
            'numbers' => $toPhone,
        ];
        $headers = [
            'authorization: ' . $apiKey,
            'Content-Type: application/json',
        ];
    } elseif ($provider === 'CUSTOM') {
        // Set URL + payload as needed
        $url = '';
        $payload = [
            'to' => $toPhone,
            'message' => $message,
            'sender_id' => $senderId,
        ];
        $headers = [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ];
    }

    if ($url === '') {
        notification_log($pdo, 'SMS', 'ORDER_CONFIRMED', $toPhone, 'LOGGED_ONLY', $message, $provider, 'provider_url_missing');
        return;
    }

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

    if ($errNo === 0 && $http >= 200 && $http < 300) {
        notification_log($pdo, 'SMS', 'ORDER_CONFIRMED', $toPhone, 'SENT', $message, $provider, (string)$resp);
        return;
    }

    $providerResponse = 'http=' . $http . '; errno=' . $errNo . '; err=' . $err . '; resp=' . (string)$resp;
    notification_log($pdo, 'SMS', 'ORDER_CONFIRMED', $toPhone, 'FAILED', $message, $provider, $providerResponse);
}

function notify_user_order_confirmed(PDO $pdo, int $orderId): void
{
    $stmt = $pdo->prepare(
        "SELECT o.order_number, o.total_amount, o.status,
                u.name AS customer_name, u.phone AS customer_phone
         FROM orders o
         INNER JOIN users u ON u.id = o.user_id
         WHERE o.id = ?
         LIMIT 1"
    );
    $stmt->execute([$orderId]);
    $row = $stmt->fetch();

    if (!$row) {
        return;
    }

    $orderNumber = (string)$row['order_number'];
    $customerName = (string)$row['customer_name'];
    $phone = (string)($row['customer_phone'] ?? '');
    $totalAmount = (float)$row['total_amount'];
    $status = (string)$row['status'];

    $msg = 'Hi ' . $customerName . ', your order ' . $orderNumber . ' is confirmed.';
    $msg .= ' Total: ₹' . number_format($totalAmount, 2) . '. Status: ' . $status . '.';
    $msg .= ' - ' . APP_NAME;

    send_user_sms_order_confirmation($pdo, $phone, $msg);
}
