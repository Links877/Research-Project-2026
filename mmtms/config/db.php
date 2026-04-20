<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'mmtms');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$conn) die("Connection failed: " . mysqli_connect_error());

function ensure_password_reset_columns($conn) {
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'password_reset_token'");
    if ($result && $result->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN password_reset_token VARCHAR(255) DEFAULT NULL");
    }
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'password_reset_expires'");
    if ($result && $result->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN password_reset_expires DATETIME DEFAULT NULL");
    }
}

function ensure_settings_table($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function get_setting($conn, $key, $default = null) {
    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key=? LIMIT 1");
    if (!$stmt) return $default;
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row ? $row['setting_value'] : $default;
}

function get_app_settings($conn) {
    $settings = [];
    $result = $conn->query("SELECT setting_key, setting_value FROM settings");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $settings;
}

function set_setting($conn, $key, $value) {
    $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=?");
    if (!$stmt) return false;
    $stmt->bind_param("sss", $key, $value, $value);
    return $stmt->execute();
}

ensure_password_reset_columns($conn);
ensure_settings_table($conn);

session_start();

function log_action($conn, $user_id, $action, $description) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $conn->prepare("INSERT INTO audit_log (user_id, action, description, ip_address) VALUES (?,?,?,?)");
    $stmt->bind_param("isss", $user_id, $action, $description, $ip);
    $stmt->execute();
}

function create_notification($conn, $user_id, $title, $message, $type = 'info') {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?,?,?,?)");
    $stmt->bind_param("isss", $user_id, $title, $message, $type);
    $stmt->execute();
}

function is_logged_in() { return isset($_SESSION['user_id']); }
function is_admin() { return isset($_SESSION['role']) && $_SESSION['role'] === 'admin'; }
function require_login() { if (!is_logged_in()) { header("Location: /mmtms/index.php"); exit(); } }
function require_admin() { if (!is_admin()) { header("Location: /mmtms/pages/dashboard.php"); exit(); } }
function clean($data) { return htmlspecialchars(strip_tags(trim($data))); }
?>
