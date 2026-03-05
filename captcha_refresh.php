<?php
require_once '_init.php';
header('Content-Type: application/json');
$csrf = $_GET['csrf'] ?? '';
if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
    echo json_encode(['error' => 'Forbidden']); exit;
}
$code = generate_captcha();
echo json_encode(['chars' => str_split($code)]);
