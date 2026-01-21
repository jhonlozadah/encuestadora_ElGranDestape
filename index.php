<?php
declare(strict_types=1);

$page_title  = 'Encuestadora | El Gran Destape';
$active_page = 'home';

require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/repo.php';

$pdo = db();

$trending = get_trending_posts($pdo, 5);
$latest   = get_latest_posts($pdo, 6);

require_once __DIR__ . '/inc/header.php';
?>

<div class="container-fluid py-3">
  <div class="container">
    <div class="d-flex align-items-center justify-content-between bg-light py-2 px-4 mb-3">
      <h3 class="m-0">Últimas</h3>
      <a class="text-secondary font-weight-medium text-decoration-none" href="category.php">Ver más</a>
    </div>

    <?php if (empty($latest)): ?>
      <div class="alert alert-info">Aún no hay publicaciones. Cuando publiques, se verán aquí.</div>
    <?php else: ?>
      <div class="row">
        <?php foreach ($latest as $p): ?>
          <div class="col-lg-6">
            <div class="position-relative mb-3">
              <img class="img-fluid w-100"
                   src="<?= e($p['cover_image'] ?: 'img/news-500x280-1.jpg') ?>"
                   style="object-fit: cover;">
              <div class="overlay position-relative bg-light">
                <div class="mb-2" style="font-size: 14px;">
                    <?php if (!empty($p['category_slug'])): ?>
                    <a href="category.php?c=<?= e($p['category_slug']) ?>">
                        <?= e($p['category_name']) ?>
                    </a>
                    <?php else: ?>
                    <span class="text-muted">Sin categoría</span>
                    <?php endif; ?>
                  <span class="px-1">/</span>
                  <span><?= e($p['published_at'] ? fecha_es($p['published_at']) : fecha_es()) ?></span>
                </div>

                <a class="h4" href="single.php?slug=<?= e($p['slug']) ?>">
                  <?= e($p['title']) ?>
                </a>

                <?php if (!empty($p['excerpt'])): ?>
                  <p class="m-0"><?= e($p['excerpt']) ?></p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Carrusel principal + categorías -->
