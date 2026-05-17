<?php
require_once 'db.php';
require_admin();
$uid  = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'admin';
$msg  = '';

$uFilter = trim($_GET['user']   ?? '');
$aFilter = trim($_GET['action'] ?? '');
$sFilter = trim($_GET['status'] ?? '');
$from    = trim($_GET['from']   ?? '');
$to      = trim($_GET['to']     ?? '');

$params = []; $where = [];
if ($uFilter !== '') { $where[] = 'u.username LIKE ?';   $params[] = "%$uFilter%"; }
if ($aFilter !== '') { $where[] = 'a.action = ?';        $params[] = $aFilter; }
if ($sFilter !== '') { $where[] = 'a.status = ?';        $params[] = $sFilter; }
if ($from !== '')     { $where[] = 'a.timestamp >= ?';   $params[] = $from.' 00:00:00'; }
if ($to !== '')       { $where[] = 'a.timestamp <= ?';   $params[] = $to.' 23:59:59'; }
$whereClause = $where ? 'WHERE '.implode(' AND ', $where) : '';

$logs = $pdo->prepare(
    "SELECT a.log_id, a.user_id, a.action, a.ip_address, a.timestamp, a.status, u.username
     FROM audit_logs a LEFT JOIN users u ON a.user_id=u.user_id
     $whereClause ORDER BY a.timestamp DESC LIMIT 500"
);
$logs->execute($params);
$auditData = $logs->fetchAll();

$usersList = $pdo->query("SELECT user_id, username FROM users ORDER BY username")->fetchAll();
$actions   = $pdo->query("SELECT DISTINCT action FROM audit_logs ORDER BY action")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Log – ACT-1</title>
    <style>
        body { background:#f4f4f4; font-family:Verdana,Arial,sans-serif; font-size:12px; color:#333; margin:0; }
        .nav { background:#333; padding:8px 20px; display:flex; align-items:center; gap:6px; }
        .nav a { color:#ccc; text-decoration:none; font-size:12px; font-weight:bold; padding:4px 12px; border-radius:3px; }
        .nav a:hover, .nav a.active { color:#fff; background:#555; }
        .nav-spacer { flex:1; }
        .wrapper { padding:16px 20px; max-width:1100px; margin:0 auto; }
        .crumb { font-size:11px; color:#888; margin-bottom:6px; }
        .hdr { font-size:16px; font-weight:bold; margin-bottom:14px; }

        .box { background:#fff; border:1px solid #ccc; padding:18px 20px; margin-bottom:16px; box-shadow:0 1px 4px rgba(0,0,0,.06); }
        .box-title { font-size:13px; font-weight:bold; color:#333; border-bottom:1px solid #ddd; padding-bottom:8px; margin-bottom:14px; }

        .filter-row { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px; }
        .filter-row > div { flex:1; min-width:120px; }
        .filter-row label { display:block; font-size:10px; font-weight:bold; color:#888; text-transform:uppercase; letter-spacing:.04em; margin-bottom:2px; }
        .filter-row input, .filter-row select {
            width:100%; padding:5px 7px; font-size:11px; font-family:inherit;
            color:#333; background:#fff; border:1px solid #bbb; border-radius:3px;
        }
        .filter-row .apply {
            padding:5px 14px; font-size:11px; font-weight:bold;
            background:#333; color:#fff; border:none; border-radius:3px;
            cursor:pointer; align-self:flex-end; height:26px;
        }

        table { width:100%; border-collapse:collapse; font-size:12px; }
        th, td { padding:7px 10px; text-align:left; border-bottom:1px solid #e5e5e5; }
        th { background:#f5f5f5; font-weight:bold; font-size:11px; color:#555; }
        tr:hover td { background:#f9f9f9; }
        tr:last-child td { border-bottom:none; }

        .tag-s { display:inline-block;padding:1px 6px;border-radius:3px;font-size:10px;font-weight:bold;background:#e0eeff;color:#1a56db; }
        .tag-f { display:inline-block;padding:1px 6px;border-radius:3px;font-size:10px;font-weight:bold;background:#fef2f2;color:#dc2626; }
        .count { font-size:11px; color:#888; margin-bottom:10px; }
        .empty { text-align:center; padding:40px; color:#999; }
        footer { text-align:center; padding:14px; font-size:10px; color:#aaa; }
    </style>
</head>
<body>

<div class="nav">
    <a href="dashboard.php">Dashboard</a>
    <a href="employees.php">Employees</a>
    <a href="register.php">Register</a>
    <a href="#" class="active">Audit Log</a>
    <div class="nav-spacer"></div>
    <a href="login.php?logout=1" style="color:#fca5a5;font-size:11px;font-weight:bold;">Sign out</a>
</div>

<div class="wrapper">
    <div class="crumb">Home &rsaquo; Security</div>
    <div class="hdr">Security Audit Log</div>

    <div class="box">
        <div class="box-title">Filters</div>
        <form method="get">
            <div class="filter-row">
                <div>
                    <label>User</label>
                    <select name="user">
                        <option value="">All users</option>
                        <?php foreach ($usersList as $u): ?>
                            <option value="<?= htmlspecialchars($u['username']) ?>" <?= $uFilter===$u['username']?'selected':'' ?>>
                                #<?= (int)$u['user_id'] ?> · <?= htmlspecialchars($u['username']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Action</label>
                    <select name="action">
                        <option value="">All actions</option>
                        <?php foreach ($actions ?? [] as $a): ?>
                            <option value="<?= htmlspecialchars($a['action']) ?>" <?= $aFilter===$a['action']?'selected':'' ?>>
                                <?= htmlspecialchars($a['action']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Status</label>
                    <select name="status">
                        <option value="">All</option>
                        <option value="success" <?= $sFilter==='success'?'selected':'' ?>>Success</option>
                        <option value="failure" <?= $sFilter==='failure'?'selected':'' ?>>Failure</option>
                    </select>
                </div>
                <div>
                    <label>From</label>
                    <input type="date" name="from" value="<?= htmlspecialchars($from) ?>">
                </div>
                <div>
                    <label>To</label>
                    <input type="date" name="to" value="<?= htmlspecialchars($to) ?>">
                </div>
                <div style="padding-bottom:0;">
                    <label>&nbsp;</label>
                    <button class="apply" type="submit">Apply</button>
                </div>
            </div>
        </form>

        <div class="count"><?= count($auditData) ?> record<?= count($auditData)!==1?'s':'' ?> found</div>

        <?php if (empty($auditData)): ?>
            <div class="empty">No audit records match your filters.</div>
        <?php else: ?>
            <table>
                <tr>
                    <th>#</th><th>Timestamp</th><th>User</th><th>Action</th>
                    <th>IP Address</th><th>Status</th>
                </tr>
                <?php foreach ($auditData as $a): ?>
                    <tr>
                        <td style="color:#999;font-size:11px;"><?= (int)$a['log_id'] ?></td>
                        <td style="font-size:11px;"><?= htmlspecialchars($a['timestamp']) ?></td>
                        <td><?= htmlspecialchars($a['username'] ?? 'system') ?></td>
                        <td><span class="tag-s"><?= htmlspecialchars($a['action']) ?></span></td>
                        <td style="font-family:monospace;font-size:11px;color:#666;"><?= htmlspecialchars($a['ip_address']) ?></td>
                        <td><span class="<?= $a['status']==='success'?'tag-s':'tag-f' ?>"><?= htmlspecialchars($a['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>

<footer>ACT-1 Employee Management System &nbsp;·&nbsp; ShiftLock Security</footer>
</body>
</html>
