<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$servicios = servicios_activos();
$pagina = [
    'titulo'      => 'Servicios de detailing en General Roca | ' . config('nombre_comercial'),
    'descripcion' => 'Detailing interior y exterior, pulido de carrocería y abrillantado, y pulido de ópticas en General Roca, Río Negro. Consultá tu turno.',
    'ruta'        => 'servicios.php',
];
require __DIR__ . '/includes/header.php';
$hero = ['eyebrow' => 'Servicios', 'titulo' => 'Servicios de detailing', 'texto' => 'Detailing automotor en General Roca: cuidado interior, exterior, pulido de carrocería y pulido de ópticas.'];
require __DIR__ . '/includes/page-hero.php';
?>

<section class="section">
    <div class="container">
        <?php if (!$servicios): ?>
            <p class="muted">Pronto publicaremos nuestros servicios.</p>
        <?php endif; ?>
        <div class="service-rows">
            <?php foreach ($servicios as $i => $s):
                $precio = formato_precio($s['precio'], (bool) $s['precio_desde']); ?>
                <article class="service-row reveal<?= $i % 2 ? ' service-row--flip' : '' ?>" id="<?= e($s['slug']) ?>">
                    <div class="service-row__media">
                        <?php if ($s['imagen']): ?>
                            <img src="<?= e(url($s['imagen'])) ?>" alt="<?= e($s['nombre']) ?>" loading="lazy" decoding="async">
                        <?php else: ?>
                            <div class="service-card__art service-card__art--lg" aria-hidden="true">
                                <span class="service-card__num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                <?= icono($s['icono'] ?: 'spark', 'service-card__icon') ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="service-row__body">
                        <span class="service-row__num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <h2 class="service-row__title"><?= e($s['nombre']) ?></h2>
                        <p class="service-row__lead"><?= e($s['descripcion_corta']) ?></p>
                        <?php if ($s['descripcion']): ?><p class="service-row__text"><?= e_nl($s['descripcion']) ?></p><?php endif; ?>
                        <div class="service-row__foot">
                            <?php if ($precio !== ''): ?><span class="price<?= $precio === 'A consultar' ? ' price--muted' : '' ?>"><?= e($precio) ?></span><?php endif; ?>
                            <a class="btn btn--primary" href="<?= e(url('reservar.php?servicio=' . (int) $s['id'])) ?>">Reservar</a>
                            <?php if (whatsapp_link()): ?>
                                <a class="btn btn--ghost" href="<?= e(whatsapp_link('Hola Nör Detailing, quisiera consultar por: ' . $s['nombre'] . '.')) ?>" target="_blank" rel="noopener"><?= icono('whatsapp') ?> Consultar</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if (config('nota_precios')): ?><p class="note"><?= e(config('nota_precios')) ?></p><?php endif; ?>
    </div>
</section>

<section class="cta-band">
    <div class="container cta-band__inner reveal">
        <div>
            <h2 class="cta-band__title">¿Buscás una combinación de servicios?</h2>
            <p class="cta-band__text">Mirá nuestros paquetes Básica, Premium y Élite.</p>
        </div>
        <div class="cta-band__actions"><a class="btn btn--dark btn--lg" href="<?= e(url('paquetes.php')) ?>">Ver paquetes</a></div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
