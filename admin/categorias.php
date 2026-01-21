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
  return $text !== '' ? $text : 'categoria';
}

function unique_category_slug(PDO $pdo, string $baseSlug, ?int $excludeId = null): string {
  $slug = $baseSlug;
  $i = 2;
  while (true) {
    if ($excludeId) {
      $st = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE slug = :s AND id <> :id");
      $st->execute(['s' => $slug, 'id' => $excludeId]);
    } else {
      $st = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE slug = :s");
      $st->execute(['s' => $slug]);
    }
    if ((int)$st->fetchColumn() === 0) return $slug;
    $slug = $baseSlug . '-' . $i;
    $i++;
  }
}

function flash_redirect(string $url, string $type, string $msg): void {
  header('Location: ' . $url . (str_contains($url, '?') ? '&' : '?') . "flash=$type&msg=" . urlencode($msg));
  exit;
}

/* =========================
   Filtros
========================= */
$search   = trim((string)($_GET['q'] ?? ''));
$statusF  = (string)($_GET['status'] ?? '');       // '1' / '0' / ''
$parentF  = (string)($_GET['parent'] ?? '');       // id / '0' / ''
$dateFrom = trim((string)($_GET['from'] ?? ''));
$dateTo   = trim((string)($_GET['to'] ?? ''));

/* sort seguro (whitelist) */
$sort = (string)($_GET['sort'] ?? 'orden');        // orden | nombre | recientes
$allowedSort = ['orden', 'nombre', 'recientes'];
if (!in_array($sort, $allowedSort, true)) $sort = 'orden';

$page = max(1, (int)($_GET['page'] ?? 1));

$perPage = 10;
$offset  = ($page - 1) * $perPage;

