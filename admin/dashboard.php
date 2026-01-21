<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../auth/auth.php';
require_admin();

$pdo = db();

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
$userName = (string)($_SESSION['user']['name'] ?? 'Admin');
function fetch_count(PDO $pdo, string $sql, array $params = []): int {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)($stmt->fetchColumn() ?? 0);
}

// Posts
$totalPosts      = fetch_count($pdo, "SELECT COUNT(*) FROM posts");
$publishedPosts  = fetch_count($pdo, "SELECT COUNT(*) FROM posts WHERE status = 'published' AND (published_at IS NULL OR published_at <= NOW())");
$draftPosts      = fetch_count($pdo, "SELECT COUNT(*) FROM posts WHERE status <> 'published'");

// Users
$totalUsers      = fetch_count($pdo, "SELECT COUNT(*) FROM users");
$activeUsers     = fetch_count($pdo, "SELECT COUNT(*) FROM users WHERE status = 'active'");

// Categories
$totalCategories = fetch_count($pdo, "SELECT COUNT(*) FROM categories");
$activeCategories= fetch_count($pdo, "SELECT COUNT(*) FROM categories WHERE is_active = 1");

// Comments (ajusta si tus estados difieren)
$totalComments   = fetch_count($pdo, "SELECT COUNT(*) FROM comments");
$approvedComments= fetch_count($pdo, "SELECT COUNT(*) FROM comments WHERE status = 'approved'");
$pendingComments = fetch_count($pdo, "SELECT COUNT(*) FROM comments WHERE status = 'pending'");
$rejectedComments= fetch_count($pdo, "SELECT COUNT(*) FROM comments WHERE status = 'rejected'");

// Consultas
$totalConsultas  = fetch_count($pdo, "SELECT COUNT(*) FROM consultas");
$nuevasConsultas = fetch_count($pdo, "SELECT COUNT(*) FROM consultas WHERE estado = 'nuevo'");
$leidasConsultas = fetch_count($pdo, "SELECT COUNT(*) FROM consultas WHERE estado = 'leido'");
$respConsultas   = fetch_count($pdo, "SELECT COUNT(*) FROM consultas WHERE estado = 'respondido'");

$recentPosts = $pdo->query("
    SELECT id, title, slug, status, published_at, created_at
    FROM posts
    ORDER BY COALESCE(published_at, created_at) DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

// Últimos usuarios
$recentUsers = $pdo->query("
    SELECT id, name, email, status, created_at
    FROM users
    ORDER BY created_at DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

// Últimos comentarios (muestra status)
$recentComments = $pdo->query("
    SELECT id, post_id, guest_name, guest_email, status, created_at
    FROM comments
    ORDER BY created_at DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

// Últimas consultas
$recentConsultas = $pdo->query("
    SELECT id, nombre, email, asunto, estado, created_at
    FROM consultas
    ORDER BY created_at DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Admin | Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../css/dashboard.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

</head>

<body>

<div class="d-flex">

  <!-- SIDEBAR -->
  <aside class="sidebar p-3">
    <div class="brand mb-4">
      <div class="logo">EGD</div>
      <div>
        <div class="fw-semibold">El Gran Destape</div>
        <div class="small text-secondary">Panel Admin</div>
      </div>
    </div>

    <nav>
      <a class="active" href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
      <a href="../admin/publicaciones.php"><i class="bi bi-file-earmark-text"></i> Publicaciones</a>
      <a href="../admin/categorias.php"><i class="bi bi-folder"></i> Categorías</a>
      <a href="#"><i class="bi bi-tags"></i> Etiquetas</a>
      <a href="../admin/comentarios.php"><i class="bi bi-chat-dots"></i> Comentarios</a>
      <a href="#"><i class="bi bi-people"></i> Usuarios</a>
      <a href="../index.php"><i class="bi bi-globe"></i> Ver sitio</a>
      <hr class="border-secondary">
      <a class="danger" href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</a>
    </nav>
  </aside>

  <!-- CONTENT -->
  <main class="flex-grow-1 content">

    <header class="topbar mb-4">
      <h1>Dashboard</h1>
      <p class="text-muted mb-0">
        Bienvenido, <?= h($userName) ?>. Datos en tiempo real.
      </p>
    </header>

    <!-- KPIs -->
    <div class="row g-4">

      <div class="col-xl-4 col-md-6">
        <div class="card kpi-card p-4">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="kpi-icon bg-indigo"><i class="bi bi-file-text"></i></div>
            <div>
              <div class="text-muted">Publicaciones</div>
              <div class="kpi-value"><?= (int)$publishedPosts ?></div>
            </div>
          </div>
          <div class="kpi-meta">
            Publicadas: <?= (int)$publishedPosts ?> ·
            Total: <?= (int)$totalPosts ?> ·
            Borrador/otros: <?= (int)$draftPosts ?>
          </div>
        </div>
      </div>

      <div class="col-xl-4 col-md-6">
        <div class="card kpi-card p-4">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="kpi-icon bg-emerald"><i class="bi bi-people"></i></div>
            <div>
              <div class="text-muted">Usuarios</div>
              <div class="kpi-value"><?= (int)$totalUsers ?></div>
            </div>
          </div>
          <div class="kpi-meta">
            Activos: <?= (int)$activeUsers ?> · Total: <?= (int)$totalUsers ?>
          </div>
        </div>
      </div>

      <div class="col-xl-4 col-md-6">
        <div class="card kpi-card p-4">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="kpi-icon bg-amber"><i class="bi bi-folder"></i></div>
            <div>
              <div class="text-muted">Categorías</div>
              <div class="kpi-value"><?= (int)$activeCategories ?></div>
            </div>
          </div>
          <div class="kpi-meta">
            Activas: <?= (int)$activeCategories ?> · Total: <?= (int)$totalCategories ?>
          </div>
        </div>
      </div>

      <div class="col-xl-6 col-md-6">
        <div class="card kpi-card p-4">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="kpi-icon bg-rose"><i class="bi bi-chat-left-text"></i></div>
            <div>
              <div class="text-muted">Comentarios</div>
              <div class="kpi-value"><?= (int)$totalComments ?></div>
            </div>
          </div>
          <div class="kpi-meta">
            Aprobados: <?= (int)$approvedComments ?> ·
            Pendientes: <?= (int)$pendingComments ?> ·
            Rechazados: <?= (int)$rejectedComments ?>
          </div>
        </div>
      </div>

      <div class="col-xl-6 col-md-6">
        <div class="card kpi-card p-4">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="kpi-icon bg-sky"><i class="bi bi-envelope"></i></div>
            <div>
              <div class="text-muted">Consultas</div>
              <div class="kpi-value"><?= (int)$totalConsultas ?></div>
            </div>
          </div>
          <div class="kpi-meta">
            Nuevas: <?= (int)$nuevasConsultas ?> ·
            Leídas: <?= (int)$leidasConsultas ?> ·
            Respondidas: <?= (int)$respConsultas ?>
          </div>
        </div>
      </div>

    </div>
  </main>
</div>

</body>
</html>
