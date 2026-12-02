<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$servicios   = servicios_activos();
$paquetes    = db()->query('SELECT id, nombre FROM paquetes WHERE activo = 1 ORDER BY orden, nombre')->fetchAll();
$turnosOn    = config_bool('turnos_activos');
$retiroOn    = config_bool('retiro_domicilio');
$diasMax     = max(1, (int) config('turnos_dias_max', '60'));
$fechaMin    = (new DateTimeImmutable('tomorrow'))->format('Y-m-d');
$fechaMax    = (new DateTimeImmutable('today'))->modify("+{$diasMax} days")->format('Y-m-d');

/* ---------- Procesar solicitud de turno ---------- */
if (es_post() && $turnosOn) {
    csrf_verificar();

    if (post('sitio_web') !== '') { // honeypot
        redirect('reservar.php');
    }

    $d = [
        'nombre'      => post('nombre'),
        'telefono'    => post('telefono'),
        'marca'       => post('marca'),
        'modelo'      => post('modelo'),
        'anio'        => post('anio'),
        'servicio_id' => post('servicio_id'),
        'paquete_id'  => post('paquete_id'),
        'fecha'       => post('fecha'),
        'hora'        => post('hora'),
        'retiro'      => isset($_POST['retiro']) ? '1' : '',
        'comentarios' => post('comentarios'),
    ];
    $err = [];

    if (largo($d['nombre']) < 3 || largo($d['nombre']) > 120 || !preg_match('/^[\p{L}\s\'\.-]+$/u', $d['nombre'])) {
        $err['nombre'] = 'Ingresá tu nombre y apellido (solo letras).';
    }
    $tel = normalizar_telefono($d['telefono']);
    if (strlen($tel) < 8 || strlen($tel) > 15) {
        $err['telefono'] = 'Ingresá un teléfono válido, con característica (ej.: 298 4123456).';
    }
    if (largo($d['marca']) < 2 || largo($d['marca']) > 60) {
        $err['marca'] = 'Indicá la marca del vehículo.';
    }
    if (largo($d['modelo']) < 1 || largo($d['modelo']) > 80) {
        $err['modelo'] = 'Indicá el modelo del vehículo.';
    }
    $anio = null;
    if ($d['anio'] !== '') {
        $anio = filter_var($d['anio'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1950, 'max_range' => (int) date('Y') + 1]]);
        if ($anio === false) {
            $err['anio'] = 'El año no es válido.';
            $anio = null;
        }
    } else {
        $err['anio'] = 'Indicá el año del vehículo.';
    }

    $servicioId = ctype_digit($d['servicio_id']) ? (int) $d['servicio_id'] : 0;
    $paqueteId  = ctype_digit($d['paquete_id']) ? (int) $d['paquete_id'] : 0;
    if ($servicioId && !in_array($servicioId, array_map('intval', array_column($servicios, 'id')), true)) {
        $err['servicio_id'] = 'El servicio elegido no está disponible.';
    }
    if ($paqueteId && !in_array($paqueteId, array_map('intval', array_column($paquetes, 'id')), true)) {
        $err['paquete_id'] = 'El paquete elegido no está disponible.';
    }
    if (!$servicioId && !$paqueteId) {
        $err['servicio_id'] = 'Elegí un servicio o un paquete.';
    }

    if (!fecha_valida($d['fecha'])) {
        $err['fecha'] = 'Elegí una fecha.';
    } else {
        $disp = disponibilidad_fecha($d['fecha']);
        if ($disp['modo'] === 'cerrado') {
            $err['fecha'] = $disp['mensaje'] ?: 'No hay atención en esa fecha.';
        } elseif (!hora_valida($d['hora'])) {
            $err['hora'] = 'Elegí un horario.';
        } elseif ($disp['modo'] === 'slots' && !in_array($d['hora'], $disp['horarios'], true)) {
            $err['hora'] = 'Ese horario ya no está disponible. Elegí otro.';
        } elseif (horario_ocupado($d['fecha'], $d['hora'])) {
            $err['hora'] = 'Ese horario ya está reservado. Elegí otro.';
        }
    }

    if (largo($d['comentarios']) > 1000) {
        $err['comentarios'] = 'Los comentarios no pueden superar los 1000 caracteres.';
    }

    // Límite anti-abuso: máximo 3 solicitudes por hora desde la misma IP
    $st = db()->prepare('SELECT COUNT(*) FROM turnos WHERE ip_origen = ? AND creado_en > (NOW() - INTERVAL 1 HOUR)');
    $st->execute([client_ip()]);
    if ((int) $st->fetchColumn() >= 3) {
        $err['general'] = 'Ya recibimos varias solicitudes desde tu conexión. Si necesitás otro turno, escribinos por WhatsApp.';
    }

    if ($err) {
        old_set($d);
        $_SESSION['errores_turno'] = $err;
        flash('error', 'Revisá los datos marcados en el formulario.');
        redirect('reservar.php#form-turno');
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();
        $clienteId  = cliente_obtener_o_crear($d['nombre'], $tel);
        $vehiculoId = vehiculo_obtener_o_crear($clienteId, $d['marca'], $d['modelo'], $anio);
        $pdo->prepare(
            'INSERT INTO turnos (cliente_id, vehiculo_id, servicio_id, paquete_id, fecha, hora, retiro_domicilio, comentarios, estado, ip_origen)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'pendiente\', ?)'
        )->execute([
            $clienteId, $vehiculoId, $servicioId ?: null, $paqueteId ?: null,
            $d['fecha'], $d['hora'] . ':00', ($retiroOn && $d['retiro']) ? 1 : 0,
            $d['comentarios'] !== '' ? $d['comentarios'] : null, client_ip(),
        ]);
        $turnoId = (int) $pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('Error al guardar turno: ' . $ex->getMessage());
        old_set($d);
        flash('error', 'No pudimos registrar tu solicitud. Intentá nuevamente o escribinos por WhatsApp.');
        redirect('reservar.php#form-turno');
    }

    old_clear();
    unset($_SESSION['errores_turno']);
    $_SESSION['turno_enviado'] = $turnoId;
    redirect('reservar.php?enviado=1');
}

