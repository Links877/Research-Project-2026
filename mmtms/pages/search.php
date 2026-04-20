<?php
require_once 'C:/model/htdocs/mmtms/config/db.php';
require_login();
$page_title = 'Search Transactions';
require_once 'C:/model/htdocs/mmtms/includes/header.php';

$results = [];
$searched = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $searched = true;
    $keyword  = clean($_POST['keyword']);
    $type     = clean($_POST['type']);
    $status   = clean($_POST['status']);
    $from     = clean($_POST['date_from']);
    $to       = clean($_POST['date_to']);

    $sql = "SELECT t.*, u.full_name as recorded_by_name FROM transactions t LEFT JOIN users u ON t.recorded_by=u.id WHERE 1=1";
    $params = []; $types = '';

    if ($keyword) {
        $kw = "%$keyword%";
        $sql .= " AND (t.transaction_code LIKE ? OR t.sender_name LIKE ? OR t.recipient_name LIKE ? OR t.sender_phone LIKE ? OR t.recipient_phone LIKE ?)";
        $params = array_merge($params, [$kw,$kw,$kw,$kw,$kw]);
        $types .= 'sssss';
    }
    if ($type)   { $sql .= " AND t.transaction_type=?"; $params[]=$type;   $types.='s'; }
    if ($status) { $sql .= " AND t.status=?";           $params[]=$status; $types.='s'; }
    if ($from)   { $sql .= " AND t.transaction_date>=?"; $params[]=$from;  $types.='s'; }
    if ($to)     { $sql .= " AND t.transaction_date<=?"; $params[]=$to;    $types.='s'; }

    $sql .= " ORDER BY t.transaction_date DESC LIMIT 100";
    $stmt = $conn->prepare($sql);
    if ($params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $results = $stmt->get_result();
}
?>

<div class="card">
    <h3>Search Transactions</h3>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>Keyword (code / name / phone)</label>
                <input type="text" name="keyword" placeholder="Search...">
            </div>
            <div class="form-group">
                <label>Transaction Type</label>
                <select name="type">
                    <option value="">All Types</option>
                    <option value="send_money">Send Money</option>
                    <option value="pay_bill">Pay Bill</option>
                    <option value="buy_goods">Buy Goods</option>
                    <option value="deposit">Deposit</option>
                    <option value="withdrawal">Withdrawal</option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="">All Status</option>
                    <option value="completed">Completed</option>
                    <option value="pending">Pending</option>
                    <option value="flagged">Flagged</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="form-group">
                <label>Date From</label>
                <input type="date" name="date_from">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Date To</label>
                <input type="date" name="date_to">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Search</button>
    </form>
</div>

<?php if ($searched): ?>
<div class="card">
    <h3>Search Results</h3>
    <table>
        <thead>
            <tr><th>Code</th><th>Type</th><th>Sender</th><th>Recipient</th><th>Amount (KES)</th><th>Platform</th><th>Status</th><th>Date</th></tr>
        </thead>
        <tbody>
        <?php
        $count = 0;
        while ($row = $results->fetch_assoc()):
            $count++;
            $badge = ['completed'=>'badge-success','pending'=>'badge-warning','flagged'=>'badge-danger','cancelled'=>'badge-info'];
            $b = $badge[$row['status']] ?? 'badge-info';
        ?>
            <tr>
                <td><?= clean($row['transaction_code']) ?></td>
                <td><?= ucfirst(str_replace('_',' ',$row['transaction_type'])) ?></td>
                <td><?= clean($row['sender_name']) ?> (<?= clean($row['sender_phone']) ?>)</td>
                <td><?= clean($row['recipient_name']) ?> (<?= clean($row['recipient_phone']) ?>)</td>
                <td><?= number_format($row['amount'],2) ?></td>
                <td><?= clean($row['platform']) ?></td>
                <td><span class="badge <?= $b ?>"><?= ucfirst($row['status']) ?></span></td>
                <td><?= $row['transaction_date'] ?></td>
            </tr>
        <?php endwhile; ?>
        <?php if ($count === 0): ?>
            <tr><td colspan="8" style="text-align:center;color:#888;padding:20px;">No results found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <?php if ($count > 0): ?>
    <p style="margin-top:10px;font-size:13px;color:#888;"><?= $count ?> result(s) found.</p>
    <?php endif; ?>
</div>
<?php endif; ?>

<?phprequire_once __DIR__ . '/../includes/footer.php'; ?>
