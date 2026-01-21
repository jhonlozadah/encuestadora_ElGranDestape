<?php
declare(strict_types=1);

$page_title  = 'Categorías | El Gran Destape';
$active_page = 'categories';

require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/functions.php';

$pdo = db();

$slug = trim((string)($_GET['c'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$sort = (string)($_GET['sort'] ?? 'recientes'); 
$q    = trim((string)($_GET['q'] ?? ''));

$perPage = 10;
$offset  = ($page - 1) * $perPage;

if ($slug === '') {
    $stmt = $pdo->query("
        SELECT id, parent_id, name, slug, description
        FROM categories
        WHERE is_active = 1
        ORDER BY sort_order ASC, name ASC
        LIMIT 1
    ");
    $category = $stmt->fetch();

    if (!$category) {
        $category = null;
    } else {
        $slug = (string)$category['slug'];
    }
} else {
    $stmt = $pdo->prepare("
        SELECT id, parent_id, name, slug, description
        FROM categories
        WHERE slug = :slug AND is_active = 1
        LIMIT 1
    ");
    $stmt->execute(['slug' => $slug]);
    $category = $stmt->fetch();
}

if (!$category) {
    http_response_code(404);
    $page_title = 'Categoría no encontrada | El Gran Destape';
    require __DIR__ . '/inc/header.php';
    ?>
    <div class="container-fluid py-3">
        <div class="container">
            <div class="bg-light p-4">
                <h3 class="mb-2">Categoría no encontrada</h3>
                <p class="m-0">La categoría que buscas no existe, está desactivada o aún no has creado categorías.</p>
            </div>
        </div>
    </div>
    <?php
    require __DIR__ . '/inc/footer.php';
    exit;
}

$page_title = (string)$category['name'] . ' | El Gran Destape';

$orderBy = "COALESCE(p.published_at, p.created_at) DESC";
if ($sort === 'destacados') {
    $orderBy = "p.is_featured DESC, p.published_at DESC";
} elseif ($sort === 'populares') {
    $orderBy = "COALESCE(v.views,0) DESC, p.published_at DESC";
} else {
    $sort = 'recientes';
}

function qs(array $extra = []): string {
    $params = array_merge($_GET, $extra);
    foreach ($params as $k => $v) {
        if ($v === '' || $v === null) unset($params[$k]);
    }
    return '?' . http_build_query($params);
}

$stmt = $pdo->prepare("
    SELECT 
        p.id, p.title, p.slug, p.cover_image, p.published_at,
        COALESCE(v.views,0) AS views
    FROM posts p
    LEFT JOIN (
        SELECT post_id, COUNT(*) AS views
        FROM post_views
        GROUP BY post_id
    ) v ON v.post_id = p.id
    WHERE p.category_id = :cid
      AND p.status = 'published'
      AND (p.published_at IS NULL OR p.published_at <= NOW())
    ORDER BY COALESCE(v.views,0) DESC, COALESCE(p.published_at, p.created_at) DESC
    LIMIT 5
");
$stmt->execute(['cid' => (int)$category['id']]);
$trending = $stmt->fetchAll();


$params = ['cid' => (int)$category['id']];
$whereSearch = "";

if ($q !== '') {
    $whereSearch = "
        AND (
            p.title   LIKE :q1
         OR p.excerpt LIKE :q2
         OR p.content LIKE :q3
        )
    ";
    $like = '%' . $q . '%';
    $params['q1'] = $like;
    $params['q2'] = $like;
    $params['q3'] = $like;
}

$stmt = $pdo->prepare("
    SELECT COUNT(*) AS total
    FROM posts p
    WHERE p.category_id = :cid
      AND p.status = 'published'
      AND (p.published_at IS NULL OR p.published_at <= NOW())
      $whereSearch
");
$stmt->execute($params);
$totalRows  = (int)($stmt->fetch()['total'] ?? 0);
$totalPages = max(1, (int)ceil($totalRows / $perPage));

if ($page > $totalPages) {
    $page   = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$stmt = $pdo->prepare("
    SELECT 
        p.id, p.title, p.slug, p.excerpt, p.cover_image, p.published_at, p.is_featured,
        c.name AS category_name, c.slug AS category_slug,
        COALESCE(v.views,0) AS views,
        (
          SELECT COUNT(*)
          FROM comments cm
          WHERE cm.post_id = p.id AND cm.status = 'approved'
        ) AS comments_count
    FROM posts p
    INNER JOIN categories c ON c.id = p.category_id
    LEFT JOIN (
        SELECT post_id, COUNT(*) AS views
        FROM post_views
        GROUP BY post_id
    ) v ON v.post_id = p.id
    WHERE p.category_id = :cid
      AND p.status = 'published'
      AND (p.published_at IS NULL OR p.published_at <= NOW())
      $whereSearch
    ORDER BY $orderBy
    LIMIT :limit OFFSET :offset
");


$stmt->bindValue(':cid', (int)$category['id'], PDO::PARAM_INT);

if ($q !== '') {
    $stmt->bindValue(':q1', $params['q1'], PDO::PARAM_STR);
    $stmt->bindValue(':q2', $params['q2'], PDO::PARAM_STR);
    $stmt->bindValue(':q3', $params['q3'], PDO::PARAM_STR);
}

$stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

$stmt->execute();
$posts = $stmt->fetchAll();

$stmt = $pdo->query("
    SELECT id, name, slug
    FROM categories
    WHERE is_active = 1
    ORDER BY sort_order ASC, name ASC
");
$allCategories = $stmt->fetchAll();

$stmt = $pdo->query("
    SELECT p.id, p.title, p.slug, p.cover_image, p.published_at
    FROM posts p
    WHERE p.status = 'published'
      AND (p.published_at IS NULL OR p.published_at <= NOW())
    ORDER BY p.published_at DESC
    LIMIT 5
");
$recentPosts = $stmt->fetchAll();

require __DIR__ . '/inc/header.php';
function cover_or_placeholder(?string $path, string $fallback): string {
    $path = trim((string)$path);
    return $path !== '' ? htmlspecialchars($path, ENT_QUOTES, 'UTF-8') : $fallback;
}

function fecha_corta(?string $dt): string {
    if (!$dt) return '';
    $ts = strtotime($dt);
    if ($ts === false) return '';
    return date('d/m/Y', $ts);
}
?>

<div class="container-fluid py-3">
    <div class="container">
        <nav class="breadcrumb bg-transparent m-0 p-0 mb-3">
            <a class="breadcrumb-item" href="index.php">Inicio</a>
            <span class="breadcrumb-item active"><?= htmlspecialchars((string)$category['name'], ENT_QUOTES, 'UTF-8') ?></span>
        </nav>
        <div class="row">
            <div class="col-lg-8">
                <div class="d-flex align-items-center justify-content-between bg-light py-2 px-4 mb-3">
                    <h3 class="m-0"><?= htmlspecialchars((string)$category['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <div class="d-flex align-items-center">
                        <!-- Orden -->
                        <div class="mr-2">
                            <select class="form-control form-control-sm"
                                    onchange="window.location.href='<?= htmlspecialchars(qs(['page' => 1]), ENT_QUOTES, 'UTF-8') ?>&sort='+this.value;">
                                <option value="recientes" <?= $sort==='recientes'?'selected':''; ?>>Más recientes</option>
                                <option value="populares" <?= $sort==='populares'?'selected':''; ?>>Más populares</option>
                                <option value="destacados" <?= $sort==='destacados'?'selected':''; ?>>Destacados</option>
                            </select>
                        </div>
                        <!-- Búsqueda -->
                        <form method="get" class="d-flex" style="gap:6px;">
                            <input type="hidden" name="c" value="<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="text" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>"
                                   class="form-control form-control-sm" placeholder="Buscar en esta categoría...">
                            <button class="btn btn-sm btn-primary" type="submit">Buscar</button>
                        </form>
                    </div>
                </div>

                <?php if (!empty($category['description'])): ?>
                    <div class="bg-light p-3 mb-3">
                        <p class="m-0"><?= htmlspecialchars((string)$category['description'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                <?php endif; ?>

                <!-- Trending -->
                <div class="bg-light py-2 px-4 mb-3">
                    <h4 class="m-0">Tendencias</h4>
                </div>

                <?php if (count($trending) === 0): ?>
                    <div class="bg-light p-4 mb-3">
                        <p class="m-0">Aún no hay publicaciones en tendencia para esta categoría.</p>
                    </div>
                <?php else: ?>
                    <div class="mb-3">
                        <?php foreach ($trending as $t): ?>
                            <div class="d-flex mb-2">
                                <img src="<?= cover_or_placeholder($t['cover_image'] ?? null, 'img/news-100x100-1.jpg') ?>"
                                     style="width: 100px; height: 100px; object-fit: cover;">
                                <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                                    <div class="mb-1" style="font-size: 13px;">
                                        <span class="text-secondary">Vistas: <?= (int)($t['views'] ?? 0) ?></span>
                                        <?php if (!empty($t['published_at'])): ?>
                                            <span class="px-1">/</span>
                                            <span class="text-secondary"><?= htmlspecialchars(fecha_corta((string)$t['published_at']), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <!-- ✅ FIX: antes era single.php?p= -->
                                    <a class="h6 m-0" href="single.php?slug=<?= urlencode((string)$t['slug']) ?>">
                                        <?= htmlspecialchars((string)$t['title'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Lista principal -->
                <div class="bg-light py-2 px-4 mb-3">
                    <h4 class="m-0">Publicaciones</h4>
                </div>

                <?php if ($q !== ''): ?>
                    <div class="bg-light p-3 mb-3">
                        <p class="m-0">
                            Resultados para: <strong><?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?></strong>
                            (<?= $totalRows ?> encontrado<?= $totalRows === 1 ? '' : 's' ?>)
                            <a class="ml-2" href="category.php<?= htmlspecialchars(qs(['q' => null, 'page' => 1]), ENT_QUOTES, 'UTF-8') ?>">Quitar filtro</a>
                        </p>
                    </div>
                <?php endif; ?>

                <?php if (count($posts) === 0): ?>
                    <div class="bg-light p-4 mb-3">
                        <h5 class="mb-2">Sin publicaciones</h5>
                        <p class="m-0">
                            No hay publicaciones publicadas en esta categoría todavía.
                            <?php if ($q !== ''): ?>Prueba con otro término de búsqueda.<?php endif; ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($posts as $p): ?>
                            <div class="col-lg-6">
                                <div class="position-relative mb-3">
                                    <img class="img-fluid w-100"
                                         src="<?= cover_or_placeholder($p['cover_image'] ?? null, 'img/news-500x280-1.jpg') ?>"
                                         style="object-fit: cover; height: 220px;">
                                    <div class="overlay position-relative bg-light">
                                        <div class="mb-2" style="font-size: 14px;">
                                            <a href="category.php?c=<?= urlencode((string)$p['category_slug']) ?>">
                                                <?= htmlspecialchars((string)$p['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                            <?php if (!empty($p['published_at'])): ?>
                                                <span class="px-1">/</span>
                                                <span><?= htmlspecialchars(fecha_corta((string)$p['published_at']), ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($p['is_featured'])): ?>
                                                <span class="badge badge-primary ml-2">Destacado</span>
                                            <?php endif; ?>
                                        </div>

                                        <!-- ✅ FIX: antes era single.php?p= -->
                                        <a class="h5 d-block mb-2" href="single.php?slug=<?= urlencode((string)$p['slug']) ?>">
                                            <?= htmlspecialchars((string)$p['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>

                                        <?php if (!empty($p['excerpt'])): ?>
                                            <p class="m-0">
                                                <?= htmlspecialchars((string)$p['excerpt'], ENT_QUOTES, 'UTF-8') ?>
                                            </p>
                                        <?php else: ?>
                                            <p class="m-0 text-muted">Sin resumen.</p>
                                        <?php endif; ?>

                                        <div class="mt-2" style="font-size: 13px;">
                                            <span class="text-secondary">Vistas: <?= (int)($p['views'] ?? 0) ?></span>
                                            <span class="px-2 text-secondary">|</span>
                                            <span class="text-secondary">Comentarios: <?= (int)($p['comments_count'] ?? 0) ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Paginación -->
                    <div class="row">
                        <div class="col-12">
                            <nav aria-label="Paginación">
                                <ul class="pagination justify-content-center">

                                    <?php
                                    $prevDisabled = ($page <= 1) ? ' disabled' : '';
                                    $nextDisabled = ($page >= $totalPages) ? ' disabled' : '';
                                    ?>

                                    <li class="page-item<?= $prevDisabled ?>">
                                        <a class="page-link" href="category.php<?= htmlspecialchars(qs(['page' => max(1, $page - 1)]), ENT_QUOTES, 'UTF-8') ?>" aria-label="Anterior">
                                            <span class="fa fa-angle-double-left" aria-hidden="true"></span>
                                            <span class="sr-only">Anterior</span>
                                        </a>
                                    </li>

                                    <?php
                                    // Ventana de páginas
                                    $start = max(1, $page - 2);
                                    $end   = min($totalPages, $page + 2);

                                    if ($start > 1) {
                                        echo '<li class="page-item"><a class="page-link" href="category.php' . htmlspecialchars(qs(['page' => 1]), ENT_QUOTES, 'UTF-8') . '">1</a></li>';
                                        if ($start > 2) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
                                    }

                                    for ($i = $start; $i <= $end; $i++) {
                                        $active = ($i === $page) ? ' active' : '';
                                        echo '<li class="page-item' . $active . '"><a class="page-link" href="category.php' . htmlspecialchars(qs(['page' => $i]), ENT_QUOTES, 'UTF-8') . '">' . $i . '</a></li>';
                                    }

                                    if ($end < $totalPages) {
                                        if ($end < $totalPages - 1) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
                                        echo '<li class="page-item"><a class="page-link" href="category.php' . htmlspecialchars(qs(['page' => $totalPages]), ENT_QUOTES, 'UTF-8') . '">' . $totalPages . '</a></li>';
                                    }
                                    ?>

                                    <li class="page-item<?= $nextDisabled ?>">
                                        <a class="page-link" href="category.php<?= htmlspecialchars(qs(['page' => min($totalPages, $page + 1)]), ENT_QUOTES, 'UTF-8') ?>" aria-label="Siguiente">
                                            <span class="fa fa-angle-double-right" aria-hidden="true"></span>
                                            <span class="sr-only">Siguiente</span>
                                        </a>
                                    </li>

                                </ul>
                            </nav>
                        </div>
                    </div>
                <?php endif; ?>

            </div>

            <!-- SIDEBAR -->
            <div class="col-lg-4 pt-3 pt-lg-0">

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
                                       class="btn btn-sm btn-outline-secondary m-1 <?= ($c['slug'] === $slug) ? 'active' : '' ?>">
                                        <?= htmlspecialchars((string)$c['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recientes -->
                <div class="pb-3">
                    <div class="bg-light py-2 px-4 mb-3">
                        <h3 class="m-0">Recientes</h3>
                    </div>

                    <?php if (count($recentPosts) === 0): ?>
                        <div class="bg-light p-3">
                            <p class="m-0">Aún no hay publicaciones recientes.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recentPosts as $rp): ?>
                            <div class="d-flex mb-3">
                                <img src="<?= cover_or_placeholder($rp['cover_image'] ?? null, 'img/news-100x100-1.jpg') ?>"
                                     style="width: 100px; height: 100px; object-fit: cover;">
                                <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                                    <div class="mb-1" style="font-size: 13px;">
                                        <?php if (!empty($rp['published_at'])): ?>
                                            <span><?= htmlspecialchars(fecha_corta((string)$rp['published_at']), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <a class="h6 m-0" href="single.php?slug=<?= urlencode((string)$rp['slug']) ?>">
                                        <?= htmlspecialchars((string)$rp['title'], ENT_QUOTES, 'UTF-8') ?>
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
