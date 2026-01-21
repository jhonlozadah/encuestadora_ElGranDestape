<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/db.php';

$pdo = db();

// Si ya está logueado, redirige
if (!empty($_SESSION['user'])) {
    $role = $_SESSION['user']['role'] ?? 'user';
    header('Location: ' . BASE_URL . ($role === 'admin' ? '/admin/dashboard.php' : '/user/profile.php'));
    exit;
}

$error = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $emailValue = $email;

    if ($email === '' || $password === '') {
        $error = 'Completa tu correo y contraseña.';
    } else {
        $stmt = $pdo->prepare("
            SELECT
                u.id,
                u.name,
                u.email,
                TRIM(u.password_hash) AS password_hash,
                u.status,
                COALESCE(
                    MAX(CASE WHEN r.name = 'admin' THEN 'admin' END),
                    MAX(CASE WHEN r.name = 'editor' THEN 'editor' END),
                    MAX(CASE WHEN r.name = 'user' THEN 'user' END),
                    'user'
                ) AS role
            FROM users u
            LEFT JOIN user_roles ur ON ur.user_id = u.id
            LEFT JOIN roles r ON r.id = ur.role_id
            WHERE u.email = :email
            GROUP BY u.id
            LIMIT 1
        ");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $error = 'Credenciales incorrectas.';
        } elseif (($user['status'] ?? '') !== 'active') {
            $error = 'Tu cuenta está bloqueada o inactiva.';
        } elseif (!password_verify($password, (string)$user['password_hash'])) {
            $error = 'Credenciales incorrectas.';
        } else {
            // ✅ Sesión
            $_SESSION['user'] = [
                'id'    => (int)$user['id'],
                'name'  => (string)$user['name'],
                'email' => (string)$user['email'],
                'role'  => (string)$user['role'],
            ];

            // ✅ Redirección
            if (($_SESSION['user']['role'] ?? 'user') === 'admin') {
                header('Location: ' . BASE_URL . '/admin/dashboard.php');
            } else {
                header('Location: ' . BASE_URL . '/user/profile.php');
            }
            exit;
        }
    }
}

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Iniciar sesión | <?= h(APP_NAME) ?></title>

  <link rel="stylesheet" href="<?= BASE_URL ?>/css/login.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>

<div class="auth-shell">
  <div class="auth-card">

    <div class="auth-brand">
      <div class="logo-dot"></div>
      <div>
        <h1><?= h(APP_NAME) ?></h1>
        <p>Accede a tu cuenta</p>
      </div>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= h($error) ?></div>
    <?php endif; ?>

    <form method="post" class="auth-form" novalidate>
      <label class="field">
        <span>Correo</span>
        <input type="email" name="email" value="<?= h($emailValue) ?>" placeholder="ejemplo@gmail.com" autocomplete="email" required>
      </label>

      <label class="field">
        <span>Contraseña</span>
        <div class="input-with-btn">
          <input id="password" type="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
          <button type="button" class="ghost-btn" data-toggle-pass="#password">Ver</button>
        </div>
      </label>

      <button class="primary-btn" type="submit">Ingresar</button>

      <div class="actions">
        <a class="link-btn" href="<?= BASE_URL ?>/index.php">← Volver al inicio</a>
        <a class="link-btn" href="<?= BASE_URL ?>/auth/register.php">Crear cuenta</a>
      </div>
    </form>

    <div class="auth-footnote">
      <small>¿Olvidaste tu contraseña? (lo agregamos luego)</small>
    </div>

  </div>
</div>

<script src="<?= BASE_URL ?>/js/auth.js"></script>
</body>
</html>
