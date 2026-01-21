<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function table_columns(PDO $pdo, string $table): array {
    $cols = [];
    $stmt = $pdo->query("SHOW COLUMNS FROM `$table`");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $cols[] = $row['Field'];
    }
    return $cols;
}

function pick_col(array $cols, array $candidates): ?string {
    foreach ($candidates as $c) {
        if (in_array($c, $cols, true)) return $c;
    }
    return null;
}

function build_posts_query(PDO $pdo): array {
    $postsCols = table_columns($pdo, 'posts');
    $catCols   = table_columns($pdo, 'categories');
    $hasPivot  = true;
    try {
        $pivotCols = table_columns($pdo, 'post_categories');
    } catch (Throwable $e) {
        $hasPivot = false;
        $pivotCols = [];
    }
    $id         = pick_col($postsCols, ['id', 'post_id']);
    $title      = pick_col($postsCols, ['title', 'titulo', 'headline', 'name']);
    $slug       = pick_col($postsCols, ['slug', 'url_slug']);
    $excerpt    = pick_col($postsCols, ['excerpt', 'resumen', 'summary', 'descripcion_corta']);
    $content    = pick_col($postsCols, ['content', 'contenido', 'body', 'description']);
    $image      = pick_col($postsCols, ['cover_image', 'image', 'imagen', 'thumbnail', 'featured_image']);
    $published  = pick_col($postsCols, ['published_at', 'created_at', 'updated_at', 'date']);
    $status     = pick_col($postsCols, ['status', 'state', 'is_published', 'published']);

    $catId      = pick_col($catCols, ['id', 'category_id']);
    $catName    = pick_col($catCols, ['name', 'nombre', 'title']);
    $catSlug    = pick_col($catCols, ['slug', 'url_slug']);

    $postIdFK = $hasPivot ? pick_col($pivotCols, ['post_id', 'id_post']) : null;
    $catIdFK  = $hasPivot ? pick_col($pivotCols, ['category_id', 'id_category', 'id_categoria']) : null;

    if (!$id || !$title) {
        throw new RuntimeException("No se encontraron columnas mínimas en posts (id/title).");
    }

    $select = [];
    $select[] = "p.`$id` AS post_id";
    $select[] = "p.`$title` AS title";
    $select[] = $slug ? "p.`$slug` AS slug" : "NULL AS slug";
    $select[] = $excerpt ? "p.`$excerpt` AS excerpt" : "NULL AS excerpt";
    $select[] = $content ? "p.`$content` AS content" : "NULL AS content";
    $select[] = $image ? "p.`$image` AS cover_image" : "NULL AS cover_image";
    $select[] = $published ? "p.`$published` AS published_at" : "NULL AS published_at";
    $join = "";
    $catSelect = "NULL AS category_name, NULL AS category_slug";
    if ($hasPivot && $postIdFK && $catIdFK && $catId && $catName) {
        $catSelect = "c.`$catName` AS category_name, " . ($catSlug ? "c.`$catSlug` AS category_slug" : "NULL AS category_slug");
        $join = "
            LEFT JOIN post_categories pc ON pc.`$postIdFK` = p.`$id`
            LEFT JOIN categories c ON c.`$catId` = pc.`$catIdFK`
        ";
    }
    $select[] = $catSelect;

    $where = "1=1";
    $params = [];
    if ($status) {
        $where = "(p.`$status` = 'published' OR p.`$status` = 'publicado' OR p.`$status` = 1)";
    }
    $orderBy = $published ? "p.`$published` DESC" : "p.`$id` DESC";

    return [
        'select'  => implode(",\n        ", $select),
        'join'    => $join,
        'where'   => $where,
        'orderBy' => $orderBy,
        'params'  => $params,
    ];
}

