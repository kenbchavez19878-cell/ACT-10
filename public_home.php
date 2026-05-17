<?php
require_once 'db.php';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ACT-1 Employee Portal</title>
    <style>
        body { background:#f4f4f4; font-family:Verdana,Arial,sans-serif; font-size:12px; color:#333; margin:0; }
        .nav { background:#333; padding:8px 20px; display:flex; align-items:center; gap:6px; }
        .nav a { color:#ccc; text-decoration:none; font-size:12px; font-weight:bold; padding:4px 12px; border-radius:3px; }
        .nav a:hover { color:#fff; background:#555; }
        .wrapper { max-width:900px; margin:0 auto; padding:20px 20px 40px; }

        .hero { text-align:center; padding:48px 20px 36px; }
        .badge { display:inline-block; background:#e0eeff; color:#1a56db; font-size:11px; font-weight:bold; letter-spacing:.06em; text-transform:uppercase; padding:4px 12px; border-radius:3px; margin-bottom:18px; }
        .hero h1 { font-size:28px; font-weight:bold; margin:0 0 12px; color:#222; }
        .hero p  { font-size:13px; color:#666; max-width:600px; margin:0 auto 28px; line-height:1.7; }
        .cta { display:flex; gap:10px; justify-content:center; }
        .btn { padding:10px 22px; border-radius:3px; font-size:13px; font-weight:bold; text-decoration:none; }
        .btn-primary { background:#2563eb; color:#fff; }
        .btn-primary:hover { background:#1d4ed8; }
        .btn-ghost { background:#fff; color:#333; border:1px solid #ccc; }
        .btn-ghost:hover { background:#f0f0f0; }

        .section { margin-top:32px; }
        .section h2 { font-size:16px; font-weight:bold; margin-bottom:6px; }
        .section .sub { font-size:12px; color:#888; margin-bottom:18px; }

        .feat-grid { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
        .feat { background:#fff; border:1px solid #ccc; padding:16px; box-shadow:0 1px 3px rgba(0,0,0,.05); }
        .feat h3 { font-size:13px; font-weight:bold; color:#222; margin:0 0 6px; }
        .feat p  { font-size:11.5px; color:#666; line-height:1.6; margin:0; }
        .feat-icon { display:block; font-size:20px; margin-bottom:6px; }

        .tech { margin-top:28px; text-align:center; }
        .tech span { display:inline-block; background:#f5f5f5; border:1px solid #ddd; border-radius:3px; padding:5px 12px; font-size:11px; font-weight:bold; color:#444; margin:3px; }

        .login-links { margin-top:28px; display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .link-btn { display:inline-block; padding:8px 16px; border:1px solid #ccc; border-radius:3px; font-size:12px; font-weight:bold; color:#333; text-decoration:none; background:#fff; }
        .link-btn:hover { background:#f0f0f0; border-color:#999; }

        footer { text-align:center; padding:20px; border-top:1px solid #ddd; margin-top:32px; font-size:11px; color:#aaa; }
    </style>
</head>
<body>

<div class="nav">
    <a href="public_home.php" style="color:#fff;">ACT-1</a>
    <a href="login.php">Sign In</a>
    <a href="register.php">Register</a>
    <div class="nav-spacer"></div>
    <span style="color:#aaa;font-size:11px;">Public Landing Page</span>
</div>

<div class="wrapper">

    <div class="hero">
        <div class="badge">ACT-1 &#183; Information Assurance &amp; Security</div>
        <h1>Employee Portal</h1>
        <p>A secure, role-based employee management system with session security, bcrypt password hashing, audit logging, and CSRF protection across every form.</p>
        <div class="cta">
            <a href="login.php"  class="btn btn-primary">Sign&nbsp;In</a>
            <a href="register.php" class="btn btn-ghost">Register&nbsp;Employee</a>
        </div>
    </div>

    <!-- Login / Register quick links -->
    <div class="login-links">
        <a href="login.php"     class="link-btn">&#128274;&ensp;Login</a>
        <a href="register.php"  class="link-btn">&#128104;&ensp;Register</a>
        <a href="dashboard.php" class="link-btn">&#128202;&ensp;Dashboard</a>
    </div>

    <div class="section">
        <h2>Security Features</h2>
        <p class="sub">Every layer — from input to output — is built with security as the default.</p>
        <div class="feat-grid">
            <div class="feat">
                <span class="feat-icon">&#128274;</span>
                <h3>Role-Based Access Control</h3>
                <p>Admin and employee routes are strictly separated. Employees only see their own profile; admins manage all records with full audit trails.</p>
            </div>
            <div class="feat">
                <span class="feat-icon">&#128274;</span>
                <h3>Password Hashing (bcrypt)</h3>
                <p>All passwords stored with PASSWORD_DEFAULT (bcrypt). Plaintext passwords are never written to disk or sent over the wire.</p>
            </div>
            <div class="feat">
                <span class="feat-icon">&#128203;</span>
                <h3>Audit Logging</h3>
                <p>Every login, logout, employee create/edit/delete, and failed attempt is recorded with timestamp, IP address, and status.</p>
            </div>
            <div class="feat">
                <span class="feat-icon">&#10004;</span>
                <h3>Input Validation</h3>
                <p>All inputs are trimmed, length-checked, and regex-validated. HTML tags, scripts, and SQL injection patterns are rejected before touching the DB.</p>
            </div>
            <div class="feat">
                <span class="feat-icon">&#128273;</span>
                <h3>Secure Sessions</h3>
                <p>HTTPOnly + SameSite cookies, session ID regeneration on login, failed-attempt lockout, and full session teardown on logout.</p>
            </div>
            <div class="feat">
                <span class="feat-icon">&#128274;</span>
                <h3>CSRF Protection</h3>
                <p>Every POST form carries a rotating 64-byte token verified with hash_equals() to prevent cross-site request forgery.</p>
            </div>
            <div class="feat">
                <span class="feat-icon">&#128065;</span>
                <h3>Security Headers</h3>
                <p>X-Content-Type-Options, X-Frame-Options, X-XSS-Protection, Referrer-Policy, and Permissions-Policy headers on every response.</p>
            </div>
            <div class="feat">
                <span class="feat-icon">&#128202;</span>
                <h3>Dashboard Analytics</h3>
                <p>Admin dashboard includes KPI cards, position breakdown charts, payroll summaries, and a live audit activity feed.</p>
            </div>
            <div class="feat">
                <span class="feat-icon">&#128274;</span>
                <h3>Lockout Policy</h3>
                <p>5 failed login attempts trigger a 5-minute lockout. Excess failures are silently logged for forensic review.</p>
            </div>
        </div>
    </div>

    <div class="tech">
        <span>PHP 8.3</span>
        <span>PDO / MySQL</span>
        <span>bcrypt PASSWORD_DEFAULT</span>
        <span>CSRF Tokens</span>
        <span>Session Security</span>
        <span>htmlspecialchars Escaping</span>
        <span>Audit Logs</span>
        <span>RBAC</span>
    </div>

    <footer>
        ACT-1 Employee Portal &nbsp;·&nbsp; ShiftLock Security &nbsp;·&nbsp; BIT323L OBb 2025–26
    </footer>

</div>
</body>
</html>
