<?php
require_once 'db.php';

$error = "";
$lockout  = $_SESSION['login_lockout']  ?? 0;
$attempts = $_SESSION['login_attempts'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    if (time() < $lockout) {
        $error = "Too many failed attempts. Try again in ".($lockout - time()).'s.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($username === '' || $password === '') {
            $error = 'Enter username and password.';
        } else {
            $stmt = $pdo->prepare('SELECT user_id, username, password_hash, role, is_active FROM users WHERE username = ?');
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            if ($user && $user['is_active'] && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']       = $user['user_id'];
                $_SESSION['user']          = $user['username'];
                $_SESSION['role']          = $user['role'];
                $_SESSION['login_attempts'] = 0;
                $_SESSION['login_lockout']  = 0;
                audit_log($pdo, (int)$user['user_id'], 'login_success', 'success');
                $dest = ($user['role'] === 'admin') ? 'dashboard.php' : 'employees.php';
                header("Location: $dest");
                exit;
            } else {
                $uid = $user ? (int)$user['user_id'] : 0;
                audit_log($pdo, $uid, 'login_failure', 'failure');
                $_SESSION['login_attempts'] = $attempts + 1;
                if ($_SESSION['login_attempts'] >= 5) {
                    $_SESSION['login_lockout']  = time() + 300;
                    $_SESSION['login_attempts'] = 0;
                    $error = 'Too many failed attempts. Try again in 5 minutes.';
                } else {
                    $error = 'Invalid username or password ('.$_SESSION['login_attempts'].'/5).';
                }
            }
        }
    }
}

if (isset($_GET['logout'])) {
    $uid = (int)($_SESSION['user_id'] ?? 0);
    audit_log($pdo, $uid, 'logout', 'success');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login – ACT-1</title>
    <style>
        body {
            background: #f0f0f0;
            font-family: Verdana, Arial, sans-serif;
            font-size: 12px;
            color: #333;
        }
        body, html { margin: 0; padding: 0; min-height: 100vh; }
        .nav {
            background: #333;
            padding: 8px 24px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .nav a {
            color: #ccc;
            text-decoration: none;
            font-size: 12px;
            font-weight: bold;
            margin-right: 16px;
            padding: 4px 12px;
            border-radius: 3px;
        }
        .nav a:hover { color: #fff; background: #555; }
        .page-name { color: #ccc; font-size: 13px; font-weight: bold; margin-left: auto; }

        .login-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 42px);
            padding: 20px;
        }
        .login-card {
            background: #fff;
            border: 1px solid #ccc;
            box-shadow: 0 2px 8px rgba(0,0,0,.08);
            padding: 32px 28px;
            width: 100%;
            max-width: 380px;
        }
        .login-card h1 {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            margin: 0 0 4px 0;
        }
        .login-card .sub {
            text-align: center;
            font-size: 11px;
            color: #666;
            margin-bottom: 24px;
        }
        label {
            display: block;
            font-size: 11px;
            font-weight: bold;
            color: #444;
            margin-bottom: 3px;
            margin-top: 12px;
        }
        label:first-of-type { margin-top: 0; }
        input[type=text], input[type=password] {
            width: 100%;
            padding: 7px 8px;
            font-size: 12px;
            color: #333;
            background: #fff;
            border: 1px solid #bbb;
            border-radius: 3px;
            outline: none;
        }
        input[type=text]:focus, input[type=password]:focus {
            border-color: #2563eb;
        }
        button {
            width: 100%;
            padding: 9px;
            margin-top: 16px;
            font-size: 12px;
            font-weight: bold;
            color: #fff;
            background: #2563eb;
            border: none;
            border-radius: 3px;
            cursor: pointer;
        }
        button:hover { background: #1d4ed8; }
        .msg {
            padding: 8px 10px;
            border-radius: 3px;
            font-size: 11.5px;
            margin-bottom: 16px;
        }
        .msg.error { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
        .login-footer { text-align: center; font-size: 11px; color: #666; margin-top: 16px; }
        .login-footer a { color: #2563eb; text-decoration: none; }
        .login-footer a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="nav">
    <a href="public_home.php">Home</a>
    <a href="login.php">Login</a>
    <a href="register.php">Register</a>
    <span class="page-name">Employee Portal</span>
</div>
<div class="login-wrap">
    <div class="login-card">
        <h1>Sign In</h1>
        <p class="sub">ACT-1 Employee Management System</p>

        <?php if ($error): ?><div class="msg error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <label>Username</label>
            <input type="text" name="username" placeholder="Enter username" required autofocus>
            <label>Password</label>
            <input type="password" name="password" placeholder="Enter password" required>
            <button type="submit">Sign In</button>
        </form>
        <p class="login-footer">No account? <a href="register.php">Register here</a></p>
    </div>
</div>
</body>
</html>
