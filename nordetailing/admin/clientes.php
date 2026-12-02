<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
requiere_admin();

$pdo = db();

/* ---------------- Acciones ---------------- */
if (es_post()) {
    csrf_verificar();
    $accion = post('accion');
    $id = int_param('id', $_POST);
    $volver = 'admin/clientes.php' . ($id ? '?id=' . $id : '');
    try {
        switch ($accion) {
            case 'guardar_cliente':
                $nombre = post('nombre');
                $tel = normalizar_telefono(post('telefono'));
                $email = post('email');
                $notas = post('notas');
                if (largo($nombre) < 2 || largo($nombre) > 120) { throw new RuntimeException('Ingresá un nombre válido.'); }
                if (strlen($tel) < 8 || strlen($tel) > 15) { throw new RuntimeException('Ingresá un teléfono válido.'); }
                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { throw new RuntimeException('El email no es válido.'); }
                if ($id) {
                    $pdo->prepare('UPDATE clientes SET nombre = ?, telefono = ?, email = ?, notas = ? WHERE id = ?')
                        ->execute([$nombre, $tel, $email ?: null, $notas ?: null, $id]);
                    flash('ok', 'Cliente actualizado.');
                } else {
                    $pdo->prepare('INSERT INTO clientes (nombre, telefono, email, notas) VALUES (?, ?, ?, ?)')
                        ->execute([$nombre, $tel, $email ?: null, $notas ?: null]);
                    $id = (int) $pdo->lastInsertId();
                    flash('ok', 'Cliente creado.');
                }
                $volver = 'admin/clientes.php?id=' . $id;
                break;

            case 'agregar_vehiculo':
            case 'editar_vehiculo':
                $marca = post('marca');
                $modelo = post('modelo');
                $anioTxt = post('anio');
                $anio = $anioTxt === '' ? null : filter_var($anioTxt, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1950, 'max_range' => (int) date('Y') + 1]]);
                if ($anio === false) { throw new RuntimeException('El año no es válido.'); }
                if (largo($marca) < 2 || largo($modelo) < 1) { throw new RuntimeException('Completá marca y modelo.'); }
                $patente = strtoupper(preg_replace('/[^A-Za-z0-9 ]/', '', post('patente')));
                $color = post('color');
                if ($accion === 'agregar_vehiculo') {
                    $pdo->prepare('INSERT INTO vehiculos (cliente_id, marca, modelo, anio, patente, color) VALUES (?, ?, ?, ?, ?, ?)')
                        ->execute([$id, $marca, $modelo, $anio, $patente ?: null, $color ?: null]);
                    flash('ok', 'Vehículo agregado.');
                } else {
                    $pdo->prepare('UPDATE vehiculos SET marca = ?, modelo = ?, anio = ?, patente = ?, color = ? WHERE id = ? AND cliente_id = ?')
                        ->execute([$marca, $modelo, $anio, $patente ?: null, $color ?: null, int_param('vehiculo_id', $_POST), $id]);
                    flash('ok', 'Vehículo actualizado.');
                }
                break;

            case 'eliminar_vehiculo':
                $pdo->prepare('DELETE FROM vehiculos WHERE id = ? AND cliente_id = ?')->execute([int_param('vehiculo_id', $_POST), $id]);
                flash('ok', 'Vehículo eliminado.');
                break;

            case 'eliminar_cliente':
                $pdo->prepare('DELETE FROM clientes WHERE id = ?')->execute([$id]);
                flash('ok', 'Cliente eliminado junto con sus vehículos y turnos.');
                $volver = 'admin/clientes.php';
                break;
        }
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    } catch (PDOException $ex) {
        flash('error', es_violacion_unica($ex) ? 'Ya existe un cliente con ese teléfono.' : 'No se pudo guardar.');
        error_log($ex->getMessage());
    }
    redirect($volver);
}

