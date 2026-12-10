<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/nlp_client.php';

$user = require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /student/dashboard.php');
    exit;
}

verify_csrf();
$pdo = get_db();

$assignmentId = (int)($_POST['assignment_id'] ?? 0);
$stmtAssign = $pdo->prepare('SELECT * FROM assignments WHERE assignment_id = :id');
$stmtAssign->execute([':id' => $assignmentId]);
$assignment = $stmtAssign->fetch();

if (!$assignment) {
    set_flash('error', 'Selected assignment drive does not exist.');
    header('Location: /student/dashboard.php');
    exit;
}

// Prevent duplicate submission for same assignment by same student
$dupStmt = $pdo->prepare('SELECT submission_id FROM submissions WHERE assignment_id = :aid AND student_id = :sid');
$dupStmt->execute([':aid' => $assignmentId, ':sid' => $user['user_id']]);
if ($dupStmt->fetch()) {
    set_flash('error', 'You have already submitted an assignment for this drive.');
    header('Location: /student/dashboard.php');
    exit;
}

if (!isset($_FILES['submission_file']) || $_FILES['submission_file']['error'] !== UPLOAD_ERR_OK) {
    set_flash('error', 'File upload failed. Please select a valid .pdf or .txt file.');
    header('Location: /student/dashboard.php');
    exit;
}

$file = $_FILES['submission_file'];
if ((int)$file['size'] <= 0) {
    set_flash('error', 'Uploaded file is empty (0 bytes). Please upload a valid document.');
    header('Location: /student/dashboard.php');
    exit;
}
if ((int)$file['size'] > 10 * 1024 * 1024) {
    set_flash('error', 'File exceeds the 10 MB size limit.');
    header('Location: /student/dashboard.php');
    exit;
}

$originalName = basename((string)$file['name']);
$ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
if (!in_array($ext, ['pdf', 'txt'], true)) {
    set_flash('error', 'Invalid file extension. Only .pdf and .txt documents are accepted.');
    header('Location: /student/dashboard.php');
    exit;
}

// Server-side MIME type verification (Module 2)
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = $finfo ? (string)finfo_file($finfo, $file['tmp_name']) : '';
if ($finfo) {
    finfo_close($finfo);
}

$allowedMimes = $ext === 'pdf'
    ? ['application/pdf', 'application/x-pdf', 'application/octet-stream']
    : ['text/plain', 'text/x-c', 'text/x-c++', 'application/octet-stream'];

if ($mimeType !== '' && !in_array($mimeType, $allowedMimes, true)) {
    set_flash('error', "MIME-type verification rejected file ($mimeType). Upload a valid .$ext document.");
    header('Location: /student/dashboard.php');
    exit;
}

$safeFilename = sprintf('sub_u%d_a%d_%s.%s', $user['user_id'], $assignmentId, bin2hex(random_bytes(4)), $ext);
$destPath = UPLOADS_PATH . DIRECTORY_SEPARATOR . $safeFilename;

if (!move_uploaded_file($file['tmp_name'], $destPath)) {
    set_flash('error', 'Could not save uploaded file to storage.');
    header('Location: /student/dashboard.php');
    exit;
}

try {
    // 1. Extract plain text via Python Flask /api/extract
    $extracted = nlp_extract_text($destPath);
    $text = trim((string)($extracted['text'] ?? ''));
    $wordCount = str_word_count($text);

    if ($text === '' || $wordCount < 10) {
        @unlink($destPath);
        set_flash('error', 'Extracted document text is too short or empty (minimum 10 words required).');
        header('Location: /student/dashboard.php');
        exit;
    }

    // 2. Fetch institutional repository corpus from DB & run dual-engine analysis
    $corpus = get_institutional_corpus($pdo);
    $analysis = nlp_analyze($text, $corpus);

    // 3. Persist submission + analysis report atomically
    $pdo->beginTransaction();

    $insSub = $pdo->prepare('
        INSERT INTO submissions (assignment_id, student_id, original_filename, file_path, file_type, extracted_text, word_count)
        VALUES (:assignment_id, :student_id, :original_filename, :file_path, :file_type, :extracted_text, :word_count)
    ');
    $insSub->execute([
        ':assignment_id' => $assignmentId,
        ':student_id' => $user['user_id'],
        ':original_filename' => $originalName,
        ':file_path' => $destPath,
        ':file_type' => $ext,
        ':extracted_text' => $text,
        ':word_count' => $wordCount,
    ]);
    $submissionId = (int)$pdo->lastInsertId();

    $metrics = $analysis['metrics'] ?? [];
    $insRep = $pdo->prepare('
        INSERT INTO analysis_reports (submission_id, plagiarism_score, ai_score, perplexity_value, burstiness_variance, risk_level, matched_sources_json, flagged_sentences_json, metrics_json)
        VALUES (:submission_id, :plagiarism_score, :ai_score, :perplexity_value, :burstiness_variance, :risk_level, :matched_sources_json, :flagged_sentences_json, :metrics_json)
    ');
    $insRep->execute([
        ':submission_id' => $submissionId,
        ':plagiarism_score' => (float)($analysis['plagiarism_score'] ?? 0),
        ':ai_score' => (float)($analysis['ai_score'] ?? 0),
        ':perplexity_value' => (float)($metrics['perplexity'] ?? 0),
        ':burstiness_variance' => (float)($metrics['burstiness_variance'] ?? 0),
        ':risk_level' => (string)($analysis['risk_level'] ?? 'low'),
        ':matched_sources_json' => json_encode($analysis['matched_sources'] ?? [], JSON_UNESCAPED_UNICODE),
        ':flagged_sentences_json' => json_encode($analysis['flagged_sentences'] ?? [], JSON_UNESCAPED_UNICODE),
        ':metrics_json' => json_encode($metrics, JSON_UNESCAPED_UNICODE),
    ]);

    $pdo->commit();

    set_flash(
        'success',
        sprintf(
            'Submission "%s" uploaded & analyzed! Similarity: %.1f%% | AI Probability: %.1f%%.',
            $originalName,
            (float)($analysis['plagiarism_score'] ?? 0),
            (float)($analysis['ai_score'] ?? 0)
        )
    );
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    @unlink($destPath);
    set_flash('error', 'Analysis pipeline error: ' . $e->getMessage());
}

header('Location: /student/dashboard.php');
exit;