function get_latest_posts(PDO $pdo, int $limit = 6): array {
    $sql = "
        SELECT
            p.id,
            p.title,
            p.slug,
            p.excerpt,
            p.cover_image,
            p.published_at,
            c.name AS category_name,
            c.slug AS category_slug
        FROM posts p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.status = 'published'
          AND (p.published_at IS NULL OR p.published_at <= NOW())
        ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
        LIMIT :lim
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function get_trending_posts(PDO $pdo, int $limit = 5): array {
    $sql = "
        SELECT
            p.id, p.title, p.slug, p.cover_image, p.published_at,
            c.name AS category_name, c.slug AS category_slug,
            COALESCE(v.views,0) AS views
        FROM posts p
        LEFT JOIN categories c ON c.id = p.category_id
        LEFT JOIN (
            SELECT post_id, COUNT(*) AS views
            FROM post_views
            GROUP BY post_id
        ) v ON v.post_id = p.id
        WHERE p.status = 'published'
          AND (p.published_at IS NULL OR p.published_at <= NOW())
        ORDER BY COALESCE(v.views,0) DESC, COALESCE(p.published_at, p.created_at) DESC
        LIMIT :lim
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function get_post_by_slug(PDO $pdo, string $slug): ?array {
    $sql = "
        SELECT
            p.id,
            p.title,
            p.slug,
            p.excerpt,
            p.content,
            p.cover_image,
            p.published_at,
            p.allow_comments,
            c.name AS category_name,
            c.slug AS category_slug
        FROM posts p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.status = 'published' AND p.slug = :slug
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':slug' => $slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_comments_for_post(PDO $pdo, int $postId): array {
    $sql = "
        SELECT
            id, post_id, parent_id, user_id,
            guest_name, guest_email,
            content, status,
            created_at
        FROM comments
        WHERE post_id = :pid AND status = 'approved'
        ORDER BY created_at ASC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':pid' => $postId]);
    return $stmt->fetchAll();
}

function add_guest_comment(PDO $pdo, int $postId, ?int $parentId, string $name, string $email, string $content): void {
    $sql = "
        INSERT INTO comments
            (post_id, parent_id, user_id, guest_name, guest_email, content, status, ip_address, user_agent, created_at, updated_at)
        VALUES
            (:post_id, :parent_id, NULL, :guest_name, :guest_email, :content, 'pending', :ip, :ua, NOW(), NOW())
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':post_id'     => $postId,
        ':parent_id'   => $parentId,
        ':guest_name'  => $name,
        ':guest_email' => $email,
        ':content'     => $content,
        ':ip'          => $_SERVER['REMOTE_ADDR'] ?? null,
        ':ua'          => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
    ]);
}

function get_categories_active(PDO $pdo, int $limit = 12): array {
    $sql = "
        SELECT id, name, slug
        FROM categories
        WHERE is_active = 1
        ORDER BY sort_order ASC, name ASC
        LIMIT :lim
    ";
    $st = $pdo->prepare($sql);
    $st->bindValue(':lim', $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function get_recent_posts(PDO $pdo, int $limit = 5): array {
    $sql = "
        SELECT
            p.id, p.title, p.slug, p.cover_image, p.published_at,
            c.name AS category_name, c.slug AS category_slug
        FROM posts p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.status = 'published'
          AND (p.published_at IS NULL OR p.published_at <= NOW())
        ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
        LIMIT :lim
    ";
    $st = $pdo->prepare($sql);
    $st->bindValue(':lim', $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function get_related_posts(PDO $pdo, int $postId, ?int $categoryId, int $limit = 6): array {
    if ($categoryId) {
        $sql = "
            SELECT p.id, p.title, p.slug, p.cover_image, p.published_at
            FROM posts p
            WHERE p.status = 'published'
              AND (p.published_at IS NULL OR p.published_at <= NOW())
              AND p.id <> :pid
              AND p.category_id = :cid
            ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
            LIMIT :lim
        ";
        $st = $pdo->prepare($sql);
        $st->bindValue(':pid', $postId, PDO::PARAM_INT);
        $st->bindValue(':cid', $categoryId, PDO::PARAM_INT);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    return get_recent_posts($pdo, $limit);
}

function get_primary_category_id(PDO $pdo, int $postId): ?int {
    $sql = "SELECT category_id FROM posts WHERE id = :pid LIMIT 1";
    $st = $pdo->prepare($sql);
    $st->execute([':pid' => $postId]);
    $row = $st->fetch();
    return $row && !empty($row['category_id']) ? (int)$row['category_id'] : null;
}