/* ---------- Pantalla de confirmación ---------- */
$confirmado = null;
if (isset($_GET['enviado']) && !empty($_SESSION['turno_enviado'])) {
    $st = db()->prepare(
        'SELECT t.*, c.nombre AS cliente, v.marca, v.modelo, v.anio, s.nombre AS servicio, p.nombre AS paquete
         FROM turnos t JOIN clientes c ON c.id = t.cliente_id
         LEFT JOIN vehiculos v ON v.id = t.vehiculo_id
         LEFT JOIN servicios s ON s.id = t.servicio_id
         LEFT JOIN paquetes p ON p.id = t.paquete_id
         WHERE t.id = ?'
    );
    $st->execute([(int) $_SESSION['turno_enviado']]);
    $confirmado = $st->fetch() ?: null;
}

$errores = $_SESSION['errores_turno'] ?? [];
unset($_SESSION['errores_turno']);
$selServicio = old('servicio_id', (string) int_param('servicio'));
$selPaquete  = old('paquete_id', (string) int_param('paquete'));

function err_campo(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? '<p class="field__error" id="err-' . e($campo) . '">' . e($errores[$campo]) . '</p>' : '';
}
function attr_err(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? ' aria-invalid="true" aria-describedby="err-' . e($campo) . '"' : '';
}

$pagina = [
    'titulo'      => 'Reservar turno de detailing | ' . config('nombre_comercial') . ' · General Roca',
    'descripcion' => 'Solicitá tu turno de detailing, pulido de carrocería o pulido de ópticas en General Roca, Río Negro.',
    'ruta'        => 'reservar.php',
];
require __DIR__ . '/includes/header.php';
$hero = ['eyebrow' => 'Reservar turno', 'titulo' => 'Reservá tu turno', 'texto' => 'Completá el formulario y te contactamos para confirmar el día y horario.'];
require __DIR__ . '/includes/page-hero.php';
?>

