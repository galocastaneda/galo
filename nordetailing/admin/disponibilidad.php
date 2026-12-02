<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
requiere_admin();

$pdo = db();
$dias = dias_semana();

if (es_post()) {
    csrf_verificar();
    try {
        switch (post('accion')) {
            case 'generar':
                $sel = array_values(array_intersect(array_map('intval', (array) ($_POST['dias'] ?? [])), array_keys($dias)));
                $desde = post('desde');
                $hasta = post('hasta');
                $intervalo = int_param('intervalo', $_POST);
                if (!$sel) { throw new RuntimeException('Elegí al menos un día.'); }
                if (!hora_valida($desde) || !hora_valida($hasta) || $desde > $hasta) { throw new RuntimeException('Revisá el rango horario.'); }
                if ($intervalo < 15 || $intervalo > 480) { throw new RuntimeException('El intervalo debe estar entre 15 y 480 minutos.'); }
                $ins = $pdo->prepare('INSERT IGNORE INTO horarios_disponibles (dia_semana, hora, activo) VALUES (?, ?, 1)');
                $n = 0;
                foreach ($sel as $d) {
                    for ($m = (int) substr($desde, 0, 2) * 60 + (int) substr($desde, 3); $m <= (int) substr($hasta, 0, 2) * 60 + (int) substr($hasta, 3); $m += $intervalo) {
                        $ins->execute([$d, sprintf('%02d:%02d:00', intdiv($m, 60), $m % 60)]);
                        $n += $ins->rowCount();
                    }
                }
                flash('ok', $n . ' horario(s) agregado(s).');
                break;

            case 'agregar':
                $d = int_param('dia', $_POST);
                $h = post('hora');
                if (!isset($dias[$d]) || !hora_valida($h)) { throw new RuntimeException('Día u hora no válidos.'); }
                $pdo->prepare('INSERT IGNORE INTO horarios_disponibles (dia_semana, hora) VALUES (?, ?)')->execute([$d, $h . ':00']);
                flash('ok', 'Horario agregado.');
                break;

            case 'alternar':
                $pdo->prepare('UPDATE horarios_disponibles SET activo = 1 - activo WHERE id = ?')->execute([int_param('id', $_POST)]);
                break;

            case 'eliminar':
                $pdo->prepare('DELETE FROM horarios_disponibles WHERE id = ?')->execute([int_param('id', $_POST)]);
                break;

            case 'vaciar_dia':
                $pdo->prepare('DELETE FROM horarios_disponibles WHERE dia_semana = ?')->execute([int_param('dia', $_POST)]);
                flash('ok', 'Horarios del ' . mb_strtolower($dias[int_param('dia', $_POST)] ?? '') . ' eliminados.');
                break;

            case 'bloquear':
                $f = post('fecha');
                if (!fecha_valida($f)) { throw new RuntimeException('Fecha no válida.'); }
                $pdo->prepare('INSERT INTO fechas_bloqueadas (fecha, motivo) VALUES (?, ?) ON DUPLICATE KEY UPDATE motivo = VALUES(motivo)')
                    ->execute([$f, mb_substr(post('motivo'), 0, 150) ?: null]);
                flash('ok', 'Fecha bloqueada.');
                break;

            case 'desbloquear':
                $pdo->prepare('DELETE FROM fechas_bloqueadas WHERE id = ?')->execute([int_param('id', $_POST)]);
                flash('ok', 'Fecha habilitada nuevamente.');
                break;

            case 'reglas':
                $max = int_param('turnos_dias_max', $_POST);
                if ($max < 1 || $max > 365) { throw new RuntimeException('Los días de anticipación deben estar entre 1 y 365.'); }
                $diasAt = array_values(array_intersect(array_map('intval', (array) ($_POST['dias_atencion'] ?? [])), array_keys($dias)));
                config_guardar('turnos_activos', isset($_POST['turnos_activos']) ? '1' : '0');
                config_guardar('turnos_dias_max', (string) $max);
                config_guardar('turnos_dias_atencion', implode(',', $diasAt));
                flash('ok', 'Reglas de reserva guardadas.');
                break;
        }
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('admin/disponibilidad.php');
}

$horarios = [];
foreach ($pdo->query('SELECT * FROM horarios_disponibles ORDER BY dia_semana, hora') as $h) {
    $horarios[(int) $h['dia_semana']][] = $h;
}
$bloqueadas = $pdo->query('SELECT * FROM fechas_bloqueadas WHERE fecha >= CURDATE() ORDER BY fecha')->fetchAll();
$diasAtencion = array_map('intval', array_filter(explode(',', config('turnos_dias_atencion')), 'is_numeric'));

$tituloAdmin = 'Disponibilidad';
require __DIR__ . '/partials/header.php';
?>
<div class="panel panel--notice">
    <p><strong>¿Cómo funciona?</strong> Si cargás horarios, el cliente elige uno de ellos al reservar (los ya confirmados se ocultan).
        Si no hay ningún horario cargado, el cliente propone el horario libremente en los días de atención configurados abajo.</p>
</div>

<div class="grid-2">
    <section class="panel">
        <h2 class="panel__title">Horarios por día</h2>
        <div class="week">
            <?php foreach ($dias as $num => $nombre): ?>
                <div class="week__day">
                    <div class="week__head">
                        <strong><?= e($nombre) ?></strong>
                        <?php if (!empty($horarios[$num])): ?>
                            <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="vaciar_dia"><input type="hidden" name="dia" value="<?= $num ?>"><button class="btn-link" type="submit" data-confirm="¿Eliminar todos los horarios del <?= e(mb_strtolower($nombre)) ?>?">Vaciar</button></form>
                        <?php endif; ?>
                    </div>
                    <div class="chips">
                        <?php foreach ($horarios[$num] ?? [] as $h): ?>
                            <span class="chip<?= $h['activo'] ? '' : ' is-off' ?>">
                                <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="alternar"><input type="hidden" name="id" value="<?= (int) $h['id'] ?>"><button type="submit" title="<?= $h['activo'] ? 'Pausar' : 'Activar' ?> este horario"><?= e(hora_corta($h['hora'])) ?></button></form>
                                <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int) $h['id'] ?>"><button type="submit" class="chip__x" aria-label="Eliminar <?= e(hora_corta($h['hora'])) ?>">×</button></form>
                            </span>
                        <?php endforeach; ?>
                        <?php if (empty($horarios[$num])): ?><span class="muted small">Sin horarios</span><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="muted small">Tocá un horario para pausarlo/activarlo. La × lo elimina.</p>
        <form method="post" class="form form--row">
            <?= csrf_field() ?><input type="hidden" name="accion" value="agregar">
            <div class="field"><label for="a-dia">Día</label><select id="a-dia" name="dia"><?php foreach ($dias as $n => $d): ?><option value="<?= $n ?>"><?= e($d) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="a-hora">Hora</label><input id="a-hora" type="time" name="hora" required></div>
            <button class="btn btn--ghost btn--sm" type="submit">Agregar</button>
        </form>
    </section>

    <div class="stack">
        <section class="panel">
            <h2 class="panel__title">Generar horarios en bloque</h2>
            <form method="post" class="form">
                <?= csrf_field() ?><input type="hidden" name="accion" value="generar">
                <div class="checks checks--inline">
                    <?php foreach ($dias as $n => $d): ?><label class="check check--box"><input type="checkbox" name="dias[]" value="<?= $n ?>"><span><?= e(mb_substr($d, 0, 3)) ?></span></label><?php endforeach; ?>
                </div>
                <div class="form__grid form__grid--3">
                    <div class="field"><label for="g-desde">Desde</label><input id="g-desde" type="time" name="desde" required></div>
                    <div class="field"><label for="g-hasta">Hasta</label><input id="g-hasta" type="time" name="hasta" required></div>
                    <div class="field"><label for="g-int">Cada (min)</label><input id="g-int" type="number" name="intervalo" min="15" max="480" step="15" value="60" required></div>
                </div>
                <button class="btn btn--primary btn--sm" type="submit">Generar horarios</button>
            </form>
        </section>

        <section class="panel">
            <h2 class="panel__title">Reglas de reserva</h2>
            <form method="post" class="form">
                <?= csrf_field() ?><input type="hidden" name="accion" value="reglas">
                <label class="check"><input type="checkbox" name="turnos_activos" value="1"<?= config_bool('turnos_activos') ? ' checked' : '' ?>><span>Recibir solicitudes de turno desde la web</span></label>
                <div class="field"><label for="r-max">Días máximos de anticipación</label><input id="r-max" type="number" name="turnos_dias_max" min="1" max="365" value="<?= (int) config('turnos_dias_max', '60') ?>"></div>
                <fieldset class="fieldset-plain">
                    <legend>Días de atención <span class="optional">(solo se usan si no hay horarios cargados)</span></legend>
                    <div class="checks checks--inline">
                        <?php foreach ($dias as $n => $d): ?><label class="check check--box"><input type="checkbox" name="dias_atencion[]" value="<?= $n ?>"<?= in_array($n, $diasAtencion, true) ? ' checked' : '' ?>><span><?= e(mb_substr($d, 0, 3)) ?></span></label><?php endforeach; ?>
                    </div>
                </fieldset>
                <button class="btn btn--primary btn--sm" type="submit">Guardar reglas</button>
            </form>
        </section>

        <section class="panel">
            <h2 class="panel__title">Fechas sin atención</h2>
            <form method="post" class="form form--row">
                <?= csrf_field() ?><input type="hidden" name="accion" value="bloquear">
                <div class="field"><label for="b-f">Fecha</label><input id="b-f" type="date" name="fecha" required min="<?= date('Y-m-d') ?>"></div>
                <div class="field"><label for="b-m">Motivo <span class="optional">(opcional)</span></label><input id="b-m" name="motivo" maxlength="150" placeholder="Ej.: feriado"></div>
                <button class="btn btn--ghost btn--sm" type="submit">Bloquear</button>
            </form>
            <?php if ($bloqueadas): ?>
                <ul class="list-simple">
                    <?php foreach ($bloqueadas as $b): ?>
                        <li><span><strong><?= e(fecha_legible($b['fecha'])) ?></strong><?= $b['motivo'] ? ' · ' . e($b['motivo']) : '' ?></span>
                            <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="desbloquear"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>"><button class="btn-link" type="submit">Quitar</button></form></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="muted small">No hay fechas bloqueadas.</p>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
