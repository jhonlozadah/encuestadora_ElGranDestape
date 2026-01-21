<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../auth/auth.php';
require_admin();

$pdo = db();
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function slugify(string $text): string {
    $text = trim($text);
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('~[^\pL\d]+~u', '-', $text) ?? '';
    $text = trim($text, '-');
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
    $text = preg_replace('~[^-\w]+~', '', $text) ?? '';
    $text = preg_replace('~-+~', '-', $text) ?? '';
    return $text !== '' ? $text : 'post';
}

function unique_slug(PDO $pdo, string $baseSlug, ?int $excludeId = null): string {
    $slug = $baseSlug;
    $i = 2;
    while (true) {
        if ($excludeId) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE slug = :slug AND id <> :id");
            $stmt->execute(['slug' => $slug, 'id' => $excludeId]);
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE slug = :slug");
            $stmt->execute(['slug' => $slug]);
        }
        if ((int)$stmt->fetchColumn() === 0) return $slug;
        $slug = $baseSlug . '-' . $i;
        $i++;
    }
}

function flash_redirect(string $url, string $type, string $msg): void {
    header('Location: ' . $url . (str_contains($url, '?') ? '&' : '?') . "flash=$type&msg=" . urlencode($msg));
    exit;
}

$search   = trim((string)($_GET['q'] ?? ''));
$statusF  = trim((string)($_GET['status'] ?? ''));
$catF     = trim((string)($_GET['category'] ?? ''));
$featured = trim((string)($_GET['featured'] ?? ''));
$dateFrom = trim((string)($_GET['from'] ?? ''));
$dateTo   = trim((string)($_GET['to'] ?? ''));
$page     = max(1, (int)($_GET['page'] ?? 1));

