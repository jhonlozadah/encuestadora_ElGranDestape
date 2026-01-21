<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../auth/auth.php';
require_admin();

header('Content-Type: application/json; charset=utf-8');

$pdo = db();
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['ok' => false, 'error' => 'ID inválido']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT
            id, author_id, category_id, title, slug,
            excerpt, content, cover_image, status,
            is_featured, allow_comments,
            published_at, created_at, updated_at
        FROM posts
        WHERE id = :id
        LIMIT 1
    ");
    $stmt->execute(['id' => $id]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$post) {
        echo json_encode(['ok' => false, 'error' => 'Publicación no encontrada']);
        exit;
    }

    echo json_encode(['ok' => true, 'post' => $post], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => 'Error consultando la BD']);
}
