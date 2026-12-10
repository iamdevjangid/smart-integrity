<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/layout.php';

$user = require_role('student');
$pdo = get_db();

// Fetch active assignment drives
$assignments = $pdo->query("
    SELECT a.*, u.full_name AS faculty_name
    FROM assignments a
    JOIN users u ON u.user_id = a.faculty_id
    ORDER BY a.due_date ASC
")->fetchAll();

// Fetch this student's submissions + analysis status
$subStmt = $pdo->prepare("
    SELECT s.*, a.subject_code, a.title AS assignment_title, a.max_marks,
           r.plagiarism_score, r.ai_score, r.risk_level
    FROM submissions s
    JOIN assignments a ON a.assignment_id = s.assignment_id
    LEFT JOIN analysis_reports r ON r.submission_id = s.submission_id
    WHERE s.student_id = :sid
    ORDER BY s.submitted_at DESC
");
$subStmt->execute([':sid' => $user['user_id']]);
$mySubmissions = $subStmt->fetchAll();

$submittedByAssign = [];
foreach ($mySubmissions as $sub) {
    $submittedByAssign[(int)$sub['assignment_id']] = $sub;
}

render_header('Student Portal', 'dashboard');
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900">Student Assignment Portal</h1>
        <p class="text-sm text-slate-500 mt-0.5">
            Upload your <code class="font-mono-code bg-slate-100 px-1.5 py-0.5 rounded">.pdf</code> or <code class="font-mono-code bg-slate-100 px-1.5 py-0.5 rounded">.txt</code> assignment files for automated integrity verification.
        </p>
    </div>
    <div class="bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-600 shadow-sm">
        Student: <strong class="text-slate-900"><?= e($user['full_name']) ?></strong>
        <?php if (!empty($user['roll_or_emp_id'])): ?>
            • Roll: <strong class="text-indigo-700"><?= e($user['roll_or_emp_id']) ?></strong>
        <?php endif; ?>
    </div>
</div>

<!-- Assignment Drives Grid -->
<section class="mb-8">
    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-3">Active Assignment Drives</h2>
    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
        <?php foreach ($assignments as $a):
            $existing = $submittedByAssign[(int)$a['assignment_id']] ?? null;
        ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="px-2.5 py-0.5 rounded-md bg-indigo-50 text-indigo-700 text-xs font-bold font-mono-code border border-indigo-100">
                        <?= e($a['subject_code']) ?>
                    </span>
                    <span class="text-xs text-slate-500">
                        Due: <?= e(date('d M Y', strtotime($a['due_date']))) ?>
                    </span>
                </div>
                <h3 class="font-bold text-slate-900 text-base leading-snug"><?= e($a['title']) ?></h3>
                <p class="text-xs text-slate-600 mt-2 leading-relaxed"><?= e($a['description']) ?></p>
                <div class="text-[11px] text-slate-400 mt-3">
                    Faculty: <?= e($a['faculty_name']) ?> • Max Marks: <?= (int)$a['max_marks'] ?>
                </div>
            </div>

            <div class="mt-4 pt-4 border-t border-slate-100">
                <?php if ($existing): ?>
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-xs">
                        <div class="flex items-center justify-between font-bold text-emerald-800">
                            <span>Submitted</span>
                            <span><?= e($existing['original_filename']) ?></span>
                        </div>
                        <div class="text-emerald-700 mt-1">
                            <?= $existing['marks_awarded'] !== null
                                ? 'Graded: ' . e((string)$existing['marks_awarded']) . ' / ' . (int)$a['max_marks']
                                : 'Status: Audited & Awaiting Faculty Grading' ?>
                        </div>
                    </div>
                <?php else: ?>
                    <form action="/student/submit.php" method="POST" enctype="multipart/form-data" class="space-y-2.5">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="assignment_id" value="<?= (int)$a['assignment_id'] ?>">
                        <label class="block">
                            <span class="sr-only">Upload PDF or TXT</span>
                            <input type="file" name="submission_file" accept=".pdf,.txt,application/pdf,text/plain" required
                                   class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                        </label>
                        <button type="submit"
                                class="w-full py-2 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm transition">
                            Upload &amp; Run Integrity Check
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Student Submission History -->
<section>
    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-3">My Submission History &amp; Evaluation Status</h2>
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <?php if (empty($mySubmissions)): ?>
            <div class="p-8 text-center text-sm text-slate-500">No submissions uploaded yet. Choose an assignment drive above to submit your work.</div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="py-3 px-4">Assignment</th>
                        <th class="py-3 px-4">File</th>
                        <th class="py-3 px-4">Submitted</th>
                        <th class="py-3 px-4">Integrity Summary</th>
                        <th class="py-3 px-4">Marks</th>
                        <th class="py-3 px-4">Faculty Remarks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($mySubmissions as $s): ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3.5 px-4">
                            <div class="font-semibold text-slate-900"><?= e($s['assignment_title']) ?></div>
                            <div class="text-xs text-slate-500 font-mono-code"><?= e($s['subject_code']) ?> • <?= (int)$s['word_count'] ?> words</div>
                        </td>
                        <td class="py-3.5 px-4 font-mono-code text-xs text-slate-700"><?= e($s['original_filename']) ?></td>
                        <td class="py-3.5 px-4 text-xs text-slate-500"><?= e(date('d M Y, h:i A', strtotime($s['submitted_at']))) ?></td>
                        <td class="py-3.5 px-4">
                            <?= risk_badge_html((float)($s['plagiarism_score'] ?? 0), (float)($s['ai_score'] ?? 0)) ?>
                            <div class="text-[11px] text-slate-500 mt-1">
                                Similarity: <?= number_format((float)($s['plagiarism_score'] ?? 0), 1) ?>% • AI: <?= number_format((float)($s['ai_score'] ?? 0), 1) ?>%
                            </div>
                        </td>
                        <td class="py-3.5 px-4 font-bold text-slate-900">
                            <?= $s['marks_awarded'] !== null ? e((string)$s['marks_awarded']) . ' / ' . (int)$s['max_marks'] : '<span class="text-xs font-medium text-slate-400">Pending</span>' ?>
                        </td>
                        <td class="py-3.5 px-4 text-xs text-slate-600 max-w-xs">
                            <?= $s['faculty_remarks'] ? e($s['faculty_remarks']) : '<span class="text-slate-400">—</span>' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php render_footer(); ?>
