<?php
require_once 'C:/model/htdocs/mmtms/config/db.php';
require_login();
$page_title = 'Record Transaction';
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code       = 'TXN' . strtoupper(uniqid());
    $type       = clean($_POST['transaction_type']);
    $s_name     = clean($_POST['sender_name']);
    $s_phone    = clean($_POST['sender_phone']);
    $r_name     = clean($_POST['recipient_name']);
    $r_phone    = clean($_POST['recipient_phone']);
    $amount     = floatval($_POST['amount']);
    $platform   = clean($_POST['platform']);
    $tx_date    = clean($_POST['transaction_date']);
    $tx_time    = clean($_POST['transaction_time']);
    $notes      = clean($_POST['notes']);
    $uid        = $_SESSION['user_id'];

    // Auto-flag if amount > 100,000
    $status = $amount > 100000 ? 'flagged' : 'completed';

    $stmt = $conn->prepare("INSERT INTO transactions (transaction_code,transaction_type,sender_name,sender_phone,recipient_name,recipient_phone,amount,platform,transaction_date,transaction_time,status,notes,recorded_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("ssssssdsssssi", $code,$type,$s_name,$s_phone,$r_name,$r_phone,$amount,$platform,$tx_date,$tx_time,$status,$notes,$uid);

    if ($stmt->execute()) {
        log_action($conn, $uid, 'ADD_TRANSACTION', "Recorded transaction $code of KES $amount");
        if ($status === 'flagged') {
            create_notification($conn, $uid, 'Large Transaction Flagged', "Transaction $code of KES ".number_format($amount,2)." has been flagged for review.", 'alert');
        }
        $success = "Transaction recorded successfully. Code: <strong>$code</strong>" . ($status==='flagged' ? ' &mdash; <span style="color:#e74c3c">Flagged (amount exceeds KES 100,000)</span>' : '');
    } else {
        $error = "Failed to record transaction. Please try again.";
    }
}

require_once 'C:/model/htdocs/mmtms/includes/header.php';
?>

<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<div class="card">
    <h3>New Transaction Record</h3>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>Transaction Type</label>
                <select name="transaction_type" required>
                    <option value="">-- Select Type --</option>
                    <option value="send_money">Send Money</option>
                    <option value="pay_bill">Pay Bill</option>
                    <option value="buy_goods">Buy Goods</option>
                    <option value="deposit">Deposit</option>
                    <option value="withdrawal">Withdrawal</option>
                </select>
            </div>
            <div class="form-group">
                <label>Platform</label>
                <select name="platform" required>
                    <option value="M-Pesa">M-Pesa</option>
                    <option value="Airtel Money">Airtel Money</option>
                    <option value="T-Kash">T-Kash</option>
                    <option value="Other">Other</option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Sender Name</label>
                <input type="text" name="sender_name" placeholder="Full name" required>
            </div>
            <div class="form-group">
                <label>Sender Phone</label>
                <input type="text" name="sender_phone" placeholder="e.g. 0712345678" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Recipient Name</label>
                <input type="text" name="recipient_name" placeholder="Full name" required>
            </div>
            <div class="form-group">
                <label>Recipient Phone</label>
                <input type="text" name="recipient_phone" placeholder="e.g. 0798765432" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Amount (KES)</label>
                <input type="number" name="amount" min="1" step="0.01" placeholder="0.00" required>
            </div>
            <div class="form-group">
                <label>Transaction Date</label>
                <input type="date" name="transaction_date" required value="<?= date('Y-m-d') ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Transaction Time</label>
                <input type="time" name="transaction_time" required value="<?= date('H:i') ?>">
            </div>
            <div class="form-group">
                <label>Notes (optional)</label>
                <input type="text" name="notes" placeholder="Any additional notes">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Save Transaction</button>
        <a href="transactions.php" class="btn" style="background:#ccc;margin-left:8px;">Cancel</a>
    </form>
</div>

<?phprequire_once __DIR__ . '/../includes/footer.php'; ?>
