<?php
session_set_cookie_params([
    'httponly' => true,
    'secure'   => isset($_SERVER['HTTPS']),
    'samesite' => 'Lax',
]);
session_start();

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="'.htmlspecialchars(csrf_token()).'">';
}
function verify_csrf(): bool {
    return isset($_POST['csrf_token'])
        && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token']);
}
function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}
function require_admin_or_employee(): void {
    require_login();
}
function require_admin(): void {
    require_login();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        die('403 – Access denied. Admin only.');
    }
}

function clean_str(?string $v, int $min = 0, int $max = 255): string {
    $v = trim((string)$v);
    if (strlen($v) < $min || strlen($v) > $max) throw new InvalidArgumentException("Input must be $min–$max characters.");
    return $v;
}
function clean_alnum(?string $v): string {
    $v = trim((string)$v);
    if (!preg_match('/^[a-zA-Z0-9._-]+$/', $v) || strlen($v) < 3) throw new InvalidArgumentException('Username must be at least 3 alphanumeric characters (. _ - allowed).');
    return $v;
}
function clean_name(?string $v): string {
    $v = clean_str($v, 2, 100);
    if (preg_match('/<[^>]*>|script|on\w+\s*=|javascript:/i', $v)) throw new InvalidArgumentException('Name contains invalid characters.');
    return $v;
}
function clean_salary(?string $v): float {
    $v = trim((string)$v);
    if ($v === '' || !is_numeric($v)) throw new InvalidArgumentException('Salary must be a number.');
    $s = (float)$v;
    if ($s < 0) throw new InvalidArgumentException('Salary cannot be negative.');
    return $s;
}
function validate_password(?string $p): string {
    $p = (string)$p;
    $failed = [];
    if (strlen($p) < 8)         $failed[] = '≥ 8 characters';
    if (!preg_match('/[A-Z]/', $p)) $failed[] = 'one uppercase letter';
    if (!preg_match('/[a-z]/', $p)) $failed[] = 'one lowercase letter';
    if (!preg_match('/[0-9]/', $p)) $failed[] = 'one number';
    if ($failed) throw new InvalidArgumentException('Password must have: '.implode(', ', $failed));
    return $p;
}

function audit_log(PDO $pdo, int $uid, string $action, string $status = 'success'): void {
    $ip  = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, action, ip_address, timestamp, status) VALUES (?, ?, ?, NOW(), ?)');
    $stmt->execute([$uid > 0 ? $uid : null, $action, $ip, $status]);
}

$host = 'localhost';
$dbuser = 'root';
$dbpass = '@FuaChavez22';
$dbname = 'ken_db';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    die('Database connection failed. Please try again later.');
}
