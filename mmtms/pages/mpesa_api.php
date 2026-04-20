<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mpesa.php';
require_login();
require_admin();
$page_title = 'M-Pesa API Integration';

$message = $error = '';

if (isset($_POST['register_urls'])) {
    $result = mpesa_register_urls();
    if (isset($result['ResponseDescription'])) {
        $message = "URLs registered successfully: " . $result['ResponseDescription'];
        log_action($conn, $_SESSION['user_id'], 'MPESA_REGISTER', 'Registered M-Pesa C2B URLs');
    } else {
        $error = "Registration failed: " . json_encode($result);
    }
}

$token_status = mpesa_get_token() ? '✔ Connected' : '✘ Failed — check credentials';
$api_tx = $conn->query("SELECT * FROM transactions WHERE notes LIKE '%Daraja API%' ORDER BY created_at DESC LIMIT 20");
$api_count = $conn->query("SELECT COUNT(*) as c FROM transactions WHERE notes LIKE '%Daraja API%'")->fetch_assoc()['c'];

require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

<div class="card">
    <h3>API Connection Status</h3>
    <table>
        <tr><td><strong>Environment</strong></td><td><?= strtoupper(MPESA_ENV) ?></td></tr>
        <tr><td><strong>Shortcode</strong></td><td><?= MPESA_SHORTCODE ?></td></tr>
        <tr><td><strong>Callback URL</strong></td><td style="font-size:12px;word-break:break-all"><?= MPESA_CALLBACK_URL ?></td></tr>
        <tr><td><strong>Access Token</strong></td>
            <td>
                <span class="badge <?= strpos($token_status,'Connected') !== false ? 'badge-success' : 'badge-danger' ?>">
                    <?= $token_status ?>
                </span>
            </td>
        </tr>
        <tr><td><strong>Transactions Imported</strong></td><td><?= number_format($api_count) ?></td></tr>
    </table>
    <div style="margin-top:16px;">
        <form method="POST">
            <button type="submit" name="register_urls" class="btn btn-primary">
                Register Callback URLs with Safaricom
            </button>
        </form>
    </div>
</div>

<div class="card">
    <h3>Setup Instructions</h3>
    <ol style="font-size:13px;color:#444;line-height:2;">
        <li>Go to <strong>developer.safaricom.co.ke</strong> and create an account</li>
        <li>Create a new app and get your <strong>Consumer Key</strong> and <strong>Consumer Secret</strong></li>
        <li>Open <code>config/mpesa.php</code> in VS Code and paste your credentials</li>
        <li>Install <strong>ngrok</strong> from ngrok.com to create a public URL for testing</li>
        <li>Run ngrok: <code>ngrok http 80</code> and copy the https URL</li>
        <li>Paste the ngrok URL into <strong>MPESA_CALLBACK_URL</strong> in <code>config/mpesa.php</code></li>
        <li>Click <strong>Register Callback URLs</strong> button on the left</li>
        <li>Use the Safaricom sandbox simulator to send test transactions</li>
        <li>Transactions will appear automatically in your system</li>
    </ol>
</div>

</div>

<div class="card">
    <h3>Transactions Received via M-Pesa API</h3>
    <?php if ($api_count == 0): ?>
        <p style="color:#888;text-align:center;padding:20px;">
            No transactions received via API yet. Complete the setup above and use the Safaricom sandbox simulator to send test transactions.
        </p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Transaction Code</th>
                <th>Sender</th>
                <th>Phone</th>
                <th>Amount (KES)</th>
                <th>Type</th>
                <th>Status</th>
                <th>Date & Time</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $api_tx->fetch_assoc()):
            $badge = ['completed'=>'badge-success','pending'=>'badge-warning','flagged'=>'badge-danger','cancelled'=>'badge-info'];
            $b = $badge[$row['status']] ?? 'badge-info';
        ?>
        <tr>
            <td><?= clean($row['transaction_code']) ?></td>
            <td><?= clean($row['sender_name']) ?></td>
            <td><?= clean($row['sender_phone']) ?></td>
            <td><strong><?= number_format($row['amount'], 2) ?></strong></td>
            <td><?= ucfirst(str_replace('_', ' ', $row['transaction_type'])) ?></td>
            <td><span class="badge <?= $b ?>"><?= ucfirst($row['status']) ?></span></td>
            <td><?= $row['transaction_date'] ?> <?= $row['transaction_time'] ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>