/* ---------------- Ficha de cliente ---------------- */
$id = int_param('id');
$nuevo = isset($_GET['nuevo']);
if ($id || $nuevo) {
    $c = ['id' => 0, 'nombre' => '', 'telefono' => '', 'email' => '', 'notas' => '', 'creado_en' => null];
    $vehiculos = $turnos = [];
    if ($id) {
        $st = $pdo->prepare('SELECT * FROM clientes WHERE id = ?');
        $st->execute([$id]);
        $c = $st->fetch();
        if (!$c) { flash('error', 'El cliente no existe.'); redirect('admin/clientes.php'); }
        $st = $pdo->prepare('SELECT * FROM vehiculos WHERE cliente_id = ? ORDER BY creado_en');
        $st->execute([$id]);
        $vehiculos = $st->fetchAll();
        $st = $pdo->prepare(
            'SELECT t.*, v.marca, v.modelo, s.nombre AS servicio, p.nombre AS paquete FROM turnos t
             LEFT JOIN vehiculos v ON v.id = t.vehiculo_id
             LEFT JOIN servicios s ON s.id = t.servicio_id
             LEFT JOIN paquetes p ON p.id = t.paquete_id
             WHERE t.cliente_id = ? ORDER BY t.fecha DESC, t.hora DESC'
        );
        $st->execute([$id]);
        $turnos = $st->fetchAll();
    }
    $completados = array_filter($turnos, fn($t) => $t['estado'] === 'completado');

    $tituloAdmin = $id ? $c['nombre'] : 'Nuevo cliente';
    require __DIR__ . '/partials/header.php';
    ?>
    <a class="back" href="<?= e(url('admin/clientes.php')) ?>">← Volver a clientes</a>
    <div class="grid-2 grid-2--detail">
        <section class="panel">
            <h2 class="panel__title">Datos del cliente</h2>
            <form method="post" class="form">
                <?= csrf_field() ?>
                <input type="hidden" name="accion" value="guardar_cliente"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                <div class="form__grid">
                    <div class="field"><label for="c-n">Nombre y apellido</label><input id="c-n" name="nombre" required maxlength="120" value="<?= e($c['nombre']) ?>"></div>
                    <div class="field"><label for="c-t">Teléfono</label><input id="c-t" name="telefono" type="tel" required maxlength="30" value="<?= e($c['telefono']) ?>"></div>
                    <div class="field field--full"><label for="c-e">Email <span class="optional">(opcional)</span></label><input id="c-e" name="email" type="email" maxlength="150" value="<?= e($c['email']) ?>"></div>
                    <div class="field field--full"><label for="c-notas">Notas internas</label><textarea id="c-notas" name="notas" rows="4"><?= e($c['notas']) ?></textarea></div>
                </div>
                <div class="actions">
                    <button class="btn btn--primary" type="submit">Guardar</button>
                    <?php if ($id && ($wa = whatsapp_cliente($c['telefono']))): ?><a class="btn btn--outline" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icono('whatsapp') ?> WhatsApp</a><?php endif; ?>
                </div>
            </form>
            <?php if ($id): ?>
                <p class="muted small">Cliente desde <?= e(fecha_legible($c['creado_en'], false)) ?> · <?= count($turnos) ?> turno(s) · <?= count($completados) ?> servicio(s) completado(s)</p>
                <form method="post" class="danger-zone">
                    <?= csrf_field() ?><input type="hidden" name="accion" value="eliminar_cliente"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                    <button class="btn btn--sm btn--danger" type="submit" data-confirm="¿Eliminar este cliente? Se borrarán también sus vehículos y turnos.">Eliminar cliente</button>
                </form>
            <?php endif; ?>
        </section>

        <?php if ($id): ?>
        <section class="panel">
            <h2 class="panel__title">Vehículos</h2>
            <?php foreach ($vehiculos as $v): ?>
                <details class="vehicle">
                    <summary><strong><?= e($v['marca'] . ' ' . $v['modelo']) ?></strong> <span class="muted"><?= e(implode(' · ', array_filter([(string) $v['anio'], $v['patente'], $v['color']]))) ?></span></summary>
                    <form method="post" class="form form--inline">
                        <?= csrf_field() ?><input type="hidden" name="accion" value="editar_vehiculo"><input type="hidden" name="id" value="<?= (int) $id ?>"><input type="hidden" name="vehiculo_id" value="<?= (int) $v['id'] ?>">
                        <div class="form__grid form__grid--3">
                            <div class="field"><label>Marca</label><input name="marca" required value="<?= e($v['marca']) ?>"></div>
                            <div class="field"><label>Modelo</label><input name="modelo" required value="<?= e($v['modelo']) ?>"></div>
                            <div class="field"><label>Año</label><input name="anio" type="number" value="<?= e((string) $v['anio']) ?>"></div>
                            <div class="field"><label>Patente</label><input name="patente" maxlength="15" value="<?= e($v['patente']) ?>"></div>
                            <div class="field"><label>Color</label><input name="color" maxlength="40" value="<?= e($v['color']) ?>"></div>
                        </div>
                        <div class="actions"><button class="btn btn--sm btn--primary" type="submit">Guardar</button></div>
                    </form>
                    <form method="post">
                        <?= csrf_field() ?><input type="hidden" name="accion" value="eliminar_vehiculo"><input type="hidden" name="id" value="<?= (int) $id ?>"><input type="hidden" name="vehiculo_id" value="<?= (int) $v['id'] ?>">
                        <button class="btn btn--xs btn--danger" type="submit" data-confirm="¿Eliminar este vehículo?">Eliminar vehículo</button>
                    </form>
                </details>
            <?php endforeach; ?>
            <?php if (!$vehiculos): ?><p class="empty">Sin vehículos registrados.</p><?php endif; ?>
            <details class="vehicle vehicle--new">
                <summary>+ Agregar vehículo</summary>
                <form method="post" class="form form--inline">
                    <?= csrf_field() ?><input type="hidden" name="accion" value="agregar_vehiculo"><input type="hidden" name="id" value="<?= (int) $id ?>">
                    <div class="form__grid form__grid--3">
                        <div class="field"><label>Marca</label><input name="marca" required></div>
                        <div class="field"><label>Modelo</label><input name="modelo" required></div>
                        <div class="field"><label>Año</label><input name="anio" type="number" min="1950"></div>
                        <div class="field"><label>Patente</label><input name="patente" maxlength="15"></div>
                        <div class="field"><label>Color</label><input name="color" maxlength="40"></div>
                    </div>
                    <div class="actions"><button class="btn btn--sm btn--primary" type="submit">Agregar</button></div>
                </form>
            </details>
        </section>
        <?php endif; ?>
    </div>

    <?php if ($id): ?>
    <section class="panel">
        <h2 class="panel__title">Historial de turnos y servicios</h2>
        <?php if ($turnos): ?>
            <div class="table-wrap"><table class="table table--rows">
                <thead><tr><th>Fecha</th><th>Vehículo</th><th>Servicio / Paquete</th><th>Estado</th><th>Observaciones</th></tr></thead>
                <tbody>
                <?php foreach ($turnos as $t): ?>
                    <tr>
                        <td data-label="Fecha"><a href="<?= e(url('admin/turnos.php?id=' . (int) $t['id'])) ?>"><?= e(date('d/m/Y', strtotime($t['fecha']))) ?> · <?= e(hora_corta($t['hora'])) ?></a></td>
                        <td data-label="Vehículo"><?= e(trim(($t['marca'] ?? '') . ' ' . ($t['modelo'] ?? ''))) ?: '—' ?></td>
                        <td data-label="Servicio"><?= e(implode(' + ', array_filter([$t['servicio'], $t['paquete'] ? 'Paquete ' . $t['paquete'] : null])) ?: '—') ?></td>
                        <td data-label="Estado"><span class="badge badge--<?= e($t['estado']) ?>"><?= e(estados_turno()[$t['estado']]) ?></span></td>
                        <td data-label="Obs."><span class="small"><?= e(mb_strimwidth((string) $t['observaciones_internas'], 0, 80, '…', 'UTF-8')) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php else: ?>
            <p class="empty">Este cliente todavía no tiene turnos.</p>
        <?php endif; ?>
    </section>
    <?php endif; ?>
    <?php
    require __DIR__ . '/partials/footer.php';
    exit;
}

