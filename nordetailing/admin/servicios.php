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
    $volver = 'admin/servicios.php';
    try {
        if ($accion === 'guardar') {
            $nombre = post('nombre');
            $corta  = post('descripcion_corta');
            $desc   = post('descripcion');
            $precio = parsear_precio(post('precio'));
            $icono  = array_key_exists(post('icono'), iconos_servicio()) ? post('icono') : 'spark';
            $orden  = int_param('orden', $_POST);
            $activo = isset($_POST['activo']) ? 1 : 0;
            $desde  = isset($_POST['precio_desde']) ? 1 : 0;
            if (largo($nombre) < 3 || largo($nombre) > 100) { throw new RuntimeException('El nombre debe tener entre 3 y 100 caracteres.'); }
            if (largo($corta) > 255) { throw new RuntimeException('La descripción corta no puede superar los 255 caracteres.'); }

            $actual = null;
            if ($id) {
                $st = $pdo->prepare('SELECT * FROM servicios WHERE id = ?');
                $st->execute([$id]);
                $actual = $st->fetch() ?: null;
                if (!$actual) { throw new RuntimeException('El servicio no existe.'); }
            }
            $imagen = $actual['imagen'] ?? null;
            $nueva = subir_imagen($_FILES['imagen'] ?? null, 'servicios');
            if ($nueva) {
                borrar_upload($imagen);
                $imagen = $nueva;
            } elseif (isset($_POST['quitar_imagen'])) {
                borrar_upload($imagen);
                $imagen = null;
            }
            $slug = slug_unico('servicios', $nombre, $id);

            if ($id) {
                $pdo->prepare('UPDATE servicios SET nombre=?, slug=?, descripcion_corta=?, descripcion=?, precio=?, precio_desde=?, imagen=?, icono=?, orden=?, activo=? WHERE id=?')
                    ->execute([$nombre, $slug, $corta, $desc ?: null, $precio, $desde, $imagen, $icono, $orden, $activo, $id]);
                flash('ok', 'Servicio actualizado.');
            } else {
                $pdo->prepare('INSERT INTO servicios (nombre, slug, descripcion_corta, descripcion, precio, precio_desde, imagen, icono, orden, activo) VALUES (?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$nombre, $slug, $corta, $desc ?: null, $precio, $desde, $imagen, $icono, $orden, $activo]);
                flash('ok', 'Servicio creado.');
            }
        } elseif ($accion === 'activar') {
            $pdo->prepare('UPDATE servicios SET activo = 1 - activo WHERE id = ?')->execute([$id]);
            flash('ok', 'Estado del servicio actualizado.');
        } elseif ($accion === 'eliminar') {
            $st = $pdo->prepare('SELECT imagen FROM servicios WHERE id = ?');
            $st->execute([$id]);
            $img = $st->fetchColumn();
            $pdo->prepare('DELETE FROM servicios WHERE id = ?')->execute([$id]);
            borrar_upload($img ?: null);
            flash('ok', 'Servicio eliminado. Los turnos que lo usaban conservan el resto de sus datos.');
        }
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
        $volver = 'admin/servicios.php?' . ($id ? 'editar=' . $id : 'nuevo=1');
    }
    redirect($volver);
}