$perPage  = 10;
$offset   = ($page - 1) * $perPage;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        $id            = (int)($_POST['id'] ?? 0);
        $title         = trim((string)($_POST['title'] ?? ''));
        $excerpt       = trim((string)($_POST['excerpt'] ?? ''));
        $content       = trim((string)($_POST['content'] ?? ''));
        $cover_image   = trim((string)($_POST['cover_image'] ?? '')); 
        $status        = (string)($_POST['status'] ?? 'draft');
        $is_featured   = isset($_POST['is_featured']) ? 1 : 0;
        $allow_comments= isset($_POST['allow_comments']) ? 1 : 0;
        $category_id   = (int)($_POST['category_id'] ?? 0);
        $published_at  = trim((string)($_POST['published_at'] ?? ''));

        if ($title === '' || $content === '') {
            flash_redirect('publicaciones.php', 'error', 'Título y contenido son obligatorios.');
        }

        if (!in_array($status, ['draft','published','archived'], true)) $status = 'draft';

        $authorId = (int)($_SESSION['user']['id'] ?? 0);
        if ($authorId <= 0) {
            flash_redirect('publicaciones.php', 'error', 'Sesión inválida. Vuelve a iniciar sesión.');
        }

        $publishedAtSql = null;
        if ($status === 'published') {
            if ($published_at === '') {
                $publishedAtSql = date('Y-m-d H:i:s');
            } else {
                $ts = strtotime($published_at);
                $publishedAtSql = $ts ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s');
            }
        }

        $baseSlug = slugify($title);

        try {
            if ($id > 0) {
                $slug = unique_slug($pdo, $baseSlug, $id);

                $stmt = $pdo->prepare("
                    UPDATE posts
                    SET
                        category_id = :cat,
                        title = :title,
                        slug = :slug,
                        excerpt = :excerpt,
                        content = :content,
                        cover_image = :cover,
                        status = :status,
                        is_featured = :feat,
                        allow_comments = :allowc,
                        published_at = :pubat
                    WHERE id = :id
                    LIMIT 1
                ");

                $stmt->bindValue(':id', $id, PDO::PARAM_INT);
                $stmt->bindValue(':cat', $category_id > 0 ? $category_id : null, $category_id > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
                $stmt->bindValue(':title', $title, PDO::PARAM_STR);
                $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
                $stmt->bindValue(':excerpt', $excerpt !== '' ? $excerpt : null, $excerpt !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
                $stmt->bindValue(':content', $content, PDO::PARAM_STR);
                $stmt->bindValue(':cover', $cover_image !== '' ? $cover_image : null, $cover_image !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
                $stmt->bindValue(':status', $status, PDO::PARAM_STR);
                $stmt->bindValue(':feat', $is_featured, PDO::PARAM_INT);
                $stmt->bindValue(':allowc', $allow_comments, PDO::PARAM_INT);
                $stmt->bindValue(':pubat', $publishedAtSql, $publishedAtSql !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
                $stmt->execute();

                flash_redirect('publicaciones.php', 'success', 'Publicación actualizada correctamente.');
            } else {
                $slug = unique_slug($pdo, $baseSlug, null);

                $stmt = $pdo->prepare("
                    INSERT INTO posts
                        (author_id, category_id, title, slug, excerpt, content, cover_image, status, is_featured, allow_comments, published_at)
                    VALUES
                        (:author, :cat, :title, :slug, :excerpt, :content, :cover, :status, :feat, :allowc, :pubat)
                ");

                $stmt->bindValue(':author', $authorId, PDO::PARAM_INT);
                $stmt->bindValue(':cat', $category_id > 0 ? $category_id : null, $category_id > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
                $stmt->bindValue(':title', $title, PDO::PARAM_STR);
                $stmt->bindValue(':slug', $slug, PDO::PARAM_STR);
                $stmt->bindValue(':excerpt', $excerpt !== '' ? $excerpt : null, $excerpt !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
                $stmt->bindValue(':content', $content, PDO::PARAM_STR);
                $stmt->bindValue(':cover', $cover_image !== '' ? $cover_image : null, $cover_image !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
                $stmt->bindValue(':status', $status, PDO::PARAM_STR);
                $stmt->bindValue(':feat', $is_featured, PDO::PARAM_INT);
                $stmt->bindValue(':allowc', $allow_comments, PDO::PARAM_INT);
                $stmt->bindValue(':pubat', $publishedAtSql, $publishedAtSql !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
                $stmt->execute();

                flash_redirect('publicaciones.php', 'success', 'Publicación creada correctamente.');
            }
        } catch (Throwable $e) {
            flash_redirect('publicaciones.php', 'error', 'Error al guardar. Revisa constraints (slug único, author_id, etc).');
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) flash_redirect('publicaciones.php', 'error', 'ID inválido.');

        try {
            $stmt = $pdo->prepare("DELETE FROM posts WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $id]);
            flash_redirect('publicaciones.php', 'success', 'Publicación eliminada.');
        } catch (Throwable $e) {
            flash_redirect('publicaciones.php', 'error', 'No se pudo eliminar. Puede estar relacionada a otras tablas.');
        }
    }
}
$categories = $pdo->query("
    SELECT id, name
    FROM categories
    WHERE is_active = 1
    ORDER BY sort_order ASC, name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(p.title LIKE :q OR p.slug LIKE :q OR p.excerpt LIKE :q)";
    $params['q'] = '%' . $search . '%';
}
if ($statusF !== '' && in_array($statusF, ['draft','published','archived'], true)) {
    $where[] = "p.status = :status";
    $params['status'] = $statusF;
}
if ($catF !== '' && ctype_digit($catF) && (int)$catF > 0) {
    $where[] = "p.category_id = :cat";
    $params['cat'] = (int)$catF;
}
if ($featured !== '' && ($featured === '1' || $featured === '0')) {
    $where[] = "p.is_featured = :feat";
    $params['feat'] = (int)$featured;
}
if ($dateFrom !== '') {
    $ts = strtotime($dateFrom . ' 00:00:00');
    if ($ts !== false) {
        $where[] = "COALESCE(p.published_at, p.created_at) >= :from";
        $params['from'] = date('Y-m-d H:i:s', $ts);
    }
}
if ($dateTo !== '') {
    $ts = strtotime($dateTo . ' 23:59:59');
    if ($ts !== false) {
        $where[] = "COALESCE(p.published_at, p.created_at) <= :to";
        $params['to'] = date('Y-m-d H:i:s', $ts);
    }
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM posts p $whereSql");
$stmt->execute($params);
$totalRows = (int)($stmt->fetchColumn() ?? 0);
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) { $page = $totalPages; $offset = ($page - 1) * $perPage; }

$sql = "
    SELECT
      p.id, p.title, p.slug, p.status, p.is_featured, p.allow_comments,
      p.cover_image, p.category_id,
      p.published_at, p.created_at, p.updated_at,
      c.name AS category_name,
      u.name AS author_name
    FROM posts p
    LEFT JOIN categories c ON c.id = p.category_id
    INNER JOIN users u ON u.id = p.author_id
    $whereSql
    ORDER BY COALESCE(p.published_at, p.created_at) DESC
    LIMIT :limit OFFSET :offset
";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$flashType = (string)($_GET['flash'] ?? '');
$flashMsg  = (string)($_GET['msg'] ?? '');

function build_url(array $extra = []): string {
    $base = $_GET;
    foreach ($extra as $k => $v) {
        if ($v === null || $v === '') unset($base[$k]);
        else $base[$k] = $v;
    }
    return 'publicaciones.php?' . http_build_query($base);
}

$userName = (string)($_SESSION['user']['name'] ?? 'Admin');

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin | Publicaciones</title>
  <link rel="stylesheet" href="../css/dashboard.css">
  <link rel="stylesheet" href="../css/publicaciones.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<div class="layout">
  <aside class="sidebar">
    <div class="brand">
      <div class="logo">EGD</div>
      <div>
        <div class="title">El Gran Destape</div>
        <div class="muted">Panel Admin</div>
      </div>
    </div>

    <nav class="menu">
      <a href="dashboard.php">Dashboard</a>
      <a class="active" href="publicaciones.php">Publicaciones</a>
      <a href="../admin/categorias.php">Categorías</a>
      <a href="#">Etiquetas</a>
      <a href="../admin/comentarios.php">Comentarios</a>
      <a href="#">Usuarios</a>
      <a href="../index.php">Ver sitio</a>
      <div class="sep"></div>
      <a class="danger" href="../auth/logout.php">Cerrar sesión</a>
    </nav>
  </aside>

  <main class="content">
    <div class="page-head">
      <div>
        <h1>Publicaciones</h1>
        <p>Administra tus publicaciones: crear, buscar, filtrar, editar y eliminar.</p>
      </div>
      <button class="btnx btnx-primary" type="button" id="btnOpenCreate">+ Crear publicación</button>
    </div>

    <section class="panel">
      <div class="toolbar">
        <form method="get" action="publicaciones.php" class="filters">
          <input type="text" name="q" placeholder="Buscar por título, slug o resumen..." value="<?= h($search) ?>">
          <select name="status">
            <option value="">Estado (todos)</option>
            <option value="draft" <?= $statusF==='draft'?'selected':''; ?>>Borrador</option>
            <option value="published" <?= $statusF==='published'?'selected':''; ?>>Publicado</option>
            <option value="archived" <?= $statusF==='archived'?'selected':''; ?>>Archivado</option>
          </select>

          <select name="category" id="f_category">
            <option value="">Categoría (todas)</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= ($catF !== '' && (int)$catF === (int)$c['id']) ? 'selected' : '' ?>>
                <?= h((string)$c['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <select name="featured">
            <option value="">Destacado (todos)</option>
            <option value="1" <?= $featured==='1'?'selected':''; ?>>Solo destacados</option>
            <option value="0" <?= $featured==='0'?'selected':''; ?>>No destacados</option>
          </select>

          <input type="date" name="from" value="<?= h($dateFrom) ?>">
          <input type="date" name="to" value="<?= h($dateTo) ?>">

          <button class="btnx btnx-primary" type="submit">Aplicar</button>
          <a class="btnx" href="publicaciones.php">Limpiar</a>
        </form>

        <div class="kpi">
          Total: <strong><?= (int)$totalRows ?></strong> · Página <strong><?= (int)$page ?></strong> de <strong><?= (int)$totalPages ?></strong>
        </div>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width:80px;">Img</th>
              <th>ID / Título</th>
              <th>Categoría</th>
              <th>Estado</th>
              <th>Fecha</th>
              <th style="width:210px;">Acciones</th>
            </tr>
          </thead>
          <tbody>
          <?php if (!$posts): ?>
            <tr>
              <td colspan="6">No hay publicaciones con estos filtros.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($posts as $p): ?>
              <?php
                $estado = (string)$p['status'];
                $pillClass = $estado === 'published' ? 'pill-ok' : ($estado === 'draft' ? 'pill-warn' : 'pill-bad');
                $fecha = (string)($p['published_at'] ?? $p['created_at'] ?? '');
                $img = trim((string)($p['cover_image'] ?? ''));
                if ($img === '') $img = '../img/news-100x100-1.jpg';
                $imgSrc = str_starts_with($img, 'http') ? $img : ('../' . ltrim($img, '/'));
              ?>
              <tr>
                <td>
                  <div class="thumb">
                    <img src="<?= h($imgSrc) ?>" alt="img">
                  </div>
                </td>
                <td>
                  <div class="titlecell"><?= h((string)$p['title']) ?></div>
                  <div class="subcell">#<?= (int)$p['id'] ?> · slug: <?= h((string)$p['slug']) ?> · autor: <?= h((string)$p['author_name']) ?></div>
                  <?php if ((int)$p['is_featured'] === 1): ?>
                    <div class="subcell"><span class="pill pill-ok">Destacado</span></div>
                  <?php endif; ?>
                </td>
                <td><?= h((string)($p['category_name'] ?? '—')) ?></td>
                <td><span class="pill <?= $pillClass ?>"><?= h($estado) ?></span></td>
                <td><?= h($fecha) ?></td>
                <td>
                  <div class="actions">
                    <button class="btnx" type="button" data-edit-id="<?= (int)$p['id'] ?>">Editar</button>

                    <form method="post" class="frmDelete" style="display:inline;">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                      <button class="btnx btnx-danger" type="submit">Eliminar</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>

      <?php if ($totalPages > 1): ?>
        <div class="pagination">
          <?php
            $prev = max(1, $page - 1);
            $next = min($totalPages, $page + 1);

            echo '<a href="'.h(build_url(['page' => $prev])).'">«</a>';

            $start = max(1, $page - 2);
            $end   = min($totalPages, $page + 2);

            if ($start > 1) {
              echo '<a href="'.h(build_url(['page'=>1])).'">1</a>';
              if ($start > 2) echo '<a href="#" onclick="return false;">…</a>';
            }

            for ($i = $start; $i <= $end; $i++) {
              $cls = ($i === $page) ? 'active' : '';
              echo '<a class="'.$cls.'" href="'.h(build_url(['page'=>$i])).'">'.$i.'</a>';
            }

            if ($end < $totalPages) {
              if ($end < $totalPages - 1) echo '<a href="#" onclick="return false;">…</a>';
              echo '<a href="'.h(build_url(['page'=>$totalPages])).'">'.$totalPages.'</a>';
            }

            echo '<a href="'.h(build_url(['page' => $next])).'">»</a>';
          ?>
        </div>
      <?php endif; ?>
    </section>
  </main>
</div>

<!-- Modal -->
<div class="modal-backdrop" id="modalBackdrop" aria-hidden="true">
  <div class="modal" role="dialog" aria-modal="true">
    <div class="modal-head">
      <div>
        <div class="modal-title" id="modalTitle">Crear publicación</div>
        <div class="help" id="modalSubtitle">Completa los datos. El slug se generará automáticamente.</div>
      </div>
      <button class="modal-close" type="button" id="btnCloseModal">Cerrar</button>
    </div>

    <form method="post" id="postForm">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" id="f_id" value="0">
      <input type="hidden" name="cover_image" id="f_cover_path" value="">

      <div class="form-grid">
        <div class="field">
          <label for="f_title">Título *</label>
          <input type="text" name="title" id="f_title" required>
        </div>

        <div class="field">
          <label for="f_category">Categoría</label>
          <select name="category_id" id="f_category">
            <option value="0">— Sin categoría —</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int)$c['id'] ?>"><?= h((string)$c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="f_status">Estado</label>
          <select name="status" id="f_status">
            <option value="draft">Borrador</option>
            <option value="published">Publicado</option>
            <option value="archived">Archivado</option>
          </select>
        </div>

        <div class="field">
          <label for="f_published">Fecha publicación</label>
          <input type="datetime-local" name="published_at" id="f_published">
          <div class="help">Si está “Publicado” y no pones fecha, se usará la fecha actual.</div>
        </div>

        <!-- Imagen -->
        <div class="field" style="grid-column: 1 / -1;">
          <label>Imagen de portada</label>
          <div class="img-uploader">
            <div class="img-preview" id="imgPreview">Sin imagen</div>
            <div class="img-meta">
              <div class="row-inline">
                <input type="file" id="f_cover_file" accept=".jpg,.jpeg,.png,.webp" />
                <button class="btnx btnx-primary" type="button" id="btnUploadImg">Subir imagen</button>
                <button class="btnx" type="button" id="btnClearImg">Quitar</button>
              </div>
              <div class="mini help">
                La imagen se guarda en <strong>/uploads/posts/</strong> y la ruta se guarda en la BD (posts.cover_image).
                <br>Formatos: JPG/PNG/WEBP. Máx 3MB.
              </div>
              <div class="help" id="imgPathHelp"></div>
            </div>
          </div>
        </div>

        <div class="field" style="grid-column: 1 / -1;">
          <label for="f_excerpt">Resumen</label>
          <textarea name="excerpt" id="f_excerpt" placeholder="Resumen corto (opcional)"></textarea>
        </div>

        <div class="field" style="grid-column: 1 / -1;">
          <label for="f_content">Contenido *</label>
          <textarea name="content" id="f_content" required placeholder="Contenido completo..."></textarea>
        </div>

        <div class="field" style="grid-column: 1 / -1;">
          <label>Opciones</label>
          <div class="row-inline">
            <label class="check">
              <input type="checkbox" name="is_featured" id="f_featured" value="1">
              <span>Destacado</span>
            </label>
            <label class="check">
              <input type="checkbox" name="allow_comments" id="f_allow" value="1" checked>
              <span>Permitir comentarios</span>
            </label>
          </div>
        </div>
      </div>

      <div class="modal-actions">
        <button class="btnx" type="button" id="btnCancel">Cancelar</button>
        <button class="btnx btnx-primary" type="submit" id="btnSave">Guardar</button>
      </div>
    </form>
  </div>
</div>

<script>
(function(){
  const type = <?= json_encode($flashType) ?>;
  const msg  = <?= json_encode($flashMsg) ?>;
  if (!type || !msg) return;
  const icon = (type === 'success') ? 'success' : (type === 'error' ? 'error' : 'info');
  Swal.fire({ icon, title: msg, timer: 2200, showConfirmButton: false });
})();

const backdrop = document.getElementById('modalBackdrop');
const btnOpen  = document.getElementById('btnOpenCreate');
const btnClose = document.getElementById('btnCloseModal');
const btnCancel= document.getElementById('btnCancel');
const titleEl  = document.getElementById('modalTitle');
const subEl    = document.getElementById('modalSubtitle');

const form = document.getElementById('postForm');
const f_id = document.getElementById('f_id');
const f_title = document.getElementById('f_title');
const f_category = document.getElementById('f_category');
const f_status = document.getElementById('f_status');
const f_published = document.getElementById('f_published');
const f_excerpt = document.getElementById('f_excerpt');
const f_content = document.getElementById('f_content');
const f_featured = document.getElementById('f_featured');
const f_allow = document.getElementById('f_allow');

const f_cover_path = document.getElementById('f_cover_path');
const f_cover_file = document.getElementById('f_cover_file');
const btnUploadImg = document.getElementById('btnUploadImg');
const btnClearImg  = document.getElementById('btnClearImg');
const imgPreview   = document.getElementById('imgPreview');
const imgPathHelp  = document.getElementById('imgPathHelp');

function openModal(mode){
  backdrop.style.display = 'flex';
  backdrop.setAttribute('aria-hidden', 'false');
  document.body.style.overflow = 'hidden';
  titleEl.textContent = (mode === 'edit') ? 'Editar publicación' : 'Crear publicación';
  subEl.textContent = (mode === 'edit')
    ? 'Edita los datos. El slug se regenera si cambias el título.'
    : 'Completa los datos. El slug se generará automáticamente.';
}
function closeModal(){
  backdrop.style.display = 'none';
  backdrop.setAttribute('aria-hidden', 'true');
  document.body.style.overflow = '';
}
function resetForm(){
  f_id.value = '0';
  f_title.value = '';
  f_category.value = '0';
  f_status.value = 'draft';
  f_published.value = '';
  f_excerpt.value = '';
  f_content.value = '';
  f_featured.checked = false;
  f_allow.checked = true;
  setImagePath('');
}

function setImagePath(path){
  f_cover_path.value = path || '';
  if (!path){
    imgPreview.innerHTML = 'Sin imagen';
    imgPathHelp.textContent = '';
  } else {
    const src = path.startsWith('http') ? path : ('../' + path.replace(/^\/+/, ''));
    imgPreview.innerHTML = '<img src="'+src+'" alt="preview">';
    imgPathHelp.innerHTML = 'Ruta guardada: <strong>' + path + '</strong>';
  }
}

btnOpen?.addEventListener('click', () => { resetForm(); openModal('create'); });
btnClose?.addEventListener('click', closeModal);
btnCancel?.addEventListener('click', closeModal);
backdrop?.addEventListener('click', (e) => { if (e.target === backdrop) closeModal(); });
window.addEventListener('keydown', (e) => { if (e.key === 'Escape' && backdrop.style.display === 'flex') closeModal(); });

f_cover_file?.addEventListener('change', async () => {
  const file = f_cover_file.files?.[0];
  if (!file) return;

  // Auto subir al elegir
  const fd = new FormData();
  fd.append('image', file);

  try{
    Swal.fire({ title:'Subiendo imagen...', allowOutsideClick:false, didOpen: () => Swal.showLoading() });

    const res = await fetch('post_upload.php', { method:'POST', body: fd });
    const data = await res.json();
    Swal.close();

    if (!data.ok){
      Swal.fire({ icon:'error', title: data.error || 'Error al subir imagen.' });
      return;
    }
    setImagePath(data.path);
    Swal.fire({ icon:'success', title:'Imagen cargada', timer:1200, showConfirmButton:false });
  }catch(e){
    Swal.close();
    Swal.fire({ icon:'error', title:'Error de red al subir.' });
  }
});

btnClearImg?.addEventListener('click', () => {
  f_cover_file.value = '';
  setImagePath('');
});

/* Editar: cargar post real con endpoint JSON */
document.querySelectorAll('[data-edit-id]').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.getAttribute('data-edit-id');
    if (!id) return;

    resetForm();
    openModal('edit');

    Swal.fire({ title:'Cargando...', allowOutsideClick:false, didOpen: () => Swal.showLoading() });

    try{
      const res = await fetch('post_get.php?id=' + encodeURIComponent(id));
      const data = await res.json();
      Swal.close();

      if (!data.ok){
        Swal.fire({ icon:'error', title: data.error || 'No se pudo cargar.' });
        closeModal();
        return;
      }

      const p = data.post;
      f_id.value = String(p.id);
      f_title.value = p.title || '';
      f_category.value = p.category_id ? String(p.category_id) : '0';
      f_status.value = p.status || 'draft';

      if (p.published_at){
        // "YYYY-MM-DD HH:MM:SS" => "YYYY-MM-DDTHH:MM"
        f_published.value = String(p.published_at).replace(' ', 'T').slice(0,16);
      } else {
        f_published.value = '';
      }

      f_excerpt.value = p.excerpt || '';
      f_content.value = p.content || '';
      f_featured.checked = Number(p.is_featured) === 1;
      f_allow.checked = Number(p.allow_comments) === 1;

      setImagePath(p.cover_image || '');

    }catch(err){
      Swal.close();
      Swal.fire({ icon:'error', title:'Error de red al cargar.' });
      closeModal();
    }
  });
});

/* Delete confirm */
document.querySelectorAll('.frmDelete').forEach(frm => {
  frm.addEventListener('submit', (e) => {
    e.preventDefault();
    Swal.fire({
      title: '¿Eliminar publicación?',
      text: 'Esta acción no se puede deshacer.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Sí, eliminar',
      cancelButtonText: 'Cancelar'
    }).then((r) => {
      if (r.isConfirmed) frm.submit();
    });
  });
});

/* Validación form */
form?.addEventListener('submit', (e) => {
  const t = f_title.value.trim();
  const c = f_content.value.trim();
  if (!t || !c){
    e.preventDefault();
    Swal.fire({ icon:'error', title:'Completa título y contenido.' });
    return;
  }
});
</script>

</body>
</html>
