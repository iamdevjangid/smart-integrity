<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/nlp_client.php';
require_once __DIR__ . '/../../includes/layout.php';

$user = require_role('faculty');
$pdo = get_db();

$analysis = null;
$inputText = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $inputText = trim((string)($_POST['text_input'] ?? ''));

    try {
        if (isset($_FILES['scan_file']) && $_FILES['scan_file']['error'] === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['scan_file']['tmp_name'];
            $origName = basename((string)$_FILES['scan_file']['name']);
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, ['pdf', 'txt'], true)) {
                throw new RuntimeException('Only .pdf and .txt files are supported.');
            }
            $tempDest = STORAGE_PATH . DIRECTORY_SEPARATOR . 'quick_' . bin2hex(random_bytes(4)) . '.' . $ext;
            move_uploaded_file($tmpName, $tempDest);
            try {
                $extRes = nlp_extract_text($tempDest);
                $inputText = trim((string)($extRes['text'] ?? ''));
            } finally {
                @unlink($tempDest);
            }
        }

        if ($inputText === '' || str_word_count($inputText) < 10) {
            throw new RuntimeException('Please enter or upload at least 10 words for analysis.');
        }

        $corpus = get_institutional_corpus($pdo);
        $analysis = nlp_analyze($inputText, $corpus);
    } catch (Throwable $e) {
        $errorMsg = $e->getMessage();
    }
}

render_header('Live Quick Analyzer', 'quick_scan');
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900">Live Quick Integrity Analyzer</h1>
        <p class="text-sm text-slate-500 mt-0.5">
            Ad-hoc testing sandbox: paste any text or upload a file to demonstrate real-time TF-IDF plagiarism &amp; Perplexity/Burstiness AI detection against the institutional repository.
        </p>
    </div>
    <a href="/faculty/dashboard.php" class="text-xs font-semibold text-indigo-600 hover:underline">← Back to Dashboard</a>
</div>

<?php if ($errorMsg !== ''): ?>
    <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-800 font-medium"><?= e($errorMsg) ?></div>
<?php endif; ?>

<div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm mb-6">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Load Quick Demo Sample:</span>
        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="loadSample('human')" class="px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-semibold hover:bg-emerald-100">
                Original Human Text
            </button>
            <button type="button" onclick="loadSample('paraphrased')" class="px-3 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-xs font-semibold hover:bg-amber-100">
                Paraphrased Peer Copy
            </button>
            <button type="button" onclick="loadSample('ai')" class="px-3 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 text-xs font-semibold hover:bg-rose-100">
                LLM-Generated AI Text
            </button>
        </div>
    </div>

    <form method="POST" enctype="multipart/form-data" class="space-y-4">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <textarea id="textInput" name="text_input" rows="6" placeholder="Paste student assignment paragraph here to analyze..."
                  class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none"><?= e($inputText) ?></textarea>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="text-xs text-slate-600">
                Or upload a file (<code class="font-mono-code">.pdf</code> / <code class="font-mono-code">.txt</code>):
                <input type="file" name="scan_file" accept=".pdf,.txt" class="ml-2 text-xs">
            </div>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-sm transition">
                Run Dual-Engine Audit →
            </button>
        </div>
    </form>
</div>

<?php if ($analysis):
    $plag = (float)$analysis['plagiarism_score'];
    $ai = (float)$analysis['ai_score'];
    $metrics = $analysis['metrics'] ?? [];
?>
<div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
        <h2 class="text-lg font-bold text-slate-900">Real-Time Audit Results</h2>
        <?= risk_badge_html($plag, $ai) ?>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200">
            <div class="text-xs font-bold uppercase text-amber-800">Plagiarism Score</div>
            <div class="text-2xl font-extrabold text-amber-900"><?= number_format($plag, 1) ?>%</div>
        </div>
        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200">
            <div class="text-xs font-bold uppercase text-rose-800">AI Probability</div>
            <div class="text-2xl font-extrabold text-rose-900"><?= number_format($ai, 1) ?>%</div>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
            <div class="text-xs font-bold uppercase text-slate-600">Perplexity</div>
            <div class="text-2xl font-extrabold text-slate-900"><?= number_format((float)($metrics['perplexity'] ?? 0), 1) ?></div>
        </div>
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
            <div class="text-xs font-bold uppercase text-slate-600">Burstiness (σ²)</div>
            <div class="text-2xl font-extrabold text-slate-900"><?= number_format((float)($metrics['burstiness_variance'] ?? 0), 0) ?></div>
        </div>
    </div>

    <div class="p-5 rounded-xl border border-slate-200 bg-slate-50/60 text-[15px] leading-relaxed">
        <?php foreach ($analysis['flagged_sentences'] as $item):
            $cls = match ($item['flag_type']) {
                'plagiarism' => 'sent-plagiarism',
                'ai' => 'sent-ai',
                'both' => 'sent-both',
                default => 'sent-none',
            };
        ?>
            <span class="sent-highlight <?= $cls ?>" title="<?= e($item['reason']) ?>"><?= e($item['sentence']) ?></span>
        <?php endforeach; ?>
    </div>

    <?php if (!empty($analysis['matched_sources'])): ?>
    <div>
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Matched Corpus Sources</h3>
        <div class="grid sm:grid-cols-2 gap-3">
            <?php foreach ($analysis['matched_sources'] as $src): ?>
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-between text-xs">
                <div>
                    <strong class="text-amber-950"><?= e($src['student_name']) ?></strong>
                    <div class="text-amber-800"><?= e($src['assignment_title']) ?></div>
                </div>
                <span class="font-extrabold text-amber-900"><?= number_format((float)$src['similarity'], 1) ?>%</span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<script>
const SAMPLES = {
    human: "Building our college portal taught me something unexpected! We initially thought checking exact words would catch every copied file, yet a friend simply swapped 'create' for 'develop' and fooled the basic script. Wait—how could something so simple slip through? That bug pushed us to test TF-IDF vectors during Tuesday's lab session. Honestly, watching cosine similarity catch that paraphrased paragraph felt amazing! Still, real essays have messy rhythms: short thoughts mixed with longer explanations.",
    paraphrased: "When our lab batch tested text matching earlier, I observed how exact string checks fail when students replace words like rapid with swift. Salton's vector space approach solves this issue in practice by turning each submission into a numerical vector. Using TF-IDF weighting reduces common terms that appear across all reports while highlighting rare technical terms. After normalizing these term vectors, cosine similarity calculates the angle between documents instead of comparing raw page length.",
    ai: "Furthermore, artificial intelligence plays a crucial role in transforming contemporary higher education assessment workflows. Additionally, automated linguistic evaluation systems facilitate the rapid identification of structural regularities across diverse student submissions. Moreover, integrating statistical perplexity metrics alongside vector space modeling provides a comprehensive overview of textual authenticity. Consequently, academic institutions can leverage these robust frameworks to enhance efficiency and foster innovation across evaluation pipelines."
};

function loadSample(type) {
    document.getElementById('textInput').value = SAMPLES[type] || '';
}
</script>

<?php render_footer(); ?>
