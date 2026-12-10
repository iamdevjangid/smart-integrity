<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';

$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $role = ($_POST['role'] ?? 'student') === 'faculty' ? 'faculty' : 'student';
    $rollOrEmp = trim((string)($_POST['roll_or_emp_id'] ?? ''));

    if (strlen($fullName) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        set_flash('error', 'Please enter a valid full name, email address, and password (minimum 6 characters).');
        header('Location: /register.php');
        exit;
    }

    $exists = $pdo->prepare('SELECT user_id FROM users WHERE email = :email');
    $exists->execute([':email' => $email]);
    if ($exists->fetch()) {
        set_flash('error', 'An account with that email already exists.');
        header('Location: /register.php');
        exit;
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare('
        INSERT INTO users (full_name, email, password_hash, role, roll_or_emp_id, department)
        VALUES (:full_name, :email, :password_hash, :role, :roll_or_emp_id, :department)
    ');
    $stmt->execute([
        ':full_name' => $fullName,
        ':email' => $email,
        ':password_hash' => $hash,
        ':role' => $role,
        ':roll_or_emp_id' => $rollOrEmp !== '' ? $rollOrEmp : null,
        ':department' => 'Department of Computer Application',
    ]);

    set_flash('success', 'Registration successful! Password secured with BCRYPT. You may now sign in.');
    header('Location: /index.php');
    exit;
}

render_header('Create Account');
?>

<div class="max-w-lg mx-auto bg-white rounded-2xl border border-slate-200 p-7 shadow-sm">
    <h1 class="text-xl font-bold text-slate-900">Register Institutional Account</h1>
    <p class="text-sm text-slate-500 mt-1">Module 1: Secure BCRYPT credential registration &amp; RBAC role assignment.</p>

    <form action="/register.php" method="POST" class="mt-6 space-y-4">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Full Name</label>
            <input type="text" name="full_name" required placeholder="e.g., Priya Meshram"
                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Role</label>
                <select name="role" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    <option value="student">Student</option>
                    <option value="faculty">Faculty Evaluator</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Roll No / Emp ID</label>
                <input type="text" name="roll_or_emp_id" placeholder="BCA3-2026-030"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Email Address</label>
            <input type="email" name="email" required placeholder="student@citypride.edu"
                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Password (min 6 chars)</label>
            <input type="password" name="password" required minlength="6" placeholder="••••••••"
                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
        </div>

        <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-sm transition">
            Create Account
        </button>
    </form>
</div>

<?php render_footer(); ?>
