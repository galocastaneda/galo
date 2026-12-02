<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
requiere_admin();

$pdo = db();
$estados = estados_turno();

/* ---------------- Acciones (POST) ---------------- */
if (es_post()) {
    csrf_verificar();
    $accion = post('accion');
    $id = int_param('id', $_POST);
    $volver = post('volver') === 'detalle' ? 'admin/turnos.php?id=' . $id : 'admin/turnos.php' . (post('qs') !== '' ? '?' . preg_replace('/[^\w=&%-]/', '', post('qs')) : '');

    $st = $pdo->prepare('SELECT * FROM turnos WHERE id = ?');
    $st->execute([$id]);
    $turno = $st->fetch();
    if (!$turno) {
        flash('error', 'El turno no existe.');
        redirect('admin/turnos.php');
    }

    try {
        if ($accion === 'estado') {
            $nuevo = post('estado');
            if (!isset($estados[$nuevo])) {
                throw new RuntimeException('Estado no válido.');
            }
            if (in_array($nuevo, ['confirmado', 'completado'], true) && horario_ocupado($turno['fecha'], $turno['hora'], $id)) {
                throw new RuntimeException('Ya hay otro turno confirmado el ' . date('d/m/Y', strtotime($turno['fecha'])) . ' a las ' . hora_corta($turno['hora']) . '. Cambiá la fecha u horario antes de confirmar.');
            }
            $pdo->prepare('UPDATE turnos SET estado = ? WHERE id = ?')->execute([$nuevo, $id]);
            flash('ok', 'Turno N.º ' . $id . ' marcado como ' . mb_strtolower($estados[$nuevo]) . '.');
        } elseif ($accion === 'guardar') {
            $fecha = post('fecha');
            $hora  = post('hora');
            $nuevo = post('estado');
            $servicioId = int_param('servicio_id', $_POST) ?: null;
            $paqueteId  = int_param('paquete_id', $_POST) ?: null;
            $obs = post('observaciones_internas');
            if (!fecha_valida($fecha)) { throw new RuntimeException('La fecha no es válida.'); }
            if (!hora_valida($hora)) { throw new RuntimeException('El horario no es válido.'); }
            if (!isset($estados[$nuevo])) { throw new RuntimeException('Estado no válido.'); }
            if (largo($obs) > 3000) { throw new RuntimeException('Las observaciones son demasiado largas.'); }
            if (in_array($nuevo, ['confirmado', 'completado'], true) && horario_ocupado($fecha, $hora, $id)) {
                throw new RuntimeException('Ya hay otro turno confirmado el ' . date('d/m/Y', strtotime($fecha)) . ' a las ' . $hora . '.');
            }
            $pdo->prepare(
                'UPDATE turnos SET fecha = ?, hora = ?, estado = ?, servicio_id = ?, paquete_id = ?, retiro_domicilio = ?, observaciones_internas = ? WHERE id = ?'
            )->execute([$fecha, $hora . ':00', $nuevo, $servicioId, $paqueteId, isset($_POST['retiro_domicilio']) ? 1 : 0, $obs !== '' ? $obs : null, $id]);
            flash('ok', 'Turno actualizado.');
            $volver = 'admin/turnos.php?id=' . $id;
        } elseif ($accion === 'eliminar') {
            $pdo->prepare('DELETE FROM turnos WHERE id = ?')->execute([$id]);
            flash('ok', 'Turno eliminado.');
            $volver = 'admin/turnos.php';
        }
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    } catch (PDOException $ex) {
        flash('error', es_violacion_unica($ex) ? 'Ese horario ya está ocupado por otro turno confirmado.' : 'No se pudo guardar el turno.');
        error_log($ex->getMessage());
    }
    redirect($volver);
}

