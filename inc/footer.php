<?php
declare(strict_types=1);
?>
<style>
    #footerlogo{
        font-size: 32px;
    }
</style>
    <div class="container-fluid bg-light pt-5 px-sm-3 px-md-5">
        <div class="row">
            <div class="col-lg-3 col-md-6 mb-5">
                <a href="index.php" class="navbar-brand">
                    <h1 id="footerlogo" class="mb-2 mt-n2 display-5 text-uppercase"><span class="text-primary">El Gran</span> Destape</h1>
                </a>
                <p>Somos una encuestadora con información clara, rápida y útil. Cobertura de actualidad, tecnología, deportes y más.</p>
                <div class="d-flex justify-content-start mt-4">
                    <a class="btn btn-outline-secondary text-center mr-2 px-0" style="width: 38px; height: 38px;" href="#"><i class="fab fa-twitter"></i></a>
                    <a class="btn btn-outline-secondary text-center mr-2 px-0" style="width: 38px; height: 38px;" href="#"><i class="fab fa-facebook-f"></i></a>
                    <a class="btn btn-outline-secondary text-center mr-2 px-0" style="width: 38px; height: 38px;" href="#"><i class="fab fa-linkedin-in"></i></a>
                    <a class="btn btn-outline-secondary text-center mr-2 px-0" style="width: 38px; height: 38px;" href="#"><i class="fab fa-instagram"></i></a>
                    <a class="btn btn-outline-secondary text-center mr-2 px-0" style="width: 38px; height: 38px;" href="#"><i class="fab fa-youtube"></i></a>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-5">
                <h4 class="font-weight-bold mb-4">Categorías</h4>
                <div class="d-flex flex-wrap m-n1">
                    <a href="category.php?c=politica" class="btn btn-sm btn-outline-secondary m-1">Política</a>
                    <a href="category.php?c=economia" class="btn btn-sm btn-outline-secondary m-1">Economía</a>
                    <a href="category.php?c=tecnologia" class="btn btn-sm btn-outline-secondary m-1">Tecnología</a>
                    <a href="category.php?c=deportes" class="btn btn-sm btn-outline-secondary m-1">Deportes</a>
                    <a href="category.php?c=salud" class="btn btn-sm btn-outline-secondary m-1">Salud</a>
                    <a href="category.php?c=entretenimiento" class="btn btn-sm btn-outline-secondary m-1">Entretenimiento</a>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-5">
                <h4 class="font-weight-bold mb-4">Etiquetas</h4>
                <div class="d-flex flex-wrap m-n1">
                    <a href="#" class="btn btn-sm btn-outline-secondary m-1">Actualidad</a>
                    <a href="#" class="btn btn-sm btn-outline-secondary m-1">Opinión</a>
                    <a href="#" class="btn btn-sm btn-outline-secondary m-1">Seguridad</a>
                    <a href="#" class="btn btn-sm btn-outline-secondary m-1">Ciencia</a>
                    <a href="#" class="btn btn-sm btn-outline-secondary m-1">IA</a>
                    <a href="#" class="btn btn-sm btn-outline-secondary m-1">Consumo</a>
                </div>
            </div>

            <div class="col-lg-3 col-md-6 mb-5">
                <h4 class="font-weight-bold mb-4">Enlaces</h4>
                <div class="d-flex flex-column justify-content-start">
                    <a class="text-secondary mb-2" href="#"><i class="fa fa-angle-right text-dark mr-2"></i>Sobre nosotros</a>
                    <a class="text-secondary mb-2" href="#"><i class="fa fa-angle-right text-dark mr-2"></i>Publicidad</a>
                    <a class="text-secondary mb-2" href="#"><i class="fa fa-angle-right text-dark mr-2"></i>Privacidad</a>
                    <a class="text-secondary mb-2" href="#"><i class="fa fa-angle-right text-dark mr-2"></i>Términos</a>
                    <a class="text-secondary" href="contact.php"><i class="fa fa-angle-right text-dark mr-2"></i>Contacto</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid py-4 px-sm-3 px-md-5">
        <p class="m-0 text-center">
            &copy; <a class="font-weight-bold" href="#">El Gran Destape</a>. Todos los derechos reservados.
        </p>
    </div>

    <a href="#" class="btn btn-dark back-to-top"><i class="fa fa-angle-up"></i></a>

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="mail/jqBootstrapValidation.min.js"></script>
    <script src="mail/contact.js"></script>
    <script src="js/main.js"></script>
</body>
</html>
