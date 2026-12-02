<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
requiere_admin();

$pdo = db();
if (es_post()) {
    csrf_verificar();
    $id = int_param('id', $_POST);
    switch (post('accion')) {
        case 'leida':
            $pdo->prepare('UPDATE consultas SET leida = 1 - leida WHERE id = ?')->execute([$id]);
            break;
        case 'todas_leidas':
            $pdo->exec('UPDATE consultas SET leida = 1');
            flash('ok', 'Todas las consultas se marcaron como leídas.');
            break;
        case 'eliminar':
            $pdo->prepare('DELETE FROM consultas WHERE id = ?')->execute([$id]);
            flash('ok', 'Consulta eliminada.');
            break;
    }
    redirect('admin/consultas.php');
}

$consultas = $pdo->query('SELECT * FROM consultas ORDER BY leida ASC, creado_en DESC LIMIT 300')->fetchAll();
$tituloAdmin = 'Consultas';
require __DIR__ . '/partials/header.php';
?>
<div class="toolbar">
    <p class="muted">Mensajes enviados desde el formulario de contacto.</p>
    <?php if ($consultas): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="todas_leidas"><button class="btn btn--ghost btn--sm" type="submit">Marcar todas como leídas</button></form>
    <?php endif; ?>
</div>
<?php if ($consultas): ?>
    <div class="cards">
        <?php foreach ($consultas as $c): ?>
            <article class="panel msg<?= $c['leida'] ? '' : ' is-unread' ?>">
                <header class="msg__head">
                    <div><strong><?= e($c['nombre']) ?></strong><?= $c['leida'] ? '' : ' <span class="badge badge--pendiente">Nueva</span>' ?><br>
                        <span class="muted small"><?= e(date('d/m/Y H:i', strtotime($c['creado_en']))) ?>
                            <?= $c['telefono'] ? ' · ' . e($c['telefono']) : '' ?><?= $c['email'] ? ' · ' . e($c['email']) : '' ?></span></div>
                </header>
                <p class="msg__body"><?= e_nl($c['mensaje']) ?></p>
                <div class="row-actions">
                    <?php if ($c['telefono'] && ($wa = whatsapp_cliente($c['telefono'], 'Hola ' . explode(' ', $c['nombre'])[0] . ', te escribimos de ' . config('nombre_comercial') . ' por tu consulta.'))): ?>
                        <a class="btn btn--xs btn--outline" href="<?= e($wa) ?>" target="_blank" rel="noopener">Responder por WhatsApp</a>
                    <?php endif; ?>
                    <?php if ($c['email']): ?><a class="btn btn--xs btn--ghost" href="mailto:<?= e($c['email']) ?>">Responder por email</a><?php endif; ?>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="leida"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button class="btn btn--xs btn--ghost" type="submit"><?= $c['leida'] ? 'Marcar no leída' : 'Marcar leída' ?></button></form>
                    <form method="post"><?= csrf_field() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button class="btn btn--xs btn--danger" type="submit" data-confirm="¿Eliminar esta consulta?">Eliminar</button></form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <section class="panel"><p class="empty">No hay consultas por el momento.</p></section>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