/* ---------------- Formulario ---------------- */
$editar = int_param('editar');
if ($editar || isset($_GET['nuevo'])) {
    $s = ['id' => 0, 'nombre' => '', 'descripcion_corta' => '', 'descripcion' => '', 'precio' => null, 'precio_desde' => 0, 'imagen' => null, 'icono' => 'spark', 'orden' => 0, 'activo' => 1];
    if ($editar) {
        $st = $pdo->prepare('SELECT * FROM servicios WHERE id = ?');
        $st->execute([$editar]);
        $s = $st->fetch();
        if (!$s) { flash('error', 'El servicio no existe.'); redirect('admin/servicios.php'); }
    } else {
        $s['orden'] = (int) $pdo->query('SELECT COALESCE(MAX(orden),0)+1 FROM servicios')->fetchColumn();
    }
    $tituloAdmin = $editar ? 'Editar servicio' : 'Nuevo servicio';
    require __DIR__ . '/partials/header.php';
    ?>
    <a class="back" href="<?= e(url('admin/servicios.php')) ?>">← Volver a servicios</a>
    <section class="panel panel--form">
        <form method="post" enctype="multipart/form-data" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="guardar"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
            <div class="form__grid">
                <div class="field field--full"><label for="s-nombre">Nombre</label><input id="s-nombre" name="nombre" required maxlength="100" value="<?= e($s['nombre']) ?>"></div>
                <div class="field field--full"><label for="s-corta">Descripción corta <span class="optional">(se ve en las tarjetas)</span></label><input id="s-corta" name="descripcion_corta" maxlength="255" value="<?= e($s['descripcion_corta']) ?>"></div>
                <div class="field field--full"><label for="s-desc">Descripción completa <span class="optional">(página Servicios)</span></label><textarea id="s-desc" name="descripcion" rows="5"><?= e($s['descripcion']) ?></textarea></div>
                <div class="field"><label for="s-precio">Precio (<?= e(config('moneda', '$')) ?>)</label><input id="s-precio" name="precio" inputmode="decimal" placeholder="Vacío = A consultar" value="<?= e(precio_input($s['precio'])) ?>">
                    <label class="check check--sm"><input type="checkbox" name="precio_desde" value="1"<?= $s['precio_desde'] ? ' checked' : '' ?>><span>Mostrar como “Desde”</span></label></div>
                <div class="field"><label for="s-icono">Ícono <span class="optional">(si no hay imagen)</span></label>
                    <select id="s-icono" name="icono">
                        <?php foreach (iconos_servicio() as $k => $v): ?><option value="<?= e($k) ?>"<?= $s['icono'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="field field--full">
                    <label for="s-img">Imagen <span class="optional">(JPG, PNG o WEBP · máx. <?= round(UPLOAD_MAX_BYTES / 1048576) ?> MB)</span></label>
                    <?php if ($s['imagen']): ?>
                        <div class="thumb-row"><img class="thumb" src="<?= e(url($s['imagen'])) ?>" alt=""><label class="check check--sm"><input type="checkbox" name="quitar_imagen" value="1"><span>Quitar imagen actual</span></label></div>
                    <?php endif; ?>
                    <input id="s-img" type="file" name="imagen" accept="image/jpeg,image/png,image/webp" data-preview>
                </div>
                <div class="field"><label for="s-orden">Orden</label><input id="s-orden" type="number" name="orden" value="<?= (int) $s['orden'] ?>"></div>
                <div class="field field--end"><label class="check"><input type="checkbox" name="activo" value="1"<?= $s['activo'] ? ' checked' : '' ?>><span>Visible en el sitio</span></label></div>
            </div>
            <div class="actions"><button class="btn btn--primary" type="submit">Guardar servicio</button><a class="btn btn--ghost" href="<?= e(url('admin/servicios.php')) ?>">Cancelar</a></div>
        </form>
    </section>
    <?php
    require __DIR__ . '/partials/footer.php';
    exit;
}

/* ---------------- Listado ---------------- */
$servicios = $pdo->query('SELECT s.*, (SELECT COUNT(*) FROM turnos t WHERE t.servicio_id = s.id) AS usos FROM servicios s ORDER BY s.orden, s.nombre')->fetchAll();
$tituloAdmin = 'Servicios';
require __DIR__ . '/partials/header.php';
?>
<div class="toolbar">
    <p class="muted">Los servicios activos se muestran en la web. Dejá el precio vacío para mostrar “A consultar”.</p>
    <a class="btn btn--primary btn--sm" href="<?= e(url('admin/servicios.php?nuevo=1')) ?>">+ Nuevo servicio</a>
</div>
<section class="panel">
<?php if ($servicios): ?>
    <div class="table-wrap"><table class="table table--rows">
        <thead><tr><th></th><th>Servicio</th><th>Precio</th><th>Orden</th><th>Estado</th><th class="t-right">Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($servicios as $s): ?>
            <tr class="<?= $s['activo'] ? '' : 'is-off' ?>">
                <td class="t-thumb"><?php if ($s['imagen']): ?><img class="thumb thumb--sm" src="<?= e(url($s['imagen'])) ?>" alt=""><?php else: ?><span class="thumb thumb--sm thumb--icon"><?= icono($s['icono']) ?></span><?php endif; ?></td>
                <td data-label="Servicio"><strong><?= e($s['nombre']) ?></strong><br><span class="muted small"><?= e(mb_strimwidth($s['descripcion_corta'], 0, 90, '…', 'UTF-8')) ?></span></td>
                <td data-label="Precio"><?= e(precio_admin($s['precio'], (bool) $s['precio_desde'])) ?></td>
                <td data-label="Orden"><?= (int) $s['orden'] ?></td>
                <td data-label="Estado"><span class="badge <?= $s['activo'] ? 'badge--confirmado' : 'badge--cancelado' ?>"><?= $s['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td class="t-right"><div class="row-actions">
                    <a class="btn btn--xs btn--ghost" href="<?= e(url('admin/servicios.php?editar=' . (int) $s['id'])) ?>">Editar</a>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="activar"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><button class="btn btn--xs btn--ghost" type="submit"><?= $s['activo'] ? 'Desactivar' : 'Activar' ?></button></form>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><button class="btn btn--xs btn--danger" type="submit" data-confirm="¿Eliminar el servicio “<?= e($s['nombre']) ?>”?<?= $s['usos'] ? ' Está asociado a ' . (int) $s['usos'] . ' turno(s); te recomendamos desactivarlo en lugar de eliminarlo.' : '' ?>">Eliminar</button></form>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php else: ?>
    <p class="empty">No hay servicios cargados.</p>
<?php endif; ?>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
