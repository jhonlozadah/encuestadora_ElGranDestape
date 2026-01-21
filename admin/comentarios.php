<?php
declare(strict_types=1);

require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../auth/auth.php';
require_admin();

$pdo = db();

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function flash_redirect(string $url, string $type, string $msg): void {
  header('Location: ' . $url . (str_contains($url, '?') ? '&' : '?') . "flash=$type&msg=" . urlencode($msg));
  exit;
}

$search   = trim((string)($_GET['q'] ?? ''));
$statusF  = trim((string)($_GET['status'] ?? ''));
$postF    = trim((string)($_GET['post_id'] ?? ''));
$typeF    = trim((string)($_GET['type'] ?? '')); // guest|user
$dateFrom = trim((string)($_GET['from'] ?? ''));
$dateTo   = trim((string)($_GET['to'] ?? ''));
$page     = max(1, (int)($_GET['page'] ?? 1));

$perPage = 10;
$offset  = ($page - 1) * $perPage;

/* -------------------------
   Acciones POST (CRUD)
------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = (string)($_POST['action'] ?? '');

  if ($action === 'save') {
    $id      = (int)($_POST['id'] ?? 0);
    $content = trim((string)($_POST['content'] ?? ''));
    $status  = (string)($_POST['status'] ?? 'pending');

    if ($id <= 0) flash_redirect('comentarios.php', 'error', 'ID inválido.');
    if ($content === '') flash_redirect('comentarios.php', 'error', 'El comentario no puede estar vacío.');
    if (!in_array($status, ['pending','approved','spam','hidden'], true)) $status = 'pending';

    try {
      $st = $pdo->prepare("
        UPDATE comments
        SET content = :content, status = :status
        WHERE id = :id
        LIMIT 1
      ");
      $st->execute([
        'content' => $content,
        'status'  => $status,
        'id'      => $id,
      ]);

      flash_redirect('comentarios.php', 'success', 'Comentario actualizado.');
    } catch (Throwable $e) {
      flash_redirect('comentarios.php', 'error', 'No se pudo actualizar el comentario.');
    }
  }

  if ($action === 'set_status') {
    $id     = (int)($_POST['id'] ?? 0);
    $status = (string)($_POST['status'] ?? '');

    if ($id <= 0) flash_redirect('comentarios.php', 'error', 'ID inválido.');
    if (!in_array($status, ['pending','approved','spam','hidden'], true)) {
      flash_redirect('comentarios.php', 'error', 'Estado inválido.');
    }

    try {
      $st = $pdo->prepare("UPDATE comments SET status = :s WHERE id = :id LIMIT 1");
      $st->execute(['s' => $status, 'id' => $id]);

      $msg = match($status) {
        'approved' => 'Comentario aprobado. Ya puede mostrarse en la publicación.',
        'hidden'   => 'Comentario oculto.',
        'spam'     => 'Comentario marcado como spam.',
        default    => 'Comentario marcado como pendiente.',
      };
      flash_redirect('comentarios.php', 'success', $msg);
    } catch (Throwable $e) {
      flash_redirect('comentarios.php', 'error', 'No se pudo cambiar el estado.');
    }
  }

  if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) flash_redirect('comentarios.php', 'error', 'ID inválido.');

    try {
      $st = $pdo->prepare("DELETE FROM comments WHERE id = :id LIMIT 1");
      $st->execute(['id' => $id]);
      flash_redirect('comentarios.php', 'success', 'Comentario eliminado.');
    } catch (Throwable $e) {
      flash_redirect('comentarios.php', 'error', 'No se pudo eliminar el comentario.');
    }
  }
}

/* -------------------------
   Para filtro: posts recientes
------------------------- */
$postsFilter = $pdo->query("
  SELECT id, title
  FROM posts
  ORDER BY COALESCE(published_at, created_at) DESC, id DESC
  LIMIT 200
")->fetchAll(PDO::FETCH_ASSOC);

/* -------------------------
   WHERE dinámico
------------------------- */
$where = [];
$params = [];

if ($search !== '') {
  $where[] = "(
      cm.content LIKE :q
      OR p.title LIKE :q
      OR cm.guest_name LIKE :q
      OR cm.guest_email LIKE :q
      OR u.name LIKE :q
      OR u.email LIKE :q
  )";
  $params['q'] = '%' . $search . '%';
}

