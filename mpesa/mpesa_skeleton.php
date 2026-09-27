<?php
// M-Pesa integration for FundiTZ - STK Push (C2B Simulate)
// Credentials from .env: MPESA_CONSUMER_KEY, MPESA_CONSUMER_SECRET, MPESA_PASSKEY, MPESA_SHORTCODE

function mpesa_get_access_token() {
    $consumer_key = getenv('MPESA_CONSUMER_KEY') ?: (defined('MPESA_CONSUMER_KEY') ? MPESA_CONSUMER_KEY : '');
    $consumer_secret = getenv('MPESA_CONSUMER_SECRET') ?: (defined('MPESA_CONSUMER_SECRET') ? MPESA_CONSUMER_SECRET : '');

    if (empty($consumer_key) || empty($consumer_secret)) {
        return null;
    }

    $credentials = base64_encode($consumer_key . ':' . $consumer_secret);
    $url = 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Basic ' . $credentials]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code === 200) {
        $data = json_decode($response, true);
        return $data['access_token'] ?? null;
    }

    error_log('M-Pesa token error: HTTP ' . $http_code . ' ' . ($response ?: 'no response'));
    return null;
}

function mpesa_initiate_payment($phone, $amount, $order_id) {
    $consumer_key = getenv('MPESA_CONSUMER_KEY') ?: (defined('MPESA_CONSUMER_KEY') ? MPESA_CONSUMER_KEY : '');
    $consumer_secret = getenv('MPESA_CONSUMER_SECRET') ?: (defined('MPESA_CONSUMER_SECRET') ? MPESA_CONSUMER_SECRET : '');
    $passkey = getenv('MPESA_PASSKEY') ?: (defined('MPESA_PASSKEY') ? MPESA_PASSKEY : '');
    $shortcode = getenv('MPESA_SHORTCODE') ?: (defined('MPESA_SHORTCODE') ? MPESA_SHORTCODE : '174379');

    if (empty($consumer_key) || empty($consumer_secret)) {
        error_log("MPESA: Not configured (order={$order_id})");
        return ['status' => 'error', 'message' => 'M-Pesa not configured. Set MPESA env vars.'];
    }

    if (empty($phone) || $amount <= 0) {
        return ['status' => 'error', 'message' => 'Invalid phone number or amount.'];
    }

    $token = mpesa_get_access_token();
    if (!$token) {
        error_log("MPESA: Failed to get access token (order={$order_id})");
        return ['status' => 'error', 'message' => 'Failed to authenticate with M-Pesa. Check credentials.'];
    }

    $timestamp = date('YmdHis');
    $password = base64_encode($shortcode . $passkey . $timestamp);

    $formatted_phone = $phone;
    if (substr($formatted_phone, 0, 1) === '0') {
        $formatted_phone = '255' . substr($formatted_phone, 1);
    } elseif (substr($formatted_phone, 0, 1) === '+') {
        $formatted_phone = substr($formatted_phone, 1);
    } elseif (substr($formatted_phone, 0, 3) !== '255') {
        $formatted_phone = '255' . $formatted_phone;
    }

    $stk_url = 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
    $callback_url = (defined('BASE_URL') ? BASE_URL : 'https://funditz.app') . '/api/payments.php?action=mpesa_callback';

    $data = [
        'BusinessShortCode' => $shortcode,
        'Password' => $password,
        'Timestamp' => $timestamp,
        'TransactionType' => 'CustomerPayBillOnline',
        'Amount' => (int)$amount,
        'PartyA' => $formatted_phone,
        'PartyB' => $shortcode,
        'PhoneNumber' => $formatted_phone,
        'CallBackURL' => $callback_url,
        'AccountReference' => substr($order_id, 0, 12),
        'TransactionDesc' => 'FundiTZ Payment',
    ];

    $ch = curl_init($stk_url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode($response, true);
    error_log("MPESA STK Response: " . ($response ?: 'empty') . " (HTTP $http_code)");

    if ($http_code === 200 && isset($result['ResponseCode']) && $result['ResponseCode'] == '0') {
        return [
            'status' => 'initiated',
            'message' => 'STK push sent. Check your phone to enter M-Pesa PIN.',
            'merchant_request_id' => $result['MerchantRequestID'] ?? null,
            'checkout_request_id' => $result['CheckoutRequestID'] ?? null,
        ];
    }

    $errorMsg = $result['errorMessage'] ?? ($result['ResponseDescription'] ?? 'M-Pesa request failed');
    error_log("MPESA STK Error: $errorMsg (order={$order_id})");
    return ['status' => 'error', 'message' => $errorMsg];
}

function mpesa_handle_callback() {
    $json = file_get_contents('php://input');
    if (empty($json)) {
        error_log('MPESA CALLBACK: Empty body');
        http_response_code(400);
        echo json_encode(['ResultCode' => 1, 'ResultDesc' => 'Empty body']);
        return;
    }
    error_log('MPESA CALLBACK: ' . $json);
    http_response_code(200);
    echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Success']);
}