/* ---------------- Listado ---------------- */
$buscar = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$sql = "SELECT c.*,
            (SELECT COUNT(*) FROM vehiculos v WHERE v.cliente_id = c.id) AS n_vehiculos,
            (SELECT COUNT(*) FROM turnos t WHERE t.cliente_id = c.id) AS n_turnos,
            (SELECT COUNT(*) FROM turnos t WHERE t.cliente_id = c.id AND t.estado = 'completado') AS n_completados,
            (SELECT MAX(t.fecha) FROM turnos t WHERE t.cliente_id = c.id) AS ultimo_turno,
            (SELECT GROUP_CONCAT(CONCAT(v.marca, ' ', v.modelo) SEPARATOR ', ') FROM vehiculos v WHERE v.cliente_id = c.id) AS vehiculos
        FROM clientes c";
$params = [];
if ($buscar !== '') {
    $sql .= ' WHERE c.nombre LIKE ? OR c.telefono LIKE ? OR EXISTS (SELECT 1 FROM vehiculos v WHERE v.cliente_id = c.id AND (v.marca LIKE ? OR v.modelo LIKE ? OR v.patente LIKE ?))';
    $like = '%' . $buscar . '%';
    $params = [$like, '%' . (normalizar_telefono($buscar) ?: $buscar) . '%', $like, $like, $like];
}
$sql .= ' ORDER BY c.creado_en DESC LIMIT 500';
$st = $pdo->prepare($sql);
$st->execute($params);
$clientes = $st->fetchAll();

