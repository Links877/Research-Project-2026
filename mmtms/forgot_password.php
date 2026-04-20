<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MMTMS — Forgot Password</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: Arial, sans-serif; background:#f0f4f8; display:flex; align-items:center; justify-content:center; min-height:100vh; }
        .card { background:#fff; padding:40px 36px; border-radius:10px; box-shadow:0 4px 20px rgba(0,0,0,0.10); width:100%; max-width:420px; }
        .logo { text-align:center; margin-bottom:28px; }
        .logo h2 { color:#1a6b4a; font-size:22px; margin-top:6px; }
        .logo p { color:#666; font-size:13px; margin-top:4px; }
        label { display:block; font-size:13px; color:#444; margin-bottom:5px; font-weight:600; }
        input[type=email] { width:100%; padding:10px 14px; border:1px solid #ccc; border-radius:6px; font-size:14px; margin-bottom:18px; outline:none; transition:border .2s; }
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
require_once 'C:/model/htdocs/mmtms/config/mail.php';

if (is_logged_in()) {
    header("Location: pages/dashboard.php");
    exit();
}

$error = '';
$success = '';
$reset_link = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean($_POST['email']);
    $stmt = $conn->prepare("SELECT id, full_name FROM users WHERE email=? AND status='active' LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user) {
        $token = bin2hex(random_bytes(16));
        $expires = date('Y-m-d H:i:s', time() + 3600);
        $update = $conn->prepare("UPDATE users SET password_reset_token=?, password_reset_expires=? WHERE id=?");
        $update->bind_param("ssi", $token, $expires, $user['id']);
        if ($update->execute()) {
            $reset_link = sprintf("http://%s/mmtms/reset_password.php?token=%s", $_SERVER['HTTP_HOST'], urlencode($token));
            $email_subject = 'MMTMS Password Reset Request';
            $email_body = '<p>Hello ' . htmlspecialchars($user['full_name']) . ',</p>' .
                '<p>We received a request to reset your password. Click the button below to choose a new password:</p>' .
                '<p><a href="' . $reset_link . '" style="display:inline-block;padding:10px 16px;background:#1a6b4a;color:#fff;text-decoration:none;border-radius:6px;">Reset Password</a></p>' .
                '<p>If you did not request this, you can ignore this message.</p>' .
                '<p>Thank you,<br>MMTMS Team</p>';

            if (send_email($email, $email_subject, $email_body)) {
                $success = 'A password reset link has been sent to your email address. Please check your inbox.';
                log_action($conn, $user['id'], 'PASSWORD_RESET_REQUEST', 'Password reset requested');
            } elseif (MAIL_DEBUG) {
                $success = 'Email delivery is disabled or failed in debug mode. Use the link below to reset your password.';
            } else {
                $error = 'We could not send the reset email. Please verify your SMTP settings and try again.';
            }
        } else {
            $error = 'Unable to generate reset link. Please try again later.';
        }
    } else {
        $success = 'If that email exists in our system, a reset link has been sent. Please check your inbox.';
    }
}
?>
<div class="card">
    <div class="logo">
        <h2>&#128274; Forgot Password</h2>
        <p>Enter your account email to reset your password.</p>
    </div>
    <?php if ($error): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="message"><?= $success ?></div>
        <?php if ($reset_link && defined('MAIL_DEBUG') && MAIL_DEBUG): ?>
            <div class="message"><strong>Reset link (debug):</strong><br><a href="<?= $reset_link ?>"><?= $reset_link ?></a></div>
        <?php endif; ?>
    <?php endif; ?>
    <form method="POST">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="Enter your email" required autofocus>
        <button type="submit" class="btn">Send Reset Link</button>
    </form>
    <div style="margin-top:16px;text-align:center;"><a href="index.php">Back to login</a></div>
    <div class="footer">Better Your Financial Management &copy; <?= date('Y') ?></div>
</div>
</body>
</html>
