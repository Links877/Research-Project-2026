<?php
require_once 'C:/model/htdocs/mmtms/config/db.php';
require_login();
$page_title = 'Notifications';

// Mark all as read
$uid = $_SESSION['user_id'];
$conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$uid");

$notifs = $conn->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$notifs->bind_param("i", $uid);
$notifs->execute();
$result = $notifs->get_result();

require_once 'C:/model/htdocs/mmtms/includes/header.php';
?>

<div class="card">
    <h3>Notifications</h3>
    <?php if ($result->num_rows === 0): ?>
        <p style="color:#888;text-align:center;padding:20px;">No notifications yet.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Type</th><th>Title</th><th>Message</th><th>Date</th></tr></thead>
        <tbody>
        <?php while ($row = $result->fetch_assoc()):
            $badge = ['alert'=>'badge-danger','warning'=>'badge-warning','success'=>'badge-success','info'=>'badge-info'];
            $b = $badge[$row['type']] ?? 'badge-info';
        ?>
        <tr>
            <td><span class="badge <?= $b ?>"><?= ucfirst($row['type']) ?></span></td>
            <td><?= clean($row['title']) ?></td>
            <td><?= clean($row['message']) ?></td>
            <td><?= date('d M Y H:i', strtotime($row['created_at'])) ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?phprequire_once __DIR__ . '/../includes/footer.php'; ?>
