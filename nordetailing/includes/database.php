<?php
declare(strict_types=1);

/**
 * Devuelve una única conexión PDO compartida.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '-03:00'");
    } catch (PDOException $e) {
        http_response_code(500);
        error_log('Error de conexión a la base de datos: ' . $e->getMessage());
        $detalle = APP_DEBUG ? '<p style="color:#A8AEAA;font-size:14px">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>' : '';
        exit('<!doctype html><meta charset="utf-8"><title>Error de conexión</title>'
            . '<body style="background:#0B0D0C;color:#F4F5F2;font-family:sans-serif;padding:48px">'
            . '<h1 style="color:#00CC66">No se pudo conectar a la base de datos</h1>'
            . '<p>Verificá que MySQL esté iniciado en XAMPP, que la base <strong>' . DB_NAME . '</strong> exista '
            . 'y que los datos de <code>includes/config.php</code> sean correctos.</p>' . $detalle . '</body>');
    }
    return $pdo;
}
