<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: application/xml; charset=utf-8');
$paginas = ['' => '1.0', 'servicios.php' => '0.9', 'paquetes.php' => '0.8', 'trabajos.php' => '0.8', 'reservar.php' => '0.8', 'contacto.php' => '0.7'];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($paginas as $ruta => $prioridad): ?>
    <url><loc><?= e(url_absoluta($ruta)) ?></loc><changefreq>weekly</changefreq><priority><?= $prioridad ?></priority></url>
<?php endforeach; ?>
</urlset>
