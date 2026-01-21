<?php
declare(strict_types=1);

$page_title  = 'Contacto | El Gran Destape';
$active_page = 'contact';

require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/functions.php';

$pdo = db();

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$isLogged = !empty($_SESSION['user']);
$sessionName  = $isLogged ? (string)($_SESSION['user']['name'] ?? '') : '';
$sessionEmail = $isLogged ? (string)($_SESSION['user']['email'] ?? '') : '';
$sessionUserId = $isLogged ? (int)($_SESSION['user']['id'] ?? 0) : null;

$ok = '';
$err = '';

$nombre = $isLogged ? $sessionName : trim((string)($_POST['nombre'] ?? ''));
$email  = $isLogged ? $sessionEmail : trim((string)($_POST['email'] ?? ''));
$asunto = trim((string)($_POST['asunto'] ?? ''));
$mensaje = trim((string)($_POST['mensaje'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($isLogged) {
        $nombre = $sessionName;
        $email  = $sessionEmail;
    }

    if ($nombre === '' || $email === '' || $asunto === '' || $mensaje === '') {
        $err = 'Por favor completa todos los campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'El correo no es válido.';
    } elseif (mb_strlen($mensaje) < 10) {
        $err = 'El mensaje es muy corto. Escribe un poco más.';
    } else {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $ipBin = $ip ? @inet_pton($ip) : null;
            $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

            $stmt = $pdo->prepare("
                INSERT INTO consultas
                    (user_id, nombre, email, asunto, mensaje, ip_address, user_agent, estado)
                VALUES
                    (:uid, :nombre, :email, :asunto, :mensaje, :ip, :ua, 'nuevo')
            ");

            if ($sessionUserId === null) $stmt->bindValue(':uid', null, PDO::PARAM_NULL);
            else $stmt->bindValue(':uid', $sessionUserId, PDO::PARAM_INT);

            $stmt->bindValue(':nombre', $nombre, PDO::PARAM_STR);
            $stmt->bindValue(':email',  $email,  PDO::PARAM_STR);
            $stmt->bindValue(':asunto', $asunto, PDO::PARAM_STR);
            $stmt->bindValue(':mensaje',$mensaje,PDO::PARAM_STR);
            $stmt->bindValue(':ip',     $ipBin,  PDO::PARAM_LOB);
            $stmt->bindValue(':ua',     $ua,     PDO::PARAM_STR);

            $stmt->execute();
            $ok = '¡Tu consulta fue enviada! Te responderemos pronto.';
            $asunto = '';
            $mensaje = '';

        } catch (Throwable $e) {
            $err = 'No se pudo enviar tu consulta. Inténtalo nuevamente.';
        }
    }
}

require __DIR__ . '/inc/header.php';
?>

<div class="container-fluid">
  <div class="container">
    <nav class="breadcrumb bg-transparent m-0 p-0">
      <a class="breadcrumb-item" href="index.php">Inicio</a>
      <span class="breadcrumb-item active">Contacto</span>
    </nav>
  </div>
</div>

<div class="container-fluid py-3">
  <div class="container">

    <div class="bg-light py-2 px-4 mb-3">
      <h3 class="m-0">Contáctanos</h3>
    </div>

    <div class="row">
      <div class="col-md-5">
        <div class="bg-light mb-3" style="padding: 30px;">
          <h6 class="font-weight-bold">Estamos para ayudarte</h6>
          <p class="m-0 mb-3">
            Envíanos tu consulta, sugerencia o propuesta. Te responderemos a la brevedad.
          </p>

          <div class="d-flex align-items-center mb-3">
            <i class="fa fa-2x fa-map-marker-alt text-primary mr-3"></i>
            <div class="d-flex flex-column">
              <h6 class="font-weight-bold">Ubicación</h6>
              <p class="m-0">Lima, Perú</p>
            </div>
          </div>

          <div class="d-flex align-items-center mb-3">
            <i class="fa fa-2x fa-envelope-open text-primary mr-3"></i>
            <div class="d-flex flex-column">
              <h6 class="font-weight-bold">Correo</h6>
              <p class="m-0">contacto@elgrandestape.com</p>
            </div>
          </div>

          <div class="d-flex align-items-center">
            <i class="fas fa-2x fa-phone-alt text-primary mr-3"></i>
            <div class="d-flex flex-column">
              <h6 class="font-weight-bold">Teléfono</h6>
              <p class="m-0">+51 973 972 417</p>
            </div>
          </div>
        </div>
      </div>

      <!-- FORM -->
      <div class="col-md-7">
        <div class="bg-light mb-3" style="padding: 30px;">
          <h6 class="font-weight-bold mb-3">Formulario de contacto</h6>

          <?php if ($ok): ?>
            <div class="alert alert-success"><?= h($ok) ?></div>
          <?php endif; ?>

          <?php if ($err): ?>
            <div class="alert alert-danger"><?= h($err) ?></div>
          <?php endif; ?>

          <form method="post" action="contact.php" novalidate>

            <div class="form-row">
              <div class="col-md-6 mb-3">
                <label class="font-weight-bold" for="nombre">Nombre *</label>
                <input
                  type="text"
                  class="form-control p-4"
                  id="nombre"
                  name="nombre"
                  value="<?= h($nombre) ?>"
                  <?= $isLogged ? 'readonly' : '' ?>
                  placeholder="Tu nombre"
                  required
                >
                <?php if ($isLogged): ?>
                <?php endif; ?>
              </div>

              <div class="col-md-6 mb-3">
                <label class="font-weight-bold" for="email">Email *</label>
                <input
                  type="email"
                  class="form-control p-4"
                  id="email"
                  name="email"
                  value="<?= h($email) ?>"
                  <?= $isLogged ? 'readonly' : '' ?>
                  placeholder="tuemail@correo.com"
                  required
                >
              </div>
            </div>

            <div class="mb-3">
              <label class="font-weight-bold" for="asunto">Asunto *</label>
              <input
                type="text"
                class="form-control p-4"
                id="asunto"
                name="asunto"
                value="<?= h($asunto) ?>"
                placeholder="Ej: Consulta, sugerencia, soporte..."
                required
              >
            </div>

            <div class="mb-3">
              <label class="font-weight-bold" for="mensaje">Mensaje *</label>
              <textarea
                class="form-control"
                rows="6"
                id="mensaje"
                name="mensaje"
                placeholder="Escribe tu mensaje..."
                required
              ><?= h($mensaje) ?></textarea>
            </div>

            <button class="btn btn-primary font-weight-semi-bold px-4" style="height: 50px;" type="submit">
              Enviar consulta
            </button>

          </form>

        </div>
      </div>

    </div>

  </div>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
