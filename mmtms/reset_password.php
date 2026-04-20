<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MMTMS — Reset Password</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: Arial, sans-serif; background:#f0f4f8; display:flex; align-items:center; justify-content:center; min-height:100vh; }
        .card { background:#fff; padding:40px 36px; border-radius:10px; box-shadow:0 4px 20px rgba(0,0,0,0.10); width:100%; max-width:420px; }
        .logo { text-align:center; margin-bottom:28px; }
        .logo h2 { color:#1a6b4a; font-size:22px; margin-top:6px; }
        .logo p { color:#666; font-size:13px; margin-top:4px; }
        label { display:block; font-size:13px; color:#444; margin-bottom:5px; font-weight:600; }
        input[type=password] { width:100%; padding:10px 14px; border:1px solid #ccc; border-radius:6px; font-size:14px; margin-bottom:18px; outline:none; transition:border .2s; }
        input:focus { border-color:#1a6b4a; }
        .btn { width:100%; padding:11px; background:#1a6b4a; color:#fff; border:none; border-radius:6px; font-size:15px; cursor:pointer; font-weight:600; }
        .btn:hover { background:#155c3e; }
        .message { background:#f0f8ff; color:#15557a; padding:12px 14px; border-radius:6px; font-size:13px; margin-bottom:16px; border-left:4px solid #1a6b4a; }
        .error { background:#fdecea; color:#c0392b; padding:12px 14px; border-radius:6px; font-size:13px; margin-bottom:16px; border-left:4px solid #c0392b; }
        .footer { text-align:center; margin-top:20px; font-size:12px; color:#aaa; }
        a { color:#1a6b4a; text-decoration:none; }
    </style>
</head>
<body>
<?php
require_once 'C:/model/htdocs/mmtms/config/db.php';

$token = $_GET['token'] ?? $_POST['token'] ?? null;
$error = '';
$success = '';
$user = null;

if (!$token) {
    $error = 'Invalid or missing reset token.';
} else {
    $stmt = $conn->prepare("SELECT id, full_name, password_reset_expires FROM users WHERE password_reset_token=? AND status='active' LIMIT 1");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!$user) {
        $error = 'Invalid or expired reset token.';
    } elseif (strtotime($user['password_reset_expires']) < time()) {
        $error = 'This reset token has expired. Please request a new reset link.';
        $user = null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (trim($password) === '' || trim($confirm_password) === '') {
        $error = 'Both password fields are required.';
    } elseif ($password !== $confirm_password) {
        $error = 'The password confirmation does not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        $update = $conn->prepare("UPDATE users SET password=?, password_reset_token=NULL, password_reset_expires=NULL WHERE id=?");
        $update->bind_param("si", $password_hash, $user['id']);
        if ($update->execute()) {
            log_action($conn, $user['id'], 'PASSWORD_RESET', 'Password reset completed');
            $success = 'Your password has been updated successfully. You may now <a href="index.php">login</a>.';
            $user = null;
        } else {
            $error = 'Unable to update your password. Please try again later.';
        }
    }
}
?>
<div class="card">
    <div class="logo">
        <h2>&#128274; Reset Password</h2>
        <p>Choose a new password for your account.</p>
    </div>
    <?php if ($error): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="message"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($user): ?>
    <form method="POST">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <label>New Password</label>
        <input type="password" name="password" placeholder="Enter new password" required autofocus>
        <label>Confirm Password</label>
        <input type="password" name="confirm_password" placeholder="Confirm new password" required>
        <button type="submit" class="btn">Update Password</button>
    </form>
    <?php endif; ?>
    <div style="margin-top:16px;text-align:center;"><a href="index.php">Back to login</a></div>
    <div class="footer">Better Your Financial Management &copy; <?= date('Y') ?></div>
</div>
</body>
</html>
