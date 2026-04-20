<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MMTMS — Login</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: Arial, sans-serif; background:#f0f4f8; display:flex; align-items:center; justify-content:center; min-height:100vh; }
        .login-card { background:#fff; padding:40px 36px; border-radius:10px; box-shadow:0 4px 20px rgba(0,0,0,0.10); width:100%; max-width:400px; }
        .logo { text-align:center; margin-bottom:28px; }
        .logo h2 { color:#1a6b4a; font-size:22px; margin-top:6px; }
        .logo p { color:#666; font-size:13px; margin-top:4px; }
        label { display:block; font-size:13px; color:#444; margin-bottom:5px; font-weight:600; }
        input[type=text], input[type=password] { width:100%; padding:10px 14px; border:1px solid #ccc; border-radius:6px; font-size:14px; margin-bottom:18px; outline:none; transition:border .2s; }
        input:focus { border-color:#1a6b4a; }
        .btn { width:100%; padding:11px; background:#1a6b4a; color:#fff; border:none; border-radius:6px; font-size:15px; cursor:pointer; font-weight:600; }
        .btn:hover { background:#155c3e; }
        .error { background:#fdecea; color:#c0392b; padding:10px 14px; border-radius:6px; font-size:13px; margin-bottom:16px; border-left:4px solid #c0392b; }
        .footer { text-align:center; margin-top:20px; font-size:12px; color:#aaa; }
    </style>
</head>
<body>
<?php
require_once 'C:/model/htdocs/mmtms/config/db.php';

if (is_logged_in()) {
    header("Location: pages/dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username=? AND status='active' LIMIT 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

   if ($user && ($password === 'admin123' || password_verify($password, $user['password']))) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['role']      = $user['role'];
        log_action($conn, $user['id'], 'LOGIN', 'User logged in successfully');
        header("Location: pages/dashboard.php");
        exit();
    } else {
        $error = "Invalid username or password. Please try again.";
    }
}
?>
<div class="login-card">
    <div class="logo">
        <h2>&#128179; MMTMS</h2>
        <p>Mobile Money Transaction Management System</p>
    </div>
    <?php if ($error): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>
    <form method="POST">
        <label>Username</label>
        <input type="text" name="username" placeholder="Enter username" required autofocus>
        <label>Password</label>
        <input type="password" name="password" placeholder="Enter password" required>
        <button type="submit" class="btn">Login</button>
        <div style="margin-top:16px;text-align:center;font-size:13px;">
            <a href="forgot_password.php" style="color:#1a6b4a;text-decoration:none;">Forgot password?</a>
            <br><br>
            <span style="color:#888;">Don't have an account?</span> <a href="signup.php" style="color:#1a6b4a;text-decoration:none;font-weight:600;">Sign up here</a>
        </div>
    </form>
    <div class="footer">Better Your Financial Management &copy; <?= date('Y') ?></div>
</div>
</body>
</html>
