<?php
require_once 'db.php';
require_login();
$uid  = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'employee';
$msg  = '';

/* ── CREATE (register) ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    try {
        $username = clean_alnum(trim($_POST['username'] ?? ''));
        $fname    = clean_name(trim($_POST['full_name']  ?? ''));
        $position = clean_name(trim($_POST['position']   ?? ''));
        $salary   = clean_salary(trim($_POST['salary']    ?? '0'));
        $pw       = validate_password($_POST['password'] ?? '');
        $hash     = password_hash($pw, PASSWORD_DEFAULT);
        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO users (username, password_hash, role, is_active) VALUES (?, ?, 'employee', 1)")
                ->execute([$username, $hash]);
            $empId = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO employees (full_name, position, salary, user_id) VALUES (?, ?, ?, ?)")
                ->execute([$fname, $position, $salary, $empId]);
            audit_log($pdo, $empId, 'employee_created', 'success');
            $pdo->commit();
            header('Location: employees.php?registered=1'); exit;
        } catch (Throwable $t) { $pdo->rollBack(); throw $t; }
    } catch (InvalidArgumentException | PDOException $e) {
        $msg = 'Error: '.htmlspecialchars($e->getMessage());
    }
}

if (isset($_GET['registered'])) $msg = 'Employee registered successfully!';

$users = $pdo->query(
    "SELECT u.user_id, u.username, u.role, e.full_name, e.position, e.salary, u.is_active
     FROM users u LEFT JOIN employees e ON e.user_id=u.user_id ORDER BY u.user_id ASC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register – ACT-1</title>
    <style>
        body { background:#f4f4f4; font-family:Verdana,Arial,sans-serif; font-size:12px; color:#333; margin:0; }
        .nav { background:#333; padding:8px 20px; display:flex; align-items:center; gap:6px; }
        .nav a { color:#ccc; text-decoration:none; font-size:12px; font-weight:bold; padding:4px 12px; border-radius:3px; }
        .nav a:hover, .nav a.active { color:#fff; background:#555; }
        .nav-spacer { flex:1; }
        .wrapper { padding:16px 20px; max-width:1100px; margin:0 auto; }
        .crumb { font-size:11px; color:#888; margin-bottom:6px; }
        .page-title { font-size:16px; font-weight:bold; margin-bottom:14px; }

        .layout { display:flex; gap:16px; flex-wrap:wrap; }
        .sidebar { width:340px; flex-shrink:0; }
        .main { flex:1; min-width:0; }

        .box { background:#fff; border:1px solid #ccc; padding:18px 20px; box-shadow:0 1px 4px rgba(0,0,0,.06); }
        .box-title { font-size:13px; font-weight:bold; color:#333; border-bottom:1px solid #ddd; padding-bottom:8px; margin-bottom:14px; }

        label { display:block; font-size:11px; font-weight:bold; color:#555; margin-bottom:2px; margin-top:10px; }
        label:first-of-type { margin-top:0; }
        input, select {
            width:100%; padding:7px 8px; font-size:12px; color:#333;
            background:#fff; border:1px solid #bbb; border-radius:3px;
            outline:none; box-sizing:border-box; margin-bottom:4px;
        }
        input:focus, select:focus { border-color:#2563eb; }
        .hint { font-size:10px; color:#888; margin-bottom:8px; }
        button { width:100%; padding:8px; margin-top:12px; font-size:12px; font-weight:bold; color:#fff; background:#2563eb; border:none; border-radius:3px; cursor:pointer; }
        button:hover { background:#1d4ed8; }
        .msg { padding:7px 10px; border-radius:3px; font-size:11.5px; margin-bottom:14px; }
        .msg.error  { background:#fef2f2; color:#dc2626; border:1px solid #fecaca; }
        .msg.ok     { background:#f0fdf4; color:#16a34a; border:1px solid #bbf7d0; }

        table { width:100%; border-collapse:collapse; font-size:12px; }
        th, td { padding:7px 10px; text-align:left; border-bottom:1px solid #e5e5e5; }
        th { background:#f5f5f5; font-weight:bold; font-size:11px; color:#555; }
        tr:hover td { background:#f9f9f9; }
        tr:last-child td { border-bottom:none; }
        .empty { text-align:center; padding:32px; color:#999; }
        .empty span { font-size:28px; display:block; margin-bottom:8px; }

        .badge { display:inline-block; padding:1px 6px; border-radius:3px; font-size:10px; font-weight:bold; }
        .badge-admin { background:#fef2f2; color:#dc2626; }
        .badge-emp   { background:#e0eeff; color:#1a56db; }
        footer { text-align:center; padding:14px; font-size:10px; color:#aaa; margin-top:16px; }
    </style>
</head>
<body>

<div class="nav">
    <a href="dashboard.php">Dashboard</a>
    <a href="employees.php">Employees</a>
    <a href="register.php" class="active">Register</a>
    <a href="audit.php">Audit Log</a>
    <div class="nav-spacer"></div>
    <span style="color:#ccc;font-size:11px;"><?= htmlspecialchars($_SESSION['user'] ?? '') ?> (<?= $role ?>)</span>
    <a href="login.php?logout=1" style="color:#fca5a5;">Sign out</a>
</div>

<div class="wrapper">
    <div class="crumb">Home &rsaquo; Register</div>
    <div class="page-title">Register Employee</div>

    <div class="layout">
        <div class="sidebar">
            <div class="box">
                <div class="box-title">New Employee</div>
                <?php if ($msg): ?><div class="msg <?= stripos($msg,'error') === false ? 'ok' : 'error' ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <label>Username</label>
                    <input type="text" name="username" placeholder="3–50 chars, letters, numbers, _ . -" required minlength="3" maxlength="50">
                    <div class="hint">Letters, numbers, dots, underscores, hyphens only</div>

                    <label>Full Name</label>
                    <input type="text" name="full_name" placeholder="Juan Dela Cruz" required maxlength="100">
                    <div class="hint">No HTML tags or scripts</div>

                    <label>Position</label>
                    <input type="text" name="position" placeholder="e.g. Developer" required maxlength="100">

                    <label>Monthly Salary</label>
                    <input type="number" name="salary" placeholder="0.00" required min="0" step="0.01">

                    <label>Password</label>
                    <input type="password" name="password" placeholder="Min 8 chars · upper/lower · number" required minlength="8">

                    <button type="submit">Register</button>
                </form>
            </div>
        </div>

        <div class="main">
            <div class="box">
                <div class="box-title">All Users
                    <span style="float:right;font-size:10px;color:#888;font-weight:normal;"><?= count($users) ?> record<?= count($users) !== 1 ? 's' : '' ?></span>
                </div>
                <?php if (empty($users)): ?>
                    <div class="empty"><span>—</span>No users yet.</div>
                <?php else: ?>
                    <table>
                        <tr>
                            <th>#</th><th>Username</th><th>Role</th>
                            <th>Full Name</th><th>Position</th><th>Salary</th><th>Active</th>
                        </tr>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td style="color:#999;font-size:11px;">#<?= (int)$u['user_id'] ?></td>
                                <td><b><?= htmlspecialchars($u['username']) ?></b></td>
                                <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-admin' : 'badge-emp' ?>"><?= htmlspecialchars($u['role']) ?></span></td>
                                <td><?= htmlspecialchars($u['full_name'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($u['position'] ?? '—') ?></td>
                                <td><?= $u['salary'] !== null ? '₱'.number_format((float)$u['salary'], 2) : '—' ?></td>
                                <td style="font-size:11px;color:<?= $u['is_active'] ? '#16a34a' : '#dc2626' ?>;">
                                    <?= $u['is_active'] ? 'Yes' : 'No' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<footer>ACT-1 Employee Management System &nbsp;·&nbsp; ShiftLock Security &nbsp;·&nbsp; <?= htmlspecialchars($_SESSION['user'] ?? '') ?> (<?= $role ?>)</footer>
</body>
</html>
