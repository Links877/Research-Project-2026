<?php
require_once 'C:/model/htdocs/mmtms/config/db.php';
require_login();
require_admin();

$page_title = 'Email Settings';
$success = '';
$error = '';

$settings = get_app_settings($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mail_from = clean($_POST['mail_from'] ?? '');
    $mail_from_name = clean($_POST['mail_from_name'] ?? '');
    $smtp_host = clean($_POST['smtp_host'] ?? '');
    $smtp_port = intval($_POST['smtp_port'] ?? 587);
    $smtp_user = clean($_POST['smtp_user'] ?? '');
    $smtp_pass = $_POST['smtp_pass'] ?? '';
    $smtp_secure = clean($_POST['smtp_secure'] ?? '');
    $mail_debug = isset($_POST['mail_debug']) ? '1' : '0';

    $updated = true;
    $updated &= set_setting($conn, 'mail_from', $mail_from);
    $updated &= set_setting($conn, 'mail_from_name', $mail_from_name);
    $updated &= set_setting($conn, 'smtp_host', $smtp_host);
    $updated &= set_setting($conn, 'smtp_port', (string) $smtp_port);
    $updated &= set_setting($conn, 'smtp_user', $smtp_user);
    $updated &= set_setting($conn, 'smtp_pass', $smtp_pass);
    $updated &= set_setting($conn, 'smtp_secure', $smtp_secure);
    $updated &= set_setting($conn, 'mail_debug', $mail_debug);

    if ($updated) {
        $success = 'Email settings have been saved successfully.';
        $settings = get_app_settings($conn);
    } else {
        $error = 'Unable to save email settings. Please try again.';
    }
}

require_once 'C:/model/htdocs/mmtms/includes/header.php';
?>

<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<div class="card">
    <h3>Email Delivery Settings</h3>
    <p>Configure SMTP details for password reset emails and other outgoing notifications.</p>
    <form method="POST">
        <div class="form-group">
            <label>From Email</label>
            <input type="email" name="mail_from" value="<?= htmlspecialchars($settings['mail_from'] ?? 'no-reply@mmtms.co.ke') ?>" required>
        </div>
        <div class="form-group">
            <label>From Name</label>
            <input type="text" name="mail_from_name" value="<?= htmlspecialchars($settings['mail_from_name'] ?? 'MMTMS') ?>" required>
        </div>
        <div class="form-group">
            <label>SMTP Host</label>
            <input type="text" name="smtp_host" value="<?= htmlspecialchars($settings['smtp_host'] ?? 'smtp.example.com') ?>" required>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>SMTP Port</label>
                <input type="number" name="smtp_port" value="<?= htmlspecialchars($settings['smtp_port'] ?? '587') ?>" required>
            </div>
            <div class="form-group">
                <label>SMTP Secure</label>
                <select name="smtp_secure">
                    <option value="" <?= isset($settings['smtp_secure']) && $settings['smtp_secure'] === '' ? 'selected' : '' ?>>None</option>
                    <option value="tls" <?= isset($settings['smtp_secure']) && $settings['smtp_secure'] === 'tls' ? 'selected' : '' ?>>TLS</option>
                    <option value="ssl" <?= isset($settings['smtp_secure']) && $settings['smtp_secure'] === 'ssl' ? 'selected' : '' ?>>SSL</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>SMTP Username</label>
            <input type="text" name="smtp_user" value="<?= htmlspecialchars($settings['smtp_user'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>SMTP Password</label>
            <input type="password" name="smtp_pass" value="<?= htmlspecialchars($settings['smtp_pass'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label><input type="checkbox" name="mail_debug" value="1" <?= (isset($settings['mail_debug']) && $settings['mail_debug'] === '1') ? 'checked' : '' ?>> Enable debug mode (show reset links in browser)</label>
        </div>
        <button type="submit" class="btn btn-primary">Save Settings</button>
    </form>
</div>

<?php require_once 'C:/model/htdocs/mmtms/includes/footer.php'; ?>