<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../auth/auth.php';

require_login();

$pdo = db();
$uid = (int)($_SESSION['user']['id'] ?? 0);

$stmt = $pdo->prepare("
  SELECT id, name, email, status, created_at, updated_at
  FROM users
  WHERE id = :id
  LIMIT 1
");
$stmt->execute(['id' => $uid]);
$u = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$u) {
  header('Location: ../auth/logout.php');
  exit;
}

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$role   = (string)($_SESSION['user']['role'] ?? 'user');
$status = (string)($u['status'] ?? 'active');

$initials = 'U';
$name = trim((string)($u['name'] ?? 'Usuario'));
if ($name !== '') {
  $parts = preg_split('/\s+/', $name);
  $a = mb_substr((string)($parts[0] ?? 'U'), 0, 1);
  $b = mb_substr((string)($parts[1] ?? ''), 0, 1);
  $initials = mb_strtoupper($a . $b);
}

function fmt_date(?string $dt): string {
  if (!$dt) return '-';
  $ts = strtotime($dt);
  if ($ts === false) return '-';
  return date('d/m/Y H:i', $ts);
}

$created = fmt_date((string)($u['created_at'] ?? ''));
$updated = fmt_date((string)($u['updated_at'] ?? ''));

$isActive = ($status === 'active');
$roleLabel = strtoupper($role);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mi perfil | <?= h(APP_NAME ?? 'El Gran Destape') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./css/perfil.css">
</head>

<body>
  <div class="wrap">
    <div class="topbar">
      <div class="brand">
        <div class="dot"></div>
        <div>
          <h1><?= h(APP_NAME ?? 'El Gran Destape') ?></h1>
          <p>Área de usuario · Perfil</p>
        </div>
      </div>

      <div class="actions">
        <a class="btn" href="../index.php">← Ir al inicio</a>

        <?php if ($role === 'admin'): ?>
          <a class="btn btn-primary" href="../admin/dashboard.php">Panel Admin</a>
        <?php endif; ?>

        <a class="btn btn-danger" href="../auth/logout.php">Cerrar sesión</a>
      </div>
    </div>
    <div class="grid">
      <div class="card">
        <div class="hero">
          <div class="who">
            <div class="avatar"><?= h($initials) ?></div>
            <div style="min-width:0;">
              <h2><?= h((string)$u['name']) ?></h2>
              <div class="sub"><?= h((string)$u['email']) ?></div>
            </div>
          </div>

          <div class="chips">
            <span class="chip badge-role">ROL: <?= h($roleLabel) ?></span>
            <?php if ($isActive): ?>
              <span class="chip badge-success">ESTADO: ACTIVO</span>
            <?php else: ?>
              <span class="chip badge-danger">ESTADO: BLOQUEADO</span>
            <?php endif; ?>
          </div>
        </div>

        <div class="divider"></div>

        <div class="kpis">
          <div class="kpi">
            <div class="label">ID</div>
            <div class="value"><?= (int)$u['id'] ?></div>
          </div>

          <div class="kpi">
            <div class="label">Email</div>
            <div class="value"><?= h((string)$u['email']) ?></div>
          </div>

          <div class="kpi">
            <div class="label">Cuenta creada</div>
            <div class="value"><?= h($created) ?></div>
          </div>

          <div class="kpi">
            <div class="label">Última actualización</div>
            <div class="value"><?= h($updated) ?></div>
          </div>
        </div>

        <div class="divider"></div>

        <div class="muted">
          Este perfil es básico por ahora. Luego podemos agregar:
          <strong>editar datos</strong>, cambiar contraseña, avatar, preferencias y más.
        </div>
      </div>
      <div class="card">
        <h3 class="side-title">Acciones rápidas</h3>

        <div class="side-block">
          <a class="mini-link" href="../index.php">• Volver a la portada</a>
          <div class="hint">Ir a Inicio y ver noticias.</div>
        </div>

        <?php if ($role === 'admin'): ?>
          <div class="side-block">
            <a class="mini-link" href="../admin/dashboard.php">• Abrir panel de administrador</a>
            <div class="hint">Por ahora es solo diseño.</div>
          </div>
        <?php endif; ?>

        <div class="side-block">
          <a class="mini-link" href="../auth/logout.php">• Cerrar sesión</a>
          <div class="hint">Te redirige al login.</div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