<section class="section">
    <div class="container booking">
        <?php if ($confirmado): ?>
            <?php
            $resumen = 'Hola Nör Detailing, envié una solicitud de turno (N.º ' . $confirmado['id'] . ') para el '
                . fecha_legible($confirmado['fecha']) . ' a las ' . hora_corta($confirmado['hora']) . ' hs. '
                . 'Vehículo: ' . trim($confirmado['marca'] . ' ' . $confirmado['modelo'] . ' ' . $confirmado['anio']) . '.';
            ?>
            <div class="success-card reveal" role="status">
                <div class="success-card__icon"><?= icono('check') ?></div>
                <p class="eyebrow"><span class="eyebrow__dot"></span>Solicitud N.º <?= (int) $confirmado['id'] ?></p>
                <h2 class="section-title">¡Gracias, <?= e(explode(' ', $confirmado['cliente'])[0]) ?>!</h2>
                <p class="success-card__text"><?= e(config('turnos_mensaje_confirmacion')) ?></p>
                <p class="success-card__state"><span class="badge badge--pendiente">Pendiente de confirmación</span></p>
                <dl class="summary">
                    <div><dt>Fecha preferida</dt><dd><?= e(fecha_legible($confirmado['fecha'])) ?></dd></div>
                    <div><dt>Horario</dt><dd><?= e(hora_corta($confirmado['hora'])) ?> hs</dd></div>
                    <div><dt>Vehículo</dt><dd><?= e(trim($confirmado['marca'] . ' ' . $confirmado['modelo'] . ' ' . $confirmado['anio'])) ?></dd></div>
                    <?php if ($confirmado['servicio']): ?><div><dt>Servicio</dt><dd><?= e($confirmado['servicio']) ?></dd></div><?php endif; ?>
                    <?php if ($confirmado['paquete']): ?><div><dt>Paquete</dt><dd><?= e($confirmado['paquete']) ?></dd></div><?php endif; ?>
                    <?php if ($confirmado['retiro_domicilio']): ?><div><dt>Retiro a domicilio</dt><dd>Solicitado</dd></div><?php endif; ?>
                </dl>
                <p class="muted small">El turno no está confirmado hasta que te respondamos.</p>
                <div class="success-card__actions">
                    <?php if (whatsapp_link()): ?>
                        <a class="btn btn--primary" href="<?= e(whatsapp_link($resumen)) ?>" target="_blank" rel="noopener"><?= icono('whatsapp') ?> Avisar por WhatsApp</a>
                    <?php endif; ?>
                    <a class="btn btn--ghost" href="<?= e(url()) ?>">Volver al inicio</a>
                </div>
            </div>
            <?php unset($_SESSION['turno_enviado']); ?>

        <?php elseif (!$turnosOn): ?>
            <div class="success-card reveal">
                <h2 class="section-title">Reservas online pausadas</h2>
                <p class="success-card__text">En este momento coordinamos los turnos directamente. Escribinos y te respondemos a la brevedad.</p>
                <?php if (whatsapp_link()): ?><a class="btn btn--primary" href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener"><?= icono('whatsapp') ?> Consultar por WhatsApp</a><?php endif; ?>
            </div>

        <?php else: ?>
            <div class="booking__grid">
                <aside class="booking__aside reveal">
                    <h2 class="section-title section-title--sm">Cómo funciona</h2>
                    <ol class="steps">
                        <li><span>1</span><div><strong>Enviás tu solicitud</strong><p>Elegí servicio o paquete, fecha y horario preferido.</p></div></li>
                        <li><span>2</span><div><strong>La revisamos</strong><p>Verificamos disponibilidad y te contactamos.</p></div></li>
                        <li><span>3</span><div><strong>Confirmamos el turno</strong><p>El turno queda reservado una vez que lo confirmamos.</p></div></li>
                    </ol>
                    <?php if ($retiroOn): ?>
                        <div class="booking__note"><?= icono('truck') ?><p><?= e(config('retiro_domicilio_texto')) ?></p></div>
                    <?php endif; ?>
                    <?php if (config('horarios_texto')): ?>
                        <div class="booking__note"><?= icono('clock') ?><p><?= e(config('horarios_texto')) ?></p></div>
                    <?php endif; ?>
                </aside>

                <form class="form card-form reveal" id="form-turno" action="<?= e(url('reservar.php')) ?>" method="post" novalidate data-validate data-booking
                      data-api="<?= e(url('api/disponibilidad.php')) ?>">
                    <?= render_flashes() ?>
                    <?php if (isset($errores['general'])): ?><div class="alert alert--error"><?= e($errores['general']) ?></div><?php endif; ?>
                    <?= csrf_field() ?>
                    <div class="hp" aria-hidden="true"><label>No completar <input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label></div>

                    <fieldset class="form__set">
                        <legend>Tus datos</legend>
                        <div class="form__grid">
                            <div class="field">
                                <label for="t-nombre">Nombre y apellido</label>
                                <input id="t-nombre" name="nombre" type="text" required maxlength="120" autocomplete="name" value="<?= e(old('nombre')) ?>"<?= attr_err($errores, 'nombre') ?>>
                                <?= err_campo($errores, 'nombre') ?>
                            </div>
                            <div class="field">
                                <label for="t-tel">Teléfono / WhatsApp</label>
                                <input id="t-tel" name="telefono" type="tel" required maxlength="30" inputmode="tel" autocomplete="tel" placeholder="Ej.: 298 4123456" value="<?= e(old('telefono')) ?>"<?= attr_err($errores, 'telefono') ?>>
                                <?= err_campo($errores, 'telefono') ?>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="form__set">
                        <legend>Tu vehículo</legend>
                        <div class="form__grid form__grid--3">
                            <div class="field">
                                <label for="t-marca">Marca</label>
                                <input id="t-marca" name="marca" type="text" required maxlength="60" placeholder="Ej.: Volkswagen" value="<?= e(old('marca')) ?>"<?= attr_err($errores, 'marca') ?>>
                                <?= err_campo($errores, 'marca') ?>
                            </div>
                            <div class="field">
                                <label for="t-modelo">Modelo</label>
                                <input id="t-modelo" name="modelo" type="text" required maxlength="80" placeholder="Ej.: Amarok" value="<?= e(old('modelo')) ?>"<?= attr_err($errores, 'modelo') ?>>
                                <?= err_campo($errores, 'modelo') ?>
                            </div>
                            <div class="field">
                                <label for="t-anio">Año</label>
                                <input id="t-anio" name="anio" type="number" required min="1950" max="<?= (int) date('Y') + 1 ?>" inputmode="numeric" placeholder="<?= date('Y') ?>" value="<?= e(old('anio')) ?>"<?= attr_err($errores, 'anio') ?>>
                                <?= err_campo($errores, 'anio') ?>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="form__set">
                        <legend>¿Qué necesitás?</legend>
                        <p class="form__hint">Elegí un servicio, un paquete o ambos.</p>
                        <div class="form__grid">
                            <div class="field">
                                <label for="t-servicio">Servicio</label>
                                <select id="t-servicio" name="servicio_id"<?= attr_err($errores, 'servicio_id') ?>>
                                    <option value="">— Sin servicio individual —</option>
                                    <?php foreach ($servicios as $s): ?>
                                        <option value="<?= (int) $s['id'] ?>"<?= $selServicio === (string) $s['id'] ? ' selected' : '' ?>><?= e($s['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= err_campo($errores, 'servicio_id') ?>
                            </div>
                            <div class="field">
                                <label for="t-paquete">Paquete</label>
                                <select id="t-paquete" name="paquete_id"<?= attr_err($errores, 'paquete_id') ?>>
                                    <option value="">— Sin paquete —</option>
                                    <?php foreach ($paquetes as $p): ?>
                                        <option value="<?= (int) $p['id'] ?>"<?= $selPaquete === (string) $p['id'] ? ' selected' : '' ?>><?= e($p['nombre']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= err_campo($errores, 'paquete_id') ?>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="form__set">
                        <legend>Fecha y horario preferido</legend>
                        <div class="form__grid">
                            <div class="field">
                                <label for="t-fecha">Fecha preferida</label>
                                <input id="t-fecha" name="fecha" type="date" required min="<?= e($fechaMin) ?>" max="<?= e($fechaMax) ?>" value="<?= e(old('fecha')) ?>"<?= attr_err($errores, 'fecha') ?> data-fecha>
                                <?= err_campo($errores, 'fecha') ?>
                                <p class="field__help" data-fecha-msg aria-live="polite"></p>
                            </div>
                            <div class="field" data-hora-wrap>
                                <label for="t-hora">Horario preferido</label>
                                <input id="t-hora" name="hora" type="time" required step="900" value="<?= e(old('hora')) ?>"<?= attr_err($errores, 'hora') ?> data-hora>
                                <?= err_campo($errores, 'hora') ?>
                            </div>
                        </div>
                        <div class="slots" data-slots hidden role="radiogroup" aria-label="Horarios disponibles"></div>
                    </fieldset>

                    <fieldset class="form__set">
                        <legend>Detalles</legend>
                        <?php if ($retiroOn): ?>
                            <label class="check">
                                <input type="checkbox" name="retiro" value="1"<?= old('retiro') ? ' checked' : '' ?>>
                                <span>Quiero coordinar el retiro y la entrega del vehículo en mi domicilio</span>
                            </label>
                        <?php endif; ?>
                        <div class="field field--full">
                            <label for="t-com">Comentarios adicionales <span class="optional">(opcional)</span></label>
                            <textarea id="t-com" name="comentarios" rows="4" maxlength="1000" placeholder="Estado del vehículo, consultas, zona para el retiro, etc."<?= attr_err($errores, 'comentarios') ?>><?= e(old('comentarios')) ?></textarea>
                            <?= err_campo($errores, 'comentarios') ?>
                        </div>
                    </fieldset>

                    <button class="btn btn--primary btn--lg btn--block" type="submit">Enviar solicitud de turno <?= icono('arrow') ?></button>
                    <p class="form__legal">Tu solicitud queda <strong>pendiente</strong> hasta que la confirmemos. Usamos tus datos solo para coordinar el turno.</p>
                </form>
            </div>
            <?php old_clear(); ?>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
