<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../auth/auth.php';
require_admin();

header('Content-Type: application/json; charset=utf-8');

$pdo = db();
$id  = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
  echo json_encode(['ok'=>false,'error'=>'ID inválido']); exit;
}

try {
  $st = $pdo->prepare("
    SELECT
      cm.id, cm.post_id, cm.parent_id, cm.user_id,
      cm.guest_name, cm.guest_email,
      cm.content, cm.status, cm.created_at,
      p.title AS post_title,
      u.name AS user_name, u.email AS user_email
    FROM comments cm
    INNER JOIN posts p ON p.id = cm.post_id
    LEFT JOIN users u ON u.id = cm.user_id
    WHERE cm.id = :id
    LIMIT 1
  ");
  $st->execute(['id'=>$id]);
  $row = $st->fetch(PDO::FETCH_ASSOC);

  if (!$row) {
    echo json_encode(['ok'=>false,'error'=>'Comentario no encontrado']); exit;
  }

  echo json_encode(['ok'=>true,'comment'=>$row]); exit;
} catch (Throwable $e) {
  echo json_encode(['ok'=>false,'error'=>'Error al consultar']); exit;
}
