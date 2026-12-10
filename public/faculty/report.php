<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/layout.php';

$user = require_role('faculty');
$pdo = get_db();

$submissionId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT s.*, u.full_name AS student_name, u.roll_or_emp_id, u.email AS student_email,
           a.subject_code, a.title AS assignment_title, a.max_marks,
           r.plagiarism_score, r.ai_score, r.perplexity_value, r.burstiness_variance,
           r.risk_level, r.matched_sources_json, r.flagged_sentences_json, r.metrics_json
    FROM submissions s
    JOIN users u ON u.user_id = s.student_id
    JOIN assignments a ON a.assignment_id = s.assignment_id
    LEFT JOIN analysis_reports r ON r.submission_id = s.submission_id
    WHERE s.submission_id = :sid
    LIMIT 1
");
$stmt->execute([':sid' => $submissionId]);
$sub = $stmt->fetch();

if (!$sub) {
    set_flash('error', 'Submission report not found.');
    header('Location: /faculty/dashboard.php');
    exit;
}

$flaggedSentences = json_decode((string)$sub['flagged_sentences_json'], true) ?: [];
$matchedSources = json_decode((string)$sub['matched_sources_json'], true) ?: [];
$metrics = json_decode((string)$sub['metrics_json'], true) ?: [];

$plag = (float)($sub['plagiarism_score'] ?? 0);
$ai = (float)($sub['ai_score'] ?? 0);
$pp = (float)($sub['perplexity_value'] ?? 0);
$burst = (float)($sub['burstiness_variance'] ?? 0);

render_header('Integrity Report — ' . $sub['student_name'], 'dashboard');
?>

<!-- Top Breadcrumb & Actions -->
<div class="mb-5 flex flex-wrap items-center justify-between gap-3 no-print">
    <a href="/faculty/dashboard.php" class="text-xs font-semibold text-slate-600 hover:text-indigo-700">← Back to Faculty Dashboard</a>
    <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 shadow-sm">
        🖨 Print Official Report
    </button>
</div>

<!-- Student & Submission Header -->
<div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm mb-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-xs font-bold font-mono-code"><?= e($sub['subject_code']) ?></span>
                <?= risk_badge_html($plag, $ai) ?>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900"><?= e($sub['assignment_title']) ?></h1>
            <div class="text-sm text-slate-600 mt-1">
                Student: <strong class="text-slate-900"><?= e($sub['student_name']) ?></strong>
                (<?= e($sub['roll_or_emp_id'] ?: $sub['student_email']) ?>)
                • File: <code class="font-mono-code bg-slate-100 px-1.5 py-0.5 rounded text-xs"><?= e($sub['original_filename']) ?></code>
                • <?= (int)$sub['word_count'] ?> words
            </div>
        </div>
        <div class="text-left md:text-right text-xs text-slate-500">
            <div>Submitted: <?= e(date('d M Y, h:i A', strtotime($sub['submitted_at']))) ?></div>
            <div class="mt-1 font-semibold text-slate-700">
                Current Marks:
                <?= $sub['marks_awarded'] !== null
                    ? e((string)$sub['marks_awarded']) . ' / ' . (int)$sub['max_marks']
                    : 'Not Graded Yet' ?>
            </div>
        </div>
    </div>

    <!-- 4-Card Forensic Metric Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-5 pt-5 border-t border-slate-100">
        <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200">
            <div class="text-[11px] font-bold uppercase text-amber-800">Semantic Plagiarism</div>
            <div class="text-2xl font-extrabold text-amber-900 mt-0.5"><?= number_format($plag, 1) ?>%</div>
            <div class="text-[11px] text-amber-700 mt-0.5">TF-IDF + Cosine Similarity</div>
        </div>
        <div class="p-3.5 rounded-xl bg-rose-50/70 border border-rose-200">
            <div class="text-[11px] font-bold uppercase text-rose-800">AI Synthetic Probability</div>
            <div class="text-2xl font-extrabold text-rose-900 mt-0.5"><?= number_format($ai, 1) ?>%</div>
            <div class="text-[11px] text-rose-700 mt-0.5">Perplexity &amp; Burstiness Model</div>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
            <div class="text-[11px] font-bold uppercase text-slate-600">Perplexity Score</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-0.5"><?= number_format($pp, 1) ?></div>
            <div class="text-[11px] text-slate-500 mt-0.5"><?= $pp < 55 ? 'Low perplexity (AI-like predictability)' : 'High perplexity (Organic human phrasing)' ?></div>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
            <div class="text-[11px] font-bold uppercase text-slate-600">Burstiness Variance (σ²)</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-0.5"><?= number_format($burst, 0) ?></div>
            <div class="text-[11px] text-slate-500 mt-0.5"><?= $burst < 350 ? 'Low variance (Uniform sentence cadence)' : 'High variance (Natural human rhythm)' ?></div>
        </div>
    </div>
</div>

