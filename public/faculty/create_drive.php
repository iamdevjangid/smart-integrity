<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

$user = require_role('faculty');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /faculty/dashboard.php');
    exit;
}

verify_csrf();
$pdo = get_db();

$subjectCode = strtoupper(trim((string)($_POST['subject_code'] ?? '')));
$title = trim((string)($_POST['title'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
$dueDate = trim((string)($_POST['due_date'] ?? ''));
$maxMarks = max(10, min(200, (int)($_POST['max_marks'] ?? 100)));

if ($subjectCode === '' || $title === '' || $description === '' || $dueDate === '') {
    set_flash('error', 'All assignment drive fields are required.');
    header('Location: /faculty/dashboard.php');
    exit;
}

$stmt = $pdo->prepare('
    INSERT INTO assignments (faculty_id, subject_code, title, description, due_date, max_marks)
    VALUES (:fid, :code, :title, :descr, :due, :max_marks)
');
$stmt->execute([
    ':fid' => $user['user_id'],
    ':code' => $subjectCode,
    ':title' => $title,
    ':descr' => $description,
    ':due' => $dueDate . ' 23:59:00',
    ':max_marks' => $maxMarks,
]);

set_flash('success', "Assignment drive \"$subjectCode: $title\" published successfully!");
header('Location: /faculty/dashboard.php');
exit;