/* =========================
   POST actions
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = (string)($_POST['action'] ?? '');

  if ($action === 'save') {
    $id          = (int)($_POST['id'] ?? 0);
    $name        = trim((string)($_POST['name'] ?? ''));
    $slugIn      = trim((string)($_POST['slug'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $sortOrder   = (int)($_POST['sort_order'] ?? 0);
    $isActive    = isset($_POST['is_active']) ? 1 : 0;

    $parentIdRaw = trim((string)($_POST['parent_id'] ?? ''));
    $parentId    = null;
    if ($parentIdRaw !== '' && ctype_digit($parentIdRaw)) {
      $pid = (int)$parentIdRaw;
      if ($pid > 0) $parentId = $pid;
    }

    if ($name === '') {
      flash_redirect('categorias.php', 'error', 'El nombre de la categoría es obligatorio.');
    }

    // slug: si no lo ponen, se genera. Si lo ponen, se normaliza.
    $base = ($slugIn !== '') ? slugify($slugIn) : slugify($name);

    try {
      if ($id > 0) {
        if ($parentId !== null && $parentId === $id) {
          flash_redirect('categorias.php', 'error', 'Una categoría no puede ser padre de sí misma.');
        }

        $slug = unique_category_slug($pdo, $base, $id);

        $st = $pdo->prepare("
          UPDATE categories
          SET
            parent_id   = :parent,
            name        = :name,
            slug        = :slug,
            description = :desc,
            sort_order  = :sort,
            is_active   = :active,
            updated_at  = NOW()
          WHERE id = :id
          LIMIT 1
        ");

        $st->bindValue(':id', $id, PDO::PARAM_INT);
        if ($parentId === null) $st->bindValue(':parent', null, PDO::PARAM_NULL);
        else $st->bindValue(':parent', $parentId, PDO::PARAM_INT);

        $st->bindValue(':name', $name, PDO::PARAM_STR);
        $st->bindValue(':slug', $slug, PDO::PARAM_STR);
        $st->bindValue(':desc', $description !== '' ? $description : null, $description !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $st->bindValue(':sort', $sortOrder, PDO::PARAM_INT);
        $st->bindValue(':active', $isActive, PDO::PARAM_INT);
        $st->execute();

        flash_redirect('categorias.php', 'success', 'Categoría actualizada.');
      } else {
        $slug = unique_category_slug($pdo, $base, null);

        $st = $pdo->prepare("
          INSERT INTO categories (parent_id, name, slug, description, sort_order, is_active, created_at, updated_at)
          VALUES (:parent, :name, :slug, :desc, :sort, :active, NOW(), NOW())
        ");

        if ($parentId === null) $st->bindValue(':parent', null, PDO::PARAM_NULL);
        else $st->bindValue(':parent', $parentId, PDO::PARAM_INT);

        $st->bindValue(':name', $name, PDO::PARAM_STR);
        $st->bindValue(':slug', $slug, PDO::PARAM_STR);
        $st->bindValue(':desc', $description !== '' ? $description : null, $description !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $st->bindValue(':sort', $sortOrder, PDO::PARAM_INT);
        $st->bindValue(':active', $isActive, PDO::PARAM_INT);
        $st->execute();

        flash_redirect('categorias.php', 'success', 'Categoría creada.');
      }
    } catch (Throwable $e) {
      flash_redirect('categorias.php', 'error', 'Error al guardar. Revisa slug único y estructura.');
    }
  }

  if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) flash_redirect('categorias.php', 'error', 'ID inválido.');

    try {
      // Evitar borrar si tiene posts asociados
      $st = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE category_id = :id");
      $st->execute(['id' => $id]);
      if ((int)$st->fetchColumn() > 0) {
        flash_redirect('categorias.php', 'error', 'No se puede eliminar: hay publicaciones asociadas.');
      }

      // Evitar borrar si tiene hijos
      $st = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE parent_id = :id");
      $st->execute(['id' => $id]);
      if ((int)$st->fetchColumn() > 0) {
        flash_redirect('categorias.php', 'error', 'No se puede eliminar: primero elimina o reasigna sus subcategorías.');
      }

      $st = $pdo->prepare("DELETE FROM categories WHERE id = :id LIMIT 1");
      $st->execute(['id' => $id]);

      flash_redirect('categorias.php', 'success', 'Categoría eliminada.');
    } catch (Throwable $e) {
      flash_redirect('categorias.php', 'error', 'No se pudo eliminar. Puede estar relacionada a otras tablas.');
    }
  }
}

/* =========================
   Select padres (para filtros y modal)
========================= */
$parents = $pdo->query("
  SELECT id, name
  FROM categories
  WHERE is_active = 1
  ORDER BY sort_order ASC, name ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   WHERE dinámico
========================= */
$where = [];
$params = [];

if ($search !== '') {
  $where[] = "(c.name LIKE :q1 OR c.slug LIKE :q2 OR c.description LIKE :q3)";
  $like = '%' . $search . '%';
  $params['q1'] = $like;
  $params['q2'] = $like;
  $params['q3'] = $like;
}


/* estado */
if ($statusF === '1' || $statusF === '0') {
  $where[] = "c.is_active = :active";
  $params['active'] = (int)$statusF;
}

/* padre */
if ($parentF !== '') {
  if ($parentF === '0') {
    $where[] = "c.parent_id IS NULL";
  } elseif (ctype_digit($parentF) && (int)$parentF > 0) {
    $where[] = "c.parent_id = :parent";
    $params['parent'] = (int)$parentF;
  }
}

/* fechas */
if ($dateFrom !== '') {
  $ts = strtotime($dateFrom . ' 00:00:00');
  if ($ts !== false) {
    $where[] = "COALESCE(c.created_at, c.updated_at) >= :from";
    $params['from'] = date('Y-m-d H:i:s', $ts);
  }
}
if ($dateTo !== '') {
  $ts = strtotime($dateTo . ' 23:59:59');
  if ($ts !== false) {
    $where[] = "COALESCE(c.created_at, c.updated_at) <= :to";
    $params['to'] = date('Y-m-d H:i:s', $ts);
  }
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

/* =========================
   ORDER BY seguro
========================= */
$orderBy = "c.sort_order ASC, c.name ASC";
if ($sort === 'nombre')   $orderBy = "c.name ASC";
if ($sort === 'recientes') $orderBy = "COALESCE(c.updated_at, c.created_at) DESC";

/* =========================
   Totales + paginación
========================= */
$st = $pdo->prepare("SELECT COUNT(*) FROM categories c $whereSql");
foreach ($params as $k => $v) {
  $st->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$st->execute();
$totalRows  = (int)($st->fetchColumn() ?? 0);
$totalPages = max(1, (int)ceil($totalRows / $perPage));

if ($page > $totalPages) {
  $page = $totalPages;
  $offset = ($page - 1) * $perPage;
}

/* =========================
   Lista (FIX HY093: bind + execute() sin array)
========================= */
$sql = "
  SELECT
    c.id, c.parent_id, c.name, c.slug, c.description, c.sort_order, c.is_active, c.created_at, c.updated_at,
    p.name AS parent_name,
    (SELECT COUNT(*) FROM posts x WHERE x.category_id = c.id) AS posts_count
  FROM categories c
  LEFT JOIN categories p ON p.id = c.parent_id
  $whereSql
  ORDER BY $orderBy
  LIMIT :lim OFFSET :off
";

$st = $pdo->prepare($sql);

/* bind filtros */
foreach ($params as $k => $v) {
  $st->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}

/* bind paginación */
$st->bindValue(':lim', (int)$perPage, PDO::PARAM_INT);
$st->bindValue(':off', (int)$offset, PDO::PARAM_INT);

/* ✅ execute sin array (evita HY093) */
$st->execute();

$cats = $st->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   Flash + helpers
========================= */
$flashType = (string)($_GET['flash'] ?? '');
$flashMsg  = (string)($_GET['msg'] ?? '');

function build_url(array $extra = []): string {
  $base = $_GET;
  foreach ($extra as $k => $v) {
    if ($v === null || $v === '') unset($base[$k]);
    else $base[$k] = $v;
  }
  return 'categorias.php?' . http_build_query($base);
}

$userName = (string)($_SESSION['user']['name'] ?? 'Admin');
?>

<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin | Categorías</title>
  <link rel="stylesheet" href="../css/categorias.css">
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
      <a href="publicaciones.php">Publicaciones</a>
      <a class="active" href="categorias.php">Categorías</a>
      <a href="comentarios.php">Comentarios</a>
      <a href="../index.php">Ver sitio</a>
      <div class="sep"></div>
      <a class="danger" href="../auth/logout.php">Cerrar sesión</a>
    </nav>
  </aside>

  <main class="content">
    <div class="page-head">
      <div>
        <h1>Categorías</h1>
        <p>Gestiona categorías: crear, editar, buscar, filtrar y eliminar.</p>
      </div>
      <button class="btnx btnx-primary" type="button" id="btnOpenCreate">+ Crear categoría</button>
    </div>

    <section class="panel">
      <div class="toolbar">
        <form method="get" action="categorias.php" class="filters">
          <input type="text" name="q" placeholder="Buscar por nombre, slug o descripción..." value="<?= h($search) ?>">

          <select name="status">
            <option value="">Estado (todos)</option>
            <option value="1" <?= $statusF==='1'?'selected':''; ?>>Activas</option>
            <option value="0" <?= $statusF==='0'?'selected':''; ?>>Inactivas</option>
          </select>

          <select name="parent">
            <option value="">Padre (todas)</option>
            <option value="0" <?= $parentF==='0'?'selected':''; ?>>Sin padre</option>
            <?php foreach ($parents as $p): ?>
              <option value="<?= (int)$p['id'] ?>" <?= ($parentF!=='' && ctype_digit($parentF) && (int)$parentF === (int)$p['id']) ? 'selected' : '' ?>>
                <?= h((string)$p['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <input type="date" name="from" value="<?= h($dateFrom) ?>">
          <input type="date" name="to" value="<?= h($dateTo) ?>">

          <select name="sort">
            <option value="orden" <?= $sort==='orden'?'selected':''; ?>>Orden (sort_order)</option>
            <option value="nombre" <?= $sort==='nombre'?'selected':''; ?>>Nombre A-Z</option>
            <option value="recientes" <?= $sort==='recientes'?'selected':''; ?>>Más recientes</option>
          </select>

          <button class="btnx btnx-primary" type="submit">Aplicar</button>
          <a class="btnx" href="categorias.php">Limpiar</a>
        </form>

        <div class="kpi">
          Total: <strong><?= (int)$totalRows ?></strong> · Página <strong><?= (int)$page ?></strong> de <strong><?= (int)$totalPages ?></strong>
        </div>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width:70px;">ID</th>
              <th>Nombre / Slug</th>
              <th>Padre</th>
              <th>Posts</th>
              <th>Orden</th>
              <th>Estado</th>
              <th style="width:210px;">Acciones</th>
            </tr>
          </thead>
          <tbody>
          <?php if (!$cats): ?>
            <tr><td colspan="7">No hay categorías con estos filtros.</td></tr>
          <?php else: ?>
            <?php foreach ($cats as $c): ?>
              <?php
                $isActive = (int)($c['is_active'] ?? 0) === 1;
                $pill = $isActive ? 'pill-ok' : 'pill-bad';
                $payload = [
                  'id' => (int)$c['id'],
                  'parent_id' => $c['parent_id'] !== null ? (int)$c['parent_id'] : 0,
                  'name' => (string)$c['name'],
                  'slug' => (string)$c['slug'],
                  'description' => (string)($c['description'] ?? ''),
                  'sort_order' => (int)($c['sort_order'] ?? 0),
                  'is_active' => $isActive ? 1 : 0,
                ];
              ?>
              <tr>
                <td>#<?= (int)$c['id'] ?></td>
                <td>
                  <div class="titlecell"><?= h((string)$c['name']) ?></div>
                  <div class="subcell">slug: <strong><?= h((string)$c['slug']) ?></strong></div>
                  <?php if (!empty($c['description'])): ?>
                    <div class="subcell"><?= h(mb_strimwidth((string)$c['description'], 0, 120, '...','UTF-8')) ?></div>
                  <?php endif; ?>
                </td>
                <td><?= $c['parent_name'] ? h((string)$c['parent_name']) : '—' ?></td>
                <td><?= (int)($c['posts_count'] ?? 0) ?></td>
                <td><?= (int)($c['sort_order'] ?? 0) ?></td>
                <td><span class="pill <?= $pill ?>"><?= $isActive ? 'Activa' : 'Inactiva' ?></span></td>
                <td>
                  <div class="actions">
                    <button class="btnx" type="button"
                      data-edit='<?= h(json_encode($payload, JSON_UNESCAPED_UNICODE)) ?>'>
                      Editar
                    </button>

                    <form method="post" class="frmDelete" style="display:inline;">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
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

            echo '<a href="'.h(build_url(['page'=>$prev])).'">«</a>';

            $start = max(1, $page - 2);
            $end   = min($totalPages, $page + 2);

            if ($start > 1) {
              echo '<a href="'.h(build_url(['page'=>1])).'">1</a>';
              if ($start > 2) echo '<a href="#" onclick="return false;">…</a>';
            }
            for ($i=$start; $i<=$end; $i++){
              $cls = ($i === $page) ? 'active' : '';
              echo '<a class="'.$cls.'" href="'.h(build_url(['page'=>$i])).'">'.$i.'</a>';
            }
            if ($end < $totalPages) {
              if ($end < $totalPages - 1) echo '<a href="#" onclick="return false;">…</a>';
              echo '<a href="'.h(build_url(['page'=>$totalPages])).'">'.$totalPages.'</a>';
            }

            echo '<a href="'.h(build_url(['page'=>$next])).'">»</a>';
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
        <div class="modal-title" id="modalTitle">Crear categoría</div>
        <div class="help" id="modalSubtitle">Completa los datos. El slug se puede generar automáticamente.</div>
      </div>
      <button class="modal-close" type="button" id="btnCloseModal">Cerrar</button>
    </div>

    <form method="post" id="catForm">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" id="f_id" value="0">

      <div class="form-grid">
        <div class="field">
          <label for="f_name">Nombre *</label>
          <input type="text" name="name" id="f_name" required>
        </div>

        <div class="field">
          <label for="f_slug">Slug (opcional)</label>
          <input type="text" name="slug" id="f_slug" placeholder="ej: entretenimiento">
          <div class="help">Si lo dejas vacío, se genera desde el nombre.</div>
        </div>

        <div class="field">
          <label for="f_parent">Categoría padre</label>
          <select name="parent_id" id="f_parent">
            <option value="">— Sin padre —</option>
            <?php foreach ($parents as $p): ?>
              <option value="<?= (int)$p['id'] ?>"><?= h((string)$p['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="f_sort">Orden</label>
          <input type="number" name="sort_order" id="f_sort" value="0" min="0">
          <div class="help">Menor número = aparece primero.</div>
        </div>

        <div class="field" style="grid-column: 1 / -1;">
          <label for="f_desc">Descripción (opcional)</label>
          <textarea name="description" id="f_desc" placeholder="Descripción corta..."></textarea>
        </div>

        <div class="field" style="grid-column: 1 / -1;">
          <label>Estado</label>
          <label class="check">
            <input type="checkbox" name="is_active" id="f_active" value="1" checked>
            <span>Activa</span>
          </label>
        </div>
      </div>

      <div class="modal-actions">
        <button class="btnx" type="button" id="btnCancel">Cancelar</button>
        <button class="btnx btnx-primary" type="submit">Guardar</button>
      </div>
    </form>
  </div>
</div>

<script>
/* Flash SweetAlert */
(function(){
  const type = <?= json_encode($flashType) ?>;
  const msg  = <?= json_encode($flashMsg) ?>;
  if (!type || !msg) return;
  const icon = (type === 'success') ? 'success' : (type === 'error' ? 'error' : 'info');
  Swal.fire({ icon, title: msg, timer: 2200, showConfirmButton: false });
})();

/* Modal control */
const backdrop = document.getElementById('modalBackdrop');
const btnOpen  = document.getElementById('btnOpenCreate');
const btnClose = document.getElementById('btnCloseModal');
const btnCancel= document.getElementById('btnCancel');

const titleEl  = document.getElementById('modalTitle');
const subEl    = document.getElementById('modalSubtitle');

const form     = document.getElementById('catForm');
const f_id     = document.getElementById('f_id');
const f_name   = document.getElementById('f_name');
const f_slug   = document.getElementById('f_slug');
const f_parent = document.getElementById('f_parent');
const f_sort   = document.getElementById('f_sort');
const f_desc   = document.getElementById('f_desc');
const f_active = document.getElementById('f_active');

function openModal(mode){
  backdrop.style.display = 'flex'; // OK
  backdrop.setAttribute('aria-hidden', 'false');
  document.body.style.overflow = 'hidden';
  titleEl.textContent = (mode === 'edit') ? 'Editar categoría' : 'Crear categoría';
  subEl.textContent = (mode === 'edit')
    ? 'Edita los datos. El slug debe ser único.'
    : 'Completa los datos. El slug se puede generar automáticamente.';
}

function closeModal(){
  backdrop.style.display = 'none'; // OK
  backdrop.setAttribute('aria-hidden', 'true');
  document.body.style.overflow = '';
  [...f_parent.options].forEach(opt => { opt.disabled = false; });
}

function resetForm(){
  f_id.value = '0';
  f_name.value = '';
  f_slug.value = '';
  f_parent.value = '';
  f_sort.value = '0';
  f_desc.value = '';
  f_active.checked = true;
}

btnOpen?.addEventListener('click', () => { resetForm(); openModal('create'); });
btnClose?.addEventListener('click', closeModal);
btnCancel?.addEventListener('click', closeModal);
backdrop?.addEventListener('click', (e) => { if (e.target === backdrop) closeModal(); });
window.addEventListener('keydown', (e) => { if (e.key === 'Escape' && backdrop.style.display === 'flex') closeModal(); });

document.querySelectorAll('[data-edit]').forEach(btn => {
  btn.addEventListener('click', () => {
    const raw = btn.getAttribute('data-edit');
    if (!raw) return;

    let data;
    try { data = JSON.parse(raw); } catch(e){ return; }

    resetForm();
    openModal('edit');

    f_id.value = String(data.id || 0);
    f_name.value = data.name || '';
    f_slug.value = data.slug || '';
    f_parent.value = (data.parent_id && Number(data.parent_id) > 0) ? String(data.parent_id) : '';
    f_sort.value = String(data.sort_order ?? 0);
    f_desc.value = data.description || '';
    f_active.checked = Number(data.is_active) === 1;

    [...f_parent.options].forEach(opt => { opt.disabled = (opt.value === String(data.id)); });
  });
});

/* Delete confirm */
document.querySelectorAll('.frmDelete').forEach(frm => {
  frm.addEventListener('submit', (e) => {
    e.preventDefault();
    Swal.fire({
      title: '¿Eliminar categoría?',
      text: 'No podrás recuperar esta categoría. Si tiene posts o subcategorías, se bloqueará.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Sí, eliminar',
      cancelButtonText: 'Cancelar'
    }).then((r) => {
      if (r.isConfirmed) frm.submit();
    });
  });
});

/* Validación mínima */
form?.addEventListener('submit', (e) => {
  const name = f_name.value.trim();
  if (!name){
    e.preventDefault();
    Swal.fire({ icon:'error', title:'El nombre es obligatorio.' });
  }
});
</script>

</body>
</html>
