<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
requiere_admin();

$pdo = db();
$stats = [
    'pendientes'  => (int) $pdo->query("SELECT COUNT(*) FROM turnos WHERE estado = 'pendiente'")->fetchColumn(),
    'confirmados' => (int) $pdo->query("SELECT COUNT(*) FROM turnos WHERE estado = 'confirmado' AND fecha >= CURDATE()")->fetchColumn(),
    'clientes'    => (int) $pdo->query('SELECT COUNT(*) FROM clientes')->fetchColumn(),
    'servicios'   => (int) $pdo->query('SELECT COUNT(*) FROM servicios WHERE activo = 1')->fetchColumn(),
];

$proximos = $pdo->query(
    "SELECT t.id, t.fecha, t.hora, t.estado, c.nombre, v.marca, v.modelo, s.nombre AS servicio, p.nombre AS paquete
     FROM turnos t JOIN clientes c ON c.id = t.cliente_id
     LEFT JOIN vehiculos v ON v.id = t.vehiculo_id
     LEFT JOIN servicios s ON s.id = t.servicio_id
     LEFT JOIN paquetes p ON p.id = t.paquete_id
     WHERE t.estado = 'confirmado' AND t.fecha >= CURDATE()
     ORDER BY t.fecha, t.hora LIMIT 6"
)->fetchAll();

$solicitudes = $pdo->query(
    "SELECT t.id, t.fecha, t.hora, t.estado, t.creado_en, c.nombre, c.telefono, s.nombre AS servicio, p.nombre AS paquete
     FROM turnos t JOIN clientes c ON c.id = t.cliente_id
     LEFT JOIN servicios s ON s.id = t.servicio_id
     LEFT JOIN paquetes p ON p.id = t.paquete_id
     ORDER BY t.creado_en DESC LIMIT 8"
)->fetchAll();

$consultas = $pdo->query('SELECT id, nombre, telefono, mensaje, leida, creado_en FROM consultas ORDER BY creado_en DESC LIMIT 5')->fetchAll();

// Avisos de configuración pendiente
$avisos = [];
if ((int) $pdo->query('SELECT COUNT(*) FROM horarios_disponibles WHERE activo = 1')->fetchColumn() === 0) {
    $avisos[] = ['disponibilidad.php', 'Todavía no cargaste horarios de atención: los clientes proponen el horario libremente.'];
}
if ((int) $pdo->query('SELECT COUNT(*) FROM servicios WHERE activo = 1 AND precio IS NOT NULL')->fetchColumn() === 0) {
    $avisos[] = ['servicios.php', 'Ningún servicio tiene precio cargado: se muestran como "A consultar".'];
}
if ((int) $pdo->query('SELECT COUNT(*) FROM trabajos')->fetchColumn() === 0) {
    $avisos[] = ['trabajos.php', 'La galería está vacía. Subí fotos reales de tus trabajos.'];
}
$st = $pdo->prepare('SELECT password_hash FROM administradores WHERE id = ?');
$st->execute([admin_actual()['id']]);
if (password_verify('NorDetailing2026!', (string) $st->fetchColumn())) {
    $avisos[] = ['configuracion.php#cuenta', 'Estás usando la contraseña inicial. Cambiala desde Configuración > Mi cuenta.'];
}

$tituloAdmin = 'Dashboard';
require __DIR__ . '/partials/header.php';
?>

<?php if ($avisos): ?>
    <div class="panel panel--notice">
        <h2 class="panel__title">Para completar antes de publicar</h2>
        <ul class="todo">
            <?php foreach ($avisos as [$link, $txt]): ?>
                <li><a href="<?= e(url('admin/' . $link)) ?>"><?= e($txt) ?> <?= icono('arrow') ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="stats">
    <a class="stat stat--warn" href="<?= e(url('admin/turnos.php?estado=pendiente')) ?>"><span class="stat__label">Turnos pendientes</span><span class="stat__value"><?= $stats['pendientes'] ?></span></a>
    <a class="stat stat--ok" href="<?= e(url('admin/turnos.php?estado=confirmado')) ?>"><span class="stat__label">Confirmados próximos</span><span class="stat__value"><?= $stats['confirmados'] ?></span></a>
    <a class="stat" href="<?= e(url('admin/clientes.php')) ?>"><span class="stat__label">Clientes registrados</span><span class="stat__value"><?= $stats['clientes'] ?></span></a>
    <a class="stat" href="<?= e(url('admin/servicios.php')) ?>"><span class="stat__label">Servicios activos</span><span class="stat__value"><?= $stats['servicios'] ?></span></a>
</div>

<div class="grid-2">
    <section class="panel">
        <div class="panel__head"><h2 class="panel__title">Últimas solicitudes de turno</h2><a class="link-arrow" href="<?= e(url('admin/turnos.php')) ?>">Ver todas <?= icono('arrow') ?></a></div>
        <?php if ($solicitudes): ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Cliente</th><th>Fecha pedida</th><th>Servicio</th><th>Estado</th></tr></thead>
                <tbody>
                <?php foreach ($solicitudes as $t): ?>
                    <tr>
                        <td><a href="<?= e(url('admin/turnos.php?id=' . (int) $t['id'])) ?>"><strong><?= e($t['nombre']) ?></strong></a><br><span class="muted small">Recibido <?= e(date('d/m H:i', strtotime($t['creado_en']))) ?></span></td>
                        <td><?= e(date('d/m/Y', strtotime($t['fecha']))) ?> · <?= e(hora_corta($t['hora'])) ?></td>
                        <td><?= e($t['servicio'] ?: $t['paquete'] ?: '—') ?></td>
                        <td><span class="badge badge--<?= e($t['estado']) ?>"><?= e(estados_turno()[$t['estado']]) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php else: ?>
            <p class="empty">Todavía no hay solicitudes de turno.</p>
        <?php endif; ?>
    </section>

    <div class="stack">
        <section class="panel">
            <div class="panel__head"><h2 class="panel__title">Próximos turnos confirmados</h2></div>
            <?php if ($proximos): ?>
                <ul class="agenda">
                    <?php foreach ($proximos as $t): ?>
                        <li>
                            <a href="<?= e(url('admin/turnos.php?id=' . (int) $t['id'])) ?>">
                                <span class="agenda__date"><strong><?= e(date('d', strtotime($t['fecha']))) ?></strong><?= e(['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'][(int) date('n', strtotime($t['fecha'])) - 1]) ?></span>
                                <span><strong><?= e(hora_corta($t['hora'])) ?> · <?= e($t['nombre']) ?></strong><br><span class="muted small"><?= e(trim(($t['marca'] ?? '') . ' ' . ($t['modelo'] ?? ''))) ?> — <?= e($t['servicio'] ?: $t['paquete'] ?: '') ?></span></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="empty">No hay turnos confirmados próximos.</p>
            <?php endif; ?>
        </section>

        <section class="panel">
            <div class="panel__head"><h2 class="panel__title">Últimas consultas</h2><a class="link-arrow" href="<?= e(url('admin/consultas.php')) ?>">Ver todas <?= icono('arrow') ?></a></div>
            <?php if ($consultas): ?>
                <ul class="messages">
                    <?php foreach ($consultas as $c): ?>
                        <li class="<?= $c['leida'] ? '' : 'is-unread' ?>">
                            <strong><?= e($c['nombre']) ?></strong> <span class="muted small">· <?= e(date('d/m H:i', strtotime($c['creado_en']))) ?></span>
                            <p><?= e(mb_strimwidth($c['mensaje'], 0, 110, '…', 'UTF-8')) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="empty">No hay consultas.</p>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
