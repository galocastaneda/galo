<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
requiere_admin();

$pdo = db();
$servicios = $pdo->query('SELECT id, nombre, activo FROM servicios ORDER BY orden, nombre')->fetchAll();

/* ---------------- Acciones ---------------- */
if (es_post()) {
    csrf_verificar();
    $accion = post('accion');
    $id = int_param('id', $_POST);
    $volver = 'admin/paquetes.php';
    try {
        if ($accion === 'guardar') {
            $nombre = post('nombre');
            $desc   = post('descripcion');
            $extra  = post('items_extra');
            $precio = parsear_precio(post('precio'));
            $orden  = int_param('orden', $_POST);
            if (largo($nombre) < 2 || largo($nombre) > 80) { throw new RuntimeException('El nombre debe tener entre 2 y 80 caracteres.'); }
            $idsValidos = array_map('intval', array_column($servicios, 'id'));
            $incluidos = array_values(array_intersect(array_map('intval', (array) ($_POST['servicios'] ?? [])), $idsValidos));
            $slug = slug_unico('paquetes', $nombre, $id);
            $datos = [$nombre, $slug, $desc ?: null, $extra ?: null, $precio, isset($_POST['precio_desde']) ? 1 : 0, isset($_POST['destacado']) ? 1 : 0, $orden, isset($_POST['activo']) ? 1 : 0];

            $pdo->beginTransaction();
            if ($id) {
                $pdo->prepare('UPDATE paquetes SET nombre=?, slug=?, descripcion=?, items_extra=?, precio=?, precio_desde=?, destacado=?, orden=?, activo=? WHERE id=?')
                    ->execute([...$datos, $id]);
            } else {
                $pdo->prepare('INSERT INTO paquetes (nombre, slug, descripcion, items_extra, precio, precio_desde, destacado, orden, activo) VALUES (?,?,?,?,?,?,?,?,?)')
                    ->execute($datos);
                $id = (int) $pdo->lastInsertId();
            }
            $pdo->prepare('DELETE FROM paquete_servicios WHERE paquete_id = ?')->execute([$id]);
            $ins = $pdo->prepare('INSERT INTO paquete_servicios (paquete_id, servicio_id, orden) VALUES (?, ?, ?)');
            foreach ($incluidos as $i => $sid) {
                $ins->execute([$id, $sid, $i]);
            }
            $pdo->commit();
            flash('ok', 'Paquete guardado.');
        } elseif ($accion === 'activar') {
            $pdo->prepare('UPDATE paquetes SET activo = 1 - activo WHERE id = ?')->execute([$id]);
            flash('ok', 'Estado del paquete actualizado.');
        } elseif ($accion === 'eliminar') {
            $pdo->prepare('DELETE FROM paquetes WHERE id = ?')->execute([$id]);
            flash('ok', 'Paquete eliminado.');
        }
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        flash('error', $ex->getMessage());
        $volver = 'admin/paquetes.php?' . ($id ? 'editar=' . $id : 'nuevo=1');
    }
    redirect($volver);
}

