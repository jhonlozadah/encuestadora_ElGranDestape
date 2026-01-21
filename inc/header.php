<?php
declare(strict_types=1);
require_once __DIR__ . '/../inc/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title  = $page_title  ?? 'El Gran Destape';
$active_page = $active_page ?? 'home';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Noticias, actualidad, Perú, política, economía, deportes, tecnología" name="keywords">
    <meta content="Encuentadora - El Gran Destape" name="description">

    <link href="img/favicon.ico" rel="icon">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.0/css/all.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>

<body>
    <div class="container-fluid">
        <div class="row align-items-center bg-light px-lg-5">
            <div class="col-12 col-md-8">
                <div class="d-flex justify-content-between">
                    <div class="bg-primary text-white text-center py-2" style="width: 100px;">Tendencias</div>
                        <div class="owl-carousel owl-carousel-1 tranding-carousel position-relative d-inline-flex align-items-center ml-3"
                            style="width: calc(100% - 100px); padding-left: 90px;">
                        <?php if (!empty($trending)): ?>
                            <?php foreach ($trending as $t): ?>
                            <div class="text-truncate">
                                <a class="text-secondary" href="single.php?slug=<?= e($t['slug']) ?>">
                                <?= e($t['title']) ?>
                                </a>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-truncate">
                                <span class="text-secondary">Aún no hay tendencias.</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4 text-right d-none d-md-block">
                <?= htmlspecialchars(fecha_es(), ENT_QUOTES, 'UTF-8') ?>
            </div>
        </div>

        <div class="row align-items-center py-2 px-lg-5">
            <div class="col-lg-4">
                <a href="index.php" class="navbar-brand d-none d-lg-block">
                    <h1 class="m-0 display-5 text-uppercase"><span class="text-primary">El Gran</span> Destape</h1>
                </a>
            </div>
        </div>
    </div>

    <div class="container-fluid p-0 mb-3">
        <nav class="navbar navbar-expand-lg bg-light navbar-light py-2 py-lg-0 px-lg-5">
            <a href="index.php" class="navbar-brand d-block d-lg-none">
                <h1 class="m-0 display-5 text-uppercase"><span class="text-primary">El Gran</span> Destape</h1>
            </a>

            <button type="button" class="navbar-toggler" data-toggle="collapse" data-target="#navbarCollapse">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse justify-content-between px-0 px-lg-3" id="navbarCollapse">
                        <!-- MENÚ PRINCIPAL -->
            <div class="navbar-nav mr-auto py-0">
                <a href="<?= BASE_URL ?>/index.php"
                class="nav-item nav-link <?= ($active_page ?? '') === 'home' ? 'active' : '' ?>">
                    Inicio
                </a>

                <a href="<?= BASE_URL ?>/category.php"
                class="nav-item nav-link <?= ($active_page ?? '') === 'categories' ? 'active' : '' ?>">
                    Categorías
                </a>

                <a href="<?= BASE_URL ?>/single.php"
                class="nav-item nav-link <?= ($active_page ?? '') === 'single' ? 'active' : '' ?>">
                    Noticias
                </a>

                <a href="<?= BASE_URL ?>/videos.php"
                class="nav-item nav-link <?= ($active_page ?? '') === 'single' ? 'active' : '' ?>">
                    Videos Virales
                </a>

                <a href="<?= BASE_URL ?>/contact.php"
                class="nav-item nav-link <?= ($active_page ?? '') === 'contact' ? 'active' : '' ?>">
                    Contacto
                </a>
            </div>

            <!-- SESIÓN / PERFIL -->
            <div class="navbar-nav ml-auto align-items-center">

                <?php if (empty($_SESSION['user'])): ?>
                    <!-- NO LOGUEADO -->
                    <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-sm btn-primary px-3 ml-2">
                        <i class="fa fa-user"></i> Iniciar sesión
                    </a>

                <?php else: ?>
                    <!-- LOGUEADO -->
                    <div class="nav-item dropdown ml-2">
                        <a href="#" class="nav-link dropdown-toggle d-flex align-items-center"
                        data-toggle="dropdown">
                            <i class="fa fa-user-circle mr-1"></i>
                            <?= htmlspecialchars((string)($_SESSION['user']['name'] ?? 'Usuario'), ENT_QUOTES, 'UTF-8') ?>
                        </a>

                        <div class="dropdown-menu dropdown-menu-right">

                            <?php if (($_SESSION['user']['role'] ?? 'user') === 'admin'): ?>
                                <a class="dropdown-item" href="<?= BASE_URL ?>/admin/dashboard.php">
                                    <i class="fa fa-cogs mr-2"></i> Panel Admin
                                </a>
                            <?php else: ?>
                                <a class="dropdown-item" href="<?= BASE_URL ?>/user/profile.php">
                                    <i class="fa fa-id-card mr-2"></i> Mi perfil
                                </a>
                            <?php endif; ?>

                            <div class="dropdown-divider"></div>

                            <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/auth/logout.php">
                                <i class="fa fa-sign-out-alt mr-2"></i> Cerrar sesión
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
            </div>
        </nav>
    </div>