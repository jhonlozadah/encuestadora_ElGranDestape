<?php
declare(strict_types=1);

$page_title  = 'Noticia | El Gran Destape';
$active_page = 'single';

require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/functions.php';

$pdo = db();

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function cover_or_placeholder(?string $path, string $fallback): string {
    $path = trim((string)$path);
    return $path !== '' ? h($path) : $fallback;
}

function fecha_corta(?string $dt): string {
    if (!$dt) return '';
    $ts = strtotime($dt);
    if ($ts === false) return '';
    return date('d/m/Y', $ts);
}

function qs(array $base, array $extra = []): string {
    $params = array_merge($base, $extra);
    foreach ($params as $k => $v) {
        if ($v === '' || $v === null) unset($params[$k]);
    }
    return '?' . http_build_query($params);
}

$isLogged     = !empty($_SESSION['user']);
$sessionName  = $isLogged ? (string)($_SESSION['user']['name'] ?? '') : '';
$sessionEmail = $isLogged ? (string)($_SESSION['user']['email'] ?? '') : '';
$sessionUserId = $isLogged ? (int)($_SESSION['user']['id'] ?? 0) : null;

$slug = trim((string)($_GET['slug'] ?? ''));
$q    = trim((string)($_GET['q'] ?? ''));

$allCategories = $pdo->query("
    SELECT id, name, slug
    FROM categories
    WHERE is_active = 1
    ORDER BY sort_order ASC, name ASC
")->fetchAll();

$recentPosts = $pdo->query("
    SELECT p.id, p.title, p.slug, p.cover_image, p.published_at
    FROM posts p
    WHERE p.status = 'published'
      AND (p.published_at IS NULL OR p.published_at <= NOW())
      ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
    LIMIT 5
")->fetchAll();

$trending = $pdo->query("
    SELECT 
        p.id, p.title, p.slug, p.cover_image, p.published_at,
        COALESCE(v.views,0) AS views
    FROM posts p
    LEFT JOIN (
        SELECT post_id, COUNT(*) AS views
        FROM post_views
        GROUP BY post_id
    ) v ON v.post_id = p.id
    WHERE p.status = 'published'
      AND (p.published_at IS NULL OR p.published_at <= NOW())
      ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
    LIMIT 5
")->fetchAll();

$searchResults = [];
$searchTotal   = 0;

if ($q !== '') {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS total
        FROM posts p
        WHERE p.status = 'published'
          AND (p.published_at IS NULL OR p.published_at <= NOW())
          AND (
                p.title   LIKE :q
             OR p.excerpt LIKE :q
             OR p.content LIKE :q
          )
    ");
    $stmt->execute(['q' => '%' . $q . '%']);
    $searchTotal = (int)($stmt->fetch()['total'] ?? 0);

$stmt = $pdo->prepare("
      SELECT 
          p.id, p.title, p.slug, p.excerpt, p.content, p.cover_image,
          p.published_at, p.created_at, p.allow_comments,
          c.name AS category_name, c.slug AS category_slug
      FROM posts p
      LEFT JOIN categories c ON c.id = p.category_id
      WHERE p.status = 'published'
        AND (p.published_at IS NULL OR p.published_at <= NOW())
        AND (
              p.title   LIKE :q
          OR p.excerpt LIKE :q
          OR p.content LIKE :q
        )
      ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
      LIMIT 12
  ");
  $stmt->execute(['q' => '%' . $q . '%']);
  $searchResults = $stmt->fetchAll();
}

if ($slug === '' && $q !== '') {
    $page_title = 'Búsqueda | El Gran Destape';
    require __DIR__ . '/inc/header.php';
    ?>
    <div class="container-fluid py-3">
      <div class="container">
        <div class="row">
          <div class="col-lg-8">
            <div class="d-flex align-items-center justify-content-between bg-light py-2 px-4 mb-3">
              <h3 class="m-0">Resultados</h3>
            </div>

            <div class="bg-light p-3 mb-3">
              <p class="m-0">
                Resultados para: <strong><?= h($q) ?></strong>
                (<?= $searchTotal ?> encontrado<?= $searchTotal === 1 ? '' : 's' ?>)
                <a class="ml-2" href="single.php">Quitar filtro</a>
              </p>
            </div>

            <?php if (count($searchResults) === 0): ?>
              <div class="bg-light p-4">
                <h5 class="mb-2">Sin resultados</h5>
                <p class="m-0">Prueba con otro término.</p>
              </div>
            <?php else: ?>
              <div class="row">
                <?php foreach ($searchResults as $p): ?>
                  <div class="col-lg-6">
                    <div class="position-relative mb-3">
                      <img class="img-fluid w-100"
                           src="<?= cover_or_placeholder($p['cover_image'] ?? null, 'img/news-500x280-1.jpg') ?>"
                           style="object-fit: cover; height: 220px;">
                      <div class="overlay position-relative bg-light">
                        <div class="mb-2" style="font-size: 14px;">
                          <?php if (!empty($p['published_at'])): ?>
                            <span><?= h(fecha_corta((string)$p['published_at'])) ?></span>
                          <?php endif; ?>
                        </div>

                        <a class="h5 d-block mb-2" href="single.php?slug=<?= urlencode((string)$p['slug']) ?>">
                          <?= h((string)$p['title']) ?>
                        </a>

                        <?php if (!empty($p['excerpt'])): ?>
                          <p class="m-0"><?= h((string)$p['excerpt']) ?></p>
                        <?php else: ?>
                          <p class="m-0 text-muted">Sin resumen.</p>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="col-lg-4 pt-3 pt-lg-0">
            <div class="pb-3">
              <div class="bg-light py-2 px-4 mb-3">
                <h3 class="m-0">Buscar</h3>
              </div>
              <div class="bg-light p-3">
                <form method="get" action="single.php">
                  <div class="input-group">
                    <input type="text" class="form-control" name="q" value="<?= h($q) ?>" placeholder="Ej: Tecnología">
                    <div class="input-group-append">
                      <button class="input-group-text text-secondary" type="submit"><i class="fa fa-search"></i></button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
            <div class="pb-3">
              <div class="bg-light py-2 px-4 mb-3">
                <h3 class="m-0">Categorías</h3>
              </div>
              <div class="bg-light p-3">
                <div class="d-flex flex-wrap m-n1">
                  <?php foreach ($allCategories as $c): ?>
                    <a href="category.php?c=<?= urlencode((string)$c['slug']) ?>"
                       class="btn btn-sm btn-outline-secondary m-1">
                      <?= h((string)$c['name']) ?>
                    </a>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>

            <div class="pb-3">
              <div class="bg-light py-2 px-4 mb-3">
                <h3 class="m-0">Recientes</h3>
              </div>
              <?php foreach ($recentPosts as $rp): ?>
                <div class="d-flex mb-3">
                  <img src="<?= cover_or_placeholder($rp['cover_image'] ?? null, 'img/news-100x100-1.jpg') ?>"
                       style="width: 100px; height: 100px; object-fit: cover;">
                  <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                    <div class="mb-1" style="font-size: 13px;">
                      <?php if (!empty($rp['published_at'])): ?>
                        <span><?= h(fecha_corta((string)$rp['published_at'])) ?></span>
                      <?php endif; ?>
                    </div>
                    <a class="h6 m-0" href="single.php?slug=<?= urlencode((string)$rp['slug']) ?>">
                      <?= h((string)$rp['title']) ?>
                    </a>
                  </div>
                </div>
              <?php endforeach; ?>

              <div class="pb-3">
                <div class="bg-light py-2 px-4 mb-3">
                  <h3 class="m-0">Tendencias</h3>
                </div>
                <?php foreach ($trending as $t): ?>
                  <div class="d-flex mb-3">
                    <img src="<?= cover_or_placeholder($t['cover_image'] ?? null, 'img/news-100x100-1.jpg') ?>"
                         style="width: 100px; height: 100px; object-fit: cover;">
                    <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                      <div class="mb-1" style="font-size: 13px;">
                        <span class="text-secondary">Vistas: <?= (int)($t['views'] ?? 0) ?></span>
                        <?php if (!empty($t['published_at'])): ?>
                          <span class="px-1">/</span>
                          <span><?= h(fecha_corta((string)$t['published_at'])) ?></span>
                        <?php endif; ?>
                      </div>
                      <a class="h6 m-0" href="single.php?slug=<?= urlencode((string)$t['slug']) ?>">
                        <?= h((string)$t['title']) ?>
                      </a>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>
    <?php
    require __DIR__ . '/inc/footer.php';
    exit;
}

if ($slug === '') {
    http_response_code(404);
    $page_title = 'No se encontró la noticia | El Gran Destape';
    require __DIR__ . '/inc/header.php';
    ?>
    <div class="container-fluid py-3">
      <div class="container">
        <div class="bg-light p-4">
          <h3 class="mb-2">No se encontró la noticia</h3>
          <p class="m-0">Busca la noticia en la sección de categorías.</p>
        </div>
      </div>
    </div>
    <?php
    require __DIR__ . '/inc/footer.php';
    exit;
}

$stmt = $pdo->prepare("
    SELECT 
        p.id, p.title, p.slug, p.excerpt, p.content, p.cover_image,
        p.published_at, p.created_at, p.allow_comments,
        c.name AS category_name, c.slug AS category_slug
    FROM posts p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.slug = :slug
      AND p.status = 'published'
      AND (p.published_at IS NULL OR p.published_at <= NOW())
    LIMIT 1
");
$stmt->execute(['slug' => $slug]);
$post = $stmt->fetch();


if (!$post) {
    http_response_code(404);
    $page_title = 'No se encontró la noticia | El Gran Destape';
    require __DIR__ . '/inc/header.php';
    ?>
    <div class="container-fluid py-3">
      <div class="container">
        <div class="bg-light p-4">
          <h3 class="mb-2">No se encontró la noticia</h3>
          <p class="m-0">La noticia no existe, está en borrador o no está publicada.</p>
        </div>
      </div>
    </div>
    <?php
    require __DIR__ . '/inc/footer.php';
    exit;
}

$page_title = (string)$post['title'] . ' | El Gran Destape';
$flashOk = '';
$flashErr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postId     = (int)($_POST['post_id'] ?? 0);
    $parentId   = trim((string)($_POST['parent_id'] ?? ''));
    $content    = trim((string)($_POST['content'] ?? ''));

    $guestName  = $isLogged ? $sessionName  : trim((string)($_POST['guest_name'] ?? ''));
    $guestEmail = $isLogged ? $sessionEmail : trim((string)($_POST['guest_email'] ?? ''));

    $parentIdInt = null;
    if ($parentId !== '' && ctype_digit($parentId)) {
        $parentIdInt = (int)$parentId;
    }

    if ($postId !== (int)$post['id']) {
        $flashErr = 'Error: post inválido.';
    } elseif ($guestName === '' || $guestEmail === '' || $content === '') {
        $flashErr = 'Completa nombre, email y comentario.';
    } elseif (!filter_var($guestEmail, FILTER_VALIDATE_EMAIL)) {
        $flashErr = 'El email no es válido.';
    } else {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $ipBin = $ip ? @inet_pton($ip) : null;
            $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

            $stmt = $pdo->prepare("
                INSERT INTO comments
                    (post_id, parent_id, user_id, guest_name, guest_email, content, status, ip_address, user_agent)
                VALUES
                    (:pid, :parent, :uid, :gname, :gemail, :content, 'pending', :ip, :ua)
            ");

            $stmt->bindValue(':pid', (int)$post['id'], PDO::PARAM_INT);

            if ($parentIdInt === null) $stmt->bindValue(':parent', null, PDO::PARAM_NULL);
            else $stmt->bindValue(':parent', $parentIdInt, PDO::PARAM_INT);

            if ($sessionUserId === null) $stmt->bindValue(':uid', null, PDO::PARAM_NULL);
            else $stmt->bindValue(':uid', $sessionUserId, PDO::PARAM_INT);

            $stmt->bindValue(':gname', $guestName, PDO::PARAM_STR);
            $stmt->bindValue(':gemail', $guestEmail, PDO::PARAM_STR);
            $stmt->bindValue(':content', $content, PDO::PARAM_STR);
            $stmt->bindValue(':ip', $ipBin, PDO::PARAM_LOB);
            $stmt->bindValue(':ua', $ua, PDO::PARAM_STR);

            $stmt->execute();
            header('Location: single.php?slug=' . urlencode((string)$post['slug']) . '&sent=1');
            exit;
        } catch (Throwable $e) {
            $flashErr = 'No se pudo enviar el comentario. Intenta otra vez.';
        }
    }
}

if (isset($_GET['sent'])) {
    $flashOk = '¡Comentario enviado! Quedará visible cuando sea aprobado.';
}

try {
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ipBin = null;
    if ($ip) {
        $packed = @inet_pton($ip);
        if ($packed !== false) $ipBin = $packed;
    }
    $stmt = $pdo->prepare("INSERT INTO post_views (post_id, ip_address, user_id) VALUES (:pid, :ip, :uid)");
    $stmt->bindValue(':pid', (int)$post['id'], PDO::PARAM_INT);
    $stmt->bindValue(':ip', $ipBin, PDO::PARAM_LOB);
    if ($sessionUserId === null) $stmt->bindValue(':uid', null, PDO::PARAM_NULL);
    else $stmt->bindValue(':uid', $sessionUserId, PDO::PARAM_INT);
    $stmt->execute();
} catch (Throwable $e) {}

$stmt = $pdo->prepare("SELECT COUNT(*) AS views FROM post_views WHERE post_id = :pid");
$stmt->execute(['pid' => (int)$post['id']]);
$views = (int)($stmt->fetch()['views'] ?? 0);

$comments = [];
if ((int)$post['allow_comments'] === 1) {
    $stmt = $pdo->prepare("
        SELECT 
            id, post_id, parent_id, user_id, guest_name, guest_email,
            content, created_at
        FROM comments
        WHERE post_id = :pid
          AND status = 'approved'
        ORDER BY created_at ASC
    ");
    $stmt->execute(['pid' => (int)$post['id']]);
    $comments = $stmt->fetchAll();
}

$byParent = [];
foreach ($comments as $cm) {
    $parent = $cm['parent_id'] ?? null;
    $key = $parent === null ? 0 : (int)$parent;
    $byParent[$key][] = $cm;
}

function render_comments(array $byParent, int $parentId = 0, int $level = 0): void {
    if (empty($byParent[$parentId])) return;

    foreach ($byParent[$parentId] as $c) {
        $name = $c['guest_name'] ?: 'Invitado';
        $date = fecha_corta((string)$c['created_at']);
        ?>
        <div class="media mb-4" style="<?= $level > 0 ? 'margin-left:40px;' : '' ?>">
            <img src="img/user.jpg" alt="Usuario" class="img-fluid mr-3 mt-1" style="width:45px;">
            <div class="media-body">
                <h6 class="mb-1">
                    <a href="javascript:void(0)"><?= h((string)$name) ?></a>
                    <small><i><?= h($date) ?></i></small>
                </h6>
                <p class="mb-2"><?= nl2br(h((string)$c['content'])) ?></p>
                <button class="btn btn-sm btn-outline-secondary" type="button"
                        onclick="document.getElementById('parent_id').value='<?= (int)$c['id'] ?>'; document.getElementById('comentario').focus();">
                    Responder
                </button>

                <?php render_comments($byParent, (int)$c['id'], $level + 1); ?>
            </div>
        </div>
        <?php
    }
}

require __DIR__ . '/inc/header.php';
?>

<div class="container-fluid">
  <div class="container">
      <nav class="breadcrumb bg-transparent m-0 p-0">
      <a class="breadcrumb-item" href="index.php">Inicio</a>
        <?php if (!empty($post['category_slug']) && !empty($post['category_name'])): ?>
          <a class="breadcrumb-item" href="category.php?c=<?= h((string)$post['category_slug']) ?>">
            <?= h((string)$post['category_name']) ?>
          </a>
        <?php endif; ?>
        <span class="breadcrumb-item active"><?= h((string)$post['title']) ?></span>
    </nav>
  </div>
</div>

<div class="container-fluid py-3">
  <div class="container">
    <div class="row">
      <div class="col-lg-8">

        <?php if ($flashOk): ?>
          <div class="alert alert-success"><?= h($flashOk) ?></div>
        <?php endif; ?>
        <?php if ($flashErr): ?>
          <div class="alert alert-danger"><?= h($flashErr) ?></div>
        <?php endif; ?>

        <div class="position-relative mb-3">
          <img class="img-fluid w-100"
               src="<?= cover_or_placeholder($post['cover_image'] ?? null, 'img/news-700x435-2.jpg') ?>"
               style="object-fit: cover;">
          <div class="overlay position-relative bg-light">
            <div class="mb-3" style="font-size:14px;">
              <?php if (!empty($post['category_name'])): ?>
                <a href="category.php?c=<?= urlencode((string)$post['category_slug']) ?>">
                  <?= h((string)$post['category_name']) ?>
                </a>
                <span class="px-1">/</span>
              <?php endif; ?>
              <span><?= h(fecha_corta((string)($post['published_at'] ?? $post['created_at'] ?? ''))) ?></span>
              <span class="px-2">|</span>
              <span>Vistas: <?= (int)$views ?></span>
            </div>

            <h3 class="mb-3"><?= h((string)$post['title']) ?></h3>

            <?php if (!empty($post['excerpt'])): ?>
              <p class="text-muted"><?= nl2br(h((string)$post['excerpt'])) ?></p>
            <?php endif; ?>

            <div><?= (string)$post['content'] ?></div>
          </div>
        </div>
        <?php if ((int)$post['allow_comments'] === 1): ?>
          <div class="bg-light mb-3" style="padding: 30px;">
            <h3 class="mb-4">
              <?= count($comments) ?> Comentario<?= count($comments) === 1 ? '' : 's' ?>
            </h3>

            <?php if (count($comments) === 0): ?>
              <p class="m-0">Aún no hay comentarios. Sé el primero en comentar.</p>
            <?php else: ?>
              <?php render_comments($byParent, 0, 0); ?>
            <?php endif; ?>
          </div>
          <div class="bg-light mb-3" style="padding: 30px;">
            <h3 class="mb-4">Deja un comentario</h3>

            <form method="post" action="single.php<?= h(qs(['slug' => (string)$post['slug']], [])) ?>">
              <input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>">
              <input type="hidden" id="parent_id" name="parent_id" value="">

              <div class="form-group">
                <label for="nombre">Nombre *</label>
                <input
                  type="text"
                  class="form-control"
                  id="nombre"
                  name="guest_name"
                  value="<?= h($isLogged ? $sessionName : (string)($_POST['guest_name'] ?? '')) ?>"
                  <?= $isLogged ? 'readonly' : '' ?>
                  required
                >
                <?php if ($isLogged): ?>
                  <small class="text-muted">Usando tu perfil (no editable).</small>
                <?php endif; ?>
              </div>
              <div class="form-group">
                <label for="email">Email *</label>
                <input
                  type="email"
                  class="form-control"
                  id="email"
                  name="guest_email"
                  value="<?= h($isLogged ? $sessionEmail : (string)($_POST['guest_email'] ?? '')) ?>"
                  <?= $isLogged ? 'readonly' : '' ?>
                  required
                >
              </div>
              <div class="form-group">
                <label for="comentario">Comentario *</label>
                <textarea id="comentario" name="content" cols="30" rows="5" class="form-control" required><?= h((string)($_POST['content'] ?? '')) ?></textarea>
                <small class="text-muted">Tip: si presionaste “Responder”, tu comentario quedará como respuesta.</small>
              </div>
              <div class="form-group mb-0">
                <input type="submit" value="Enviar comentario" class="btn btn-primary font-weight-semi-bold py-2 px-3">
              </div>

            </form>
          </div>

        <?php else: ?>
          <div class="bg-light mb-3" style="padding: 30px;">
            <p class="m-0">Los comentarios están deshabilitados para esta publicación.</p>
          </div>
        <?php endif; ?>
      </div>
      <div class="col-lg-4 pt-3 pt-lg-0">
        <div class="pb-3">
          <div class="bg-light py-2 px-4 mb-3">
            <h3 class="m-0">Buscar</h3>
          </div>
          <div class="bg-light p-3">
            <form method="get" action="search.php">
              <div class="input-group" style="width: 100%;">
                <input type="text" class="form-control" name="q" value="" placeholder="Keyword">
                <div class="input-group-append">
                  <button class="input-group-text text-secondary" type="submit">
                    <i class="fa fa-search"></i>
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>

        <!-- Categorías -->
        <div class="pb-3">
          <div class="bg-light py-2 px-4 mb-3">
            <h3 class="m-0">Categorías</h3>
          </div>
          <div class="bg-light p-3">
            <?php if (count($allCategories) === 0): ?>
              <p class="m-0">Aún no has creado categorías.</p>
            <?php else: ?>
              <div class="d-flex flex-wrap m-n1">
                <?php foreach ($allCategories as $c): ?>
                  <a href="category.php?c=<?= urlencode((string)$c['slug']) ?>"
                     class="btn btn-sm btn-outline-secondary m-1">
                    <?= h((string)$c['name']) ?>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
        <div class="pb-3">
          <div class="bg-light py-2 px-4 mb-3">
            <h3 class="m-0">Recientes</h3>
          </div>

          <?php if (count($recentPosts) === 0): ?>
            <div class="bg-light p-3"><p class="m-0">Aún no hay publicaciones recientes.</p></div>
          <?php else: ?>
            <?php foreach ($recentPosts as $rp): ?>
              <div class="d-flex mb-3">
                <img src="<?= cover_or_placeholder($rp['cover_image'] ?? null, 'img/news-100x100-1.jpg') ?>"
                     style="width: 100px; height: 100px; object-fit: cover;">
                <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                  <div class="mb-1" style="font-size: 13px;">
                    <?php if (!empty($rp['published_at'])): ?>
                      <span><?= h(fecha_corta((string)$rp['published_at'])) ?></span>
                    <?php endif; ?>
                  </div>
                  <a class="h6 m-0" href="single.php?slug=<?= urlencode((string)$rp['slug']) ?>">
                    <?= h((string)$rp['title']) ?>
                  </a>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <!-- Tendencias -->
        <div class="pb-3">
          <div class="bg-light py-2 px-4 mb-3">
            <h3 class="m-0">Tendencias</h3>
          </div>

          <?php if (count($trending) === 0): ?>
            <div class="bg-light p-3"><p class="m-0">Aún no hay tendencias.</p></div>
          <?php else: ?>
            <?php foreach ($trending as $t): ?>
              <div class="d-flex mb-3">
                <img src="<?= cover_or_placeholder($t['cover_image'] ?? null, 'img/news-100x100-1.jpg') ?>"
                     style="width: 100px; height: 100px; object-fit: cover;">
                <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                  <div class="mb-1" style="font-size: 13px;">
                    <span class="text-secondary">Vistas: <?= (int)($t['views'] ?? 0) ?></span>
                    <?php if (!empty($t['published_at'])): ?>
                      <span class="px-1">/</span>
                      <span class="text-secondary"><?= h(fecha_corta((string)$t['published_at'])) ?></span>
                    <?php endif; ?>
                  </div>
                  <a class="h6 m-0" href="single.php?slug=<?= urlencode((string)$t['slug']) ?>">
                    <?= h((string)$t['title']) ?>
                  </a>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
