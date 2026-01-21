<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../auth/auth.php';
require_admin();

header('Content-Type: application/json; charset=utf-8');

function out(array $a): void { echo json_encode($a); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  out(['ok' => false, 'error' => 'Método inválido.']);
}

if (empty($_FILES['image']) || !isset($_FILES['image']['tmp_name'])) {
  out(['ok' => false, 'error' => 'No se recibió el archivo (campo: image).']);
}

$f = $_FILES['image'];

if (!empty($f['error'])) {
  out(['ok' => false, 'error' => 'Error de subida: ' . (string)$f['error']]);
}

if (!is_uploaded_file($f['tmp_name'])) {
  out(['ok' => false, 'error' => 'Archivo no válido (no es upload).']);
}

$max = 3 * 1024 * 1024; // 3MB
if ((int)$f['size'] > $max) {
  out(['ok' => false, 'error' => 'La imagen supera 3MB.']);
}

$ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
$allowed = ['jpg','jpeg','png','webp'];
if (!in_array($ext, $allowed, true)) {
  out(['ok' => false, 'error' => 'Formato no permitido. Usa JPG/PNG/WEBP.']);
}

$fi = finfo_open(FILEINFO_MIME_TYPE);
$mime = $fi ? finfo_file($fi, $f['tmp_name']) : '';
if ($fi) finfo_close($fi);

$allowedMime = ['image/jpeg','image/png','image/webp'];
if ($mime && !in_array($mime, $allowedMime, true)) {
  out(['ok' => false, 'error' => 'El archivo no parece una imagen válida.']);
}

$root = dirname(__DIR__); 
$dir  = $root . '/uploads/posts';

if (!is_dir($dir)) {
  if (!@mkdir($dir, 0775, true)) {
    out(['ok' => false, 'error' => 'No se pudo crear uploads/posts. Verifica permisos.']);
  }
}

if (!is_writable($dir)) {
  out(['ok' => false, 'error' => 'La carpeta uploads/posts no tiene permisos de escritura.']);
}

$filename = 'post_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
$dest = $dir . '/' . $filename;

if (!@move_uploaded_file($f['tmp_name'], $dest)) {
  out(['ok' => false, 'error' => 'No se pudo mover el archivo al destino.']);
}

$rel = 'uploads/posts/' . $filename;

out(['ok' => true, 'path' => $rel]);
