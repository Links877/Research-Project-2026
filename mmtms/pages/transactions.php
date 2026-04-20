<?php
require_once 'C:/model/htdocs/mmtms/config/db.php';
require_login();
$page_title = 'All Transactions';

$per_page = 15;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $per_page;

$total = $conn->query("SELECT COUNT(*) as c FROM transactions")->fetch_assoc()['c'];
$pages = ceil($total / $per_page);

$result = $conn->query("SELECT t.*, u.full_name as recorded_by_name FROM transactions t LEFT JOIN users u ON t.recorded_by=u.id ORDER BY t.created_at DESC LIMIT $per_page OFFSET $offset");

// Delete action
if (isset($_GET['delete']) && is_admin()) {
    $del_id = intval($_GET['delete']);
    $conn->query("DELETE FROM transactions WHERE id=$del_id");
    log_action($conn, $_SESSION['user_id'], 'DELETE_TRANSACTION', "Deleted transaction ID $del_id");
    header("Location: transactions.php");
    exit();
}

require_once 'C:/model/htdocs/mmtms/includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
    <span style="font-size:13px;color:#888;">Showing <?= $total ?> total transactions</span>
    <a href="add_transaction.php" class="btn btn-primary">+ Record Transaction</a>
</div>

<div class="card">
    <h3>Transaction Records</h3>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Code</th>
                <th>Type</th>
                <th>Sender</th>
                <th>Recipient</th>
                <th>Amount (KES)</th>
                <th>Platform</th>
                <th>Status</th>
                <th>Date</th>
                <th>Recorded By</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php $i = $offset+1; while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $i++ ?></td>
                <td><?= clean($row['transaction_code']) ?></td>
                <td><?= ucfirst(str_replace('_',' ',$row['transaction_type'])) ?></td>
                <td><?= clean($row['sender_name']) ?><br><small style="color:#888"><?= clean($row['sender_phone']) ?></small></td>
                <td><?= clean($row['recipient_name']) ?><br><small style="color:#888"><?= clean($row['recipient_phone']) ?></small></td>
                <td><strong><?= number_format($row['amount'],2) ?></strong></td>
                <td><?= clean($row['platform']) ?></td>
                <td>
                    <?php $badge = ['completed'=>'badge-success','pending'=>'badge-warning','flagged'=>'badge-danger','cancelled'=>'badge-info'];
                    $b = $badge[$row['status']] ?? 'badge-info'; ?>
                    <span class="badge <?= $b ?>"><?= ucfirst($row['status']) ?></span>
                </td>
                <td><?= $row['transaction_date'] ?><br><small style="color:#888"><?= $row['transaction_time'] ?></small></td>
                <td><?= clean($row['recorded_by_name'] ?? 'System') ?></td>
                <td>
                    <a href="view_transaction.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-primary">View</a>
                    <?php if (is_admin()): ?>
                    <a href="transactions.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this record?')">Del</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

    <div class="pagination">
        <?php for ($p=1; $p<=$pages; $p++): ?>
            <a href="?page=<?= $p ?>" class="<?= $p==$page?'active':'' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
</div>

<?phprequire_once __DIR__ . '/../includes/footer.php'; ?>
