<?php
/**
 * bootstrap.php
 * Loaded first by every public entry-point script. Wires up configuration,
 * a simple autoloader for classes/interfaces, and the Auth service.
 */

require_once __DIR__ . '/../config/config.php';

spl_autoload_register(function ($class) {
    $paths = [
        APP_ROOT . '/core/' . $class . '.php',
        APP_ROOT . '/classes/' . $class . '.php',
        APP_ROOT . '/interfaces/' . $class . '.php',
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

require_once APP_ROOT . '/includes/functions.php';

$auth = new Auth();

// Basic security headers.
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
