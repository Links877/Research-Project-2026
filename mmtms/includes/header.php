<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MMTMS — <?= $page_title ?? 'Dashboard' ?></title>
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:Arial,sans-serif;background:#f0f4f8;display:flex;min-height:100vh;}
        /* SIDEBAR */
        .sidebar{width:240px;background:#1a6b4a;color:#fff;display:flex;flex-direction:column;min-height:100vh;position:fixed;top:0;left:0;}
        .sidebar .brand{padding:22px 20px;font-size:18px;font-weight:700;border-bottom:1px solid rgba(255,255,255,0.15);letter-spacing:.5px;}
        .sidebar .brand span{font-size:12px;display:block;font-weight:400;opacity:.7;margin-top:2px;}
        .sidebar nav{flex:1;padding:16px 0;}
        .sidebar nav a{display:flex;align-items:center;gap:10px;padding:11px 22px;color:rgba(255,255,255,0.85);text-decoration:none;font-size:14px;transition:background .2s;}
        .sidebar nav a:hover,.sidebar nav a.active{background:rgba(255,255,255,0.12);color:#fff;}
        .sidebar nav .section-title{padding:10px 22px 4px;font-size:11px;text-transform:uppercase;opacity:.5;letter-spacing:1px;}
        .sidebar .logout{padding:16px 22px;border-top:1px solid rgba(255,255,255,0.15);}
        .sidebar .logout a{color:rgba(255,255,255,0.75);text-decoration:none;font-size:13px;}
        .sidebar .logout a:hover{color:#fff;}
        /* MAIN */
        .main{margin-left:240px;flex:1;display:flex;flex-direction:column;}
        .topbar{background:#fff;padding:14px 28px;display:flex;align-items:center;justify-content:space-between;box-shadow:0 1px 4px rgba(0,0,0,0.07);}
        .topbar .page-title{font-size:18px;font-weight:700;color:#1a6b4a;}
        .topbar .user-info{font-size:13px;color:#555;}
        .topbar .user-info span{font-weight:700;color:#1a6b4a;}
        /* NOTIF BADGE */
        .notif-badge{background:#e74c3c;color:#fff;border-radius:50%;padding:1px 6px;font-size:11px;margin-left:4px;}
        /* CONTENT */
        .content{padding:28px;flex:1;}
        /* CARDS */
        .card{background:#fff;border-radius:8px;padding:22px 24px;box-shadow:0 1px 6px rgba(0,0,0,0.07);margin-bottom:22px;}
        .card h3{font-size:15px;color:#333;margin-bottom:16px;padding-bottom:10px;border-bottom:1px solid #eee;}
        /* STATS ROW */
        .stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:22px;}
        .stat-card{background:#fff;border-radius:8px;padding:20px 22px;box-shadow:0 1px 6px rgba(0,0,0,0.07);border-left:4px solid #1a6b4a;}
        .stat-card.orange{border-left-color:#e67e22;}
        .stat-card.red{border-left-color:#e74c3c;}
        .stat-card.blue{border-left-color:#2980b9;}
        .stat-card p{font-size:12px;color:#888;margin-bottom:6px;text-transform:uppercase;letter-spacing:.5px;}
        .stat-card h2{font-size:26px;font-weight:700;color:#333;}
        /* TABLE */
        table{width:100%;border-collapse:collapse;font-size:13px;}
        th{background:#f7f9fb;color:#555;padding:10px 14px;text-align:left;border-bottom:2px solid #eee;font-weight:600;}
        td{padding:10px 14px;border-bottom:1px solid #f0f0f0;color:#444;}
        tr:hover td{background:#fafafa;}
        /* BADGE */
        .badge{padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;}
        .badge-success{background:#e8f8f1;color:#1a6b4a;}
        .badge-warning{background:#fef9e7;color:#d68910;}
        .badge-danger{background:#fdecea;color:#c0392b;}
        .badge-info{background:#eaf4fb;color:#2980b9;}
        /* FORMS */
        .form-group{margin-bottom:16px;}
        .form-group label{display:block;font-size:13px;font-weight:600;color:#444;margin-bottom:5px;}
        .form-group input,.form-group select,.form-group textarea{width:100%;padding:9px 13px;border:1px solid #ddd;border-radius:6px;font-size:14px;outline:none;transition:border .2s;}
        .form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:#1a6b4a;}
        .form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
        /* BUTTONS */
        .btn{padding:9px 20px;border:none;border-radius:6px;cursor:pointer;font-size:13px;font-weight:600;text-decoration:none;display:inline-block;}
        .btn-primary{background:#1a6b4a;color:#fff;}
        .btn-primary:hover{background:#155c3e;}
        .btn-danger{background:#e74c3c;color:#fff;}
        .btn-danger:hover{background:#c0392b;}
        .btn-warning{background:#e67e22;color:#fff;}
        .btn-sm{padding:5px 12px;font-size:12px;}
        /* ALERT */
        .alert{padding:11px 16px;border-radius:6px;margin-bottom:18px;font-size:13px;}
        .alert-success{background:#e8f8f1;color:#1a6b4a;border-left:4px solid #1a6b4a;}
        .alert-danger{background:#fdecea;color:#c0392b;border-left:4px solid #c0392b;}
        /* PAGINATION */
        .pagination{margin-top:16px;display:flex;gap:6px;}
        .pagination a{padding:6px 12px;border:1px solid #ddd;border-radius:4px;font-size:13px;color:#1a6b4a;text-decoration:none;}
        .pagination a.active,.pagination a:hover{background:#1a6b4a;color:#fff;border-color:#1a6b4a;}
    </style>
</head>
<body>
<?php
$current = basename($_SERVER['PHP_SELF']);
// unread notifications count
$notif_count = 0;
if (isset($_SESSION['user_id'])) {
    $nq = $conn->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE user_id=? AND is_read=0");
    $nq->bind_param("i", $_SESSION['user_id']);
    $nq->execute();
    $notif_count = $nq->get_result()->fetch_assoc()['cnt'];
}
?>
<div class="sidebar">
    <div class="brand">&#128179; MMTMS <span>Transaction Management</span></div>
    <nav>
        <div class="section-title">Main</div>
        <a href="dashboard.php" class="<?= $current==='dashboard.php'?'active':'' ?>">&#9632; Dashboard</a>

        <div class="section-title">Transactions</div>
        <a href="add_transaction.php" class="<?= $current==='add_transaction.php'?'active':'' ?>">&#43; Record Transaction</a>
        <a href="transactions.php" class="<?= $current==='transactions.php'?'active':'' ?>">&#9776; All Transactions</a>
        <a href="search.php" class="<?= $current==='search.php'?'active':'' ?>">&#128269; Search</a>

        <div class="section-title">Reports</div>
        <a href="reports.php" class="<?= $current==='reports.php'?'active':'' ?>">&#128202; Reports &amp; Analytics</a>
        <a href="audit_log.php" class="<?= $current==='audit_log.php'?'active':'' ?>">&#128203; Audit Log</a>

        <div class="section-title">Alerts</div>
        <a href="notifications.php" class="<?= $current==='notifications.php'?'active':'' ?>">
            &#128276; Notifications
            <?php if ($notif_count > 0): ?><span class="notif-badge"><?= $notif_count ?></span><?php endif; ?>
        </a>

        <?php if (is_admin()): ?>
        <div class="section-title">Admin</div>
        <a href="users.php" class="<?= $current==='users.php'?'active':'' ?>">&#128100; Manage Users</a>
        <a href="email_settings.php" class="<?= $current==='email_settings.php'?'active':'' ?>">&#9993; Email Settings</a>

        <div class="section-title">Integration</div>
        <a href="mpesa_api.php" class="<?= $current==='mpesa_api.php'?'active':'' ?>">&#127991; M-Pesa API</a>
        <?php endif; ?>
    </nav>
    <div class="logout">
        <a href="logout.php">&#10132; Logout (<?= $_SESSION['username'] ?? '' ?>)</a>
    </div>
</div>
<div class="main">
    <div class="topbar">
        <div class="page-title"><?= $page_title ?? 'Dashboard' ?></div>
        <div class="user-info">Logged in as <span><?= $_SESSION['full_name'] ?? '' ?></span> &nbsp;|&nbsp; <?= ucfirst($_SESSION['role'] ?? '') ?></div>
    </div>
    <div class="content">