if ($statusF !== '' && in_array($statusF, ['pending','approved','spam','hidden'], true)) {
  $where[] = "cm.status = :status";
  $params['status'] = $statusF;
}

if ($postF !== '' && ctype_digit($postF) && (int)$postF > 0) {
  $where[] = "cm.post_id = :pid";
  $params['pid'] = (int)$postF;
}

if ($typeF === 'guest') {
  $where[] = "cm.user_id IS NULL";
} elseif ($typeF === 'user') {
  $where[] = "cm.user_id IS NOT NULL";
}

if ($dateFrom !== '') {
  $ts = strtotime($dateFrom . ' 00:00:00');
  if ($ts !== false) {
    $where[] = "cm.created_at >= :from";
    $params['from'] = date('Y-m-d H:i:s', $ts);
  }
}
if ($dateTo !== '') {
  $ts = strtotime($dateTo . ' 23:59:59');
  if ($ts !== false) {
    $where[] = "cm.created_at <= :to";
    $params['to'] = date('Y-m-d H:i:s', $ts);
  }
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

/* -------------------------
   Total + paginación
------------------------- */
$st = $pdo->prepare("
  SELECT COUNT(*) 
  FROM comments cm
  INNER JOIN posts p ON p.id = cm.post_id
  LEFT JOIN users u ON u.id = cm.user_id
  $whereSql
");
$st->execute($params);
$totalRows = (int)($st->fetchColumn() ?? 0);

$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) { $page = $totalPages; $offset = ($page - 1) * $perPage; }

/* -------------------------
   Lista
------------------------- */
$sql = "
  SELECT
    cm.id, cm.post_id, cm.parent_id, cm.user_id,
    cm.guest_name, cm.guest_email,
    cm.content, cm.status, cm.created_at,
    p.title AS post_title, p.slug AS post_slug,
    u.name AS user_name, u.email AS user_email
  FROM comments cm
  INNER JOIN posts p ON p.id = cm.post_id
  LEFT JOIN users u ON u.id = cm.user_id
  $whereSql
  ORDER BY cm.created_at ASC, cm.id ASC
  LIMIT :lim OFFSET :off
";

$st = $pdo->prepare($sql);
foreach ($params as $k => $v) {
  $st->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$st->bindValue(':lim', $perPage, PDO::PARAM_INT);
$st->bindValue(':off', $offset, PDO::PARAM_INT);
$st->execute();
$comments = $st->fetchAll(PDO::FETCH_ASSOC);

$flashType = (string)($_GET['flash'] ?? '');
$flashMsg  = (string)($_GET['msg'] ?? '');

function build_url(array $extra = []): string {
  $base = $_GET;
  foreach ($extra as $k => $v) {
    if ($v === null || $v === '') unset($base[$k]);
    else $base[$k] = $v;
  }
  return 'comentarios.php?' . http_build_query($base);
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin | Comentarios</title>
  <link rel="stylesheet" href="../css/comentarios.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
/* mini estilos dropdown */
.drop { position: relative; display:inline-block; }
.dropmenu{
  display:none; position:absolute; right:0; top:110%;
  background:#fff; border:1px solid rgba(0,0,0,.12);
  min-width: 160px; border-radius:10px; overflow:hidden;
  box-shadow: 0 10px 26px rgba(0,0,0,.12);
  z-index: 20;
}
.dropmenu form { margin:0; }
.dropmenu button{
  width:100%; text-align:left; padding:10px 12px; border:0; background:#fff; cursor:pointer;
}
.dropmenu button:hover{ background:#f3f4f6; }
.dropmenu .sep{ height:1px; background:rgba(0,0,0,.08); }
.dropmenu .danger{ color:#b00020; }
</style>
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
        <a href="../admin/categorias.php">Categorías</a>
      <a href="#">Etiquetas</a>
      <a class="active" href="comentarios.php">Comentarios</a>
      <a href="#">Usuarios</a>
      <a href="../index.php">Ver sitio</a>
      <div class="sep"></div>
      <a class="danger" href="../auth/logout.php">Cerrar sesión</a>
    </nav>
  </aside>

  <main class="content">
    <div class="page-head">
      <div>
        <h1>Comentarios</h1>
        <p>Aprueba, oculta, edita o elimina comentarios. Solo los <strong>approved</strong> se ven en el sitio.</p>
      </div>
      <button class="btnx btnx-primary" type="button" id="btnOpenCreate" style="display:none;">+ Crear</button>
    </div>

    <section class="panel">
      <div class="toolbar">
        <form method="get" action="comentarios.php" class="filters">
          <input type="text" name="q" placeholder="Buscar por post, autor, email o contenido..." value="<?= h($search) ?>">

          <select name="status">
            <option value="">Estado (todos)</option>
            <option value="pending"  <?= $statusF==='pending'?'selected':''; ?>>Pendiente</option>
            <option value="approved" <?= $statusF==='approved'?'selected':''; ?>>Aprobado</option>
            <option value="hidden"   <?= $statusF==='hidden'?'selected':''; ?>>Oculto</option>
            <option value="spam"     <?= $statusF==='spam'?'selected':''; ?>>Spam</option>
          </select>

          <select name="post_id">
            <option value="">Post (todos)</option>
            <?php foreach ($postsFilter as $p): ?>
              <option value="<?= (int)$p['id'] ?>" <?= ($postF !== '' && (int)$postF === (int)$p['id'])?'selected':''; ?>>
                #<?= (int)$p['id'] ?> · <?= h((string)$p['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>

          <select name="type">
            <option value="">Tipo (todos)</option>
            <option value="guest" <?= $typeF==='guest'?'selected':''; ?>>Invitado</option>
            <option value="user"  <?= $typeF==='user'?'selected':''; ?>>Usuario</option>
          </select>

          <input type="date" name="from" value="<?= h($dateFrom) ?>">
          <input type="date" name="to" value="<?= h($dateTo) ?>">

          <button class="btnx btnx-primary" type="submit">Aplicar</button>
          <a class="btnx" href="comentarios.php">Limpiar</a>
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
              <th>Comentario</th>
              <th>Post</th>
              <th>Autor</th>
              <th>Estado</th>
              <th style="width:240px;">Acciones</th>
            </tr>
          </thead>
          <tbody>
          <?php if (!$comments): ?>
            <tr><td colspan="6">No hay comentarios con estos filtros.</td></tr>
          <?php else: ?>
            <?php foreach ($comments as $c): ?>
              <?php
                $stt = (string)$c['status'];
                $pillClass = match($stt) {
                  'approved' => 'pill-ok',
                  'pending'  => 'pill-warn',
                  'hidden'   => 'pill-bad',
                  'spam'     => 'pill-bad',
                  default    => 'pill-warn',
                };

                $authorLabel = '';
                if (!empty($c['user_id'])) {
                  $authorLabel = trim((string)($c['user_name'] ?? 'Usuario')) . ' · ' . trim((string)($c['user_email'] ?? ''));
                } else {
                  $authorLabel = trim((string)($c['guest_name'] ?? 'Invitado')) . ' · ' . trim((string)($c['guest_email'] ?? ''));
                }

                $contentShort = trim((string)$c['content']);
                if (mb_strlen($contentShort) > 160) $contentShort = mb_substr($contentShort, 0, 160) . '…';
              ?>
              <tr>
                <td>#<?= (int)$c['id'] ?></td>

                <td>
                  <div class="titlecell"><?= h($contentShort) ?></div>
                  <div class="subcell">
                    <?= h((string)$c['created_at']) ?>
                    <?php if (!empty($c['parent_id'])): ?>
                      · responde a #<?= (int)$c['parent_id'] ?>
                    <?php endif; ?>
                  </div>
                </td>

                <td>
                  <div class="titlecell"><?= h((string)$c['post_title']) ?></div>
                  <div class="subcell">post #<?= (int)$c['post_id'] ?> · slug: <?= h((string)$c['post_slug']) ?></div>
                </td>

                <td>
                  <div class="titlecell"><?= h($authorLabel) ?></div>
                  <div class="subcell"><?= empty($c['user_id']) ? 'Invitado' : 'Usuario' ?></div>
                </td>

                <td><span class="pill <?= $pillClass ?>"><?= h($stt) ?></span></td>

                <td>
                  <div class="actions">
                    <button class="btnx" type="button" data-edit-id="<?= (int)$c['id'] ?>">Editar</button>

                    <form method="post" class="frmStatus" style="display:inline;">
                      <input type="hidden" name="action" value="set_status">
                      <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                      <input type="hidden" name="status" value="approved">
                      <button class="btnx btnx-primary" type="submit">Aprobar</button>
                    </form>

                    <div class="drop">
                      <button class="btnx" type="button" data-more>Más ▾</button>
                      <div class="dropmenu">
                        <form method="post" class="frmStatus">
                          <input type="hidden" name="action" value="set_status">
                          <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                          <input type="hidden" name="status" value="pending">
                          <button type="submit">Pendiente</button>
                        </form>
                        <form method="post" class="frmStatus">
                          <input type="hidden" name="action" value="set_status">
                          <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                          <input type="hidden" name="status" value="hidden">
                          <button type="submit">Ocultar</button>
                        </form>
                        <form method="post" class="frmStatus">
                          <input type="hidden" name="action" value="set_status">
                          <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                          <input type="hidden" name="status" value="spam">
                          <button type="submit">Marcar spam</button>
                        </form>
                        <div class="sep"></div>
                        <form method="post" class="frmDelete">
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                          <button type="submit" class="danger">Eliminar</button>
                        </form>
                      </div>
                    </div>

                    <a class="btnx" href="../single.php?slug=<?= urlencode((string)$c['post_slug']) ?>" target="_blank">Ver post</a>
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

<!-- Modal editar -->
<div class="modal-backdrop" id="modalBackdrop" aria-hidden="true">
  <div class="modal" role="dialog" aria-modal="true">
    <div class="modal-head">
      <div>
        <div class="modal-title" id="modalTitle">Editar comentario</div>
        <div class="help" id="modalSubtitle">Cambia el texto y/o estado.</div>
      </div>
      <button class="modal-close" type="button" id="btnCloseModal">Cerrar</button>
    </div>

    <form method="post" id="commentForm">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" id="f_id" value="0">

      <div class="form-grid">
        <div class="field" style="grid-column: 1 / -1;">
          <label for="f_content">Comentario *</label>
          <textarea name="content" id="f_content" required style="min-height:140px;"></textarea>
        </div>

        <div class="field">
          <label for="f_status">Estado</label>
          <select name="status" id="f_status">
            <option value="pending">Pendiente</option>
            <option value="approved">Aprobado</option>
            <option value="hidden">Oculto</option>
            <option value="spam">Spam</option>
          </select>
        </div>

        <div class="field">
          <label>Info</label>
          <div class="help" id="f_info">—</div>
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
(function(){
  const type = <?= json_encode($flashType) ?>;
  const msg  = <?= json_encode($flashMsg) ?>;
  if (!type || !msg) return;
  const icon = (type === 'success') ? 'success' : (type === 'error' ? 'error' : 'info');
  Swal.fire({ icon, title: msg, timer: 2200, showConfirmButton: false });
})();

// dropdown simple (sin librerías)
document.querySelectorAll('.drop [data-more]').forEach(btn => {
  btn.addEventListener('click', () => {
    const menu = btn.parentElement.querySelector('.dropmenu');
    const open = menu.style.display === 'block';
    document.querySelectorAll('.dropmenu').forEach(m => m.style.display = 'none');
    menu.style.display = open ? 'none' : 'block';
  });
});
document.addEventListener('click', (e) => {
  if (!e.target.closest('.drop')) {
    document.querySelectorAll('.dropmenu').forEach(m => m.style.display = 'none');
  }
});

const backdrop = document.getElementById('modalBackdrop');
const btnClose = document.getElementById('btnCloseModal');
const btnCancel= document.getElementById('btnCancel');
const form = document.getElementById('commentForm');
const f_id = document.getElementById('f_id');
const f_content = document.getElementById('f_content');
const f_status = document.getElementById('f_status');
const f_info = document.getElementById('f_info');

function openModal(){
  backdrop.style.display = 'flex';
  backdrop.setAttribute('aria-hidden', 'false');
  document.body.style.overflow = 'hidden';
}
function closeModal(){
  backdrop.style.display = 'none';
  backdrop.setAttribute('aria-hidden', 'true');
  document.body.style.overflow = '';
}

btnClose?.addEventListener('click', closeModal);
btnCancel?.addEventListener('click', closeModal);
backdrop?.addEventListener('click', (e) => { if (e.target === backdrop) closeModal(); });
window.addEventListener('keydown', (e) => { if (e.key === 'Escape' && backdrop.style.display === 'flex') closeModal(); });

/* Editar: carga JSON */
document.querySelectorAll('[data-edit-id]').forEach(btn => {
  btn.addEventListener('click', async () => {
    const id = btn.getAttribute('data-edit-id');
    if (!id) return;

    Swal.fire({ title:'Cargando...', allowOutsideClick:false, didOpen: () => Swal.showLoading() });

    try{
      const res = await fetch('comment_get.php?id=' + encodeURIComponent(id));
      const data = await res.json();
      Swal.close();

      if (!data.ok){
        Swal.fire({ icon:'error', title: data.error || 'No se pudo cargar.' });
        return;
      }

      const c = data.comment;
      f_id.value = String(c.id);
      f_content.value = c.content || '';
      f_status.value = c.status || 'pending';

      f_info.textContent =
        `Post #${c.post_id} · ${c.post_title || ''} · ` +
        (c.user_id ? `Usuario: ${c.user_name || ''}` : `Invitado: ${c.guest_name || ''}`) +
        ` · ${c.created_at || ''}`;

      openModal();
    }catch(e){
      Swal.close();
      Swal.fire({ icon:'error', title:'Error de red al cargar.' });
    }
  });
});

/* Confirmaciones */
document.querySelectorAll('.frmDelete').forEach(frm => {
  frm.addEventListener('submit', (e) => {
    e.preventDefault();
    Swal.fire({
      title: '¿Eliminar comentario?',
      text: 'Esta acción no se puede deshacer.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Sí, eliminar',
      cancelButtonText: 'Cancelar'
    }).then((r) => { if (r.isConfirmed) frm.submit(); });
  });
});

document.querySelectorAll('.frmStatus').forEach(frm => {
  frm.addEventListener('submit', (e) => {
    const s = frm.querySelector('input[name="status"]')?.value || '';
    if (s === 'approved') {
      e.preventDefault();
      Swal.fire({
        title: '¿Aprobar comentario?',
        text: 'Se mostrará en la publicación inmediatamente.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Aprobar',
        cancelButtonText: 'Cancelar'
      }).then((r) => { if (r.isConfirmed) frm.submit(); });
    }
  });
});

/* Validación modal */
form?.addEventListener('submit', (e) => {
  if (!f_content.value.trim()){
    e.preventDefault();
    Swal.fire({ icon:'error', title:'El comentario no puede estar vacío.' });
  }
});
</script>

</body>
</html>
