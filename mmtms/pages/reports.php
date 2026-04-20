<?php
require_once 'C:/model/htdocs/mmtms/config/db.php';
require_login();
$page_title = 'Reports & Analytics';
require_once 'C:/model/htdocs/mmtms/includes/header.php';

// Summary stats
$total_tx    = $conn->query("SELECT COUNT(*) as c FROM transactions")->fetch_assoc()['c'];
$total_amt   = $conn->query("SELECT SUM(amount) as s FROM transactions")->fetch_assoc()['s'] ?? 0;
$avg_amt     = $conn->query("SELECT AVG(amount) as a FROM transactions")->fetch_assoc()['a'] ?? 0;
$flagged     = $conn->query("SELECT COUNT(*) as c FROM transactions WHERE status='flagged'")->fetch_assoc()['c'];

// By type
$by_type = $conn->query("SELECT transaction_type, COUNT(*) as cnt, SUM(amount) as total FROM transactions GROUP BY transaction_type ORDER BY cnt DESC");

// By platform
$by_platform = $conn->query("SELECT platform, COUNT(*) as cnt, SUM(amount) as total FROM transactions GROUP BY platform ORDER BY cnt DESC");

// Monthly summary (last 6 months)
$monthly = $conn->query("SELECT DATE_FORMAT(transaction_date,'%b %Y') as month, COUNT(*) as cnt, SUM(amount) as total FROM transactions WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY DATE_FORMAT(transaction_date,'%Y-%m') ORDER BY transaction_date ASC");

// Flagged transactions
$flagged_list = $conn->query("SELECT * FROM transactions WHERE status='flagged' ORDER BY created_at DESC LIMIT 10");
?>

<div class="stats-row">
    <div class="stat-card"><p>Total Transactions</p><h2><?= number_format($total_tx) ?></h2></div>
    <div class="stat-card orange"><p>Total Value (KES)</p><h2><?= number_format($total_amt,2) ?></h2></div>
    <div class="stat-card blue"><p>Average Amount (KES)</p><h2><?= number_format($avg_amt,2) ?></h2></div>
    <div class="stat-card red"><p>Flagged</p><h2><?= number_format($flagged) ?></h2></div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

<div class="card">
    <h3>Transactions by Type</h3>
    <table>
        <thead><tr><th>Type</th><th>Count</th><th>Total (KES)</th></tr></thead>
        <tbody>
        <?php while ($row = $by_type->fetch_assoc()): ?>
        <tr>
            <td><?= ucfirst(str_replace('_',' ',$row['transaction_type'])) ?></td>
            <td><?= number_format($row['cnt']) ?></td>
            <td><?= number_format($row['total'],2) ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Transactions by Platform</h3>
    <table>
        <thead><tr><th>Platform</th><th>Count</th><th>Total (KES)</th></tr></thead>
        <tbody>
        <?php while ($row = $by_platform->fetch_assoc()): ?>
        <tr>
            <td><?= clean($row['platform']) ?></td>
            <td><?= number_format($row['cnt']) ?></td>
            <td><?= number_format($row['total'],2) ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

</div>

<div class="card">
    <h3>Monthly Summary (Last 6 Months)</h3>
    <table>
        <thead><tr><th>Month</th><th>Transactions</th><th>Total Value (KES)</th></tr></thead>
        <tbody>
        <?php while ($row = $monthly->fetch_assoc()): ?>
        <tr>
            <td><?= $row['month'] ?></td>
            <td><?= number_format($row['cnt']) ?></td>
            <td><?= number_format($row['total'],2) ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Flagged Transactions</h3>
    <table>
        <thead><tr><th>Code</th><th>Sender</th><th>Recipient</th><th>Amount (KES)</th><th>Date</th></tr></thead>
        <tbody>
        <?php while ($row = $flagged_list->fetch_assoc()): ?>
        <tr>
            <td><?= clean($row['transaction_code']) ?></td>
            <td><?= clean($row['sender_name']) ?></td>
            <td><?= clean($row['recipient_name']) ?></td>
            <td style="color:#e74c3c;font-weight:700"><?= number_format($row['amount'],2) ?></td>
            <td><?= $row['transaction_date'] ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?phprequire_once __DIR__ . '/../includes/footer.php'; ?>
