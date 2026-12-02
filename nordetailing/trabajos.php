<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$trabajos = trabajos_publicados();
$pagina = [
    'titulo'      => 'Trabajos realizados | ' . config('nombre_comercial') . ' · Detailing en General Roca',
    'descripcion' => 'Galería de trabajos de detailing, pulido de carrocería y pulido de ópticas realizados por Nör Detailing en General Roca, Río Negro.',
    'ruta'        => 'trabajos.php',
];
require __DIR__ . '/includes/header.php';
$hero = ['eyebrow' => 'Trabajos', 'titulo' => 'Trabajos realizados', 'texto' => 'Algunos de los vehículos que pasaron por Nör Detailing.'];
require __DIR__ . '/includes/page-hero.php';
?>

<section class="section">
    <div class="container">
        <?= componente_galeria($trabajos, true) ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