/* ---------------- Formulario ---------------- */
$editar = int_param('editar');
if ($editar || isset($_GET['nuevo'])) {
    $p = ['id' => 0, 'nombre' => '', 'descripcion' => '', 'items_extra' => '', 'precio' => null, 'precio_desde' => 0, 'destacado' => 0, 'orden' => 0, 'activo' => 1];
    $sel = [];
    if ($editar) {
        $st = $pdo->prepare('SELECT * FROM paquetes WHERE id = ?');
        $st->execute([$editar]);
        $p = $st->fetch();
        if (!$p) { flash('error', 'El paquete no existe.'); redirect('admin/paquetes.php'); }
        $st = $pdo->prepare('SELECT servicio_id FROM paquete_servicios WHERE paquete_id = ?');
        $st->execute([$editar]);
        $sel = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    } else {
        $p['orden'] = (int) $pdo->query('SELECT COALESCE(MAX(orden),0)+1 FROM paquetes')->fetchColumn();
    }
    $tituloAdmin = $editar ? 'Editar paquete' : 'Nuevo paquete';
    require __DIR__ . '/partials/header.php';
    ?>
    <a class="back" href="<?= e(url('admin/paquetes.php')) ?>">← Volver a paquetes</a>
    <section class="panel panel--form">
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="guardar"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
            <div class="form__grid">
                <div class="field"><label for="p-nombre">Nombre</label><input id="p-nombre" name="nombre" required maxlength="80" value="<?= e($p['nombre']) ?>"></div>
                <div class="field"><label for="p-precio">Precio (<?= e(config('moneda', '$')) ?>)</label><input id="p-precio" name="precio" inputmode="decimal" placeholder="Vacío = A consultar" value="<?= e(precio_input($p['precio'])) ?>">
                    <label class="check check--sm"><input type="checkbox" name="precio_desde" value="1"<?= $p['precio_desde'] ? ' checked' : '' ?>><span>Mostrar como “Desde”</span></label></div>
                <div class="field field--full"><label for="p-desc">Descripción</label><textarea id="p-desc" name="descripcion" rows="3"><?= e($p['descripcion']) ?></textarea></div>
                <fieldset class="field field--full fieldset-plain">
                    <legend>Servicios incluidos</legend>
                    <div class="checks">
                        <?php foreach ($servicios as $s): ?>
                            <label class="check check--box"><input type="checkbox" name="servicios[]" value="<?= (int) $s['id'] ?>"<?= in_array((int) $s['id'], $sel, true) ? ' checked' : '' ?>><span><?= e($s['nombre']) ?><?= $s['activo'] ? '' : ' (inactivo)' ?></span></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <div class="field field--full"><label for="p-extra">Otros ítems incluidos <span class="optional">(uno por línea)</span></label><textarea id="p-extra" name="items_extra" rows="4" placeholder="Ej.: Aspirado de baúl"><?= e($p['items_extra']) ?></textarea></div>
                <div class="field"><label for="p-orden">Orden</label><input id="p-orden" type="number" name="orden" value="<?= (int) $p['orden'] ?>"></div>
                <div class="field field--end">
                    <label class="check"><input type="checkbox" name="destacado" value="1"<?= $p['destacado'] ? ' checked' : '' ?>><span>Destacar como “Recomendado”</span></label>
                    <label class="check"><input type="checkbox" name="activo" value="1"<?= $p['activo'] ? ' checked' : '' ?>><span>Visible en el sitio</span></label>
                </div>
            </div>
            <div class="actions"><button class="btn btn--primary" type="submit">Guardar paquete</button><a class="btn btn--ghost" href="<?= e(url('admin/paquetes.php')) ?>">Cancelar</a></div>
        </form>
    </section>
    <?php
    require __DIR__ . '/partials/footer.php';
    exit;
}

/* ---------------- Listado ---------------- */
$paquetes = $pdo->query(
    "SELECT p.*, (SELECT GROUP_CONCAT(s.nombre ORDER BY ps.orden SEPARATOR ', ') FROM paquete_servicios ps JOIN servicios s ON s.id = ps.servicio_id WHERE ps.paquete_id = p.id) AS incluidos
     FROM paquetes p ORDER BY p.orden, p.nombre"
)->fetchAll();
$tituloAdmin = 'Paquetes';
require __DIR__ . '/partials/header.php';
?>
<div class="toolbar">
    <p class="muted">Definí qué incluye cada paquete y su precio. Precio vacío = “A consultar”.</p>
    <a class="btn btn--primary btn--sm" href="<?= e(url('admin/paquetes.php?nuevo=1')) ?>">+ Nuevo paquete</a>
</div>
<section class="panel">
<?php if ($paquetes): ?>
    <div class="table-wrap"><table class="table table--rows">
        <thead><tr><th>Paquete</th><th>Incluye</th><th>Precio</th><th>Estado</th><th class="t-right">Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($paquetes as $p): ?>
            <tr class="<?= $p['activo'] ? '' : 'is-off' ?>">
                <td data-label="Paquete"><strong><?= e($p['nombre']) ?></strong><?= $p['destacado'] ? ' <span class="badge badge--confirmado">Recomendado</span>' : '' ?></td>
                <td data-label="Incluye"><span class="small"><?= e($p['incluidos'] ?: 'Sin servicios asignados') ?><?php if ($p['items_extra']): ?> + <?= count(array_filter(preg_split('/\R/', $p['items_extra']), 'trim')) ?> ítem(s) extra<?php endif; ?></span></td>
                <td data-label="Precio"><?= e(precio_admin($p['precio'], (bool) $p['precio_desde'])) ?></td>
                <td data-label="Estado"><span class="badge <?= $p['activo'] ? 'badge--confirmado' : 'badge--cancelado' ?>"><?= $p['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="t-right"><div class="row-actions">
                    <a class="btn btn--xs btn--ghost" href="<?= e(url('admin/paquetes.php?editar=' . (int) $p['id'])) ?>">Editar</a>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="activar"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn btn--xs btn--ghost" type="submit"><?= $p['activo'] ? 'Desactivar' : 'Activar' ?></button></form>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn btn--xs btn--danger" type="submit" data-confirm="¿Eliminar el paquete “<?= e($p['nombre']) ?>”?">Eliminar</button></form>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php else: ?>
    <p class="empty">No hay paquetes cargados.</p>
<?php endif; ?>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