/* ---------------- Detalle ---------------- */
$id = int_param('id');
if ($id) {
    $st = $pdo->prepare(
        'SELECT t.*, c.nombre, c.telefono, c.id AS cliente_id, v.marca, v.modelo, v.anio, v.patente,
                s.nombre AS servicio, p.nombre AS paquete
         FROM turnos t JOIN clientes c ON c.id = t.cliente_id
         LEFT JOIN vehiculos v ON v.id = t.vehiculo_id
         LEFT JOIN servicios s ON s.id = t.servicio_id
         LEFT JOIN paquetes p ON p.id = t.paquete_id
         WHERE t.id = ?'
    );
    $st->execute([$id]);
    $t = $st->fetch();
    if (!$t) {
        flash('error', 'El turno no existe.');
        redirect('admin/turnos.php');
    }
    $servicios = $pdo->query('SELECT id, nombre, activo FROM servicios ORDER BY orden, nombre')->fetchAll();
    $paquetes  = $pdo->query('SELECT id, nombre, activo FROM paquetes ORDER BY orden, nombre')->fetchAll();
    $conflicto = in_array($t['estado'], ['pendiente'], true) && horario_ocupado($t['fecha'], $t['hora'], (int) $t['id']);

    $primerNombre = explode(' ', $t['nombre'])[0];
    $msgConfirma = 'Hola ' . $primerNombre . ', te escribimos de ' . config('nombre_comercial') . '. Te confirmamos tu turno para el '
        . fecha_legible($t['fecha']) . ' a las ' . hora_corta($t['hora']) . ' hs. ¡Te esperamos!';
    $msgContacto = 'Hola ' . $primerNombre . ', te escribimos de ' . config('nombre_comercial') . ' por tu solicitud de turno.';

    $tituloAdmin = 'Turno N.º ' . $t['id'];
    require __DIR__ . '/partials/header.php';
    ?>
    <a class="back" href="<?= e(url('admin/turnos.php')) ?>">← Volver a turnos</a>

    <?php if ($conflicto): ?>
        <div class="alert alert--error">Atención: ya existe otro turno confirmado en esta fecha y horario. Para confirmar este, cambiá la fecha u horario.</div>
    <?php endif; ?>

    <div class="grid-2 grid-2--detail">
        <section class="panel">
            <div class="panel__head">
                <h2 class="panel__title">Solicitud</h2>
                <span class="badge badge--<?= e($t['estado']) ?>"><?= e($estados[$t['estado']]) ?></span>
            </div>
            <dl class="dl">
                <div><dt>Cliente</dt><dd><a href="<?= e(url('admin/clientes.php?id=' . (int) $t['cliente_id'])) ?>"><?= e($t['nombre']) ?></a></dd></div>
                <div><dt>Teléfono</dt><dd><?= e($t['telefono']) ?></dd></div>
                <div><dt>Vehículo</dt><dd><?= e(trim(($t['marca'] ?? '') . ' ' . ($t['modelo'] ?? '') . ' ' . ($t['anio'] ?? ''))) ?: '—' ?></dd></div>
                <div><dt>Servicio</dt><dd><?= e($t['servicio'] ?: '—') ?></dd></div>
                <div><dt>Paquete</dt><dd><?= e($t['paquete'] ?: '—') ?></dd></div>
                <div><dt>Fecha y hora</dt><dd><?= e(fecha_legible($t['fecha'])) ?> · <?= e(hora_corta($t['hora'])) ?> hs</dd></div>
                <div><dt>Retiro a domicilio</dt><dd><?= $t['retiro_domicilio'] ? 'Sí, solicitado' : 'No' ?></dd></div>
                <div><dt>Recibido</dt><dd><?= e(date('d/m/Y H:i', strtotime($t['creado_en']))) ?></dd></div>
                <div class="dl__full"><dt>Comentarios del cliente</dt><dd><?= $t['comentarios'] ? e_nl($t['comentarios']) : '<span class="muted">Sin comentarios</span>' ?></dd></div>
            </dl>

            <div class="actions">
                <?php foreach (['confirmado' => ['Confirmar', 'btn--primary'], 'completado' => ['Marcar completado', 'btn--ghost'], 'rechazado' => ['Rechazar', 'btn--danger'], 'cancelado' => ['Cancelar', 'btn--danger']] as $est => [$txt, $cls]):
                    if ($t['estado'] === $est) { continue; } ?>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                        <input type="hidden" name="estado" value="<?= e($est) ?>"><input type="hidden" name="volver" value="detalle">
                        <button class="btn btn--sm <?= $cls ?>" type="submit"<?= in_array($est, ['rechazado', 'cancelado'], true) ? ' data-confirm="¿Seguro que querés ' . ($est === 'rechazado' ? 'rechazar' : 'cancelar') . ' este turno?"' : '' ?>><?= e($txt) ?></button>
                    </form>
                <?php endforeach; ?>
            </div>
            <div class="actions">
                <?php if ($wa = whatsapp_cliente($t['telefono'], $t['estado'] === 'confirmado' ? $msgConfirma : $msgContacto)): ?>
                    <a class="btn btn--sm btn--outline" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icono('whatsapp') ?> <?= $t['estado'] === 'confirmado' ? 'Enviar confirmación por WhatsApp' : 'Escribir al cliente' ?></a>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel">
            <h2 class="panel__title">Editar turno</h2>
            <form method="post" class="form">
                <?= csrf_field() ?>
                <input type="hidden" name="accion" value="guardar"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                <div class="form__grid">
                    <div class="field"><label for="f-fecha">Fecha</label><input id="f-fecha" type="date" name="fecha" required value="<?= e($t['fecha']) ?>"></div>
                    <div class="field"><label for="f-hora">Hora</label><input id="f-hora" type="time" name="hora" required value="<?= e(hora_corta($t['hora'])) ?>"></div>
                    <div class="field"><label for="f-serv">Servicio</label>
                        <select id="f-serv" name="servicio_id"><option value="">—</option>
                            <?php foreach ($servicios as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (int) $t['servicio_id'] === (int) $s['id'] ? ' selected' : '' ?>><?= e($s['nombre']) ?><?= $s['activo'] ? '' : ' (inactivo)' ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="field"><label for="f-paq">Paquete</label>
                        <select id="f-paq" name="paquete_id"><option value="">—</option>
                            <?php foreach ($paquetes as $p): ?><option value="<?= (int) $p['id'] ?>"<?= (int) $t['paquete_id'] === (int) $p['id'] ? ' selected' : '' ?>><?= e($p['nombre']) ?><?= $p['activo'] ? '' : ' (inactivo)' ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="field field--full"><label for="f-estado">Estado</label>
                        <select id="f-estado" name="estado">
                            <?php foreach ($estados as $k => $v): ?><option value="<?= e($k) ?>"<?= $t['estado'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
                        </select></div>
                    <label class="check field--full"><input type="checkbox" name="retiro_domicilio" value="1"<?= $t['retiro_domicilio'] ? ' checked' : '' ?>><span>Retiro y entrega a domicilio</span></label>
                    <div class="field field--full"><label for="f-obs">Observaciones internas <span class="optional">(no las ve el cliente)</span></label>
                        <textarea id="f-obs" name="observaciones_internas" rows="5" maxlength="3000"><?= e($t['observaciones_internas']) ?></textarea></div>
                </div>
                <div class="actions">
                    <button class="btn btn--primary" type="submit">Guardar cambios</button>
                </div>
            </form>
            <form method="post" class="danger-zone">
                <?= csrf_field() ?>
                <input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                <button class="btn btn--sm btn--danger" type="submit" data-confirm="¿Eliminar definitivamente este turno? Esta acción no se puede deshacer.">Eliminar turno</button>
            </form>
        </section>
    </div>
    <?php
    require __DIR__ . '/partials/footer.php';
    exit;
}

/* ---------------- Listado ---------------- */
$filtroEstado = isset($estados[$_GET['estado'] ?? '']) ? $_GET['estado'] : '';
$desde = is_string($_GET['desde'] ?? null) && fecha_valida($_GET['desde']) ? $_GET['desde'] : '';
$hasta = is_string($_GET['hasta'] ?? null) && fecha_valida($_GET['hasta']) ? $_GET['hasta'] : '';
$buscar = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

$where = [];
$params = [];
if ($filtroEstado) { $where[] = 't.estado = ?'; $params[] = $filtroEstado; }
if ($desde) { $where[] = 't.fecha >= ?'; $params[] = $desde; }
if ($hasta) { $where[] = 't.fecha <= ?'; $params[] = $hasta; }
if ($buscar !== '') {
    $where[] = '(c.nombre LIKE ? OR c.telefono LIKE ? OR v.marca LIKE ? OR v.modelo LIKE ?)';
    $like = '%' . $buscar . '%';
    array_push($params, $like, '%' . (normalizar_telefono($buscar) ?: $buscar) . '%', $like, $like);
}
$orden = in_array($filtroEstado, ['pendiente', 'confirmado'], true) ? 't.fecha ASC, t.hora ASC' : 't.fecha DESC, t.hora DESC';
$sql = 'SELECT t.*, c.nombre, c.telefono, v.marca, v.modelo, v.anio, s.nombre AS servicio, p.nombre AS paquete
        FROM turnos t JOIN clientes c ON c.id = t.cliente_id
        LEFT JOIN vehiculos v ON v.id = t.vehiculo_id
        LEFT JOIN servicios s ON s.id = t.servicio_id
        LEFT JOIN paquetes p ON p.id = t.paquete_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . " ORDER BY $orden LIMIT 300";
$st = $pdo->prepare($sql);
$st->execute($params);
$turnos = $st->fetchAll();

$conteos = $pdo->query('SELECT estado, COUNT(*) n FROM turnos GROUP BY estado')->fetchAll(PDO::FETCH_KEY_PAIR);
$qs = http_build_query(array_filter(['estado' => $filtroEstado, 'desde' => $desde, 'hasta' => $hasta, 'q' => $buscar]));

$tituloAdmin = 'Turnos';
require __DIR__ . '/partials/header.php';
?>

<nav class="tabs" aria-label="Filtrar por estado">
    <a class="tab<?= $filtroEstado === '' ? ' is-active' : '' ?>" href="<?= e(url('admin/turnos.php')) ?>">Todos <span><?= array_sum($conteos) ?></span></a>
    <?php foreach ($estados as $k => $v): ?>
        <a class="tab<?= $filtroEstado === $k ? ' is-active' : '' ?>" href="<?= e(url('admin/turnos.php?estado=' . $k)) ?>"><?= e($v) ?> <span><?= (int) ($conteos[$k] ?? 0) ?></span></a>
    <?php endforeach; ?>
</nav>

<form class="filters-bar" method="get">
    <?php if ($filtroEstado): ?><input type="hidden" name="estado" value="<?= e($filtroEstado) ?>"><?php endif; ?>
    <div class="field"><label for="q">Buscar</label><input id="q" type="search" name="q" placeholder="Nombre, teléfono o vehículo" value="<?= e($buscar) ?>"></div>
    <div class="field"><label for="desde">Desde</label><input id="desde" type="date" name="desde" value="<?= e($desde) ?>"></div>
    <div class="field"><label for="hasta">Hasta</label><input id="hasta" type="date" name="hasta" value="<?= e($hasta) ?>"></div>
    <button class="btn btn--ghost btn--sm" type="submit">Filtrar</button>
    <?php if ($qs): ?><a class="btn btn--sm btn--link" href="<?= e(url('admin/turnos.php')) ?>">Limpiar</a><?php endif; ?>
</form>

<section class="panel">
<?php if ($turnos): ?>
    <div class="table-wrap"><table class="table table--rows">
        <thead><tr><th>Fecha</th><th>Cliente</th><th>Vehículo</th><th>Servicio / Paquete</th><th>Estado</th><th class="t-right">Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($turnos as $t): ?>
            <tr>
                <td data-label="Fecha"><strong><?= e(date('d/m/Y', strtotime($t['fecha']))) ?></strong><br><span class="muted small"><?= e(hora_corta($t['hora'])) ?> hs<?= $t['retiro_domicilio'] ? ' · retiro' : '' ?></span></td>
                <td data-label="Cliente"><a href="<?= e(url('admin/turnos.php?id=' . (int) $t['id'])) ?>"><strong><?= e($t['nombre']) ?></strong></a><br><span class="muted small"><?= e($t['telefono']) ?></span></td>
                <td data-label="Vehículo"><?= e(trim(($t['marca'] ?? '') . ' ' . ($t['modelo'] ?? '') . ' ' . ($t['anio'] ?? ''))) ?: '—' ?></td>
                <td data-label="Servicio"><?= e(implode(' + ', array_filter([$t['servicio'], $t['paquete'] ? 'Paquete ' . $t['paquete'] : null])) ?: '—') ?></td>
                <td data-label="Estado"><span class="badge badge--<?= e($t['estado']) ?>"><?= e($estados[$t['estado']]) ?></span></td>
                <td class="t-right">
                    <div class="row-actions">
                        <?php if ($t['estado'] === 'pendiente'): ?>
                            <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="estado" value="confirmado"><input type="hidden" name="qs" value="<?= e($qs) ?>"><button class="btn btn--xs btn--primary" type="submit">Confirmar</button></form>
                            <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="estado" value="rechazado"><input type="hidden" name="qs" value="<?= e($qs) ?>"><button class="btn btn--xs btn--danger" type="submit" data-confirm="¿Rechazar esta solicitud?">Rechazar</button></form>
                        <?php elseif ($t['estado'] === 'confirmado'): ?>
                            <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="estado" value="completado"><input type="hidden" name="qs" value="<?= e($qs) ?>"><button class="btn btn--xs btn--ghost" type="submit">Completado</button></form>
                        <?php endif; ?>
                        <a class="btn btn--xs btn--ghost" href="<?= e(url('admin/turnos.php?id=' . (int) $t['id'])) ?>">Ver</a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php else: ?>
    <p class="empty">No hay turnos con estos filtros.</p>
<?php endif; ?>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