$tituloAdmin = 'Clientes';
require __DIR__ . '/partials/header.php';
?>
<div class="toolbar">
    <form class="filters-bar filters-bar--compact" method="get">
        <div class="field"><label for="q" class="sr-only">Buscar</label><input id="q" type="search" name="q" placeholder="Buscar por nombre, teléfono, vehículo o patente" value="<?= e($buscar) ?>"></div>
        <button class="btn btn--ghost btn--sm" type="submit">Buscar</button>
    </form>
    <a class="btn btn--primary btn--sm" href="<?= e(url('admin/clientes.php?nuevo=1')) ?>">+ Nuevo cliente</a>
</div>

<section class="panel">
<?php if ($clientes): ?>
    <div class="table-wrap"><table class="table table--rows">
        <thead><tr><th>Cliente</th><th>Teléfono</th><th>Vehículos</th><th>Turnos</th><th>Último turno</th></tr></thead>
        <tbody>
        <?php foreach ($clientes as $c): ?>
            <tr>
                <td data-label="Cliente"><a href="<?= e(url('admin/clientes.php?id=' . (int) $c['id'])) ?>"><strong><?= e($c['nombre']) ?></strong></a></td>
                <td data-label="Teléfono"><?= e($c['telefono']) ?></td>
                <td data-label="Vehículos"><?= e($c['vehiculos'] ?: '—') ?></td>
                <td data-label="Turnos"><?= (int) $c['n_turnos'] ?> <span class="muted small">(<?= (int) $c['n_completados'] ?> completados)</span></td>
                <td data-label="Último"><?= $c['ultimo_turno'] ? e(date('d/m/Y', strtotime($c['ultimo_turno']))) : '—' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php else: ?>
    <p class="empty"><?= $buscar !== '' ? 'No se encontraron clientes.' : 'Todavía no hay clientes. Se registran automáticamente cuando alguien solicita un turno.' ?></p>
<?php endif; ?>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
