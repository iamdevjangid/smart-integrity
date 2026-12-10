<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /index.php');
    exit;
}

verify_csrf();
$pdo = get_db();

$email = strtolower(trim((string)($_POST['email'] ?? '')));
$password = (string)($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    set_flash('error', 'Email and password are required.');
    header('Location: /index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT user_id, full_name, email, password_hash, role, roll_or_emp_id, department FROM users WHERE email = :email LIMIT 1');
$stmt->execute([':email' => $email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    set_flash('error', 'Invalid institutional email or password.');
    header('Location: /index.php');
    exit;
}

session_regenerate_id(true);
$_SESSION['user'] = [
    'user_id' => (int)$user['user_id'],
    'full_name' => $user['full_name'],
    'email' => $user['email'],
    'role' => $user['role'],
    'roll_or_emp_id' => $user['roll_or_emp_id'],
    'department' => $user['department'],
];

set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
header('Location: ' . ($user['role'] === 'faculty' ? '/faculty/dashboard.php' : '/student/dashboard.php'));
exit;
