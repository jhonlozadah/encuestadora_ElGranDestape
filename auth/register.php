<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/db.php';

$pdo = db();

if (!empty($_SESSION['user'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$errors = [];
$nameValue  = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim((string)($_POST['name'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $nameValue  = $name;
    $emailValue = $email;

    if ($name === '' || mb_strlen($name) < 2) {
        $errors[] = 'Ingresa tu nombre (mínimo 2 caracteres).';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Ingresa un correo válido.';
    }
    if ($password === '' || mb_strlen($password) < 6) {
        $errors[] = 'La contraseña debe tener mínimo 6 caracteres.';
    }
    if (!$errors) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            $errors[] = 'Ese correo ya está registrado. Inicia sesión.';
        }
    }

    if (!$errors) {
        $pdo->beginTransaction();
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, password_hash, status)
                VALUES (:name, :email, :hash, 'active')
            ");
            $stmt->execute([
                'name' => $name,
                'email' => $email,
                'hash' => $hash,
            ]);

            $userId = (int)$pdo->lastInsertId();

            $stmt = $pdo->prepare("SELECT id FROM roles WHERE name = 'user' LIMIT 1");
            $stmt->execute();
            $role = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$role) {
                throw new RuntimeException("No existe el rol 'user' en la tabla roles.");
            }
            $stmt = $pdo->prepare("
                INSERT INTO user_roles (user_id, role_id)
                VALUES (:uid, :rid)
            ");
            $stmt->execute([
                'uid' => $userId,
                'rid' => (int)$role['id'],
            ]);

            $pdo->commit();

            $_SESSION['user'] = [
                'id'    => $userId,
                'name'  => $name,
                'email' => $email,
                'role'  => 'user',
            ];

            header('Location: ' . BASE_URL . '/user/profile.php');
            exit;

        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'No se pudo registrar. Intenta de nuevo.';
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
  <title>Registro | <?= h(APP_NAME) ?></title>

  <link rel="stylesheet" href="<?= BASE_URL ?>/css/auth.css">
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
        <p>Crea tu cuenta</p>
      </div>
    </div>

    <?php if ($errors): ?>
      <div class="alert alert-error">
        <ul>
          <?php foreach ($errors as $er): ?>
            <li><?= h($er) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" class="auth-form" novalidate>
      <label class="field">
        <span>Nombre</span>
        <input type="text" name="name" value="<?= h($nameValue) ?>" placeholder="Tu nombre" autocomplete="name" required>
      </label>

      <label class="field">
        <span>Correo</span>
        <input type="email" name="email" value="<?= h($emailValue) ?>" placeholder="tuemail@correo.com" autocomplete="email" required>
      </label>

      <label class="field">
        <span>Contraseña</span>
        <div class="input-with-btn">
          <input id="reg_password" type="password" name="password" placeholder="Mínimo 6 caracteres" autocomplete="new-password" required>
          <button type="button" class="ghost-btn" data-toggle-pass="#reg_password">Ver</button>
        </div>
      </label>

      <button class="primary-btn" type="submit">Crear cuenta</button>

      <div class="actions">
        <a class="link-btn" href="<?= BASE_URL ?>/index.php">← Volver al inicio</a>
        <a class="link-btn" href="<?= BASE_URL ?>/auth/login.php">Ya tengo cuenta</a>
      </div>
    </form>

    <div class="auth-footnote">
      <small>Al registrarte, aceptas los términos (lo agregamos luego).</small>
    </div>

  </div>
</div>

<script src="<?= BASE_URL ?>/js/auth.js"></script>
</body>
</html>
