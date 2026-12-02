<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

/* ---------- Procesar formulario de consulta ---------- */
if (es_post()) {
    csrf_verificar();

    // Honeypot anti-spam: si el campo oculto viene completo, se descarta en silencio
    if (post('sitio_web') !== '') {
        flash('ok', '¡Gracias! Recibimos tu consulta.');
        redirect('contacto.php#formulario');
    }

    $datos = [
        'nombre'   => post('nombre'),
        'telefono' => post('telefono'),
        'email'    => post('email'),
        'mensaje'  => post('mensaje'),
    ];
    $errores = [];
    if (largo($datos['nombre']) < 3 || largo($datos['nombre']) > 120) {
        $errores[] = 'Ingresá tu nombre y apellido.';
    }
    $tel = normalizar_telefono($datos['telefono']);
    if (strlen($tel) < 8 || strlen($tel) > 15) {
        $errores[] = 'Ingresá un teléfono válido (con característica).';
    }
    if ($datos['email'] !== '' && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El email no es válido.';
    }
    if (largo($datos['mensaje']) < 10 || largo($datos['mensaje']) > 2000) {
        $errores[] = 'Escribí tu consulta (entre 10 y 2000 caracteres).';
    }

    // Límite por IP: máximo 5 consultas por hora
    $st = db()->prepare('SELECT COUNT(*) FROM consultas WHERE ip_origen = ? AND creado_en > (NOW() - INTERVAL 1 HOUR)');
    $st->execute([client_ip()]);
    if ((int) $st->fetchColumn() >= 5) {
        $errores[] = 'Recibimos varias consultas desde tu conexión. Probá más tarde o escribinos por WhatsApp.';
    }

    if ($errores) {
        old_set($datos);
        foreach ($errores as $err) { flash('error', $err); }
        redirect('contacto.php#formulario');
    }

    db()->prepare('INSERT INTO consultas (nombre, telefono, email, mensaje, ip_origen) VALUES (?, ?, ?, ?, ?)')
        ->execute([$datos['nombre'], $tel, $datos['email'] ?: null, $datos['mensaje'], client_ip()]);
    old_clear();
    flash('ok', '¡Gracias, ' . $datos['nombre'] . '! Recibimos tu consulta y te vamos a responder a la brevedad.');
    redirect('contacto.php#formulario');
}

$pagina = [
    'titulo'      => 'Contacto | ' . config('nombre_comercial') . ' · Detailing en General Roca',
    'descripcion' => 'Contactá a Nör Detailing en General Roca, Río Negro. WhatsApp, Instagram y formulario de consultas para detailing y pulido.',
    'ruta'        => 'contacto.php',
];
require __DIR__ . '/includes/header.php';
$hero = ['eyebrow' => 'Contacto', 'titulo' => 'Contacto', 'texto' => 'Consultanos por servicios, paquetes o disponibilidad de turnos.'];
require __DIR__ . '/includes/page-hero.php';
?>

<section class="section">
    <div class="container contact__grid">
        <div class="reveal">
            <h2 class="section-title section-title--sm">Datos de contacto</h2>
            <?= componente_datos_contacto() ?>
            <div class="contact__actions">
                <a class="btn btn--primary" href="<?= e(url('reservar.php')) ?>"><?= icono('calendar') ?> Consultar disponibilidad</a>
                <?php if (whatsapp_link()): ?>
                    <a class="btn btn--ghost" href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener"><?= icono('whatsapp') ?> WhatsApp</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="reveal" id="formulario" style="--d:120ms">
            <h2 class="section-title section-title--sm">Dejanos tu consulta</h2>
            <?= render_flashes() ?>
            <?= componente_form_contacto() ?>
            <?php old_clear(); ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
