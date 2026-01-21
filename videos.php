<?php
declare(strict_types=1);

$page_title  = 'Videos | El Gran Destape';
$active_page = 'videos';

require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/db.php';

require_once __DIR__ . '/inc/header.php';

$videos = [
  [
    'title'  => 'Hildebrandt destroza a pajeri🚩',
    'desc'   => 'El analisis de C. Hildebrandt: Pajeri despues de la reunion  en chifa salió barbon',
    'iframe' => '<iframe src="https://www.facebook.com/plugins/video.php?height=476&href=https%3A%2F%2Fwww.facebook.com%2Freel%2F1407994971024733%2F&show_text=false&width=267&t=0" width="267" height="476" style="border:none;overflow:hidden" scrolling="no" frameborder="0" allowfullscreen="true" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" allowFullScreen="true"></iframe>',
  ],
    [
    'title'  => 'El pueblo habla, si amas al Perú, no vallas a botar',
    'desc'   => 'El pueblo habla en los puestos de periodicos alrededor de todo el territorio peruano.',
    'iframe' => '<iframe src="https://www.facebook.com/plugins/video.php?height=476&href=https%3A%2F%2Fwww.facebook.com%2Freel%2F1372825277378392%2F&show_text=false&width=264&t=0" width="264" height="476" style="border:none;overflow:hidden" scrolling="no" frameborder="0" allowfullscreen="true" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" allowFullScreen="true"></iframe>',
  ],
  // agrega más aquí...
];

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<link rel="stylesheet" href="./css/videos.css">
<div class="container-fluid py-3">
  <div class="container">
    <nav class="breadcrumb bg-transparent m-0 p-0 mb-3">
      <a class="breadcrumb-item" href="index.php">Inicio</a>
      <span class="breadcrumb-item active">Videos</span>
    </nav>
    <div class="videos-hero">
      <h1>Videos</h1>
      <div class="sub">Reels y clips destacados. Actualizamos esta sección con contenido corto y directo.</div>
    </div>
    <div class="section-bar">
      <h3 class="m-0">Últimos videos</h3>
    </div>

    <?php if (empty($videos)): ?>
      <div class="alert alert-info">Aún no hay videos publicados. Agrega iframes en <strong>videos.php</strong> para mostrarlos aquí.</div>
    <?php else: ?>
      <div class="videos-grid">
        <?php foreach ($videos as $v): ?>
          <article class="video-card">
            <div class="video-embed">
              <?= $v['iframe'] /* iframe embebido */ ?>
            </div>
            <div class="meta">
              <h2 class="title"><?= h((string)($v['title'] ?? 'Video')) ?></h2>
              <p class="desc"><?= h((string)($v['desc'] ?? '')) ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
