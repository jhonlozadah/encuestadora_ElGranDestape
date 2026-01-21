<?php
declare(strict_types=1);

define('DB_HOST', 'localhost');
define('DB_NAME', 'elgrandestape');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'El Gran Destape');
define('BASE_URL', '/free-bootstrap-magazine-template');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    session_start();
}
