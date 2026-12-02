<?php
declare(strict_types=1);

$wa = whatsapp_link();
$ig = instagram_link();
?>
</main>

<footer class="site-footer">
    <div class="container site-footer__grid">
        <div class="site-footer__brand">
            <a class="logo" href="<?= e(url()) ?>" aria-label="<?= e(config('nombre_comercial')) ?> — Inicio">
                <span class="logo__mark">N<span class="logo__o">O</span>R</span>
                <span class="logo__sub">Detailing</span>
            </a>
            <p class="site-footer__tagline"><?= e(config('eslogan')) ?>.</p>
        </div>

        <nav class="site-footer__col" aria-label="Secciones">
            <h2 class="site-footer__title">Secciones</h2>
            <ul>
                <li><a href="<?= e(url('servicios.php')) ?>">Servicios</a></li>
                <li><a href="<?= e(url('paquetes.php')) ?>">Paquetes</a></li>
                <li><a href="<?= e(url('trabajos.php')) ?>">Trabajos</a></li>
                <li><a href="<?= e(url('reservar.php')) ?>">Reservar turno</a></li>
                <li><a href="<?= e(url('contacto.php')) ?>">Contacto</a></li>
            </ul>
        </nav>

        <div class="site-footer__col">
            <h2 class="site-footer__title">Contacto</h2>
            <ul class="site-footer__contact">
                <li><?= icono('pin') ?><span><?= e(config('ubicacion')) ?></span></li>
                <?php if ($wa): ?>
                    <li><?= icono('whatsapp') ?><a href="<?= e($wa) ?>" target="_blank" rel="noopener">WhatsApp<?= config('telefono_visible') ? ' · ' . e(config('telefono_visible')) : '' ?></a></li>
                <?php endif; ?>
                <?php if ($ig): ?>
                    <li><?= icono('instagram') ?><a href="<?= e($ig) ?>" target="_blank" rel="noopener">@<?= e(instagram_usuario()) ?></a></li>
                <?php endif; ?>
                <?php if (config('horarios_texto')): ?>
                    <li><?= icono('clock') ?><span><?= e(config('horarios_texto')) ?></span></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
    <div class="container site-footer__bottom">
        <p>© <?= date('Y') ?> <?= e(config('nombre_comercial')) ?> · General Roca, Río Negro</p>
        <a href="#top" class="site-footer__up">Volver arriba ↑</a>
    </div>
</footer>

<?php if ($wa): ?>
<a class="wa-float" href="<?= e($wa) ?>" target="_blank" rel="noopener" aria-label="Escribinos por WhatsApp">
    <?= icono('whatsapp') ?>
</a>
<?php endif; ?>

<script src="<?= e(url('js/app.js')) ?>?v=1.0" defer></script>
</body>
</html>
