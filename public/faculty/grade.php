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

$submissionId = (int)($_POST['submission_id'] ?? 0);
$marks = (float)($_POST['marks_awarded'] ?? -1);
$remarks = trim((string)($_POST['faculty_remarks'] ?? ''));

$stmtSub = $pdo->prepare('
    SELECT s.submission_id, a.max_marks
    FROM submissions s
    JOIN assignments a ON a.assignment_id = s.assignment_id
    WHERE s.submission_id = :sid
');
$stmtSub->execute([':sid' => $submissionId]);
$row = $stmtSub->fetch();

if (!$row) {
    set_flash('error', 'Submission not found.');
    header('Location: /faculty/dashboard.php');
    exit;
}

$maxMarks = (float)$row['max_marks'];
if ($marks < 0 || $marks > $maxMarks) {
    set_flash('error', "Marks must be between 0 and $maxMarks.");
    header("Location: /faculty/report.php?id=$submissionId");
    exit;
}

$upd = $pdo->prepare("
    UPDATE submissions
    SET marks_awarded = :marks,
        faculty_remarks = :remarks,
        evaluated_at = CURRENT_TIMESTAMP
    WHERE submission_id = :sid
");
$upd->execute([
    ':marks' => $marks,
    ':remarks' => $remarks,
    ':sid' => $submissionId,
]);

set_flash('success', 'Marks and faculty remarks saved successfully.');
header("Location: /faculty/report.php?id=$submissionId");
exit;
