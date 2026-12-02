<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$paquetes = paquetes_activos();
$pagina = [
    'titulo'      => 'Paquetes de detailing | ' . config('nombre_comercial') . ' · General Roca',
    'descripcion' => 'Paquetes de detailing automotor Básica, Premium y Élite en General Roca, Río Negro. Elegí el tuyo y reservá tu turno.',
    'ruta'        => 'paquetes.php',
];
require __DIR__ . '/includes/header.php';
$hero = ['eyebrow' => 'Paquetes', 'titulo' => 'Paquetes', 'texto' => 'Elegí el nivel de cuidado que necesita tu vehículo.'];
require __DIR__ . '/includes/page-hero.php';
?>

<section class="section">
    <div class="container">
        <?php if ($paquetes): ?>
            <div class="packages-grid packages-grid--<?= min(count($paquetes), 4) ?>">
                <?php foreach ($paquetes as $i => $p) { echo componente_paquete($p, $i); } ?>
            </div>
        <?php else: ?>
            <p class="muted">Pronto publicaremos nuestros paquetes. Consultanos por WhatsApp.</p>
        <?php endif; ?>
        <?php if (config('nota_precios')): ?><p class="note"><?= e(config('nota_precios')) ?></p><?php endif; ?>
        <p class="note">¿Tenés dudas sobre qué paquete elegir? <a href="<?= e(url('contacto.php')) ?>">Escribinos</a> y te asesoramos.</p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
