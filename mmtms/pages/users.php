<?php
require_once 'C:/model/htdocs/mmtms/config/db.php';
require_login();
require_admin();
$page_title = 'Manage Users';
$success = $error = '';

// Add user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $full_name = clean($_POST['full_name']);
    $username  = clean($_POST['username']);
    $email     = clean($_POST['email']);
    $role      = clean($_POST['role']);
    $password  = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $check = $conn->prepare("SELECT id FROM users WHERE username=? OR email=?");
    $check->bind_param("ss", $username, $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $error = "Username or email already exists.";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (full_name,username,email,password,role) VALUES (?,?,?,?,?)");
        $stmt->bind_param("sssss", $full_name,$username,$email,$password,$role);
        if ($stmt->execute()) {
            log_action($conn, $_SESSION['user_id'], 'ADD_USER', "Created user: $username");
            $success = "User <strong>$username</strong> created successfully.";
        } else { $error = "Failed to create user."; }
    }
}

// Toggle status
if (isset($_GET['toggle'])) {
    $uid = intval($_GET['toggle']);
    $conn->query("UPDATE users SET status = IF(status='active','inactive','active') WHERE id=$uid AND id != 1");
    header("Location: users.php"); exit();
}

// Delete user
if (isset($_GET['delete'])) {
    $uid = intval($_GET['delete']);
    if ($uid != 1) {
        $conn->query("DELETE FROM users WHERE id=$uid");
        log_action($conn, $_SESSION['user_id'], 'DELETE_USER', "Deleted user ID $uid");
    }
    header("Location: users.php"); exit();
}

$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
require_once 'C:/model/htdocs/mmtms/includes/header.php';
?>

<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1.5fr;gap:20px;">

<div class="card">
    <h3>Add New User</h3>
    <form method="POST">
        <div class="form-group"><label>Full Name</label><input type="text" name="full_name" required></div>
        <div class="form-group"><label>Username</label><input type="text" name="username" required></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
        <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
        <div class="form-group">
            <label>Role</label>
            <select name="role">
                <option value="user">User</option>
                <option value="admin">Administrator</option>
            </select>
        </div>
        <button type="submit" name="add_user" class="btn btn-primary">Create User</button>
    </form>
</div>

<div class="card">
    <h3>All Users</h3>
    <table>
        <thead><tr><th>#</th><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Created</th><th>Action</th></tr></thead>
        <tbody>
        <?php $i=1; while ($row = $users->fetch_assoc()): ?>
        <tr>
            <td><?= $i++ ?></td>
            <td><?= clean($row['full_name']) ?><br><small style="color:#888"><?= clean($row['email']) ?></small></td>
            <td><?= clean($row['username']) ?></td>
            <td><span class="badge <?= $row['role']==='admin'?'badge-danger':'badge-info' ?>"><?= ucfirst($row['role']) ?></span></td>
            <td><span class="badge <?= $row['status']==='active'?'badge-success':'badge-warning' ?>"><?= ucfirst($row['status']) ?></span></td>
            <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
            <td>
                <?php if ($row['id'] != 1): ?>
                <a href="?toggle=<?= $row['id'] ?>" class="btn btn-sm btn-warning"><?= $row['status']==='active'?'Deactivate':'Activate' ?></a>
                <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this user?')">Del</a>
                <?php else: ?>
                <span style="color:#aaa;font-size:12px;">Protected</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

</div>

<?phprequire_once __DIR__ . '/../includes/footer.php'; ?>
