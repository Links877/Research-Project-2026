<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MMTMS — Create Account</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: Arial, sans-serif; background:#f0f4f8; display:flex; align-items:center; justify-content:center; min-height:100vh; padding:20px; }
        .signup-card { background:#fff; padding:40px 36px; border-radius:10px; box-shadow:0 4px 20px rgba(0,0,0,0.10); width:100%; max-width:450px; }
        .logo { text-align:center; margin-bottom:28px; }
        .logo h2 { color:#1a6b4a; font-size:22px; margin-top:6px; }
        .logo p { color:#666; font-size:13px; margin-top:4px; }
        label { display:block; font-size:13px; color:#444; margin-bottom:5px; font-weight:600; }
        input[type=text], input[type=email], input[type=password] { width:100%; padding:10px 14px; border:1px solid #ccc; border-radius:6px; font-size:14px; margin-bottom:18px; outline:none; transition:border .2s; }
        input:focus { border-color:#1a6b4a; }
        .btn { width:100%; padding:11px; background:#1a6b4a; color:#fff; border:none; border-radius:6px; font-size:15px; cursor:pointer; font-weight:600; }
        .btn:hover { background:#155c3e; }
        .error { background:#fdecea; color:#c0392b; padding:10px 14px; border-radius:6px; font-size:13px; margin-bottom:16px; border-left:4px solid #c0392b; }
        .success { background:#e8f8f1; color:#1a6b4a; padding:10px 14px; border-radius:6px; font-size:13px; margin-bottom:16px; border-left:4px solid #1a6b4a; }
        .footer { text-align:center; margin-top:20px; font-size:12px; color:#aaa; }
        .form-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
        .form-row .form-group { margin-bottom:0; }
        .form-group { margin-bottom:16px; }
        .password-strength { font-size:12px; margin-top:4px; color:#888; }
        .strength-good { color:#27ae60; }
        .strength-weak { color:#e74c3c; }
        .strength-fair { color:#f39c12; }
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
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = clean($_POST['full_name'] ?? '');
    $username = clean($_POST['username'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    if (!$full_name) {
        $error = 'Full name is required.';
    } elseif (!$username || strlen($username) < 3) {
        $error = 'Username must be at least 3 characters.';
    } elseif (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Valid email address is required.';
    } elseif (!$password || strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Password confirmation does not match.';
    } else {
        // Check for existing username or email
        $check = $conn->prepare("SELECT id FROM users WHERE username=? OR email=?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'Username or email already in use. Please choose different ones.';
        } else {
            // Create account
            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            $role = 'user'; // default role
            $stmt = $conn->prepare("INSERT INTO users (full_name, username, email, password, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $full_name, $username, $email, $password_hash, $role);
            
            if ($stmt->execute()) {
                $success = 'Account created successfully! You can now <a href="index.php" style="color:#1a6b4a;font-weight:600;">login</a> with your credentials.';
            } else {
                $error = 'An error occurred while creating your account. Please try again.';
            }
        }
    }
}

function get_password_strength($password) {
    $strength = 0;
    if (strlen($password) >= 8) $strength++;
    if (preg_match('/[a-z]/', $password)) $strength++;
    if (preg_match('/[A-Z]/', $password)) $strength++;
    if (preg_match('/[0-9]/', $password)) $strength++;
    if (preg_match('/[^a-zA-Z0-9]/', $password)) $strength++;
    
    if ($strength < 2) return 'Weak';
    if ($strength < 4) return 'Fair';
    return 'Strong';
}
?>
<div class="signup-card">
    <div class="logo">
        <h2>&#128179; MMTMS</h2>
        <p>Mobile Money Transaction Management System</p>
    </div>
    
    <?php if ($error): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="success"><?= $success ?></div>
    <?php else: ?>
    <h3 style="color:#333;margin-bottom:24px;font-size:16px;">Create Account</h3>
    <form method="POST">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" placeholder="Enter your full name" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required autofocus>
        </div>
        
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" placeholder="Choose a username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
            <div style="font-size:12px;color:#888;margin-top:4px;">3+ letters, no spaces</div>
        </div>
        
        <div class="form-group">
            <label>Email Address</label>
            <input type="email" name="email" placeholder="Enter your email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>
        
        <div class="form-group">
            <label>Password</label>
            <input type="password" id="password" name="password" placeholder="Create a password" required>
            <div class="password-strength"><span id="strength">Weak</span></div>
        </div>
        
        <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
        </div>
        
        <button type="submit" class="btn">Create Account</button>
        
        <div style="margin-top:16px;text-align:center;font-size:13px;color:#888;">
            Already have an account? <a href="index.php" style="color:#1a6b4a;text-decoration:none;font-weight:600;">Login here</a>
        </div>
    </form>
    <?php endif; ?>
    
    <div class="footer">Better Your Financial Management &copy; <?= date('Y') ?></div>
</div>

<script>
document.getElementById('password')?.addEventListener('input', function() {
    const strength = getPasswordStrength(this.value);
    const el = document.getElementById('strength');
    el.textContent = strength;
    el.className = 'strength-' + strength.toLowerCase();
});

function getPasswordStrength(password) {
    let strength = 0;
    if (password.length >= 8) strength++;
    if (/[a-z]/.test(password)) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^a-zA-Z0-9]/.test(password)) strength++;
    
    if (strength < 2) return 'Weak';
    if (strength < 4) return 'Fair';
    return 'Strong';
}
</script>
</body>
</html>