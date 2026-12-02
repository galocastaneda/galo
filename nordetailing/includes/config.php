<?php
/**
 * Nör Detailing - Configuración general
 * ------------------------------------------------------------------
 * Ajustá estos valores según tu instalación local (XAMPP) o tu hosting.
 * Los datos del negocio (WhatsApp, Instagram, textos, precios...) NO se
 * editan acá: se administran desde el panel (admin/configuracion.php).
 */

declare(strict_types=1);

// --- Base de datos -------------------------------------------------
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'nordetailing');
define('DB_USER', 'root');   // XAMPP por defecto: root
define('DB_PASS', '');       // XAMPP por defecto: contraseña vacía
define('DB_CHARSET', 'utf8mb4');

// --- Entorno -------------------------------------------------------
// En producción poné APP_DEBUG en false para no mostrar errores.
define('APP_DEBUG', true);
define('APP_TIMEZONE', 'America/Argentina/Buenos_Aires');

// --- Subida de archivos --------------------------------------------
define('UPLOAD_MAX_BYTES', 5 * 1024 * 1024); // 5 MB por imagen
define('UPLOAD_MAX_DIMENSION', 2400);        // px: las imágenes más grandes se redimensionan (si GD está disponible)

// --- Sesión y seguridad --------------------------------------------
define('SESSION_NAME', 'nordetailing_sid');
define('SESSION_TIMEOUT', 60 * 60 * 2);      // 2 horas de inactividad en el panel
define('LOGIN_MAX_INTENTOS', 5);             // intentos fallidos permitidos...
define('LOGIN_VENTANA_MIN', 15);             // ...dentro de esta ventana (minutos)

// --- Rutas (no modificar) ------------------------------------------
define('ROOT_PATH', dirname(__DIR__));
define('UPLOADS_PATH', ROOT_PATH . '/uploads');

date_default_timezone_set(APP_TIMEZONE);

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}
