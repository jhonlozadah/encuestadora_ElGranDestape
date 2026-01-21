<?php
declare(strict_types=1);

$page_title  = 'Buscar | El Gran Destape';
$active_page = 'search';

require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/functions.php';

$pdo = db();

$q = trim((string)($_GET['q'] ?? ''));

require __DIR__ . '/inc/header.php';

if ($q === ''): ?>
    <div class="container-fluid py-3">
        <div class="container">
            <div class="bg-light p-4">
                <h3 class="mb-2">Búsqueda vacía</h3>
                <p class="m-0">Ingresa un término para buscar.</p>
            </div>
        </div>
    </div>
<?php
require __DIR__ . '/inc/footer.php';
exit;
endif;

$sql = "
    SELECT 
        p.id, p.title, p.slug, p.excerpt, p.cover_image, p.published_at,
        c.name AS category_name, c.slug AS category_slug
    FROM posts p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.status = 'published'
      AND (p.published_at IS NULL OR p.published_at <= NOW())
      AND (
            p.title   LIKE :q1
         OR p.excerpt LIKE :q2
         OR p.content LIKE :q3
      )
    ORDER BY p.published_at DESC
    LIMIT 20
";

$stmt = $pdo->prepare($sql);
$like = '%' . $q . '%';
$stmt->bindValue(':q1', $like, PDO::PARAM_STR);
$stmt->bindValue(':q2', $like, PDO::PARAM_STR);
$stmt->bindValue(':q3', $like, PDO::PARAM_STR);
$stmt->execute();

$results = $stmt->fetchAll();
?>

<div class="container-fluid py-3">
    <div class="container">

        <nav class="breadcrumb bg-transparent m-0 p-0 mb-3">
            <a class="breadcrumb-item" href="index.php">Inicio</a>
            <span class="breadcrumb-item active">Buscar</span>
        </nav>

        <div class="row">
            <!-- RESULTADOS -->
            <div class="col-lg-8">

                <div class="bg-light py-2 px-4 mb-3">
                    <h3 class="m-0">Resultados para: “<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>”</h3>
                </div>

                <?php if (empty($results)): ?>
                    <div class="bg-light p-4">
                        <p class="m-0">No se encontraron resultados.</p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($results as $p): ?>
                            <?php
                            $img = trim((string)($p['cover_image'] ?? ''));
                            if ($img === '') $img = 'img/news-500x280-1.jpg';

                            $date = '';
                            if (!empty($p['published_at'])) {
                                $ts = strtotime((string)$p['published_at']);
                                if ($ts !== false) $date = date('d/m/Y', $ts);
                            }
                            ?>
                            <div class="col-lg-6">
                                <div class="position-relative mb-3">
                                    <img class="img-fluid w-100"
                                         src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>"
                                         style="object-fit: cover; height: 220px;">
                                    <div class="overlay position-relative bg-light">
                                        <div class="mb-2" style="font-size: 14px;">
                                            <?php if (!empty($p['category_name'])): ?>
                                                <a href="category.php?c=<?= urlencode((string)$p['category_slug']) ?>">
                                                    <?= htmlspecialchars((string)$p['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                                </a>
                                                <span class="px-1">/</span>
                                            <?php endif; ?>
                                            <?php if ($date !== ''): ?>
                                                <span><?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                        </div>

                                        <a class="h5 d-block mb-2"
                                           href="single.php?slug=<?= urlencode((string)$p['slug']) ?>">
                                            <?= htmlspecialchars((string)$p['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>

                                        <?php if (!empty($p['excerpt'])): ?>
                                            <p class="m-0"><?= htmlspecialchars((string)$p['excerpt'], ENT_QUOTES, 'UTF-8') ?></p>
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

            <!-- SIDEBAR -->
            <div class="col-lg-4 pt-3 pt-lg-0">
                <div class="bg-light p-4 mb-3">
                    <h5 class="mb-3">Búsqueda</h5>
                    <form method="get" action="search.php">
                        <div class="input-group">
                            <input type="text" name="q" class="form-control"
                                   value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar...">
                            <div class="input-group-append">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fa fa-search"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Aquí luego copiamos: categorías, recientes, tendencias (igual que category.php) -->
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
