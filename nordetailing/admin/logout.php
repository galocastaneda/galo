<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

if (es_post() && csrf_valido()) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();
    flash('ok', 'Cerraste sesión correctamente.');
}
redirect('login.php');
