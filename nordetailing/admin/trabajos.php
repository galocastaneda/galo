<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
requiere_admin();

$pdo = db();
$servicios = $pdo->query('SELECT id, nombre FROM servicios ORDER BY orden, nombre')->fetchAll();
$tiposFoto = ['general' => 'General', 'antes' => 'Antes', 'despues' => 'Después'];

/* ---------------- Acciones ---------------- */
if (es_post()) {
    csrf_verificar();
    $accion = post('accion');
    $id = int_param('id', $_POST);
    $volver = 'admin/trabajos.php';
    try {
        if ($accion === 'guardar') {
            $titulo = post('titulo');
            $categoria = post('categoria') ?: 'General';
            $fecha = post('fecha_trabajo');
            if (largo($titulo) < 3 || largo($titulo) > 150) { throw new RuntimeException('El título debe tener entre 3 y 150 caracteres.'); }
            if (largo($categoria) > 60) { throw new RuntimeException('La categoría es demasiado larga.'); }
            if ($fecha !== '' && !fecha_valida($fecha)) { throw new RuntimeException('La fecha no es válida.'); }
            $servicioId = int_param('servicio_id', $_POST);
            if ($servicioId && !in_array($servicioId, array_map('intval', array_column($servicios, 'id')), true)) { $servicioId = 0; }

            // Validar y subir primero las fotos nuevas (si alguna falla no se guarda nada a medias)
            $subidas = [];
            try {
                foreach (array_keys($tiposFoto) as $tipo) {
                    foreach (archivos_multiples('fotos_' . $tipo) as $archivo) {
                        $subidas[] = [subir_imagen($archivo, 'trabajos'), $tipo];
                    }
                }
            } catch (RuntimeException $ex) {
                foreach ($subidas as [$ruta]) { borrar_upload($ruta); }
                throw $ex;
            }

            $pdo->beginTransaction();
            $datos = [$titulo, post('descripcion') ?: null, $categoria, $servicioId ?: null, post('vehiculo') ?: null, $fecha ?: null,
                      isset($_POST['destacado']) ? 1 : 0, isset($_POST['publicado']) ? 1 : 0, int_param('orden', $_POST)];
            if ($id) {
                $pdo->prepare('UPDATE trabajos SET titulo=?, descripcion=?, categoria=?, servicio_id=?, vehiculo=?, fecha_trabajo=?, destacado=?, publicado=?, orden=? WHERE id=?')
                    ->execute([...$datos, $id]);
            } else {
                $pdo->prepare('INSERT INTO trabajos (titulo, descripcion, categoria, servicio_id, vehiculo, fecha_trabajo, destacado, publicado, orden) VALUES (?,?,?,?,?,?,?,?,?)')
                    ->execute($datos);
                $id = (int) $pdo->lastInsertId();
            }

            // Fotos existentes: tipo, texto alternativo, orden y eliminación
            $borrar = [];
            foreach ((array) ($_POST['foto'] ?? []) as $fotoId => $f) {
                $fotoId = (int) $fotoId;
                if (!is_array($f)) { continue; }
                if (!empty($f['eliminar'])) {
                    $st = $pdo->prepare('SELECT archivo FROM trabajo_fotos WHERE id = ? AND trabajo_id = ?');
                    $st->execute([$fotoId, $id]);
                    if ($ruta = $st->fetchColumn()) {
                        $pdo->prepare('DELETE FROM trabajo_fotos WHERE id = ?')->execute([$fotoId]);
                        $borrar[] = $ruta;
                    }
                    continue;
                }
                $tipo = isset($tiposFoto[$f['tipo'] ?? '']) ? $f['tipo'] : 'general';
                $alt = mb_substr(trim((string) ($f['alt'] ?? '')), 0, 200);
                $pdo->prepare('UPDATE trabajo_fotos SET tipo = ?, texto_alt = ?, orden = ? WHERE id = ? AND trabajo_id = ?')
                    ->execute([$tipo, $alt ?: null, (int) ($f['orden'] ?? 0), $fotoId, $id]);
            }
            $orden = (int) $pdo->query('SELECT COALESCE(MAX(orden),0) FROM trabajo_fotos WHERE trabajo_id = ' . (int) $id)->fetchColumn();
            $ins = $pdo->prepare('INSERT INTO trabajo_fotos (trabajo_id, archivo, tipo, orden) VALUES (?, ?, ?, ?)');
            foreach ($subidas as [$ruta, $tipo]) {
                $ins->execute([$id, $ruta, $tipo, ++$orden]);
            }
            $pdo->commit();
            foreach ($borrar as $ruta) { borrar_upload($ruta); }

            $nFotos = (int) $pdo->query('SELECT COUNT(*) FROM trabajo_fotos WHERE trabajo_id = ' . (int) $id)->fetchColumn();
            flash('ok', 'Trabajo guardado' . ($subidas ? ' (' . count($subidas) . ' foto(s) nueva(s))' : '') . '.');
            if ($nFotos === 0) {
                flash('info', 'Este trabajo no tiene fotos: no se mostrará en la galería hasta que subas al menos una.');
            }
            $volver = 'admin/trabajos.php?editar=' . $id;
        } elseif ($accion === 'publicar') {
            $pdo->prepare('UPDATE trabajos SET publicado = 1 - publicado WHERE id = ?')->execute([$id]);
            flash('ok', 'Visibilidad actualizada.');
        } elseif ($accion === 'eliminar') {
            $st = $pdo->prepare('SELECT archivo FROM trabajo_fotos WHERE trabajo_id = ?');
            $st->execute([$id]);
            $rutas = $st->fetchAll(PDO::FETCH_COLUMN);
            $pdo->prepare('DELETE FROM trabajos WHERE id = ?')->execute([$id]);
            foreach ($rutas as $r) { borrar_upload($r); }
            flash('ok', 'Trabajo y fotos eliminados.');
        }
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        flash('error', $ex->getMessage());
        $volver = 'admin/trabajos.php?' . ($id ? 'editar=' . $id : 'nuevo=1');
    }
    redirect($volver);
}

