<?php
require_once 'db.php';
require_admin_or_employee();

$uid  = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'employee';
$msg  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_create']) && verify_csrf()) {
    try {
        $name     = clean_name($_POST['full_name']     ?? '');
        $position = clean_name($_POST['position']       ?? '');
        $salary   = clean_salary($_POST['salary']        ?? '0');
        $euid     = trim($_POST['user_id'] ?? '');
        if ($role !== 'admin' && $euid != $uid) throw new InvalidArgumentException('Employees may only create their own profile.');
        $link_uid = ($role === 'admin' && $euid !== '') ? (int)$euid : ($role === 'admin' ? null : $uid);
        $pdo->prepare('INSERT INTO employees (full_name, position, salary, user_id) VALUES (?, ?, ?, ?)')
            ->execute([$name, $position, $salary, $link_uid]);
        $eid = (int)$pdo->lastInsertId();
        audit_log($pdo, $uid, 'employee_created', 'success');
        header("Location: employees.php?saved=1"); exit;
    } catch (InvalidArgumentException | PDOException $e) {
        $msg = 'Error: '.htmlspecialchars($e->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_update']) && verify_csrf()) {
    try {
        $eid      = (int)($_POST['employee_id'] ?? 0);
        $name     = clean_name($_POST['full_name']     ?? '');
        $position = clean_name($_POST['position']       ?? '');
        $salary   = clean_salary($_POST['salary']        ?? '0');
        $check = $pdo->prepare('SELECT user_id FROM employees WHERE employee_id = ?');
        $check->execute([$eid]);
        $row = $check->fetch();
        if (!$row) throw new InvalidArgumentException('Employee not found.');
        if ($role !== 'admin' && (int)$row['user_id'] !== $uid) throw new InvalidArgumentException('You may only edit your own profile.');
        $pdo->prepare('UPDATE employees SET full_name=?, position=?, salary=? WHERE employee_id=?')
            ->execute([$name, $position, $salary, $eid]);
        audit_log($pdo, $uid, 'employee_updated', 'success');
        header("Location: employees.php?updated=1"); exit;
    } catch (InvalidArgumentException | PDOException $e) {
        $msg = 'Error: '.htmlspecialchars($e->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_delete']) && verify_csrf()) {
    if ($role !== 'admin') {
        $msg = 'Error: Admins only.';
    } else {
        try {
            $eid = (int)($_POST['employee_id'] ?? 0);
            $pdo->prepare('DELETE FROM employees WHERE employee_id = ?')->execute([$eid]);
            audit_log($pdo, $uid, 'employee_deleted', 'success');
            header("Location: employees.php?deleted=1"); exit;
        } catch (PDOException $e) {
            $msg = 'Error: '.htmlspecialchars($e->getMessage());
        }
    }
}

/* filters */
$search   = trim($_GET['search']   ?? '');
$position = trim($_GET['position'] ?? '');
$min_pay  = trim($_GET['min_pay']  ?? '');
$params  = []; $where   = [];
if ($search !== '')     { $where[] = "(e.full_name LIKE ? OR e.position LIKE ? OR u.username LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($position !== '')   { $where[] = "e.position = ?"; $params[] = $position; }
if ($min_pay !== '' && is_numeric($min_pay)) { $where[] = "e.salary >= ?"; $params[] = (float)$min_pay; }
if ($role === 'employee') { $where[] = "e.user_id = ?"; $params[] = $uid; }
$whereClause = $where ? 'WHERE '.implode(' AND ', $where) : '';
$empList = $pdo->prepare("SELECT e.employee_id, e.full_name, e.position, e.salary, e.user_id, u.username FROM employees e LEFT JOIN users u ON e.user_id = u.user_id $whereClause ORDER BY e.employee_id DESC");
$empList->execute($params);
$employees = $empList->fetchAll();

$allPos = $pdo->query("SELECT DISTINCT position FROM employees WHERE position IS NOT NULL ORDER BY position")->fetchAll();
$positions = array_column($allPos, 'position');

$userMap = [];
if ($role === 'admin') {
    $userMap = $pdo->query("SELECT user_id, username, role FROM users ORDER BY username")->fetchAll(PDO::FETCH_UNIQUE);
}

if (isset($_GET['saved']))   $msg = 'Employee created!';
if (isset($_GET['updated'])) $msg = 'Employee updated!';
if (isset($_GET['deleted'])) $msg = 'Employee deleted!';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees – ACT-1</title>
    <style>
        body {
            background: #f4f4f4;
            font-family: Verdana, Arial, sans-serif;
            font-size: 12px;
            color: #333;
            margin: 0;
        }
        /* ── NAV ── */
        .nav {
            background: #333;
            padding: 8px 20px;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .nav a {
            color: #ccc;
            text-decoration: none;
            font-size: 12px;
            font-weight: bold;
            padding: 4px 12px;
            border-radius: 3px;
        }
        .nav a:hover, .nav a.active { color: #fff; background: #555; }
        .nav-spacer { flex: 1; }

        .wrapper { padding: 16px 20px; max-width: 1200px; margin: 0 auto; }
        .page-title { font-size: 16px; font-weight: bold; margin-bottom: 4px; }
        .crumb { font-size: 11px; color: #888; margin-bottom: 14px; }

        /* ── LAYOUT ── */
        .layout { display: flex; gap: 16px; flex-wrap: wrap; }
        .sidebar {
            width: 340px;
            flex-shrink: 0;
        }
        .main { flex: 1; min-width: 0; }

        /* ── BOX ── */
        .box {
            background: #fff;
            border: 1px solid #ccc;
            padding: 16px;
            margin-bottom: 16px;
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
        }
        .box-title {
            font-size: 13px;
            font-weight: bold;
            color: #333;
            border-bottom: 1px solid #ddd;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }

        /* ── FORM ── */
        label { display: block; font-size: 11px; font-weight: bold; color: #555; margin-bottom: 2px; margin-top: 10px; }
        label:first-of-type { margin-top: 0; }
        input[type=text], input[type=email], input[type=tel], input[type=number], select {
            width: 100%;
            padding: 6px 8px;
            font-size: 12px;
            color: #333;
            background: #fff;
            border: 1px solid #bbb;
            border-radius: 3px;
            outline: none;
            margin-bottom: 4px;
            box-sizing: border-box;
        }
        input:focus, select:focus { border-color: #2563eb; }
        select { padding: 5px 6px; }
        button {
            width: 100%;
            padding: 8px;
            margin-top: 12px;
            font-size: 12px;
            font-weight: bold;
            color: #fff;
            background: #2563eb;
            border: none;
            border-radius: 3px;
            cursor: pointer;
        }
        button:hover { background: #1d4ed8; }
        .btn-sm { width: auto; padding: 4px 10px; font-size: 11px; margin-top: 0; margin-right: 6px; }
        .btn-del { background: #dc2626; }
        .btn-del:hover { background: #b91c1c; }

        /* ── MESSAGE ── */
        .msg {
            padding: 7px 10px;
            border-radius: 3px;
            font-size: 11.5px;
            margin-bottom: 12px;
        }
        .msg.error  { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
        .msg.ok     { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; }

        /* ── FILTER BAR ── */
        .filter-bar { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; }
        .filter-bar label { margin-top: 0; font-size: 10px; color: #888; }
        .filter-bar input, .filter-bar select { margin-bottom: 0; font-size: 11px; padding: 5px 6px; }
        .filter-btn {
            padding: 6px 14px;
            font-size: 11px;
            font-weight: bold;
            background: #555;
            border: none;
            border-radius: 3px;
            color: #fff;
            cursor: pointer;
            align-self: flex-end;
        }
        .filter-link { font-size: 11px; color: #888; align-self: flex-end; text-decoration: none; }
        .filter-link:hover { color: #333; }

        /* ── TABLE ── */
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { padding: 7px 10px; text-align: left; border-bottom: 1px solid #e5e5e5; }
        th { background: #f5f5f5; font-weight: bold; font-size: 11px; color: #555; }
        tr:hover td { background: #f9f9f9; }
        tr:last-child td { border-bottom: none; }

        /* ── BADGE ── */
        .badge {
            display: inline-block;
            padding: 1px 7px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
        }
        .badge-emp   { background: #e0eeff; color: #1a56db; }
        .badge-admin { background: #fef2f2; color: #dc2626; }

        /* ── EMPTY ── */
        .empty { text-align: center; padding: 32px 16px; color: #999; font-size: 13px; }
        .empty span { font-size: 28px; display: block; margin-bottom: 8px; }

        /* ── STATS ── */
        .stats { display: flex; gap: 8px; margin-bottom: 14px; }
        .stat {
            flex: 1;
            background: #f5f5f5;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 10px 14px;
            text-align: center;
        }
        .stat-val { font-size: 20px; font-weight: bold; color: #2563eb; }
        .stat-lbl { font-size: 10px; color: #888; margin-top: 2px; }

        /* ── MODAL ── */
        .overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.35); z-index: 200; align-items: center; justify-content: center; }
        .overlay.open { display: flex; }
        .modal {
            background: #fff;
            border: 1px solid #ccc;
            box-shadow: 0 8px 32px rgba(0,0,0,.15);
            padding: 20px;
            width: 90%;
            max-width: 420px;
            border-radius: 4px;
        }
        .modal h2 { font-size: 14px; font-weight: bold; margin-bottom: 14px; }
        .modal .close-btn {
            float: right; background: none; border: none; font-size: 16px;
            cursor: pointer; color: #888; padding: 0; margin: 0; line-height: 1;
        }
        .modal-actions { display: flex; gap: 8px; margin-top: 16px; }
        .modal-actions button { margin-top: 0; }

        footer { text-align: center; padding: 14px; font-size: 10px; color: #aaa; margin-top: 8px; }
    </style>
</head>
<body>

<div class="nav">
    <a href="dashboard.php">Dashboard</a>
    <a href="employees.php" class="active">Employees</a>
    <a href="register.php">Register</a>
    <a href="audit.php">Audit Log</a>
    <div class="nav-spacer"></div>
    <span style="color:#ccc;font-size:11px;"><?= htmlspecialchars($_SESSION['user'] ?? '') ?> (<?= $role ?>)</span>
    <a href="login.php?logout=1" style="color:#fca5a5;">Sign out</a>
</div>

<div class="wrapper">
    <div class="crumb">Home &rsaquo; Employees</div>
    <div class="page-title">Employee Management</div>

    <div class="layout">

        <!-- Main: table -->
        <div class="main">
            <!-- Filter bar -->
            <div class="filter-bar" style="margin-bottom: 12px;">
                <div>
                    <label>Search</label>
                    <input type="text" name="search" placeholder="Name, position, username…"
                           value="<?= htmlspecialchars($search) ?>"
                           onchange="this.form.submit()"
                           style="margin-bottom:0;font-size:11px;padding:5px 6px;">
                </div>
                <div>
                    <label>Position</label>
                    <select name="position" onchange="this.form.submit()" style="margin-bottom:0;font-size:11px;">
                        <option value="">All positions</option>
                        <?php foreach ($positions as $p): ?>
                            <option value="<?= htmlspecialchars($p) ?>" <?= $position === $p ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Min Salary</label>
                    <input type="number" name="min_pay" placeholder="0"
                           value="<?= htmlspecialchars($min_pay) ?>"
                           min="0" step="100"
                           onchange="this.form.submit()"
                           style="margin-bottom:0;font-size:11px;padding:5px 6px;">
                </div>
                <div style="padding-bottom:18px;">
                    <a href="employees.php" class="filter-link">Reset</a>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats">
                <div class="stat"><div class="stat-val"><?= count($employees) ?></div><div class="stat-lbl">Showing</div></div>
                <div class="stat"><div class="stat-val">₱<?= number_format(array_sum(array_column($employees,'salary')), 0) ?></div><div class="stat-lbl">Payroll Total</div></div>
                <div class="stat"><div class="stat-val"><?= count($positions) ?></div><div class="stat-lbl">Positions</div></div>
            </div>

            <?php if ($msg): ?><div class="msg ok"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

            <div class="box">
                <div class="box-title">Employee List</div>
                <?php if (empty($employees)): ?>
                    <div class="empty"><span>—</span>No records found.</div>
                <?php else: ?>
                    <table>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Position</th>
                            <th>Salary</th>
                            <?php if ($role === 'admin'): ?><th>Account</th><?php endif; ?>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                        <?php foreach ($employees as $i => $e): ?>
                            <tr>
                                <td style="color:#999;font-size:11px;"><?= $i+1 ?></td>
                                <td><b><?= htmlspecialchars($e['full_name']) ?></b></td>
                                <td><span class="badge badge-emp"><?= htmlspecialchars($e['position']) ?></span></td>
                                <td>₱<?= number_format((float)$e['salary'], 2) ?></td>
                                <?php if ($role === 'admin'): ?>
                                    <td style="font-size:11px;color:#666;"><?= htmlspecialchars($e['username'] ?? '—') ?></td>
                                <?php endif; ?>
                                <td style="text-align:right;">
                                    <?php $canEdit = ($role === 'admin') || ((int)$e['user_id'] === $uid); ?>
                                    <?php if ($canEdit): ?>
                                        <button class="btn-sm" onclick="openEdit(<?= (int)$e['employee_id'] ?>,<?= json_encode($e) ?>)">Edit</button>
                                    <?php else: ?>
                                        <span style="color:#bbb;">—</span>
                                    <?php endif; ?>
                                    <?php if ($role === 'admin'): ?>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Delete this record?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="employee_id" value="<?= (int)$e['employee_id'] ?>">
                                            <input type="hidden" name="do_delete" value="1">
                                            <button class="btn-del btn-sm" type="submit">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar: add form -->
        <div class="sidebar">
            <div class="box">
                <div class="box-title">Add Employee</div>
                <?php if ($msg): ?><div class="msg error"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="do_create" value="1">
                    <label>Full Name</label>
                    <input type="text" name="full_name" placeholder="Juan Dela Cruz" required maxlength="100">
                    <label>Position</label>
                    <input type="text" name="position" placeholder="e.g. Developer" required maxlength="100">
                    <label>Salary</label>
                    <input type="number" name="salary" placeholder="0.00" required min="0" step="0.01">
                    <?php if ($role === 'admin'): ?>
                        <label>Link to Account</label>
                        <select name="user_id">
                            <option value="">— No account linked —</option>
                            <?php foreach ($userMap as $u): ?>
                                <option value="<?= (int)$u['user_id'] ?>">#<?= (int)$u['user_id'] ?> · <?= htmlspecialchars($u['username']) ?> (<?= htmlspecialchars($u['role']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="hidden" name="user_id" value="<?= $uid ?>">
                    <?php endif; ?>
                    <button type="submit">Create</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="overlay" id="editModal" onclick="if(event.target===this)closeEdit()">
    <div class="modal">
        <button class="close-btn" onclick="closeEdit()">✕</button>
        <h2>Edit Employee</h2>
        <form method="post" id="editForm">
            <?= csrf_field() ?>
            <input type="hidden" name="do_update" value="1">
            <input type="hidden" name="employee_id" id="edit_id">
            <label>Full Name</label>
            <input type="text" name="full_name" id="edit_name" required maxlength="100">
            <label>Position</label>
            <input type="text" name="position" id="edit_pos" required maxlength="100">
            <label>Salary</label>
            <input type="number" name="salary" id="edit_sal" required min="0" step="0.01">
            <div class="modal-actions">
                <button type="submit">Save</button>
                <button type="button" class="btn-del" onclick="closeEdit()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<footer>ACT-1 Employee Management System &nbsp;·&nbsp; ShiftLock Security &nbsp;·&nbsp; logged in as <?= htmlspecialchars($_SESSION['user'] ?? '') ?> (<?= $role ?>)</footer>

<script>
    function openEdit(id, data) {
        document.getElementById('edit_id').value   = id;
        document.getElementById('edit_name').value = data.full_name;
        document.getElementById('edit_pos').value  = data.position;
        document.getElementById('edit_sal').value  = parseFloat(data.salary);
        document.getElementById('editModal').classList.add('open');
    }
    function closeEdit() { document.getElementById('editModal').classList.remove('open'); }
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeEdit(); });
</script>
</body>
</html>
