<?php
require_once 'C:/model/htdocs/mmtms/config/db.php';
require_login();
require_admin();
$page_title = 'Audit Log';

$result = $conn->query("SELECT a.*, u.full_name, u.username FROM audit_log a LEFT JOIN users u ON a.user_id=u.id ORDER BY a.created_at DESC LIMIT 200");
require_once 'C:/model/htdocs/mmtms/includes/header.php';
?>

<div class="card">
    <h3>System Audit Trail</h3>
    <table>
        <thead>
            <tr><th>#</th><th>User</th><th>Action</th><th>Description</th><th>IP Address</th><th>Timestamp</th></tr>
        </thead>
        <tbody>
        <?php $i=1; while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= $i++ ?></td>
            <td><?= clean($row['full_name'] ?? 'System') ?><br><small style="color:#888"><?= clean($row['username'] ?? '') ?></small></td>
            <td><span class="badge badge-info"><?= clean($row['action']) ?></span></td>
            <td><?= clean($row['description']) ?></td>
            <td><?= clean($row['ip_address']) ?></td>
            <td><?= date('d M Y H:i:s', strtotime($row['created_at'])) ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?phprequire_once __DIR__ . '/../includes/footer.php'; ?>
