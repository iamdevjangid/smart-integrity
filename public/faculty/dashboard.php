<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/layout.php';

$user = require_role('faculty');
$pdo = get_db();

$filterAssign = isset($_GET['assignment_id']) ? (int)$_GET['assignment_id'] : 0;
$filterRisk = (string)($_GET['risk'] ?? '');

$assignments = $pdo->query("
    SELECT a.*,
           (SELECT COUNT(*) FROM submissions s WHERE s.assignment_id = a.assignment_id) AS sub_count
    FROM assignments a
    ORDER BY a.created_at DESC
")->fetchAll();

$sql = "
    SELECT s.*, u.full_name AS student_name, u.roll_or_emp_id, u.email AS student_email,
           a.subject_code, a.title AS assignment_title, a.max_marks,
           r.plagiarism_score, r.ai_score, r.perplexity_value, r.burstiness_variance, r.risk_level
    FROM submissions s
    JOIN users u ON u.user_id = s.student_id
    JOIN assignments a ON a.assignment_id = s.assignment_id
    LEFT JOIN analysis_reports r ON r.submission_id = s.submission_id
    WHERE 1=1
";
$params = [];
if ($filterAssign > 0) {
    $sql .= " AND s.assignment_id = :aid";
    $params[':aid'] = $filterAssign;
}
if (in_array($filterRisk, ['low', 'medium', 'high'], true)) {
    $sql .= " AND r.risk_level = :risk";
    $params[':risk'] = $filterRisk;
}
$sql .= " ORDER BY s.submitted_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$submissions = $stmt->fetchAll();

// Dashboard KPIs
$totalDrives = count($assignments);
$totalSubs = (int)$pdo->query('SELECT COUNT(*) FROM submissions')->fetchColumn();
$highRiskCount = (int)$pdo->query("SELECT COUNT(*) FROM analysis_reports WHERE risk_level = 'high'")->fetchColumn();
$pendingGrades = (int)$pdo->query('SELECT COUNT(*) FROM submissions WHERE marks_awarded IS NULL')->fetchColumn();

render_header('Faculty Dashboard', 'dashboard');
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900">Faculty Evaluation &amp; Integrity Dashboard</h1>
        <p class="text-sm text-slate-500 mt-0.5">
            Monitor assignment drives, semantic plagiarism scores, synthetic AI probabilities, and grade submissions.
        </p>
    </div>
    <div class="flex items-center gap-2.5">
        <a href="/faculty/quick_scan.php" class="px-4 py-2 rounded-xl border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-bold transition">
            ⚡ Live Quick Analyzer
        </a>
        <button type="button" onclick="document.getElementById('driveModal').classList.remove('hidden')"
                class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition">
            + New Assignment Drive
        </button>
    </div>
</div>

<!-- KPI Cards -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Assignment Drives</div>
        <div class="text-2xl font-extrabold text-slate-900 mt-1"><?= $totalDrives ?></div>
        <div class="text-xs text-slate-400 mt-1">Active BCA coursework</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Indexed Submissions</div>
        <div class="text-2xl font-extrabold text-indigo-700 mt-1"><?= $totalSubs ?></div>
        <div class="text-xs text-slate-400 mt-1">Stored in institutional corpus</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">High-Risk Flagged (&gt;30%)</div>
        <div class="text-2xl font-extrabold text-rose-600 mt-1"><?= $highRiskCount ?></div>
        <div class="text-xs text-slate-400 mt-1">Requires faculty inspection</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pending Evaluation</div>
        <div class="text-2xl font-extrabold text-amber-600 mt-1"><?= $pendingGrades ?></div>
        <div class="text-xs text-slate-400 mt-1">Awaiting marks &amp; remarks</div>
    </div>
</div>

<!-- Risk Legend + Filters -->
<div class="bg-white rounded-2xl border border-slate-200 p-4 mb-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
    <form method="GET" class="flex flex-wrap items-center gap-3">
        <select name="assignment_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-300 text-xs bg-white font-medium">
            <option value="0">All Assignment Drives</option>
            <?php foreach ($assignments as $a): ?>
                <option value="<?= (int)$a['assignment_id'] ?>" <?= $filterAssign === (int)$a['assignment_id'] ? 'selected' : '' ?>>
                    <?= e($a['subject_code']) ?> — <?= e($a['title']) ?> (<?= (int)$a['sub_count'] ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <select name="risk" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-300 text-xs bg-white font-medium">
            <option value="">All Risk Levels</option>
            <option value="high" <?= $filterRisk === 'high' ? 'selected' : '' ?>>High Risk (&gt; 30%)</option>
            <option value="medium" <?= $filterRisk === 'medium' ? 'selected' : '' ?>>Moderate Risk (15%–30%)</option>
            <option value="low" <?= $filterRisk === 'low' ? 'selected' : '' ?>>Low Risk (&lt; 15%)</option>
        </select>

        <?php if ($filterAssign > 0 || $filterRisk !== ''): ?>
            <a href="/faculty/dashboard.php" class="text-xs font-semibold text-indigo-600 hover:underline">Reset Filters</a>
        <?php endif; ?>
    </form>

    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Green (&lt;15%)</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Yellow (15–30%)</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-600"></span> Red (&gt;30%)</span>
    </div>
</div>

<!-- Submissions Table -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-8">
    <?php if (empty($submissions)): ?>
        <div class="p-10 text-center text-sm text-slate-500">No submissions match the selected filter.</div>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
                <tr>
                    <th class="py-3 px-4">Student</th>
                    <th class="py-3 px-4">Assignment &amp; File</th>
                    <th class="py-3 px-4">Plagiarism (TF-IDF)</th>
                    <th class="py-3 px-4">AI Probability</th>
                    <th class="py-3 px-4">NLP Metrics</th>
                    <th class="py-3 px-4">Risk Indicator</th>
                    <th class="py-3 px-4">Marks</th>
                    <th class="py-3 px-4 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($submissions as $s):
                    $plag = (float)($s['plagiarism_score'] ?? 0);
                    $ai = (float)($s['ai_score'] ?? 0);
                ?>
                <tr class="hover:bg-slate-50/80 transition">
                    <td class="py-3.5 px-4">
                        <div class="font-bold text-slate-900"><?= e($s['student_name']) ?></div>
                        <div class="text-xs text-slate-500 font-mono-code"><?= e($s['roll_or_emp_id'] ?: $s['student_email']) ?></div>
                    </td>
                    <td class="py-3.5 px-4">
                        <div class="font-semibold text-slate-800"><?= e($s['subject_code']) ?>: <?= e($s['assignment_title']) ?></div>
                        <div class="text-xs text-slate-500 font-mono-code"><?= e($s['original_filename']) ?> • <?= (int)$s['word_count'] ?> words</div>
                    </td>
                    <td class="py-3.5 px-4">
                        <div class="font-bold <?= $plag > 30 ? 'text-amber-700' : 'text-slate-800' ?>"><?= number_format($plag, 1) ?>%</div>
                        <div class="w-24 h-1.5 bg-slate-100 rounded-full mt-1 overflow-hidden">
                            <div class="h-full <?= $plag > 30 ? 'bg-amber-500' : ($plag >= 15 ? 'bg-amber-400' : 'bg-emerald-500') ?>" style="width: <?= min(100, $plag) ?>%"></div>
                        </div>
                    </td>
                    <td class="py-3.5 px-4">
                        <div class="font-bold <?= $ai > 30 ? 'text-rose-700' : 'text-slate-800' ?>"><?= number_format($ai, 1) ?>%</div>
                        <div class="w-24 h-1.5 bg-slate-100 rounded-full mt-1 overflow-hidden">
                            <div class="h-full <?= $ai > 30 ? 'bg-rose-500' : ($ai >= 15 ? 'bg-amber-400' : 'bg-emerald-500') ?>" style="width: <?= min(100, $ai) ?>%"></div>
                        </div>
                    </td>
                    <td class="py-3.5 px-4 text-xs text-slate-600 font-mono-code">
                        <div>PP: <?= number_format((float)($s['perplexity_value'] ?? 0), 1) ?></div>
                        <div>σ²: <?= number_format((float)($s['burstiness_variance'] ?? 0), 0) ?></div>
                    </td>
                    <td class="py-3.5 px-4">
                        <?= risk_badge_html($plag, $ai) ?>
                    </td>
                    <td class="py-3.5 px-4 font-bold text-slate-900">
                        <?= $s['marks_awarded'] !== null ? e((string)$s['marks_awarded']) . ' / ' . (int)$s['max_marks'] : '<span class="text-xs font-medium text-slate-400">Pending</span>' ?>
                    </td>
                    <td class="py-3.5 px-4 text-right">
                        <a href="/faculty/report.php?id=<?= (int)$s['submission_id'] ?>"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-indigo-600 text-white text-xs font-semibold transition">
                            Inspect Viewer →
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Active Assignment Drives Overview -->
<section>
    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-3">Published Assignment Drives</h2>
    <div class="grid md:grid-cols-3 gap-4">
        <?php foreach ($assignments as $a): ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
            <div class="flex items-center justify-between text-xs mb-1.5">
                <span class="font-mono-code font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded"><?= e($a['subject_code']) ?></span>
                <span class="text-slate-500"><?= (int)$a['sub_count'] ?> <?= (int)$a['sub_count'] === 1 ? 'submission' : 'submissions' ?></span>
            </div>
            <h3 class="font-bold text-slate-900 text-sm"><?= e($a['title']) ?></h3>
            <p class="text-xs text-slate-500 mt-1 line-clamp-2"><?= e($a['description']) ?></p>
            <div class="text-[11px] text-slate-400 mt-2">Due: <?= e(date('d M Y', strtotime($a['due_date']))) ?> • Max: <?= (int)$a['max_marks'] ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Modal: Create Assignment Drive -->
<div id="driveModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-slate-900">Create New Assignment Drive</h2>
            <button type="button" onclick="document.getElementById('driveModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700">✕</button>
        </div>

        <form action="/faculty/create_drive.php" method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Subject Code</label>
                    <input type="text" name="subject_code" required placeholder="BCA-304"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Max Marks</label>
                    <input type="number" name="max_marks" required value="100" min="10" max="200"
                           class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Assignment Title</label>
                <input type="text" name="title" required placeholder="e.g., Semantic Search & Text Mining Case Study"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Instructions / Description</label>
                <textarea name="description" rows="3" required placeholder="Describe assignment expectations and submission rules..."
                          class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm"></textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Due Date</label>
                <input type="date" name="due_date" required value="<?= date('Y-m-d', strtotime('+10 days')) ?>"
                       class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('driveModal').classList.add('hidden')"
                        class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700">Cancel</button>
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">Publish Drive</button>
            </div>
        </form>
    </div>
</div>

<?php render_footer(); ?>