<div class="container-fluid py-3">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <div class="owl-carousel owl-carousel-2 carousel-item-1 position-relative mb-3 mb-lg-0">

                    <div class="position-relative overflow-hidden" style="height: 435px;">
                        <img class="img-fluid h-100" src="img/news-700x435-1.jpg" style="object-fit: cover;">
                        <div class="overlay">
                            <div class="mb-1">
                                <a class="text-white" href="category.php?c=tecnologia">Tecnología</a>
                                <span class="px-2 text-white">/</span>
                                <a class="text-white" href="#"><?= date('d/m/Y') ?></a>
                            </div>
                            <a class="h2 m-0 text-white font-weight-bold" href="single.php?slug=ia-herramientas-productividad">
                                IA para productividad: herramientas prácticas para estudiar y trabajar mejor
                            </a>
                        </div>
                    </div>

                    <div class="position-relative overflow-hidden" style="height: 435px;">
                        <img class="img-fluid h-100" src="img/news-700x435-2.jpg" style="object-fit: cover;">
                        <div class="overlay">
                            <div class="mb-1">
                                <a class="text-white" href="category.php?c=economia">Economía</a>
                                <span class="px-2 text-white">/</span>
                                <a class="text-white" href="#"><?= date('d/m/Y') ?></a>
                            </div>
                            <a class="h2 m-0 text-white font-weight-bold" href="single.php?slug=finanzas-personales-metas">
                                Finanzas personales: cómo fijar metas realistas y cumplirlas mes a mes
                            </a>
                        </div>
                    </div>

                </div>
            </div>

            <div class="col-lg-4">
                <div class="d-flex align-items-center justify-content-between bg-light py-2 px-4 mb-3">
                    <h3 class="m-0">Categorías</h3>
                    <a class="text-secondary font-weight-medium text-decoration-none" href="category.php">Ver todas</a>
                </div>

                <div class="position-relative overflow-hidden mb-3" style="height: 80px;">
                    <img class="img-fluid w-100 h-100" src="img/cat-500x80-1.jpg" style="object-fit: cover;">
                    <a href="category.php?c=economia" class="overlay align-items-center justify-content-center h4 m-0 text-white text-decoration-none">
                        Economía
                    </a>
                </div>

                <div class="position-relative overflow-hidden mb-3" style="height: 80px;">
                    <img class="img-fluid w-100 h-100" src="img/cat-500x80-2.jpg" style="object-fit: cover;">
                    <a href="category.php?c=tecnologia" class="overlay align-items-center justify-content-center h4 m-0 text-white text-decoration-none">
                        Tecnología
                    </a>
                </div>

                <div class="position-relative overflow-hidden mb-3" style="height: 80px;">
                    <img class="img-fluid w-100 h-100" src="img/cat-500x80-3.jpg" style="object-fit: cover;">
                    <a href="category.php?c=entretenimiento" class="overlay align-items-center justify-content-center h4 m-0 text-white text-decoration-none">
                        Entretenimiento
                    </a>
                </div>

                <div class="position-relative overflow-hidden" style="height: 80px;">
                    <img class="img-fluid w-100 h-100" src="img/cat-500x80-4.jpg" style="object-fit: cover;">
                    <a href="category.php?c=deportes" class="overlay align-items-center justify-content-center h4 m-0 text-white text-decoration-none">
                        Deportes
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Destacados -->
<div class="container-fluid py-3">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between bg-light py-2 px-4 mb-3">
            <h3 class="m-0">Destacados</h3>
            <a class="text-secondary font-weight-medium text-decoration-none" href="category.php">Ver más</a>
        </div>

        <div class="owl-carousel owl-carousel-2 carousel-item-4 position-relative">

            <?php
            $destacados = [
                ['img'=>'img/news-300x300-1.jpg','cat'=>'Tecnología','cat_slug'=>'tecnologia','title'=>'Guía rápida: protege tu correo y evita accesos no autorizados','slug'=>'guia-proteger-correo'],
                ['img'=>'img/news-300x300-2.jpg','cat'=>'Salud','cat_slug'=>'salud','title'=>'Dormir mejor: hábitos simples que sí funcionan','slug'=>'dormir-mejor-habitos'],
                ['img'=>'img/news-300x300-3.jpg','cat'=>'Economía','cat_slug'=>'economia','title'=>'Cómo armar un fondo de emergencia desde cero','slug'=>'fondo-emergencia'],
                ['img'=>'img/news-300x300-4.jpg','cat'=>'Deportes','cat_slug'=>'deportes','title'=>'Entrenar en casa: errores comunes y cómo evitarlos','slug'=>'entrenar-en-casa'],
                ['img'=>'img/news-300x300-5.jpg','cat'=>'Entretenimiento','cat_slug'=>'entretenimiento','title'=>'Qué ver este fin de semana: estrenos recomendados','slug'=>'estrenos-recomendados'],
            ];
            foreach ($destacados as $d):
            ?>
            <div class="position-relative overflow-hidden" style="height: 300px;">
                <img class="img-fluid w-100 h-100" src="<?= htmlspecialchars($d['img']) ?>" style="object-fit: cover;">
                <div class="overlay">
                    <div class="mb-1" style="font-size: 13px;">
                        <a class="text-white" href="category.php?c=<?= htmlspecialchars($d['cat_slug']) ?>"><?= htmlspecialchars($d['cat']) ?></a>
                        <span class="px-1 text-white">/</span>
                        <a class="text-white" href="#"><?= date('d/m/Y') ?></a>
                    </div>
                    <a class="h4 m-0 text-white" href="single.php?slug=<?= htmlspecialchars($d['slug']) ?>"><?= htmlspecialchars($d['title']) ?></a>
                </div>
            </div>
            <?php endforeach; ?>

        </div>
    </div>
</div>

