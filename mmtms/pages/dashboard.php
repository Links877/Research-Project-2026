<?php
require_once 'C:/model/htdocs/mmtms/config/db.php';
require_login();
$page_title = 'Dashboard';
require_once 'C:/model/htdocs/mmtms/includes/header.php';

// Stats
$total_tx    = $conn->query("SELECT COUNT(*) as c FROM transactions")->fetch_assoc()['c'];
$total_amount= $conn->query("SELECT SUM(amount) as s FROM transactions")->fetch_assoc()['s'] ?? 0;
$flagged     = $conn->query("SELECT COUNT(*) as c FROM transactions WHERE status='flagged'")->fetch_assoc()['c'];
$total_users = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];

// Recent transactions
$recent = $conn->query("SELECT t.*, u.full_name as recorded_by_name FROM transactions t LEFT JOIN users u ON t.recorded_by=u.id ORDER BY t.created_at DESC LIMIT 8");
?>

<div class="stats-row">
    <div class="stat-card">
        <p>Total Transactions</p>
        <h2><?= number_format($total_tx) ?></h2>
    </div>
    <div class="stat-card orange">
        <p>Total Amount (KES)</p>
        <h2><?= number_format($total_amount, 2) ?></h2>
    </div>
    <div class="stat-card red">
        <p>Flagged Transactions</p>
        <h2><?= number_format($flagged) ?></h2>
    </div>
    <div class="stat-card blue">
        <p>System Users</p>
        <h2><?= number_format($total_users) ?></h2>
    </div>
</div>

<div class="card">
    <h3>Recent Transactions</h3>
    <table>
        <thead>
            <tr>
                <th>Code</th>
                <th>Type</th>
                <th>Sender</th>
                <th>Recipient</th>
                <th>Amount (KES)</th>
                <th>Platform</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $recent->fetch_assoc()): ?>
            <tr>
                <td><?= clean($row['transaction_code']) ?></td>
                <td><?= ucfirst(str_replace('_',' ',$row['transaction_type'])) ?></td>
                <td><?= clean($row['sender_name']) ?></td>
                <td><?= clean($row['recipient_name']) ?></td>
                <td><?= number_format($row['amount'],2) ?></td>
                <td><?= clean($row['platform']) ?></td>
                <td>
                    <?php
                    $badge = ['completed'=>'badge-success','pending'=>'badge-warning','flagged'=>'badge-danger','cancelled'=>'badge-info'];
                    $b = $badge[$row['status']] ?? 'badge-info';
                    ?>
                    <span class="badge <?= $b ?>"><?= ucfirst($row['status']) ?></span>
                </td>
                <td><?= $row['transaction_date'] ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <p style="margin-top:12px;"><a href="transactions.php" class="btn btn-primary btn-sm">View All</a></p>
</div>

<?phprequire_once __DIR__ . '/../includes/footer.php'; ?>
