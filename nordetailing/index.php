<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$servicios = servicios_activos();
$paquetes  = paquetes_activos();
$trabajos  = trabajos_publicados(6);
$heroImg   = config('hero_imagen');

$pagina = [
    'titulo'      => config('seo_titulo'),
    'descripcion' => config('seo_descripcion'),
    'ruta'        => '',
    'clase_body'  => 'page-home',
];
require __DIR__ . '/includes/header.php';
?>

<!-- ================= HERO ================= -->
<section class="hero<?= $heroImg ? ' hero--photo' : '' ?>" aria-labelledby="hero-title">
    <?php if ($heroImg): ?>
        <div class="hero__photo">
            <img src="<?= e(url($heroImg)) ?>" alt="" fetchpriority="high" decoding="async">
        </div>
    <?php endif; ?>
    <div class="hero__glow" aria-hidden="true"></div>
    <div class="container hero__inner">
        <div class="hero__content">
            <p class="eyebrow hero__in" style="--d:0ms"><span class="eyebrow__dot"></span>Detailing automotor · General Roca, Río Negro</p>
            <h1 class="hero__title hero__in" id="hero-title" style="--d:120ms"><?= e(config('eslogan', 'Devolvemos el brillo original a tu vehículo')) ?><span class="accent">.</span></h1>
            <p class="hero__text hero__in" style="--d:240ms"><?= e(config('hero_texto')) ?></p>
            <div class="hero__actions hero__in" style="--d:360ms">
                <a class="btn btn--primary btn--lg" href="<?= e(url('reservar.php')) ?>"><?= icono('calendar') ?> Consultar turno</a>
                <a class="btn btn--ghost btn--lg" href="#servicios">Ver servicios</a>
            </div>
        </div>
        <?php if (!$heroImg): ?>
            <div class="hero__visual hero__in" style="--d:200ms">
                <?php require __DIR__ . '/includes/hero-car.php'; ?>
            </div>
        <?php endif; ?>
    </div>
    <a class="hero__scroll" href="#servicios" aria-label="Bajar a servicios"><span></span></a>
</section>

<!-- ================= PILARES ================= -->
<section class="pillars" aria-label="Por qué elegirnos">
    <div class="container pillars__grid">
        <div class="pillar reveal"><?= icono('user') ?><div><h2>Atención personalizada</h2><p>Cada vehículo se trabaja según su estado y lo que necesitás.</p></div></div>
        <div class="pillar reveal" style="--d:80ms"><?= icono('calendar') ?><div><h2>Turnos coordinados</h2><p>Reservás tu lugar y confirmamos el horario con vos.</p></div></div>
        <?php if (config_bool('retiro_domicilio')): ?>
            <div class="pillar reveal" style="--d:160ms"><?= icono('truck') ?><div><h2>Retiro a domicilio</h2><p><?= e(config('retiro_domicilio_texto')) ?></p></div></div>
        <?php else: ?>
            <div class="pillar reveal" style="--d:160ms"><?= icono('shield') ?><div><h2>Cuidado en cada detalle</h2><p>Trabajamos con dedicación para cuidar tu vehículo.</p></div></div>
        <?php endif; ?>
    </div>
</section>

<!-- ================= SERVICIOS ================= -->
<section class="section" id="servicios" aria-labelledby="servicios-title">
    <div class="container">
        <div class="section-head reveal">
            <p class="eyebrow"><span class="eyebrow__dot"></span>Servicios</p>
            <h2 class="section-title" id="servicios-title">Cuidado profesional, por dentro y por fuera</h2>
            <p class="section-lead">Elegí el servicio que necesita tu vehículo y consultanos disponibilidad.</p>
        </div>
        <?php if ($servicios): ?>
            <div class="services-grid">
                <?php foreach ($servicios as $i => $s) { echo componente_servicio($s, $i); } ?>
            </div>
        <?php else: ?>
            <p class="muted">Pronto publicaremos nuestros servicios.</p>
        <?php endif; ?>
        <?php if (config('nota_precios')): ?><p class="note"><?= e(config('nota_precios')) ?></p><?php endif; ?>
    </div>
