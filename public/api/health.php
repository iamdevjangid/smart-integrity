<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/nlp_client.php';

header('Content-Type: application/json');
$pdo = get_db();
$nlp = nlp_health();

echo json_encode([
    'php' => PHP_VERSION,
    'database' => $GLOBALS['ACTIVE_DB_LABEL'] ?? 'unknown',
    'nlp_service' => $nlp,
    'users_count' => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'assignments_count' => (int)$pdo->query('SELECT COUNT(*) FROM assignments')->fetchColumn(),
    'submissions_count' => (int)$pdo->query('SELECT COUNT(*) FROM submissions')->fetchColumn(),
], JSON_PRETTY_PRINT);
