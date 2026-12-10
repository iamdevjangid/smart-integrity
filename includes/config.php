<?php
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('STORAGE_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'storage');
define('UPLOADS_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('DATABASE_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'database');

if (!is_dir(STORAGE_PATH)) {
    mkdir(STORAGE_PATH, 0775, true);
}
if (!is_dir(UPLOADS_PATH)) {
    mkdir(UPLOADS_PATH, 0775, true);
}

// Parse .env file cleanly without external dependencies
$envFile = ROOT_PATH . DIRECTORY_SEPARATOR . '.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));
            if ($key !== '' && getenv($key) === false) {
                putenv("$key=$val");
                $_ENV[$key] = $val;
            }
        }
    }
}

function env_val(string $key, string $default = ''): string
{
    $val = getenv($key);
    return ($val !== false && $val !== '') ? (string)$val : $default;
}

define('APP_NAME', 'Smart-Integrity');
define('APP_SUBTITLE', 'AI-Powered Academic Plagiarism & Synthetic Text Detection Portal');
define('COLLEGE_NAME', 'City Pride College');
define('DEPARTMENT_NAME', 'Department of Computer Application');
define('COLLEGE_ADDRESS', 'MIHAN, Hingna Road, Nagpur-441110');
define('UNIVERSITY_NAME', 'Rashtrasant Tukadoji Maharaj Nagpur University, Nagpur');
define('ACADEMIC_YEAR', '2026-27');

define('NLP_API_URL', rtrim(env_val('NLP_API_URL', 'http://127.0.0.1:5000'), '/'));
define('DB_DRIVER_PREF', strtolower(env_val('DB_DRIVER', 'auto')));
define('DB_HOST', env_val('DB_HOST', '127.0.0.1'));
define('DB_PORT', env_val('DB_PORT', '3306'));
define('DB_NAME', env_val('DB_NAME', 'academic_integrity_db'));
define('DB_USER', env_val('DB_USER', 'root'));
define('DB_PASS', env_val('DB_PASS', ''));