</section>

<!-- ================= PAQUETES ================= -->
<?php if ($paquetes): ?>
<section class="section section--alt" id="paquetes" aria-labelledby="paquetes-title">
    <div class="container">
        <div class="section-head section-head--center reveal">
            <p class="eyebrow"><span class="eyebrow__dot"></span>Paquetes</p>
            <h2 class="section-title" id="paquetes-title">Elegí el nivel de cuidado</h2>
            <p class="section-lead">Combinaciones pensadas para cada necesidad. Consultanos y armamos el turno.</p>
        </div>
        <div class="packages-grid packages-grid--<?= min(count($paquetes), 4) ?>">
            <?php foreach ($paquetes as $i => $p) { echo componente_paquete($p, $i); } ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ================= TRABAJOS ================= -->
<section class="section" id="trabajos" aria-labelledby="trabajos-title">
    <div class="container">
        <div class="section-head section-head--row reveal">
            <div>
                <p class="eyebrow"><span class="eyebrow__dot"></span>Trabajos</p>
                <h2 class="section-title" id="trabajos-title">Resultados que se notan</h2>
            </div>
            <?php if ($trabajos): ?>
                <a class="link-arrow" href="<?= e(url('trabajos.php')) ?>">Ver galería completa <?= icono('arrow') ?></a>
            <?php endif; ?>
        </div>
        <?= componente_galeria($trabajos) ?>
    </div>
</section>

<!-- ================= SOBRE NOSOTROS ================= -->
<section class="section about" id="nosotros" aria-labelledby="about-title">
    <div class="container about__grid">
        <div class="about__visual reveal" aria-hidden="true">
            <div class="about__badge">
                <span class="logo__mark">N<span class="logo__o">O</span>R</span>
                <span class="about__badge-sub">General Roca · Río Negro</span>
            </div>
            <div class="about__rings"><span></span><span></span><span></span></div>
        </div>
        <div class="about__content reveal" style="--d:120ms">
            <p class="eyebrow"><span class="eyebrow__dot"></span>Nosotros</p>
            <h2 class="section-title" id="about-title"><?= e(config('sobre_titulo')) ?></h2>
            <p class="about__text"><?= e_nl(config('sobre_texto')) ?></p>
            <ul class="about__list">
                <li><?= icono('check') ?> Atención personalizada en cada turno</li>
                <li><?= icono('check') ?> Detailing interior y exterior</li>
                <li><?= icono('check') ?> Pulido de carrocería y de ópticas</li>
            </ul>
        </div>
    </div>
</section>

<!-- ================= CTA ================= -->
<section class="cta-band" aria-labelledby="cta-title">
    <div class="container cta-band__inner reveal">
        <div>
            <h2 id="cta-title" class="cta-band__title">¿Listo para que tu vehículo vuelva a brillar?</h2>
            <p class="cta-band__text">Solicitá tu turno online. Te confirmamos disponibilidad a la brevedad.</p>
        </div>
        <div class="cta-band__actions">
            <a class="btn btn--dark btn--lg" href="<?= e(url('reservar.php')) ?>">Reservar turno</a>
            <?php if (whatsapp_link()): ?>
                <a class="btn btn--line-dark btn--lg" href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener"><?= icono('whatsapp') ?> WhatsApp</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ================= CONTACTO ================= -->
<section class="section" id="contacto" aria-labelledby="contacto-title">
    <div class="container contact__grid">
        <div class="reveal">
            <p class="eyebrow"><span class="eyebrow__dot"></span>Contacto</p>
            <h2 class="section-title" id="contacto-title">Hablemos de tu vehículo</h2>
            <p class="section-lead">Escribinos por WhatsApp, Instagram o dejanos tu consulta.</p>
            <?= componente_datos_contacto() ?>
            <a class="btn btn--primary" href="<?= e(url('reservar.php')) ?>"><?= icono('calendar') ?> Consultar disponibilidad</a>
        </div>
        <div class="reveal" style="--d:120ms">
            <?= componente_form_contacto() ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
