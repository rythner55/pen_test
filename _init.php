<?php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');        
define('DB_NAME', 'pen_test');

function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('<div style="font-family:monospace;background:#1a0000;color:#ff6b6b;padding:2rem;border:2px solid #ff6b6b;margin:2rem">'
              . '<b>&#9888; Database Error:</b> ' . htmlspecialchars($conn->connect_error)
              . '<br><br>Fix: Start MySQL in XAMPP Control Panel, then import schema.sql in phpMyAdmin.</div>');
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}


if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict',
        'use_strict_mode' => true,
    ]);
}


function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify(): bool {
    return hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '');
}


function generate_captcha(): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code  = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    $_SESSION['captcha'] = $code;
    return $code;
}

function verify_captcha(string $input): bool {
    $expected = $_SESSION['captcha'] ?? '';
    
    return strlen($expected) > 0 && strtoupper(trim($input)) === strtoupper($expected);
}


define('MAX_ATTEMPTS',    5);
define('LOCKOUT_MINUTES', 15);

function get_ip(): string {
    return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function count_recent_attempts(): int {
    $db  = getDB();
    $ip  = get_ip();
    $cut = date('Y-m-d H:i:s', strtotime('-' . LOCKOUT_MINUTES . ' minutes'));
    $st  = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address=? AND attempted_at>?');
    $st->bind_param('ss', $ip, $cut);
    $st->execute();
    $st->bind_result($cnt);
    $st->fetch();
    return (int)$cnt;
}

function record_attempt(): void {
    $db = getDB(); $ip = get_ip();
    $st = $db->prepare('INSERT INTO login_attempts (ip_address) VALUES (?)');
    $st->bind_param('s', $ip);
    $st->execute();
}

function is_locked_out(): bool {
    return count_recent_attempts() >= MAX_ATTEMPTS;
}


function find_user_by_email(string $email): ?array {
    $db = getDB();
    $st = $db->prepare(
        'SELECT u.id,u.username,u.email,u.role,p.password_hash
         FROM users u JOIN passwords p ON p.user_id=u.id WHERE u.email=?'
    );
    $st->bind_param('s', $email);
    $st->execute();
    return $st->get_result()->fetch_assoc() ?: null;
}

function register_user(string $username, string $email, string $password): array {
    $db = getDB();
    $st = $db->prepare('SELECT id FROM users WHERE username=? OR email=?');
    $st->bind_param('ss', $username, $email);
    $st->execute();
    if ($st->get_result()->num_rows > 0) {
        return ['ok' => false, 'msg' => 'Username or email already taken.'];
    }
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $db->begin_transaction();
    try {
        $st = $db->prepare('INSERT INTO users (username,email) VALUES (?,?)');
        $st->bind_param('ss', $username, $email);
        $st->execute();
        $uid = $db->insert_id;
        $st  = $db->prepare('INSERT INTO passwords (user_id,password_hash) VALUES (?,?)');
        $st->bind_param('is', $uid, $hash);
        $st->execute();
        $db->commit();
        return ['ok' => true];
    } catch (Exception $e) {
        $db->rollback();
        return ['ok' => false, 'msg' => 'Registration failed. Try again.'];
    }
}


function login_user(array $user, bool $remember): void {
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['username']  = $user['username'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['logged_in'] = true;
    if ($remember) {
        $p = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires'  => time() + 86400 * 30,
            'path'     => $p['path'],
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }
}

function logout_user(): void {
    $_SESSION = [];
    session_destroy();
    setcookie(session_name(), '', time() - 3600, '/');
    header('Location: login.php');
    exit;
}

function require_login(): void {
    if (empty($_SESSION['logged_in'])) {
        header('Location: login.php'); exit;
    }
}

function require_admin(): void {
    require_login();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: dashboard.php'); exit;
    }
}

function password_strong(string $pw): bool {
    return strlen($pw) >= 8
        && preg_match('/[A-Z]/', $pw)
        && preg_match('/[a-z]/', $pw)
        && preg_match('/[0-9]/', $pw)
        && preg_match('/[\W_]/',  $pw);
}
?>
