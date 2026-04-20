<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mpesa.php';

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
mpesa_log($data);

// Extract from STK Push callback
$body        = $data['Body']['stkCallback'] ?? [];
$result_code = $body['ResultCode'] ?? 1;

if ($result_code == 0) {
    $items = [];
    foreach ($body['CallbackMetadata']['Item'] as $item) {
        $items[$item['Name']] = $item['Value'] ?? '';
    }

    $transaction_code = $items['MpesaReceiptNumber'] ?? ('MPE' . strtoupper(uniqid()));
    $amount           = $items['Amount']              ?? 0;
    $sender_phone     = $items['PhoneNumber']         ?? 'Unknown';
    $tx_date          = date('Y-m-d');
    $tx_time          = date('H:i:s');
    $status           = floatval($amount) > 100000 ? 'flagged' : 'completed';
    $notes            = 'Auto-imported via M-Pesa Daraja API';
    $platform         = 'M-Pesa';
    $type             = 'pay_bill';
    $sender_name      = 'M-Pesa Customer';
    $recipient_name   = 'Business (' . MPESA_SHORTCODE . ')';
    $recipient_phone  = MPESA_SHORTCODE;
    $system_user      = 1;

    // Check duplicate
    $check = $conn->prepare("SELECT id FROM transactions WHERE transaction_code=?");
    $check->bind_param("s", $transaction_code);
    $check->execute();

    if ($check->get_result()->num_rows === 0) {
        $stmt = $conn->prepare("INSERT INTO transactions 
            (transaction_code,transaction_type,sender_name,sender_phone,recipient_name,recipient_phone,amount,platform,transaction_date,transaction_time,status,notes,recorded_by) 
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("ssssssdsssssi",
            $transaction_code,$type,$sender_name,$sender_phone,
            $recipient_name,$recipient_phone,$amount,$platform,
            $tx_date,$tx_time,$status,$notes,$system_user
        );
        if ($stmt->execute()) {
            create_notification($conn, 1,
                'New M-Pesa Payment Received',
                "Payment of KES " . number_format($amount,2) . " received from $sender_phone. Code: $transaction_code",
                $status === 'flagged' ? 'alert' : 'success'
            );
            log_action($conn, 1, 'MPESA_CALLBACK', "Received KES $amount from $sender_phone — $transaction_code");
        }
    }
}

header('Content-Type: application/json');
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
?>
