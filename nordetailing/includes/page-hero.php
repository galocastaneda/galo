<?php
/** Encabezado de páginas internas. Requiere $hero = ['eyebrow'=>..., 'titulo'=>..., 'texto'=>...]. */
?>
<section class="page-hero" aria-labelledby="page-title">
    <div class="hero__glow" aria-hidden="true"></div>
    <div class="container">
        <nav class="breadcrumb" aria-label="Ruta de navegación">
            <a href="<?= e(url()) ?>">Inicio</a><span aria-hidden="true">/</span><span aria-current="page"><?= e($hero['eyebrow']) ?></span>
        </nav>
        <h1 class="page-hero__title hero__in" id="page-title" style="--d:60ms"><?= e($hero['titulo']) ?><span class="accent">.</span></h1>
        <?php if (!empty($hero['texto'])): ?><p class="page-hero__text hero__in" style="--d:160ms"><?= e($hero['texto']) ?></p><?php endif; ?>
    </div>
</section>