<!-- Bloques por secciones -->
<div class="container-fluid">
    <div class="container">
        <div class="row">

            <div class="col-lg-6 py-3">
                <div class="bg-light py-2 px-4 mb-3">
                    <h3 class="m-0">Economía</h3>
                </div>
                <div class="owl-carousel owl-carousel-3 carousel-item-2 position-relative">

                    <div class="position-relative">
                        <img class="img-fluid w-100" src="img/news-500x280-1.jpg" style="object-fit: cover;">
                        <div class="overlay position-relative bg-light">
                            <div class="mb-2" style="font-size: 13px;">
                                <a href="category.php?c=economia">Economía</a>
                                <span class="px-1">/</span>
                                <span><?= date('d/m/Y') ?></span>
                            </div>
                            <a class="h4 m-0" href="single.php?slug=presupuesto-50-30-20">Método 50/30/20: ordena tus gastos sin complicarte</a>
                        </div>
                    </div>

                    <div class="position-relative">
                        <img class="img-fluid w-100" src="img/news-500x280-2.jpg" style="object-fit: cover;">
                        <div class="overlay position-relative bg-light">
                            <div class="mb-2" style="font-size: 13px;">
                                <a href="category.php?c=economia">Economía</a>
                                <span class="px-1">/</span>
                                <span><?= date('d/m/Y') ?></span>
                            </div>
                            <a class="h4 m-0" href="single.php?slug=ahorro-servicios">Cómo reducir tus servicios (luz/agua) sin sacrificar comodidad</a>
                        </div>
                    </div>

                    <div class="position-relative">
                        <img class="img-fluid w-100" src="img/news-500x280-3.jpg" style="object-fit: cover;">
                        <div class="overlay position-relative bg-light">
                            <div class="mb-2" style="font-size: 13px;">
                                <a href="category.php?c=economia">Economía</a>
                                <span class="px-1">/</span>
                                <span><?= date('d/m/Y') ?></span>
                            </div>
                            <a class="h4 m-0" href="single.php?slug=deudas-orden">Deudas: el orden recomendado para pagar y salir más rápido</a>
                        </div>
                    </div>

                </div>
            </div>

            <div class="col-lg-6 py-3">
                <div class="bg-light py-2 px-4 mb-3">
                    <h3 class="m-0">Tecnología</h3>
                </div>
                <div class="owl-carousel owl-carousel-3 carousel-item-2 position-relative">

                    <div class="position-relative">
                        <img class="img-fluid w-100" src="img/news-500x280-4.jpg" style="object-fit: cover;">
                        <div class="overlay position-relative bg-light">
                            <div class="mb-2" style="font-size: 13px;">
                                <a href="category.php?c=tecnologia">Tecnología</a>
                                <span class="px-1">/</span>
                                <span><?= date('d/m/Y') ?></span>
                            </div>
                            <a class="h4 m-0" href="single.php?slug=apps-ordenar-finanzas">Apps para organizar tus finanzas: qué mirar antes de instalarlas</a>
                        </div>
                    </div>

                    <div class="position-relative">
                        <img class="img-fluid w-100" src="img/news-500x280-5.jpg" style="object-fit: cover;">
                        <div class="overlay position-relative bg-light">
                            <div class="mb-2" style="font-size: 13px;">
                                <a href="category.php?c=tecnologia">Tecnología</a>
                                <span class="px-1">/</span>
                                <span><?= date('d/m/Y') ?></span>
                            </div>
                            <a class="h4 m-0" href="single.php?slug=wifi-casa-mejorar">Wi-Fi en casa: cómo mejorar la señal sin comprar otro router</a>
                        </div>
                    </div>

                    <div class="position-relative">
                        <img class="img-fluid w-100" src="img/news-500x280-6.jpg" style="object-fit: cover;">
                        <div class="overlay position-relative bg-light">
                            <div class="mb-2" style="font-size: 13px;">
                                <a href="category.php?c=tecnologia">Tecnología</a>
                                <span class="px-1">/</span>
                                <span><?= date('d/m/Y') ?></span>
                            </div>
                            <a class="h4 m-0" href="single.php?slug=privacidad-navegador">Privacidad: ajustes recomendados en tu navegador en 5 minutos</a>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<!-- Popular + Últimas + Sidebar -->
