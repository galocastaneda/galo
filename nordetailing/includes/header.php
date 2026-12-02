<?php
/**
 * Cabecera pública.
 * Antes de incluir este archivo se puede definir $pagina con:
 *   titulo, descripcion, ruta (para canonical), og_imagen, clase_body
 */
declare(strict_types=1);

$pagina ??= [];
$nombreNegocio = config('nombre_comercial', 'Nör Detailing');
$tituloSeo   = $pagina['titulo'] ?? config('seo_titulo', $nombreNegocio);
$descSeo     = $pagina['descripcion'] ?? config('seo_descripcion');
$rutaActual  = $pagina['ruta'] ?? '';
$canonical   = url_absoluta($rutaActual);
$ogImagenCfg = config('hero_imagen');
$ogImagen    = $pagina['og_imagen'] ?? ($ogImagenCfg !== '' ? url_absoluta($ogImagenCfg) : url_absoluta('img/og-nordetailing.png'));
$actual      = pagina_actual();

$menu = [
    'index.php'     => 'Inicio',
    'servicios.php' => 'Servicios',
    'paquetes.php'  => 'Paquetes',
    'trabajos.php'  => 'Trabajos',
    'contacto.php'  => 'Contacto',
];
?>
<!DOCTYPE html>
<html lang="es-AR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($tituloSeo) ?></title>
    <meta name="description" content="<?= e($descSeo) ?>">
    <link rel="canonical" href="<?= e($canonical) ?>">
    <meta name="theme-color" content="#0B0D0C">
    <meta name="robots" content="index, follow">

    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:locale" content="es_AR">
    <meta property="og:site_name" content="<?= e($nombreNegocio) ?>">
    <meta property="og:title" content="<?= e($tituloSeo) ?>">
    <meta property="og:description" content="<?= e($descSeo) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e($ogImagen) ?>">
    <meta name="twitter:card" content="summary_large_image">

    <link rel="icon" href="<?= e(url('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,700&family=Montserrat:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>?v=1.0">

    <script type="application/ld+json">
    <?= json_encode([
        '@context' => 'https://schema.org',
        '@type'    => 'AutoWash',
        'name'     => $nombreNegocio,
        'description' => config('seo_descripcion'),
        'url'      => url_absoluta(),
        'image'    => $ogImagen,
        'telephone'=> config('telefono_visible') ?: null,
        'areaServed' => 'General Roca, Río Negro',
        'address'  => array_filter([
            '@type'           => 'PostalAddress',
            'streetAddress'   => config('direccion') ?: null,
            'addressLocality' => 'General Roca',
            'addressRegion'   => 'Río Negro',
            'addressCountry'  => 'AR',
        ]),
        'sameAs'   => array_values(array_filter([instagram_link()])),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>
    </script>
</head>
<body class="<?= e($pagina['clase_body'] ?? '') ?>">
<a class="skip-link" href="#contenido">Saltar al contenido</a>

<header class="site-header" id="top" data-header>
    <div class="container site-header__inner">
        <a class="logo" href="<?= e(url()) ?>" aria-label="<?= e($nombreNegocio) ?> — Inicio">
            <span class="logo__mark">N<span class="logo__o">O</span>R</span>
            <span class="logo__sub">Detailing</span>
        </a>

        <nav class="nav" id="nav-principal" aria-label="Navegación principal" data-nav>
            <ul class="nav__list">
                <?php foreach ($menu as $archivo => $texto): ?>
                    <li><a class="nav__link<?= $actual === $archivo ? ' is-active' : '' ?>" href="<?= e(url($archivo === 'index.php' ? '' : $archivo)) ?>"<?= $actual === $archivo ? ' aria-current="page"' : '' ?>><?= e($texto) ?></a></li>
                <?php endforeach; ?>
            </ul>
            <a class="btn btn--primary btn--sm nav__cta" href="<?= e(url('reservar.php')) ?>">Reservar turno</a>
        </nav>

        <button class="nav-toggle" type="button" aria-controls="nav-principal" aria-expanded="false" aria-label="Abrir menú" data-nav-toggle>
            <span></span><span></span><span></span>
        </button>
    </div>
</header>

<main id="contenido">
