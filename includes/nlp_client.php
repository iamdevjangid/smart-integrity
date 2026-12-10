<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function nlp_health(): array
{
    $ch = curl_init(NLP_API_URL . '/health');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 3,
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($resp === false || $code !== 200) {
        return ['online' => false, 'error' => $err ?: "HTTP $code"];
    }
    $data = json_decode($resp, true);
    return ['online' => true, 'data' => $data];
}

function nlp_extract_text(string $filePath): array
{
    $ch = curl_init(NLP_API_URL . '/api/extract');
    $payload = json_encode(['file_path' => $filePath], JSON_UNESCAPED_UNICODE);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 20,
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        throw new RuntimeException('NLP Microservice unreachable: ' . $err);
    }
    $data = json_decode($resp, true);
    if (!is_array($data) || $code >= 400) {
        $msg = is_array($data) && isset($data['error']) ? $data['error'] : "HTTP $code";
        throw new RuntimeException('Document extraction error: ' . $msg);
    }
    return $data;
}

function nlp_analyze(string $text, array $corpus): array
{
    $ch = curl_init(NLP_API_URL . '/api/analyze');
    $payload = json_encode([
        'text' => $text,
        'corpus' => $corpus,
    ], JSON_UNESCAPED_UNICODE);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 30,
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        throw new RuntimeException('NLP Analysis API unreachable: ' . $err);
    }
    $data = json_decode($resp, true);
    if (!is_array($data) || $code >= 400) {
        $msg = is_array($data) && isset($data['error']) ? $data['error'] : "HTTP $code";
        throw new RuntimeException('NLP Analysis error: ' . $msg);
    }
    return $data;
}

function get_institutional_corpus(PDO $pdo, ?int $excludeSubmissionId = null): array
{
    $sql = "
        SELECT s.submission_id, u.full_name AS student_name, a.title, s.extracted_text AS text
        FROM submissions s
        JOIN users u ON u.user_id = s.student_id
        JOIN assignments a ON a.assignment_id = s.assignment_id
    ";
    $params = [];
    if ($excludeSubmissionId !== null) {
        $sql .= " WHERE s.submission_id != :exclude_id";
        $params[':exclude_id'] = $excludeSubmissionId;
    }
    $sql .= " ORDER BY s.submission_id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
