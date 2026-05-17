<?php
require_once 'db.php';
require_login();

$uid  = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'employee';
$msg  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    try {
        $current = $_POST['current_password'] ?? '';
        $new     = validate_password($_POST['new_password'] ?? '');
        $confirm = $_POST['confirm_password'] ?? '';
        if ($new !== $confirm) throw new InvalidArgumentException('Passwords do not match.');
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE user_id=?");
        $stmt->execute([$uid]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($current, $row['password_hash'])) {
            audit_log($pdo, $uid, 'password_change_failed', 'failure');
            throw new InvalidArgumentException('Current password is incorrect.');
        }
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password_hash=? WHERE user_id=?")->execute([$hash, $uid]);
        audit_log($pdo, $uid, 'password_changed', 'success');
        $msg = 'Password changed successfully.';
        session_regenerate_id(true);
    } catch (InvalidArgumentException $e) {
        $msg = 'Error: '.htmlspecialchars($e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password – ACT-1</title>
    <style>
        body {
            background: #f0f0f0;
            font-family: Verdana, Arial, sans-serif;
            font-size: 12px;
            color: #333;
            margin: 0;
        }
        body, html { margin: 0; padding: 0; min-height: 100vh; }
        .nav {
            background: #333;
            padding: 8px 20px;
            display: flex; align-items: center; gap: 6px;
        }
        .nav a {
            color: #ccc; text-decoration: none; font-size: 12px; font-weight: bold;
            padding: 4px 12px; border-radius: 3px;
        }
        .nav a:hover, .nav a.active { color: #fff; background: #555; }
        .nav-spacer { flex: 1; }

        .wrapper { padding: 16px 20px; max-width: 580px; margin: 0 auto; }
        .crumb { font-size: 11px; color: #888; margin-bottom: 6px; }
        .page-title { font-size: 16px; font-weight: bold; margin-bottom: 14px; }

        .box { background: #fff; border: 1px solid #ccc; padding: 18px 20px; box-shadow: 0 1px 4px rgba(0,0,0,.06); }
        .box-title { font-size: 13px; font-weight: bold; color: #333; border-bottom: 1px solid #ddd; padding-bottom: 8px; margin-bottom: 14px; }

        label { display: block; font-size: 11px; font-weight: bold; color: #555; margin-bottom: 2px; margin-top: 12px; }
        label:first-of-type { margin-top: 0; }
        input[type=password] {
            width: 100%; padding: 7px 8px; font-size: 12px;
            color: #333; background: #fff; border: 1px solid #bbb;
            border-radius: 3px; outline: none; box-sizing: border-box;
        }
        input[type=password]:focus { border-color: #2563eb; }
        button {
            width: 100%; padding: 9px; margin-top: 14px; font-size: 12px; font-weight: bold;
            color: #fff; background: #2563eb; border: none; border-radius: 3px; cursor: pointer;
        }
        button:hover { background: #1d4ed8; }
        .msg { padding: 7px 10px; border-radius: 3px; font-size: 11.5px; margin-bottom: 14px; }
        .msg.error { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
        .msg.ok    { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; }

        /* strength meter */
        .req-list { margin: 10px 0 14px; }
        .req-item { padding: 4px 0; font-size: 11px; color: #888; border-bottom: 1px solid #f0f0f0; display: flex; justify-content: space-between; }
        .req-item:last-child { border-bottom: none; }
        .req-item .dot { width: 14px; }
        .req-item.sat { color: #16a34a; }
        .req-item.sat .dot { color: #16a34a; }
        .str-bar { height: 4px; background: #e5e5e5; border-radius: 2px; overflow: hidden; margin-bottom: 4px; }
        .str-fill { height: 100%; width: 0; transition: width .2s; }
        .str-label { font-size: 10px; color: #999; margin-bottom: 14px; }
        footer { text-align: center; padding: 14px; font-size: 10px; color: #aaa; margin-top: 16px; }
    </style>
</head>
<body>

<div class="nav">
    <a href="dashboard.php">Dashboard</a>
    <a href="employees.php">Employees</a>
    <a href="register.php">Register</a>
    <a href="audit.php">Audit Log</a>
    <div class="nav-spacer"></div>
    <span style="color:#ccc;font-size:11px;"><?= htmlspecialchars($_SESSION['user'] ?? '') ?></span>
    <a href="login.php?logout=1" style="color:#fca5a5;">Sign out</a>
</div>

<div class="wrapper">
    <div class="crumb">Home &rsaquo; Account</div>
    <div class="page-title">Change Password</div>

    <div class="box">
        <div class="box-title">Requirements</div>

        <div class="req-list">
            <div class="req-item" id="rk1"><span class="dot">○</span><span>At least 8 characters</span></div>
            <div class="req-item" id="rk2"><span class="dot">○</span><span>One uppercase letter</span></div>
            <div class="req-item" id="rk3"><span class="dot">○</span><span>One lowercase letter</span></div>
            <div class="req-item" id="rk4"><span class="dot">○</span><span>One number (0–9)</span></div>
        </div>

        <div class="str-bar"><div class="str-fill" id="strFill"></div></div>
        <div class="str-label" id="strLabel"></div>

        <?php if ($msg): ?>
            <div class="msg <?= stripos($msg,'error') === false ? 'ok' : 'error' ?>"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <form method="post" id="pwForm" novalidate>
            <?= csrf_field() ?>
            <label>Current Password</label>
            <input type="password" name="current_password" placeholder="Current password" required>

            <label>New Password</label>
            <input type="password" name="new_password" id="newPw"
                   placeholder="Min 8 chars · uppercase · lowercase · number"
                   required minlength="8" autocomplete="new-password">

            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" placeholder="Re-enter new password" required minlength="8">

            <button type="submit">Update Password</button>
        </form>
    </div>
</div>

<footer>ACT-1 Employee Management System &nbsp;·&nbsp; ShiftLock Security</footer>

<script>
const pw   = document.getElementById('newPw');
const fill = document.getElementById('strFill');
const lbl  = document.getElementById('strLabel');
const checks = [
    { id:'rk1', fn: v => v.length >= 8 },
    { id:'rk2', fn: v => /[A-Z]/.test(v) },
    { id:'rk3', fn: v => /[a-z]/.test(v) },
    { id:'rk4', fn: v => /[0-9]/.test(v) },
];
let timer;
pw.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        const v = pw.value;
        let score = 0;
        checks.forEach(c => {
            const el = document.getElementById(c.id);
            if (c.fn(v)) { el.querySelector('.dot').textContent = '✓'; el.classList.add('sat'); score++; }
            else          { el.querySelector('.dot').textContent = '○'; el.classList.remove('sat'); }
        });
        const colors = ['#dc2626','#d97706','#2563eb','#16a34a'];
        const labels = ['Weak','Fair','Good','Strong'];
        fill.style.width  = score > 0 ? (score*25)+'%' : '0%';
        fill.style.background = colors[Math.min(score,3)-1] || '#e5e5e5';
        lbl.textContent  = score > 0 ? 'Strength: '+labels[Math.min(score,3)-1] : '';
    }, 80);
});

document.getElementById('pwForm')?.addEventListener('submit', function() {
    if (this.new_password?.value !== this.confirm_password?.value) {
        event.preventDefault();
        alert('Passwords do not match.');
        return false;
    }
});
</script>
</body>
</html>