/* ---------------- Formulario ---------------- */
$editar = int_param('editar');
if ($editar || isset($_GET['nuevo'])) {
    $t = ['id' => 0, 'titulo' => '', 'descripcion' => '', 'categoria' => '', 'servicio_id' => null, 'vehiculo' => '', 'fecha_trabajo' => '', 'destacado' => 0, 'publicado' => 1, 'orden' => 0];
    $fotos = [];
    if ($editar) {
        $st = $pdo->prepare('SELECT * FROM trabajos WHERE id = ?');
        $st->execute([$editar]);
        $t = $st->fetch();
        if (!$t) { flash('error', 'El trabajo no existe.'); redirect('admin/trabajos.php'); }
        $st = $pdo->prepare('SELECT * FROM trabajo_fotos WHERE trabajo_id = ? ORDER BY orden, id');
        $st->execute([$editar]);
        $fotos = $st->fetchAll();
    }
    $categorias = array_unique(array_merge(
        $pdo->query('SELECT DISTINCT categoria FROM trabajos ORDER BY categoria')->fetchAll(PDO::FETCH_COLUMN),
        ['Interior', 'Exterior', 'Pulido de carrocería', 'Pulido de ópticas']
    ));
    $tituloAdmin = $editar ? 'Editar trabajo' : 'Nuevo trabajo';
    require __DIR__ . '/partials/header.php';
    ?>
    <a class="back" href="<?= e(url('admin/trabajos.php')) ?>">← Volver a trabajos</a>
    <form method="post" enctype="multipart/form-data" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="guardar"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
        <div class="grid-2 grid-2--detail">
            <section class="panel">
                <h2 class="panel__title">Datos del trabajo</h2>
                <div class="form__grid">
                    <div class="field field--full"><label for="w-tit">Título</label><input id="w-tit" name="titulo" required maxlength="150" placeholder="Ej.: Pulido de ópticas" value="<?= e($t['titulo']) ?>"></div>
                    <div class="field"><label for="w-cat">Categoría</label><input id="w-cat" name="categoria" list="cats" maxlength="60" value="<?= e($t['categoria']) ?>">
                        <datalist id="cats"><?php foreach ($categorias as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist></div>
                    <div class="field"><label for="w-serv">Servicio relacionado</label>
                        <select id="w-serv" name="servicio_id"><option value="">—</option>
                            <?php foreach ($servicios as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (int) $t['servicio_id'] === (int) $s['id'] ? ' selected' : '' ?>><?= e($s['nombre']) ?></option><?php endforeach; ?>
                        </select></div>
                    <div class="field"><label for="w-veh">Vehículo <span class="optional">(opcional)</span></label><input id="w-veh" name="vehiculo" maxlength="120" placeholder="Ej.: Toyota Hilux" value="<?= e($t['vehiculo']) ?>"></div>
                    <div class="field"><label for="w-fecha">Fecha <span class="optional">(opcional)</span></label><input id="w-fecha" type="date" name="fecha_trabajo" value="<?= e($t['fecha_trabajo']) ?>"></div>
                    <div class="field field--full"><label for="w-desc">Descripción</label><textarea id="w-desc" name="descripcion" rows="4"><?= e($t['descripcion']) ?></textarea></div>
                    <div class="field"><label for="w-orden">Orden</label><input id="w-orden" type="number" name="orden" value="<?= (int) $t['orden'] ?>"></div>
                    <div class="field field--end">
                        <label class="check"><input type="checkbox" name="publicado" value="1"<?= $t['publicado'] ? ' checked' : '' ?>><span>Publicado en la galería</span></label>
                        <label class="check"><input type="checkbox" name="destacado" value="1"<?= $t['destacado'] ? ' checked' : '' ?>><span>Destacado (aparece primero)</span></label>
                    </div>
                </div>
            </section>

            <section class="panel">
                <h2 class="panel__title">Subir fotos</h2>
                <p class="muted small">JPG, PNG o WEBP · máx. <?= round(UPLOAD_MAX_BYTES / 1048576) ?> MB por foto. Si cargás fotos de <strong>Antes</strong> y <strong>Después</strong>, la galería muestra un comparador deslizable.</p>
                <?php foreach ($tiposFoto as $k => $v): ?>
                    <div class="field upload">
                        <label for="up-<?= $k ?>">Fotos: <?= e($v) ?></label>
                        <input id="up-<?= $k ?>" type="file" name="fotos_<?= $k ?>[]" accept="image/jpeg,image/png,image/webp" multiple data-preview>
                    </div>
                <?php endforeach; ?>
            </section>
        </div>

        <?php if ($fotos): ?>
        <section class="panel">
            <h2 class="panel__title">Fotos del trabajo (<?= count($fotos) ?>)</h2>
            <div class="photo-grid">
                <?php foreach ($fotos as $f): ?>
                    <div class="photo">
                        <img src="<?= e(url($f['archivo'])) ?>" alt="" loading="lazy">
                        <div class="photo__fields">
                            <select name="foto[<?= (int) $f['id'] ?>][tipo]" aria-label="Tipo de foto">
                                <?php foreach ($tiposFoto as $k => $v): ?><option value="<?= e($k) ?>"<?= $f['tipo'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
                            </select>
                            <input type="number" name="foto[<?= (int) $f['id'] ?>][orden]" value="<?= (int) $f['orden'] ?>" aria-label="Orden" title="Orden">
                            <input type="text" name="foto[<?= (int) $f['id'] ?>][alt]" maxlength="200" placeholder="Descripción (accesibilidad)" value="<?= e($f['texto_alt']) ?>" aria-label="Texto alternativo">
                            <label class="check check--sm check--danger"><input type="checkbox" name="foto[<?= (int) $f['id'] ?>][eliminar]" value="1"><span>Eliminar</span></label>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
        <div class="actions actions--sticky"><button class="btn btn--primary" type="submit">Guardar trabajo</button><a class="btn btn--ghost" href="<?= e(url('admin/trabajos.php')) ?>">Cancelar</a></div>
    </form>
    <?php
    require __DIR__ . '/partials/footer.php';
    exit;
}

/* ---------------- Listado ---------------- */
$trabajos = $pdo->query(
    "SELECT t.*, (SELECT COUNT(*) FROM trabajo_fotos f WHERE f.trabajo_id = t.id) AS n_fotos,
            (SELECT f.archivo FROM trabajo_fotos f WHERE f.trabajo_id = t.id ORDER BY (f.tipo = 'despues') DESC, f.orden, f.id LIMIT 1) AS portada
     FROM trabajos t ORDER BY t.destacado DESC, t.orden, t.id DESC"
)->fetchAll();
$tituloAdmin = 'Trabajos';
require __DIR__ . '/partials/header.php';
?>
<div class="toolbar">
    <p class="muted">Galería pública. Subí solo fotos reales de trabajos de Nör Detailing.</p>
    <a class="btn btn--primary btn--sm" href="<?= e(url('admin/trabajos.php?nuevo=1')) ?>">+ Nuevo trabajo</a>
</div>
<?php if ($trabajos): ?>
    <div class="work-admin-grid">
        <?php foreach ($trabajos as $t): ?>
            <article class="panel work-admin<?= $t['publicado'] ? '' : ' is-off' ?>">
                <a href="<?= e(url('admin/trabajos.php?editar=' . (int) $t['id'])) ?>" class="work-admin__img">
                    <?php if ($t['portada']): ?><img src="<?= e(url($t['portada'])) ?>" alt="" loading="lazy"><?php else: ?><span>Sin fotos</span><?php endif; ?>
                </a>
                <div class="work-admin__body">
                    <span class="work__cat"><?= e($t['categoria']) ?></span>
                    <h3><?= e($t['titulo']) ?></h3>
                    <p class="muted small"><?= (int) $t['n_fotos'] ?> foto(s) · <?= $t['publicado'] ? 'Publicado' : 'Oculto' ?><?= $t['destacado'] ? ' · Destacado' : '' ?></p>
                    <div class="row-actions">
                        <a class="btn btn--xs btn--ghost" href="<?= e(url('admin/trabajos.php?editar=' . (int) $t['id'])) ?>">Editar</a>
                        <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="publicar"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><button class="btn btn--xs btn--ghost" type="submit"><?= $t['publicado'] ? 'Ocultar' : 'Publicar' ?></button></form>
                        <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><button class="btn btn--xs btn--danger" type="submit" data-confirm="¿Eliminar este trabajo y todas sus fotos?">Eliminar</button></form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <section class="panel"><p class="empty">La galería está vacía. Creá un trabajo y subí sus fotos.</p></section>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
