<?php



declare(strict_types=1);

// ✅ cargar config SIEMPRE
$config = require __DIR__ . '/../config/config.php';

// ✅ iniciar sesión si hace falta
if (session_status() === PHP_SESSION_NONE) {
    session_name($config['security']['session_name']);
    session_start();
}

// ✅ cargar el resto SIEMPRE
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/middleware.php';