<!-- Module 5: Dual-Panel Interactive Highlight Viewer -->
<div class="grid lg:grid-cols-12 gap-6 items-start">
    <!-- Left Panel: Highlighted Document Text -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-4 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900">Dual-Channel Highlighted Document</h2>
                <p class="text-xs text-slate-500">Click any highlighted sentence to inspect its forensic evidence on the right.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-amber-100 text-amber-900 font-semibold border border-amber-300">
                    <span class="w-2.5 h-2.5 rounded-sm bg-amber-400"></span> Plagiarized
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-rose-100 text-rose-900 font-semibold border border-rose-300">
                    <span class="w-2.5 h-2.5 rounded-sm bg-rose-400"></span> AI-Generated
                </span>
            </div>
        </div>

        <div class="text-[15px] leading-relaxed text-slate-800 space-y-2" id="documentViewer">
            <?php foreach ($flaggedSentences as $item):
                $idx = (int)($item['index'] ?? 0);
                $type = (string)($item['flag_type'] ?? 'none');
                $cls = match ($type) {
                    'plagiarism' => 'sent-plagiarism',
                    'ai' => 'sent-ai',
                    'both' => 'sent-both',
                    default => 'sent-none',
                };
            ?>
                <span class="sent-highlight <?= $cls ?>"
                      data-idx="<?= $idx ?>"
                      title="<?= e($item['reason'] ?? '') ?>"
                      onclick="focusSentence(<?= $idx ?>)"><?= e($item['sentence'] ?? '') ?></span>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Right Panel: Forensic Evidence, Matched Sources & Marks Entry -->
    <div class="lg:col-span-5 space-y-5">
        <!-- Matched Sources -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm print-break-avoid">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Matched Institutional Sources</h3>
            <?php if (empty($matchedSources)): ?>
                <p class="text-xs text-slate-500">No significant peer or archived repository matches (&ge; 8%) detected.</p>
            <?php else: ?>
                <div class="space-y-2.5">
                    <?php foreach ($matchedSources as $src): ?>
                    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-xs font-bold text-amber-950"><?= e($src['student_name'] ?? 'Peer Archive') ?></div>
                            <div class="text-[11px] text-amber-800"><?= e($src['assignment_title'] ?? '') ?></div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-amber-200 text-amber-950 text-xs font-extrabold">
                            <?= number_format((float)($src['similarity'] ?? 0), 1) ?>%
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sentence Forensic Breakdown -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm print-break-avoid">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Flagged Sentence Breakdown</h3>
            <div class="space-y-2.5 max-h-80 overflow-y-auto pr-1" id="evidenceList">
                <?php
                $anyFlagged = false;
                foreach ($flaggedSentences as $item):
                    if (($item['flag_type'] ?? 'none') === 'none') {
                        continue;
                    }
                    $anyFlagged = true;
                    $idx = (int)$item['index'];
                    $isAi = in_array($item['flag_type'], ['ai', 'both'], true);
                ?>
                <div id="evidence-<?= $idx ?>"
                     onclick="focusSentence(<?= $idx ?>)"
                     class="p-3 rounded-xl border text-xs cursor-pointer transition <?= $isAi ? 'bg-rose-50/70 border-rose-200' : 'bg-amber-50/70 border-amber-200' ?>">
                    <div class="flex items-center justify-between font-bold mb-1">
                        <span class="<?= $isAi ? 'text-rose-800' : 'text-amber-900' ?>">
                            Sentence #<?= $idx + 1 ?> • <?= strtoupper(e($item['flag_type'])) ?>
                        </span>
                        <span class="font-mono-code text-[11px] text-slate-600">
                            Sim: <?= number_format((float)$item['plagiarism_sim'], 1) ?>% | AI: <?= number_format((float)$item['ai_prob'], 1) ?>%
                        </span>
                    </div>
                    <p class="text-slate-700 italic line-clamp-2">"<?= e($item['sentence']) ?>"</p>
                    <p class="mt-1 font-medium <?= $isAi ? 'text-rose-700' : 'text-amber-800' ?>"><?= e($item['reason']) ?></p>
                </div>
                <?php endforeach; ?>
                <?php if (!$anyFlagged): ?>
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 font-medium">
                        No sentences exceeded the plagiarism or synthetic AI flagging thresholds. Submission appears original.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Faculty Marks & Feedback Entry -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm print-break-avoid">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Faculty Marks &amp; Remarks</h3>
            <form action="/faculty/grade.php" method="POST" class="space-y-3">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="submission_id" value="<?= (int)$sub['submission_id'] ?>">

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">
                        Marks Awarded (Out of <?= (int)$sub['max_marks'] ?>)
                    </label>
                    <input type="number" step="0.5" min="0" max="<?= (int)$sub['max_marks'] ?>" name="marks_awarded" required
                           value="<?= $sub['marks_awarded'] !== null ? e((string)$sub['marks_awarded']) : '' ?>"
                           placeholder="e.g., 85"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Evaluator Remarks</label>
                    <textarea name="faculty_remarks" rows="3" required placeholder="Provide academic evaluation feedback..."
                              class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none"><?= e($sub['faculty_remarks'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition no-print">
                    Save Evaluation &amp; Publish Grade
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function focusSentence(idx) {
    document.querySelectorAll('.sent-highlight').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('#evidenceList > div').forEach(el => el.classList.remove('ring-2', 'ring-indigo-500'));

    const sent = document.querySelector(`.sent-highlight[data-idx="${idx}"]`);
    if (sent) {
        sent.classList.add('active');
    }
    const card = document.getElementById(`evidence-${idx}`);
    if (card) {
        card.classList.add('ring-2', 'ring-indigo-500');
        card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}
</script>

<?php render_footer(); ?>
