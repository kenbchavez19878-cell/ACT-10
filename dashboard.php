<?php
require_once 'db.php';
require_login();
$uid  = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'employee';

$totalUsers   = $role==='admin' ? (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() : null;
$totalEmp     = $role==='admin' ? (int)$pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn() : null;
$totalPayroll = $role==='admin' ? (float)$pdo->query("SELECT COALESCE(SUM(salary),0) FROM employees")->fetchColumn() : (float)$pdo->query("SELECT COALESCE(SUM(salary),0) FROM employees WHERE user_id=".(int)$uid)->fetchColumn();
$todayLogs    = $role==='admin' ? (int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE DATE(timestamp)=CURDATE()")->fetchColumn() : 0;
$failedLogs   = $role==='admin' ? (int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE status='failure' AND DATE(timestamp)=CURDATE()")->fetchColumn() : 0;

$myLogs = [];
if ($role === 'admin') {
    $myLogs = $pdo->query(
        "SELECT a.log_id, a.action, a.ip_address, a.timestamp, a.status, u.username
         FROM audit_logs a LEFT JOIN users u ON a.user_id=u.user_id
         ORDER BY a.timestamp DESC LIMIT 8"
    )->fetchAll();
}

$posData = $posLabels = $posValues = [];
if ($role === 'admin') {
    $posData   = $pdo->query("SELECT position, COUNT(*) c, SUM(salary) s FROM employees GROUP BY position ORDER BY c DESC")->fetchAll();
    $posLabels = array_column($posData, 'position');
    $posValues = array_column($posData, 'c');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – ACT-1</title>
    <style>
        body { background:#f4f4f4; font-family:Verdana,Arial,sans-serif; font-size:12px; color:#333; margin:0; }
        .nav { background:#333; padding:8px 20px; display:flex; align-items:center; gap:6px; }
        .nav a { color:#ccc; text-decoration:none; font-size:12px; font-weight:bold; padding:4px 12px; border-radius:3px; }
        .nav a:hover, .nav a.active { color:#fff; background:#555; }
        .nav-spacer { flex:1; }
        .wrapper { padding:16px 20px; max-width:1100px; margin:0 auto; }

        .crumb { font-size:11px; color:#888; margin-bottom:6px; }
        .hdr { font-size:16px; font-weight:bold; margin-bottom:6px; }
        .hdr-info { font-size:11px; color:#666; margin-bottom:14px; }

        .kpi-grid { display:flex; gap:10px; margin-bottom:16px; flex-wrap:wrap; }
        .kpi { background:#fff; border:1px solid #ccc; padding:14px 18px; flex:1; min-width:110px; text-align:center; box-shadow:0 1px 4px rgba(0,0,0,.06); }
        .kpi-val { font-size:22px; font-weight:bold; color:#2563eb; }
        .kpi-lbl { font-size:10px; color:#888; margin-top:2px; }
        .kpi-icon { font-size:18px; margin-bottom:4px; }

        .msg { padding:7px 10px; border-radius:3px; font-size:11.5px; margin-bottom:14px; }
        .msg.ok  { background:#f0fdf4; color:#16a34a; border:1px solid #bbf7d0; }
        .msg.err { background:#fef2f2; color:#dc2626; border:1px solid #fecaca; }

        .box { background:#fff; border:1px solid #ccc; padding:18px 20px; margin-bottom:16px; box-shadow:0 1px 4px rgba(0,0,0,.06); }
        .box-title { font-size:13px; font-weight:bold; color:#333; border-bottom:1px solid #ddd; padding-bottom:8px; margin-bottom:14px; }

        table { width:100%; border-collapse:collapse; font-size:12px; }
        th, td { padding:7px 10px; text-align:left; border-bottom:1px solid #e5e5e5; }
        th { background:#f5f5f5; font-weight:bold; font-size:11px; color:#555; }
        tr:hover td { background:#f9f9f9; }
        tr:last-child td { border-bottom:none; }

        .badge-s { display:inline-block;padding:1px 6px;border-radius:3px;font-size:10px;font-weight:bold;background:#e0eeff;color:#1a56db; }
        .badge-f { display:inline-block;padding:1px 6px;border-radius:3px;font-size:10px;font-weight:bold;background:#fef2f2;color:#dc2626; }

        .actions { display:flex; gap:8px; flex-wrap:wrap; }
        .act-btn {
            padding:6px 14px; font-size:11px; font-weight:bold;
            background:#2563eb; color:#fff; border:none; border-radius:3px;
            cursor:pointer; text-decoration:none; display:inline-block;
        }
        .act-btn:hover { background:#1d4ed8; }
        .act-btn.danger { background:#dc2626; }
        .act-btn.muted  { background:#555; }
        .act-btn.danger:hover { background:#b91c1c; }

        footer { text-align:center; padding:14px; font-size:10px; color:#aaa; }
    </style>
</head>
<body>

<div class="nav">
    <a href="#" class="active">Dashboard</a>
    <a href="employees.php">Employees</a>
    <a href="register.php">Register</a>
    <a href="audit.php">Audit Log</a>
    <div class="nav-spacer"></div>
    <span style="color:#ccc;font-size:11px;"><?= htmlspecialchars($_SESSION['user'] ?? '') ?> (<?= $role ?>)</span>
    <a href="login.php?logout=1" style="color:#fca5a5;">Sign out</a>
</div>

<div class="wrapper">
    <div class="crumb">Home</div>
    <div class="hdr">Dashboard</div>
    <div class="hdr-info">Welcome back, <?= htmlspecialchars($_SESSION['user'] ?? '') ?> &nbsp;·&nbsp; <?= $role === 'admin' ? 'Administrator' : 'Employee' ?></div>

    <div class="kpi-grid">
        <?php if ($role === 'admin'): ?>
            <div class="kpi"><div class="kpi-icon">&#x1f465;</div><div class="kpi-val"><?= $totalUsers ?></div><div class="kpi-lbl">Total Users</div></div>
            <div class="kpi"><div class="kpi-icon">&#x1f464;</div><div class="kpi-val"><?= $totalEmp ?></div><div class="kpi-lbl">Total Employees</div></div>
            <div class="kpi"><div class="kpi-icon">&#x1f4b0;</div><div class="kpi-val">&#8369;<?= number_format($totalPayroll,0) ?></div><div class="kpi-lbl">Monthly Payroll</div></div>
            <div class="kpi"><div class="kpi-icon">&#x1f4cb;</div><div class="kpi-val"><?= $todayLogs ?></div><div class="kpi-lbl">Audits Today</div></div>
            <div class="kpi"><div class="kpi-val" style="color:<?= $failedLogs>0?'#dc2626':'#2563eb' ?>;"><?= $failedLogs ?></div><div class="kpi-lbl">Failed Logins Today</div></div>
        <?php else: ?>
            <div class="kpi"><div class="kpi-icon">&#x1f4b0;</div><div class="kpi-val">&#8369;<?= number_format($totalPayroll,0) ?></div><div class="kpi-lbl">Your Monthly Salary</div></div>
        <?php endif; ?>
    </div>

    <!-- Recent activity -->
    <?php if ($role === 'admin' && !empty($myLogs)): ?>
        <div class="box">
            <div class="box-title">Recent Activity</div>
            <table>
                <tr><th>#</th><th>Timestamp</th><th>User</th><th>Action</th><th>IP</th><th>Status</th></tr>
                <?php foreach ($myLogs as $l): ?>
                    <tr>
                        <td style="color:#999;font-size:11px;"><?= (int)$l['log_id'] ?></td>
                        <td style="font-size:11px;"><?= htmlspecialchars($l['timestamp']) ?></td>
                        <td><?= htmlspecialchars($l['username'] ?? 'system') ?></td>
                        <td><span class="badge-s"><?= htmlspecialchars($l['action']) ?></span></td>
                        <td style="font-family:monospace;font-size:11px;color:#666;"><?= htmlspecialchars($l['ip_address']) ?></td>
                        <td><span class="<?= $l['status']==='success' ? 'badge-s' : 'badge-f' ?>"><?= htmlspecialchars($l['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>

    <!-- Quick actions -->
    <div class="box">
        <div class="box-title">Quick Actions</div>
        <div class="actions">
            <a href="register.php"   class="act-btn">+ Register Employee</a>
            <a href="employees.php"  class="act-btn danger">View Employees</a>
            <a href="audit.php"      class="act-btn muted">Audit Log</a>
            <a href="password.php"   class="act-btn muted">Change Password</a>
        </div>
    </div>
</div>

<footer>ACT-1 Employee Management System &nbsp;·&nbsp; ShiftLock Security</footer>
</body>
</html>
