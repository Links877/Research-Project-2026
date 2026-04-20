<?php
require_once 'C:/model/htdocs/mmtms/config/db.php';
if (isset($_SESSION['user_id'])) {
    log_action($conn, $_SESSION['user_id'], 'LOGOUT', 'User logged out');
}
session_destroy();
header("Location: ../index.php");
exit();
?>