<div class="container-fluid py-3">
    <div class="container">
        <div class="row">

            <div class="col-lg-8">

                <div class="row mb-3">
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between bg-light py-2 px-4 mb-3">
                            <h3 class="m-0">Popular</h3>
                            <a class="text-secondary font-weight-medium text-decoration-none" href="category.php">Ver todo</a>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="position-relative mb-3">
                            <img class="img-fluid w-100" src="img/news-500x280-2.jpg" style="object-fit: cover;">
                            <div class="overlay position-relative bg-light">
                                <div class="mb-2" style="font-size: 14px;">
                                    <a href="category.php?c=salud">Salud</a>
                                    <span class="px-1">/</span>
                                    <span><?= date('d/m/Y') ?></span>
                                </div>
                                <a class="h4" href="single.php?slug=estres-respiracion">Estrés: 3 técnicas de respiración para calmarte en minutos</a>
                                <p class="m-0">Opciones simples y rápidas que puedes aplicar en casa o en el trabajo para recuperar el control.</p>
                            </div>
                        </div>

                        <div class="d-flex mb-3">
                            <img src="img/news-100x100-1.jpg" style="width: 100px; height: 100px; object-fit: cover;">
                            <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                                <div class="mb-1" style="font-size: 13px;">
                                    <a href="category.php?c=tecnologia">Tecnología</a>
                                    <span class="px-1">/</span>
                                    <span><?= date('d/m/Y') ?></span>
                                </div>
                                <a class="h6 m-0" href="single.php?slug=claves-2fa">Autenticación en dos pasos: por qué deberías activarla hoy</a>
                            </div>
                        </div>

                        <div class="d-flex mb-3">
                            <img src="img/news-100x100-2.jpg" style="width: 100px; height: 100px; object-fit: cover;">
                            <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                                <div class="mb-1" style="font-size: 13px;">
                                    <a href="category.php?c=economia">Economía</a>
                                    <span class="px-1">/</span>
                                    <span><?= date('d/m/Y') ?></span>
                                </div>
                                <a class="h6 m-0" href="single.php?slug=compras-impulsivas">Compras impulsivas: 5 reglas para decir “no” a tiempo</a>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="position-relative mb-3">
                            <img class="img-fluid w-100" src="img/news-500x280-3.jpg" style="object-fit: cover;">
                            <div class="overlay position-relative bg-light">
                                <div class="mb-2" style="font-size: 14px;">
                                    <a href="category.php?c=deportes">Deportes</a>
                                    <span class="px-1">/</span>
                                    <span><?= date('d/m/Y') ?></span>
                                </div>
                                <a class="h4" href="single.php?slug=calentamiento">Calentamiento: el paso que reduce lesiones y mejora tu rendimiento</a>
                                <p class="m-0">Un buen calentamiento toma poco tiempo y marca la diferencia en el entrenamiento.</p>
                            </div>
                        </div>

                        <div class="d-flex mb-3">
                            <img src="img/news-100x100-3.jpg" style="width: 100px; height: 100px; object-fit: cover;">
                            <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                                <div class="mb-1" style="font-size: 13px;">
                                    <a href="category.php?c=entretenimiento">Entretenimiento</a>
                                    <span class="px-1">/</span>
                                    <span><?= date('d/m/Y') ?></span>
                                </div>
                                <a class="h6 m-0" href="single.php?slug=series-cortas">Series cortas para maratonear sin perder el fin de semana</a>
                            </div>
                        </div>

                        <div class="d-flex mb-3">
                            <img src="img/news-100x100-4.jpg" style="width: 100px; height: 100px; object-fit: cover;">
                            <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                                <div class="mb-1" style="font-size: 13px;">
                                    <a href="category.php?c=tecnologia">Tecnología</a>
                                    <span class="px-1">/</span>
                                    <span><?= date('d/m/Y') ?></span>
                                </div>
                                <a class="h6 m-0" href="single.php?slug=limpieza-celular">Limpieza del celular: qué borrar para recuperar espacio sin riesgos</a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between bg-light py-2 px-4 mb-3">
                            <h3 class="m-0">Últimas</h3>
                            <a class="text-secondary font-weight-medium text-decoration-none" href="category.php">Ver más</a>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="position-relative mb-3">
                            <img class="img-fluid w-100" src="img/news-500x280-5.jpg" style="object-fit: cover;">
                            <div class="overlay position-relative bg-light">
                                <div class="mb-2" style="font-size: 14px;">
                                    <a href="category.php?c=economia">Economía</a>
                                    <span class="px-1">/</span>
                                    <span><?= date('d/m/Y') ?></span>
                                </div>
                                <a class="h4" href="single.php?slug=ahorro-mensual">Ahorro mensual: cómo automatizarlo sin “sentirlo”</a>
                                <p class="m-0">Pequeñas acciones que hacen una gran diferencia con el paso de las semanas.</p>
                            </div>
                        </div>

                        <div class="d-flex mb-3">
                            <img src="img/news-100x100-5.jpg" style="width: 100px; height: 100px; object-fit: cover;">
                            <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                                <div class="mb-1" style="font-size: 13px;">
                                    <a href="category.php?c=salud">Salud</a>
                                    <span class="px-1">/</span>
                                    <span><?= date('d/m/Y') ?></span>
                                </div>
                                <a class="h6 m-0" href="single.php?slug=hidratacion">Hidratación: cuánto tomar y señales de alerta</a>
                            </div>
                        </div>

                        <div class="d-flex mb-3">
                            <img src="img/news-100x100-1.jpg" style="width: 100px; height: 100px; object-fit: cover;">
                            <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                                <div class="mb-1" style="font-size: 13px;">
                                    <a href="category.php?c=tecnologia">Tecnología</a>
                                    <span class="px-1">/</span>
                                    <span><?= date('d/m/Y') ?></span>
                                </div>
                                <a class="h6 m-0" href="single.php?slug=correo-phishing">Correo falso: cómo detectar phishing en segundos</a>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="position-relative mb-3">
                            <img class="img-fluid w-100" src="img/news-500x280-6.jpg" style="object-fit: cover;">
                            <div class="overlay position-relative bg-light">
                                <div class="mb-2" style="font-size: 14px;">
                                    <a href="category.php?c=deportes">Deportes</a>
                                    <span class="px-1">/</span>
                                    <span><?= date('d/m/Y') ?></span>
                                </div>
                                <a class="h4" href="single.php?slug=caminar-beneficios">Caminar a diario: beneficios y cómo empezar sin lesiones</a>
                                <p class="m-0">No necesitas gimnasio: constancia y técnica valen más que intensidad al inicio.</p>
                            </div>
                        </div>

                        <div class="d-flex mb-3">
                            <img src="img/news-100x100-2.jpg" style="width: 100px; height: 100px; object-fit: cover;">
                            <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                                <div class="mb-1" style="font-size: 13px;">
                                    <a href="category.php?c=entretenimiento">Entretenimiento</a>
                                    <span class="px-1">/</span>
                                    <span><?= date('d/m/Y') ?></span>
                                </div>
                                <a class="h6 m-0" href="single.php?slug=musica-nueva">Novedades musicales: lanzamientos para actualizar tu playlist</a>
                            </div>
                        </div>

                        <div class="d-flex mb-3">
                            <img src="img/news-100x100-3.jpg" style="width: 100px; height: 100px; object-fit: cover;">
                            <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                                <div class="mb-1" style="font-size: 13px;">
                                    <a href="category.php?c=tecnologia">Tecnología</a>
                                    <span class="px-1">/</span>
                                    <span><?= date('d/m/Y') ?></span>
                                </div>
                                <a class="h6 m-0" href="single.php?slug=copias-seguridad">Copias de seguridad: guía rápida para no perder tus archivos</a>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Sidebar derecha -->
            <div class="col-lg-4 pt-3 pt-lg-0">

                <div class="pb-3">
                    <div class="bg-light py-2 px-4 mb-3">
                        <h3 class="m-0">Síguenos</h3>
                    </div>

                    <div class="d-flex mb-3">
                        <a href="#" class="d-block w-50 py-2 px-3 text-white text-decoration-none mr-2" style="background: #39569E;">
                            <small class="fab fa-facebook-f mr-2"></small><small>Facebook</small>
                        </a>
                        <a href="#" class="d-block w-50 py-2 px-3 text-white text-decoration-none ml-2" style="background: #52AAF4;">
                            <small class="fab fa-twitter mr-2"></small><small>Twitter</small>
                        </a>
                    </div>

                    <div class="d-flex mb-3">
                        <a href="#" class="d-block w-50 py-2 px-3 text-white text-decoration-none mr-2" style="background: #0185AE;">
                            <small class="fab fa-linkedin-in mr-2"></small><small>LinkedIn</small>
                        </a>
                        <a href="#" class="d-block w-50 py-2 px-3 text-white text-decoration-none ml-2" style="background: #C8359D;">
                            <small class="fab fa-instagram mr-2"></small><small>Instagram</small>
                        </a>
                    </div>
                </div>

                <div class="mb-3 pb-3">
                    <a href="#"><img class="img-fluid" src="img/news-500x280-4.jpg" alt=""></a>
                </div>

                <div class="pb-3">
                    <div class="bg-light py-2 px-4 mb-3">
                        <h3 class="m-0">Tendencias</h3>
                    </div>

                    <div class="d-flex mb-3">
                        <img src="img/news-100x100-1.jpg" style="width: 100px; height: 100px; object-fit: cover;">
                        <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                            <div class="mb-1" style="font-size: 13px;">
                                <a href="category.php?c=tecnologia">Tecnología</a>
                                <span class="px-1">/</span>
                                <span><?= date('d/m/Y') ?></span>
                            </div>
                            <a class="h6 m-0" href="single.php?slug=seguridad-digital-estafas">Cómo identificar estafas digitales antes de caer</a>
                        </div>
                    </div>

                    <div class="d-flex mb-3">
                        <img src="img/news-100x100-2.jpg" style="width: 100px; height: 100px; object-fit: cover;">
                        <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                            <div class="mb-1" style="font-size: 13px;">
                                <a href="category.php?c=salud">Salud</a>
                                <span class="px-1">/</span>
                                <span><?= date('d/m/Y') ?></span>
                            </div>
                            <a class="h6 m-0" href="single.php?slug=habitos-sueno">Hábitos de sueño: lo que más afecta tu descanso</a>
                        </div>
                    </div>

                    <div class="d-flex mb-3">
                        <img src="img/news-100x100-3.jpg" style="width: 100px; height: 100px; object-fit: cover;">
                        <div class="w-100 d-flex flex-column justify-content-center bg-light px-3" style="height: 100px;">
                            <div class="mb-1" style="font-size: 13px;">
                                <a href="category.php?c=economia">Economía</a>
                                <span class="px-1">/</span>
                                <span><?= date('d/m/Y') ?></span>
                            </div>
                            <a class="h6 m-0" href="single.php?slug=presupuesto-semanal">Presupuesto semanal: método simple para controlar gastos</a>
                        </div>
                    </div>
                </div>

                <div class="pb-3">
                    <div class="bg-light py-2 px-4 mb-3">
                        <h3 class="m-0">Etiquetas</h3>
                    </div>
                    <div class="d-flex flex-wrap m-n1">
                        <a href="#" class="btn btn-sm btn-outline-secondary m-1">Actualidad</a>
                        <a href="#" class="btn btn-sm btn-outline-secondary m-1">Tecnología</a>
                        <a href="#" class="btn btn-sm btn-outline-secondary m-1">Economía</a>
                        <a href="#" class="btn btn-sm btn-outline-secondary m-1">Deportes</a>
                        <a href="#" class="btn btn-sm btn-outline-secondary m-1">Salud</a>
                        <a href="#" class="btn btn-sm btn-outline-secondary m-1">Cultura</a>
                        <a href="#" class="btn btn-sm btn-outline-secondary m-1">Seguridad</a>
                        <a href="#" class="btn btn-sm btn-outline-secondary m-1">IA</a>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>