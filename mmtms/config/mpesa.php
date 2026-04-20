<?php
// ============================================================
// M-Pesa Daraja API Configuration
// ============================================================

define('MPESA_CONSUMER_KEY',    'xG7VWuM34AonbDWzsgEK2NAN7PFCVPO6VpTMpuV5pdY5Nfma');
define('MPESA_CONSUMER_SECRET', 'CDGYXLWSRCqdA1qHuR2PJ1Ni1HLAupurPwlgaKKuRG70WNlLmnGLUBdZQimXGzPg');
define('MPESA_SHORTCODE',       '174379');
define('MPESA_PASSKEY',         'N/A');
define('MPESA_ENV',             'sandbox');

define('MPESA_BASE_URL', MPESA_ENV === 'sandbox'
    ? 'https://sandbox.safaricom.co.ke'
    : 'https://api.safaricom.co.ke'
);

define('MPESA_CALLBACK_URL',     'https://unneeded-casualty-unease.ngrok-free.dev/mmtms/api/callback.php');
define('MPESA_VALIDATION_URL',   'https://unneeded-casualty-unease.ngrok-free.dev/mmtms/api/validation.php');
define('MPESA_CONFIRMATION_URL', 'https://unneeded-casualty-unease.ngrok-free.dev/mmtms/api/confirmation.php');
function mpesa_get_token() {
    $credentials = base64_encode(MPESA_CONSUMER_KEY . ':' . MPESA_CONSUMER_SECRET);
    $url = MPESA_BASE_URL . '/oauth/v1/generate?grant_type=client_credentials';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Basic ' . $credentials]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    $http_code  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode($response, true);
    if (!$result || !isset($result['access_token'])) {
        mpesa_log([
            'type'       => 'token_error',
            'url'        => $url,
            'http_code'  => $http_code,
            'curl_error' => $curl_error,
            'response'   => $response,
        ]);
        return null;
    }

    return $result['access_token'];
}

function mpesa_register_urls() {
    $token = mpesa_get_token();
    if (!$token) {
        return ['error' => 'Unable to get access token. Check Consumer Key / Secret and network connectivity.'];
    }

    $url   = MPESA_BASE_URL . '/mpesa/c2b/v1/registerurl';
    $payload = json_encode([
        'ShortCode'       => MPESA_SHORTCODE,
        'ResponseType'    => 'Completed',
        'ConfirmationURL' => MPESA_CONFIRMATION_URL,
        'ValidationURL'   => MPESA_VALIDATION_URL,
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $curl_error = curl_error($ch);
    $http_code  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false) {
        $error = ['error' => 'Curl request failed', 'details' => $curl_error];
        mpesa_log(['type' => 'register_error', 'url' => $url, 'curl_error' => $curl_error]);
        return $error;
    }

    $decoded = json_decode($response, true);
    if ($decoded === null) {
        mpesa_log(['type' => 'register_error', 'url' => $url, 'http_code' => $http_code, 'response' => $response]);
        return ['error' => 'Invalid JSON response', 'raw' => $response];
    }

    return $decoded;
}

function mpesa_stk_push($phone, $amount, $account_ref, $description) {
    $token     = mpesa_get_token();
    $url       = MPESA_BASE_URL . '/mpesa/stkpush/v1/processrequest';
    $timestamp = date('YmdHis');
    $password  = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);

    $payload = json_encode([
        'BusinessShortCode' => MPESA_SHORTCODE,
        'Password'          => $password,
        'Timestamp'         => $timestamp,
        'TransactionType'   => 'CustomerPayBillOnline',
        'Amount'            => $amount,
        'PartyA'            => $phone,
        'PartyB'            => MPESA_SHORTCODE,
        'PhoneNumber'       => $phone,
        'CallBackURL'       => MPESA_CALLBACK_URL,
        'AccountReference'  => $account_ref,
        'TransactionDesc'   => $description,
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);
    return json_decode($response, true);
}

function mpesa_log($data) {
    $log_dir = __DIR__ . '/../logs/';
    if (!is_dir($log_dir)) mkdir($log_dir, 0777, true);
    file_put_contents($log_dir . 'mpesa_log.txt', date('Y-m-d H:i:s') . " — " . json_encode($data) . "\n", FILE_APPEND);
}
?>
