<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

if (admin_actual()) {
    redirect('admin/index.php');
}

$error = '';
$usuario = '';
if (es_post()) {
    $usuario  = post('usuario');
    $password = (string) ($_POST['password'] ?? '');
    $ip = client_ip();

    if (!csrf_valido()) {
        $error = 'La sesión del formulario expiró. Volvé a intentarlo.';
    } elseif (login_bloqueado($ip)) {
        $error = 'Demasiados intentos fallidos. Esperá ' . LOGIN_VENTANA_MIN . ' minutos e intentá de nuevo.';
    } elseif ($usuario === '' || $password === '') {
        $error = 'Completá usuario y contraseña.';
    } elseif (login_intentar($usuario, $password)) {
        redirect('admin/index.php');
    } else {
        login_registrar_fallo($ip, $usuario);
        usleep(400000); // pequeña demora para dificultar ataques de fuerza bruta
        $error = 'Usuario o contraseña incorrectos.';
    }
}
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="es-AR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Ingresar al panel | <?= e(config('nombre_comercial')) ?></title>
    <link rel="icon" href="<?= e(url('img/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,700&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>?v=1.0">
</head>
<body class="page-login">
<main class="login">
    <div class="hero__glow" aria-hidden="true"></div>
    <div class="login__card">
        <a class="logo" href="<?= e(url()) ?>" aria-label="Volver al sitio">
            <span class="logo__mark">N<span class="logo__o">O</span>R</span>
            <span class="logo__sub">Detailing</span>
        </a>
        <h1 class="login__title">Panel de administración</h1>
        <?= render_flashes() ?>
        <?php if ($error): ?><div class="alert alert--error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="<?= e(url('login.php')) ?>" class="form" autocomplete="on">
            <?= csrf_field() ?>
            <div class="field">
                <label for="usuario">Usuario</label>
                <input id="usuario" name="usuario" type="text" required maxlength="50" autocomplete="username" value="<?= e($usuario) ?>" autofocus>
            </div>
            <div class="field">
                <label for="password">Contraseña</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
            </div>
            <button class="btn btn--primary btn--block" type="submit">Ingresar</button>
        </form>
        <a class="login__back" href="<?= e(url()) ?>">← Volver al sitio</a>
    </div>
</main>
</body>
</html>
