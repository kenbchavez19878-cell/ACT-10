<?php
require_once 'db.php';
require_login();
$uid  = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'employee';
$msg  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password'] ?? '';
    $errors   = [];
    if ($username === '' || strlen($username) < 3)  $errors[] = "Username must be at least 3 characters.";
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
    if ($password === '' || !preg_match('/^(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9]).{8,}$/', $password)) $errors[] = "Password must be at least 8 characters (upper, lower, number, special).";
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $pdo->prepare("INSERT INTO users (username, email, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)")
            ->execute([$username, $email, $hash, 'employee']);
            header("Location: users.php?registered=1"); exit;
        } catch (PDOException $e) {
            $msg = "Username or email already exists.";
        }
    } else {
        $msg = implode("<br>", $errors);
    }
}

if (isset($_GET['registered'])) $msg = "User registered successfully!";

$users = $pdo->query("SELECT u.user_id, u.username, u.email FROM users u ORDER BY u.user_id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Users</title>
    <style>
        body { background:#f0f0f0; font-family:Verdana,Arial,sans-serif; font-size:12px; color:#333; margin:0; }
        .nav { background:#333; padding:8px 20px; display:flex; align-items:center; gap:6px; }
        .nav a { color:#ccc; text-decoration:none; font-size:12px; font-weight:bold; padding:4px 12px; border-radius:3px; }
        .nav a:hover { color:#fff; background:#555; }
        .page-name { color:#fff; font-size:12px; font-weight:bold; margin-left:auto; }
        .wrapper { padding:16px 20px; max-width:800px; margin:0 auto; }
        .crumb { font-size:11px; color:#888; margin-bottom:6px; }
        .page-title { font-size:16px; font-weight:bold; margin-bottom:14px; }

        .box { background:#fff; border:1px solid #ccc; padding:16px 18px; margin-bottom:16px; box-shadow:0 1px 4px rgba(0,0,0,.06); }
        .box-title { font-size:13px; font-weight:bold; color:#333; border-bottom:1px solid #ddd; padding-bottom:8px; margin-bottom:14px; }

        label { display:block; font-size:11px; font-weight:bold; color:#555; margin-bottom:2px; margin-top:10px; }
        label:first-of-type { margin-top:0; }
        input {
            width:100%; padding:7px 8px; font-size:12px; color:#333;
            background:#fff; border:1px solid #bbb; border-radius:3px;
            outline:none; box-sizing:border-box; margin-bottom:4px;
        }
        input:focus { border-color:#2563eb; }
        button {
            padding:8px 18px; margin-top:12px; font-size:12px; font-weight:bold;
            color:#fff; background:#2563eb; border:none; border-radius:3px; cursor:pointer;
        }
        button:hover { background:#1d4ed8; }
        .msg { padding:7px 10px; border-radius:3px; font-size:11.5px; margin-bottom:12px; }
        .msg.error { background:#fef2f2; color:#dc2626; border:1px solid #fecaca; }
        .msg.ok    { background:#f0fdf4; color:#16a34a; border:1px solid #bbf7d0; }

        table { width:100%; border-collapse:collapse; font-size:12px; }
        th, td { padding:7px 10px; text-align:left; border-bottom:1px solid #e5e5e5; }
        th { background:#f5f5f5; font-weight:bold; font-size:11px; color:#555; }
        tr:hover td { background:#f9f9f9; }
        footer { text-align:center; padding:14px; font-size:10px; color:#aaa; margin-top:16px; }
    </style>
</head>
<body>

<div class="nav">
    <a href="login.php">Login</a>
    <a href="employees.php">Employees</a>
    <a href="password.php">Password</a>
    <a href="login.php?logout=1" style="color:#fca5a5;">Logout</a>
    <span class="page-name">ACT-1</span>
</div>

<div class="wrapper">
    <div class="crumb">Home &rsaquo; Users</div>
    <div class="page-title">Register User</div>

    <div class="box">
        <div class="box-title">Register</div>
        <?php if ($msg): ?><div class="msg <?= stripos($msg,'error')===false ? 'ok' : 'error' ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <label>Username</label>
            <input type="text" name="username" placeholder="At least 3 characters" required minlength="3">
            <label>Email</label>
            <input type="email" name="email" placeholder="user@example.com" required>
            <label>Password</label>
            <input type="password" name="password" placeholder="Min 8 chars · upper/lower · number" required minlength="8">
            <button type="submit">Register</button>
        </form>
        <p style="font-size:11px;color:#888;margin-top:12px;">
            Have account? <a href="login.php" style="color:#2563eb;text-decoration:none;font-weight:bold;">Login here</a>
        </p>
    </div>

    <div class="box">
        <div class="box-title">Users
            <span style="float:right;font-size:10px;color:#888;font-weight:normal;"><?= count($users) ?> user<?= count($users)!==1?'s':'' ?></span>
        </div>
        <table>
            <tr><th>#</th><th>Username</th><th>Email</th></tr>
            <?php foreach ($users as $u): ?>
                <tr>
                        <td style="color:#999;font-size:11px;"><?= (int)$u['user_id'] ?></td>
                    <td><b><?= htmlspecialchars($u['username']) ?></b></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<footer>ACT-1 Employee Portal &nbsp;·&nbsp; ShiftLock Security</footer>
</body>
</html>
