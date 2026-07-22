<?php
/**
 * Global application configuration.
 * In production these values should come from environment variables
 * (e.g. set via Apache SetEnv / AWS Elastic Beanstalk / systemd EnvironmentFile)
 * rather than being hard coded. getenv() falls back to the literals below
 * only for local development convenience.
 */

// ---- Database ------------------------------------------------------------
define('DB_HOST', getenv('FAMS_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('FAMS_DB_NAME') ?: 'football_academy_system');
define('DB_USER', getenv('FAMS_DB_USER') ?: 'root');
define('DB_PASS', getenv('FAMS_DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// ---- Encryption ------------------------------------------------------------
// AES-256-CBC key. MUST be a 32-byte random value in production, generated
// once with e.g. `openssl rand -base64 32` and stored outside version
// control (environment variable / AWS Secrets Manager / SSM Parameter Store).
// See docs/documentation.md section 7 for key rotation guidance.
define('APP_ENCRYPTION_KEY', getenv('FAMS_ENC_KEY') ?: 'CHANGE_THIS_TO_A_32_BYTE_RANDOM_SECRET!');
define('APP_ENCRYPTION_CIPHER', 'aes-256-cbc');

// ---- Session / security -----------------------------------------------
define('SESSION_NAME', 'fams_session');
define('SESSION_LIFETIME', 60 * 60 * 2); // 2 hours
define('PASSWORD_MIN_LENGTH', 8);

// ---- Paths / URLs --------------------------------------------------------
define('APP_ROOT', dirname(__DIR__));
define('BASE_URL', getenv('FAMS_BASE_URL') ?: '/football-academy-system/public/');
define('UPLOAD_DIR', APP_ROOT . '/public/uploads');
define('UPLOAD_URL', BASE_URL . 'uploads');

// ---- Environment -----------------------------------------------------
define('APP_ENV', getenv('FAMS_ENV') ?: 'development'); // development | production
define('APP_DEBUG', APP_ENV !== 'production');

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
}

date_default_timezone_set('Africa/Dar_es_Salaam');
