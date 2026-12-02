<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
$admin = requiere_admin();

$pdo = db();
$excluir = ['turnos_activos', 'turnos_dias_max', 'turnos_dias_atencion']; // se editan en Disponibilidad
$grupos = [
    'general'  => 'Textos y portada',
    'contacto' => 'Contacto y atención',
    'precios'  => 'Precios',
    'turnos'   => 'Turnos',
    'seo'      => 'SEO y redes',
];

if (es_post()) {
    csrf_verificar();
    $accion = post('accion');
    try {
        if ($accion === 'config') {
            $filas = $pdo->query('SELECT * FROM configuracion')->fetchAll();
            $pdo->beginTransaction();
            foreach ($filas as $f) {
                $clave = $f['clave'];
                if (in_array($clave, $excluir, true)) { continue; }
                if ($f['tipo'] === 'imagen') {
                    $nueva = subir_imagen($_FILES[$clave] ?? null, 'general');
                    if ($nueva) {
                        borrar_upload($f['valor']);
                        config_guardar($clave, $nueva);
                    } elseif (isset($_POST['quitar_' . $clave])) {
                        borrar_upload($f['valor']);
                        config_guardar($clave, '');
                    }
                    continue;
                }
                if ($f['tipo'] === 'booleano') {
                    config_guardar($clave, isset($_POST['cfg'][$clave]) ? '1' : '0');
                    continue;
                }
                $valor = trim((string) ($_POST['cfg'][$clave] ?? ''));
                if (largo($valor) > 2000) { throw new RuntimeException('El campo “' . $f['etiqueta'] . '” es demasiado largo.'); }
                switch ($clave) {
                    case 'whatsapp':
                        $valor = normalizar_telefono($valor);
                        if ($valor !== '' && (strlen($valor) < 10 || strlen($valor) > 15)) { throw new RuntimeException('El WhatsApp debe tener entre 10 y 15 dígitos, con código de país (ej.: 549...).'); }
                        break;
                    case 'instagram':
                        $valor = ltrim($valor, '@');
                        if ($valor !== '' && !preg_match('/^[A-Za-z0-9._]{1,30}$/', $valor)) { throw new RuntimeException('El usuario de Instagram no es válido.'); }
                        break;
                    case 'email':
                        if ($valor !== '' && !filter_var($valor, FILTER_VALIDATE_EMAIL)) { throw new RuntimeException('El email no es válido.'); }
                        break;
                    case 'nombre_comercial':
                        if ($valor === '') { throw new RuntimeException('El nombre comercial no puede quedar vacío.'); }
                        break;
                }
                if ($f['tipo'] === 'url' && $valor !== '' && (!filter_var($valor, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $valor))) {
                    throw new RuntimeException('La URL de “' . $f['etiqueta'] . '” no es válida (debe empezar con http:// o https://).');
                }
                if ($f['tipo'] === 'numero' && $valor !== '' && !is_numeric($valor)) {
                    throw new RuntimeException('“' . $f['etiqueta'] . '” debe ser un número.');
                }
                config_guardar($clave, $valor);
            }
            $pdo->commit();
            flash('ok', 'Configuración guardada.');
        } elseif ($accion === 'cuenta') {
            $nombre = post('nombre');
            $usuario = post('usuario');
            $actual = (string) ($_POST['password_actual'] ?? '');
            $nueva = (string) ($_POST['password_nueva'] ?? '');
            $repetir = (string) ($_POST['password_repetir'] ?? '');
            if (largo($nombre) < 2) { throw new RuntimeException('Ingresá tu nombre.'); }
            if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $usuario)) { throw new RuntimeException('El usuario debe tener entre 3 y 50 caracteres (letras, números, punto, guion).'); }
            $st = $pdo->prepare('SELECT password_hash FROM administradores WHERE id = ?');
            $st->execute([$admin['id']]);
            if (!password_verify($actual, (string) $st->fetchColumn())) { throw new RuntimeException('La contraseña actual no es correcta.'); }
            $pdo->prepare('UPDATE administradores SET nombre = ?, usuario = ? WHERE id = ?')->execute([$nombre, $usuario, $admin['id']]);
            if ($nueva !== '') {
                if (strlen($nueva) < 8) { throw new RuntimeException('La nueva contraseña debe tener al menos 8 caracteres.'); }
                if ($nueva !== $repetir) { throw new RuntimeException('Las contraseñas nuevas no coinciden.'); }
                $pdo->prepare('UPDATE administradores SET password_hash = ? WHERE id = ?')->execute([password_hash($nueva, PASSWORD_DEFAULT), $admin['id']]);
                session_regenerate_id(true);
            }
            $_SESSION['admin']['nombre'] = $nombre;
            $_SESSION['admin']['usuario'] = $usuario;
            flash('ok', 'Cuenta actualizada' . ($nueva !== '' ? ' y contraseña cambiada' : '') . '.');
            redirect('admin/configuracion.php#cuenta');
        }
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        flash('error', $ex->getMessage());
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        flash('error', es_violacion_unica($ex) ? 'Ese nombre de usuario ya existe.' : 'No se pudo guardar.');
    }
    redirect('admin/configuracion.php' . ($accion === 'cuenta' ? '#cuenta' : ''));
}

