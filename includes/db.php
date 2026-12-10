<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/seed.php';

$GLOBALS['ACTIVE_DB_DRIVER'] = 'sqlite';
$GLOBALS['ACTIVE_DB_LABEL'] = 'SQLite (Local Portable Mode)';

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $tryMysql = (DB_DRIVER_PREF === 'mysql')
        || (DB_DRIVER_PREF === 'auto' && DB_PASS !== '');

    if ($tryMysql) {
        try {
            $dsnNoDb = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
            $pdoInit = new PDO($dsnNoDb, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 3,
            ]);
            $pdoInit->exec("CREATE DATABASE IF NOT EXISTS `" . str_replace('`', '', DB_NAME) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            ensure_schema($pdo, 'mysql');
            $GLOBALS['ACTIVE_DB_DRIVER'] = 'mysql';
            $GLOBALS['ACTIVE_DB_LABEL'] = 'MySQL 8.0 (' . DB_NAME . ')';
            seed_initial_data($pdo);
            return $pdo;
        } catch (Throwable $e) {
            if (DB_DRIVER_PREF === 'mysql') {
                throw new RuntimeException('MySQL connection failed: ' . $e->getMessage(), 0, $e);
            }
            // Fall back cleanly to SQLite when DB_DRIVER=auto
        }
    }

    $sqlitePath = STORAGE_PATH . DIRECTORY_SEPARATOR . 'academic_integrity.sqlite';
    $pdo = new PDO('sqlite:' . $sqlitePath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    ensure_schema($pdo, 'sqlite');
    $GLOBALS['ACTIVE_DB_DRIVER'] = 'sqlite';
    $GLOBALS['ACTIVE_DB_LABEL'] = 'SQLite Mirror (academic_integrity_db)';
    seed_initial_data($pdo);
    return $pdo;
}

function ensure_schema(PDO $pdo, string $driver): void
{
    $check = $driver === 'mysql'
        ? $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn()
        : $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")->fetchColumn();

    if ($check) {
        return;
    }

    $schemaFile = DATABASE_PATH . DIRECTORY_SEPARATOR . ($driver === 'mysql' ? 'schema_mysql.sql' : 'schema_sqlite.sql');
    $sql = file_get_contents($schemaFile);
    if ($sql === false) {
        throw new RuntimeException("Missing schema file: $schemaFile");
    }

    // Split SQL statements safely and execute
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    foreach ($statements as $stmt) {
        if ($stmt === '' || str_starts_with($stmt, '--')) {
            continue;
        }
        $pdo->exec($stmt);
    }
}
