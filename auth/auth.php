<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_login(): void {
    if (empty($_SESSION['user']) || empty($_SESSION['user']['id'])) {
        header('Location: ../auth/login.php');
        exit;
    }
}

function require_admin(): void {
    require_login();
    $role = $_SESSION['user']['role'] ?? 'user';
    if ($role !== 'admin') {
        http_response_code(403);
        echo 'Acceso denegado';
        exit;
    }
}