$config = [];
foreach ($pdo->query('SELECT * FROM configuracion ORDER BY orden') as $f) {
    if (!in_array($f['clave'], $excluir, true)) {
        $config[$f['grupo']][] = $f;
    }
}

$tituloAdmin = 'Configuración';
require __DIR__ . '/partials/header.php';
?>
<form method="post" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?><input type="hidden" name="accion" value="config">
    <?php foreach ($grupos as $g => $tituloGrupo): if (empty($config[$g])) { continue; } ?>
        <section class="panel">
            <h2 class="panel__title"><?= e($tituloGrupo) ?></h2>
            <div class="form__grid">
                <?php foreach ($config[$g] as $f):
                    $idc = 'cfg-' . $f['clave'];
                    $full = in_array($f['tipo'], ['textarea', 'imagen'], true); ?>
                    <div class="field<?= $full ? ' field--full' : '' ?>">
                        <?php if ($f['tipo'] === 'booleano'): ?>
                            <label class="check"><input type="checkbox" name="cfg[<?= e($f['clave']) ?>]" value="1"<?= $f['valor'] === '1' ? ' checked' : '' ?>><span><?= e($f['etiqueta']) ?></span></label>
                        <?php else: ?>
                            <label for="<?= e($idc) ?>"><?= e($f['etiqueta']) ?></label>
                            <?php if ($f['tipo'] === 'textarea'): ?>
                                <textarea id="<?= e($idc) ?>" name="cfg[<?= e($f['clave']) ?>]" rows="3"><?= e($f['valor']) ?></textarea>
                            <?php elseif ($f['tipo'] === 'imagen'): ?>
                                <?php if ($f['valor']): ?>
                                    <div class="thumb-row"><img class="thumb thumb--wide" src="<?= e(url($f['valor'])) ?>" alt=""><label class="check check--sm"><input type="checkbox" name="quitar_<?= e($f['clave']) ?>" value="1"><span>Quitar imagen</span></label></div>
                                <?php endif; ?>
                                <input id="<?= e($idc) ?>" type="file" name="<?= e($f['clave']) ?>" accept="image/jpeg,image/png,image/webp" data-preview>
                            <?php else: ?>
                                <input id="<?= e($idc) ?>" type="<?= $f['tipo'] === 'numero' ? 'number' : ($f['tipo'] === 'url' ? 'url' : 'text') ?>" name="cfg[<?= e($f['clave']) ?>]" value="<?= e($f['valor']) ?>">
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($f['ayuda']): ?><p class="field__help"><?= e($f['ayuda']) ?></p><?php endif; ?>
                        <?php if ($f['clave'] === 'whatsapp' && $f['valor']): ?><p class="field__help">Probar: <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener">abrir chat de WhatsApp</a></p><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
    <p class="muted small">Los precios de cada servicio y paquete se editan en <a href="<?= e(url('admin/servicios.php')) ?>">Servicios</a> y <a href="<?= e(url('admin/paquetes.php')) ?>">Paquetes</a>. Los horarios de turnos, en <a href="<?= e(url('admin/disponibilidad.php')) ?>">Disponibilidad</a>.</p>
    <div class="actions actions--sticky"><button class="btn btn--primary" type="submit">Guardar configuración</button></div>
</form>

<section class="panel" id="cuenta">
    <h2 class="panel__title">Mi cuenta</h2>
    <form method="post" class="form" autocomplete="off">
        <?= csrf_field() ?><input type="hidden" name="accion" value="cuenta">
        <div class="form__grid">
            <div class="field"><label for="a-nombre">Nombre</label><input id="a-nombre" name="nombre" required value="<?= e($admin['nombre']) ?>"></div>
            <div class="field"><label for="a-usuario">Usuario</label><input id="a-usuario" name="usuario" required value="<?= e($admin['usuario']) ?>" autocomplete="username"></div>
            <div class="field"><label for="a-nueva">Nueva contraseña <span class="optional">(dejar vacío para no cambiarla)</span></label><input id="a-nueva" type="password" name="password_nueva" minlength="8" autocomplete="new-password"></div>
            <div class="field"><label for="a-rep">Repetir nueva contraseña</label><input id="a-rep" type="password" name="password_repetir" autocomplete="new-password"></div>
            <div class="field field--full"><label for="a-actual">Contraseña actual <span class="optional">(obligatoria para guardar)</span></label><input id="a-actual" type="password" name="password_actual" required autocomplete="current-password"></div>
        </div>
        <div class="actions"><button class="btn btn--primary" type="submit">Actualizar cuenta</button></div>
    </form>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
