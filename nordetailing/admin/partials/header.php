<?php
/**
 * Cabecera del panel. Definir $tituloAdmin antes de incluir.
 * La protección de la ruta se hace con requiere_admin() en cada página.
 */
declare(strict_types=1);

$adminActual = admin_actual();
$paginaAdmin = pagina_actual();
$pendientes  = (int) db()->query("SELECT COUNT(*) FROM turnos WHERE estado = 'pendiente'")->fetchColumn();
$noLeidas    = (int) db()->query('SELECT COUNT(*) FROM consultas WHERE leida = 0')->fetchColumn();

$menuAdmin = [
    'index.php'          => ['Dashboard', 'spark', 0],
    'turnos.php'         => ['Turnos', 'calendar', $pendientes],
    'consultas.php'      => ['Consultas', 'mail', $noLeidas],
    'clientes.php'       => ['Clientes', 'user', 0],
    'servicios.php'      => ['Servicios', 'pulido', 0],
    'paquetes.php'       => ['Paquetes', 'shield', 0],
    'trabajos.php'       => ['Trabajos', 'expand', 0],
    'disponibilidad.php' => ['Disponibilidad', 'clock', 0],
    'configuracion.php'  => ['Configuración', 'interior', 0],
];
?>
<!DOCTYPE html>
<html lang="es-AR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($tituloAdmin ?? 'Panel') ?> | Panel <?= e(config('nombre_comercial')) ?></title>
    <link rel="icon" href="<?= e(url('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,700&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>?v=1.0">
    <link rel="stylesheet" href="<?= e(url('css/admin.css')) ?>?v=1.0">
</head>
<body class="admin">
<a class="skip-link" href="#admin-main">Saltar al contenido</a>
<aside class="admin-side" id="admin-side" data-admin-side>
    <div class="admin-side__top">
        <a class="logo" href="<?= e(url('admin/index.php')) ?>">
            <span class="logo__mark">N<span class="logo__o">O</span>R</span>
            <span class="logo__sub">Panel</span>
        </a>
    </div>
    <nav class="admin-nav" aria-label="Menú del panel">
        <?php foreach ($menuAdmin as $archivo => [$texto, $ic, $contador]): ?>
            <a class="admin-nav__link<?= $paginaAdmin === $archivo ? ' is-active' : '' ?>" href="<?= e(url('admin/' . $archivo)) ?>"<?= $paginaAdmin === $archivo ? ' aria-current="page"' : '' ?>>
                <?= icono($ic) ?><span><?= e($texto) ?></span>
                <?php if ($contador > 0): ?><span class="admin-nav__count"><?= $contador ?></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="admin-side__bottom">
        <a class="admin-nav__link" href="<?= e(url()) ?>" target="_blank" rel="noopener"><?= icono('arrow') ?><span>Ver sitio</span></a>
        <form method="post" action="<?= e(url('admin/logout.php')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="admin-nav__link admin-nav__logout"><?= icono('user') ?><span>Cerrar sesión</span></button>
        </form>
    </div>
</aside>
<div class="admin-overlay" data-admin-overlay></div>

<div class="admin-wrap">
    <header class="admin-top">
        <button class="admin-burger" type="button" aria-controls="admin-side" aria-expanded="false" aria-label="Abrir menú" data-admin-toggle>
            <span></span><span></span><span></span>
        </button>
        <h1 class="admin-top__title"><?= e($tituloAdmin ?? 'Panel') ?></h1>
        <span class="admin-top__user"><?= icono('user') ?> <?= e($adminActual['nombre'] ?? '') ?></span>
    </header>
    <main class="admin-main" id="admin-main">
        <?= render_flashes() ?>
