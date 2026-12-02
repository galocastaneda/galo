<?php
/**
 * Nör Detailing - Funciones comunes
 * Se incluye desde todas las páginas: inicia la sesión y carga la configuración.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

/* =====================================================================
 *  SESIÓN SEGURA
 * ===================================================================*/
if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

// Cabeceras de seguridad básicas
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

/* =====================================================================
 *  UTILIDADES GENERALES
 * ===================================================================*/

/** Escapa texto para HTML (protección XSS). */
function e(?string $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escapa texto y convierte saltos de línea en <br>. */
function e_nl(?string $valor): string
{
    return nl2br(e($valor), false);
}

/** URL base del proyecto (ej. "/nordetailing"), detectada automáticamente. */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = preg_replace('#/(admin|api)$#', '', $dir);
    $base = rtrim((string) $dir, '/');
    return $base;
}

/** Construye una URL relativa al proyecto. */
function url(string $ruta = ''): string
{
    return base_url() . '/' . ltrim($ruta, '/');
}

/** URL absoluta (para Open Graph / sitemap). */
function url_absoluta(string $ruta = ''): string
{
    $sitio = rtrim((string) config('sitio_url', ''), '/');
    if ($sitio !== '') {
        return $sitio . '/' . ltrim($ruta, '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host . url($ruta);
}

function redirect(string $ruta): never
{
    $destino = preg_match('#^https?://#', $ruta) ? $ruta : url($ruta);
    header('Location: ' . $destino);
    exit;
}

function es_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/** Nombre del archivo actual (para marcar el menú activo). */
function pagina_actual(): string
{
    return basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
}

/** Lee un valor de $_POST como string recortado. */
function post(string $clave, string $defecto = ''): string
{
    $v = $_POST[$clave] ?? $defecto;
    return is_string($v) ? trim($v) : $defecto;
}

/** Lee un entero de GET/POST. */
function int_param(string $clave, ?array $origen = null): int
{
    $origen ??= $_GET;
    return isset($origen[$clave]) && is_numeric($origen[$clave]) ? (int) $origen[$clave] : 0;
}

/** Longitud segura en UTF-8. */
function largo(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function slugify(string $texto): string
{
    $texto = strtr($texto, [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ö' => 'o', 'ñ' => 'n',
        'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ö' => 'o', 'Ñ' => 'n',
    ]);
    $texto = strtolower($texto);
    $texto = preg_replace('/[^a-z0-9]+/', '-', $texto);
    $texto = trim((string) $texto, '-');
    return $texto !== '' ? $texto : 'item-' . bin2hex(random_bytes(3));
}

/** Deja solo dígitos de un teléfono. */
function normalizar_telefono(string $tel): string
{
    return preg_replace('/\D+/', '', $tel) ?? '';
}

/** Valida una fecha Y-m-d. */
function fecha_valida(string $fecha): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $fecha);
    return $d !== false && $d->format('Y-m-d') === $fecha;
}

/** Valida una hora HH:MM. */
function hora_valida(string $hora): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora);
}

function fecha_legible(?string $fecha, bool $conDia = true): string
{
    if (!$fecha) {
        return '—';
    }
    $ts = strtotime($fecha);
    if ($ts === false) {
        return e($fecha);
    }
    $dias  = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $txt = date('j', $ts) . ' de ' . $meses[(int) date('n', $ts) - 1] . ' de ' . date('Y', $ts);
    return $conDia ? $dias[(int) date('w', $ts)] . ' ' . $txt : $txt;
}

function hora_corta(?string $hora): string
{
    return $hora ? substr($hora, 0, 5) : '';
}

function dias_semana(): array
{
    return [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 0 => 'Domingo'];
}

/* =====================================================================
 *  CONFIGURACIÓN DEL NEGOCIO (tabla `configuracion`)
 * ===================================================================*/

function config_todas(bool $recargar = false): array
{
    static $cache = null;
    if ($cache === null || $recargar) {
        $cache = [];
        foreach (db()->query('SELECT clave, valor FROM configuracion') as $fila) {
            $cache[$fila['clave']] = (string) $fila['valor'];
        }
    }
    return $cache;
}

function config(string $clave, string $defecto = ''): string
{
    $todas = config_todas();
    return array_key_exists($clave, $todas) ? $todas[$clave] : $defecto;
}

function config_bool(string $clave): bool
{
    return config($clave, '0') === '1';
}

function whatsapp_link(?string $mensaje = null): string
{
    $numero = normalizar_telefono(config('whatsapp'));
    if ($numero === '') {
        return '';
    }
    $mensaje ??= config('whatsapp_mensaje', 'Hola, quisiera hacer una consulta.');
    return 'https://wa.me/' . $numero . '?text=' . rawurlencode($mensaje);
}

function instagram_usuario(): string
{
    return ltrim(trim(config('instagram')), '@');
}

function instagram_link(): string
{
    $u = instagram_usuario();
    return $u !== '' ? 'https://www.instagram.com/' . rawurlencode($u) . '/' : '';
}

/** Formatea un precio según la configuración. Devuelve '' si no se deben mostrar precios. */
function formato_precio($precio, bool $desde = false): string
{
    if (!config_bool('mostrar_precios')) {
        return '';
    }
    if ($precio === null || $precio === '' || (float) $precio <= 0) {
        return 'A consultar';
    }
    $moneda = config('moneda', '$');
    $valor  = (float) $precio;
    $txt = $moneda . ' ' . number_format($valor, fmod($valor, 1.0) === 0.0 ? 0 : 2, ',', '.');
    return $desde ? 'Desde ' . $txt : $txt;
}

/* =====================================================================
 *  CSRF Y MENSAJES FLASH
 * ===================================================================*/

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valido(): bool
{
    $enviado = $_POST['csrf_token'] ?? '';
    return is_string($enviado) && $enviado !== '' && hash_equals(csrf_token(), $enviado);
}

/** Corta la ejecución si el token CSRF no es válido. */
function csrf_verificar(): void
{
    if (!csrf_valido()) {
        http_response_code(400);
        flash('error', 'La sesión del formulario expiró. Volvé a intentarlo.');
        $volver = $_SERVER['HTTP_REFERER'] ?? url();
        header('Location: ' . (str_starts_with($volver, 'http') || str_starts_with($volver, '/') ? $volver : url()));
        exit;
    }
}

function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function flashes(): array
{
    $m = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $m;
}

function render_flashes(): string
{
    $html = '';
    foreach (flashes() as $f) {
        $tipo = in_array($f['tipo'], ['ok', 'error', 'info'], true) ? $f['tipo'] : 'info';
        $html .= '<div class="alert alert--' . $tipo . '" role="' . ($tipo === 'error' ? 'alert' : 'status') . '">' . e($f['mensaje']) . '</div>';
    }
    return $html;
}

/** Guarda valores de un formulario para volver a mostrarlos tras un error. */
function old_set(array $datos): void
{
    $_SESSION['old'] = $datos;
}

function old(string $clave, string $defecto = ''): string
{
    $v = $_SESSION['old'][$clave] ?? $defecto;
    return is_string($v) ? $v : $defecto;
}

function old_clear(): void
{
    unset($_SESSION['old']);
}

/* =====================================================================
 *  AUTENTICACIÓN DEL PANEL
 * ===================================================================*/

function admin_actual(): ?array
{
    return $_SESSION['admin'] ?? null;
}

/** Protege las páginas del panel: exige login y controla inactividad. */
function requiere_admin(): array
{
    $admin = admin_actual();
    $ahora = time();
    $expirada = isset($_SESSION['ultimo_movimiento']) && ($ahora - (int) $_SESSION['ultimo_movimiento']) > SESSION_TIMEOUT;
    $agente = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));

    if (!$admin || $expirada || ($_SESSION['admin_ua'] ?? '') !== $agente) {
        $_SESSION = [];
        session_regenerate_id(true);
        if ($expirada) {
            flash('info', 'Tu sesión expiró por inactividad. Ingresá nuevamente.');
        }
        redirect('login.php');
    }
    $_SESSION['ultimo_movimiento'] = $ahora;

    // Evita que el navegador guarde en caché páginas privadas
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    return $admin;
}

function login_bloqueado(string $ip): bool
{
    $st = db()->prepare('SELECT COUNT(*) FROM login_intentos WHERE ip = ? AND intento_en > (NOW() - INTERVAL ? MINUTE)');
    $st->execute([$ip, LOGIN_VENTANA_MIN]);
    return (int) $st->fetchColumn() >= LOGIN_MAX_INTENTOS;
}

function login_registrar_fallo(string $ip, string $usuario): void
{
    db()->prepare('INSERT INTO login_intentos (ip, usuario) VALUES (?, ?)')->execute([$ip, substr($usuario, 0, 50)]);
    db()->exec('DELETE FROM login_intentos WHERE intento_en < (NOW() - INTERVAL 1 DAY)');
}

function login_intentar(string $usuario, string $password): bool
{
    $st = db()->prepare('SELECT id, usuario, nombre, password_hash FROM administradores WHERE usuario = ? AND activo = 1 LIMIT 1');
    $st->execute([$usuario]);
    $admin = $st->fetch();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        return false;
    }
    if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE administradores SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
    }

    session_regenerate_id(true);
    $_SESSION['admin'] = ['id' => (int) $admin['id'], 'usuario' => $admin['usuario'], 'nombre' => $admin['nombre']];
    $_SESSION['admin_ua'] = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    $_SESSION['ultimo_movimiento'] = time();
    unset($_SESSION['csrf_token']);

    db()->prepare('UPDATE administradores SET ultimo_acceso = NOW() WHERE id = ?')->execute([$admin['id']]);
    db()->prepare('DELETE FROM login_intentos WHERE ip = ?')->execute([client_ip()]);
    return true;
}

/* =====================================================================
 *  SUBIDA DE IMÁGENES
 * ===================================================================*/

/**
 * Valida y guarda una imagen subida.
 * Devuelve la ruta relativa (ej. "uploads/servicios/abc.jpg") o lanza RuntimeException.
 * Devuelve null si no se envió ningún archivo.
 */
function subir_imagen(?array $archivo, string $carpeta): ?string
{
    if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (!in_array($carpeta, ['servicios', 'paquetes', 'trabajos', 'general'], true)) {
        throw new RuntimeException('Carpeta de destino no válida.');
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(match ($archivo['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La imagen supera el tamaño máximo permitido.',
            UPLOAD_ERR_PARTIAL => 'La imagen se subió de forma incompleta.',
            default => 'No se pudo subir la imagen (código ' . (int) $archivo['error'] . ').',
        });
    }
    if (!is_uploaded_file($archivo['tmp_name'])) {
        throw new RuntimeException('Archivo no válido.');
    }
    if ($archivo['size'] > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('La imagen supera los ' . round(UPLOAD_MAX_BYTES / 1048576) . ' MB permitidos.');
    }

    $permitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($archivo['tmp_name']);
    if (!isset($permitidos[$mime])) {
        throw new RuntimeException('Formato no permitido. Usá imágenes JPG, PNG o WEBP.');
    }
    $info = @getimagesize($archivo['tmp_name']);
    if ($info === false || $info[0] < 50 || $info[1] < 50) {
        throw new RuntimeException('El archivo no es una imagen válida.');
    }

    $ext    = $permitidos[$mime];
    $nombre = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dir    = UPLOADS_PATH . '/' . $carpeta;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('No se pudo crear la carpeta de subida.');
    }
    $destino = $dir . '/' . $nombre;

    // Si GD está disponible, se re-codifica la imagen: elimina metadatos y
    // cualquier contenido incrustado, y limita el tamaño máximo.
    if (!procesar_imagen_gd($archivo['tmp_name'], $destino, $mime, (int) $info[0], (int) $info[1])) {
        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
            throw new RuntimeException('No se pudo guardar la imagen.');
        }
    }
    @chmod($destino, 0644);
    return 'uploads/' . $carpeta . '/' . $nombre;
}

function procesar_imagen_gd(string $origen, string $destino, string $mime, int $ancho, int $alto): bool
{
    if (!extension_loaded('gd')) {
        return false;
    }
    $img = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($origen),
        'image/png'  => @imagecreatefrompng($origen),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($origen) : false,
        default      => false,
    };
    if (!$img) {
        return false;
    }

    // Corrige la orientación de fotos tomadas con celular
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($origen);
        $rot = match ((int) ($exif['Orientation'] ?? 1)) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
        if ($rot !== 0) {
            $rotada = imagerotate($img, $rot, 0);
            if ($rotada) {
                imagedestroy($img);
                $img = $rotada;
                $ancho = imagesx($img);
                $alto = imagesy($img);
            }
        }
    }

    $max = UPLOAD_MAX_DIMENSION;
    if ($ancho > $max || $alto > $max) {
        $escala = min($max / $ancho, $max / $alto);
        $nw = (int) round($ancho * $escala);
        $nh = (int) round($alto * $escala);
        $nueva = imagecreatetruecolor($nw, $nh);
        if ($mime !== 'image/jpeg') {
            imagealphablending($nueva, false);
            imagesavealpha($nueva, true);
        }
        imagecopyresampled($nueva, $img, 0, 0, 0, 0, $nw, $nh, $ancho, $alto);
        imagedestroy($img);
        $img = $nueva;
    }

    $ok = match ($mime) {
        'image/jpeg' => imagejpeg($img, $destino, 84),
        'image/png'  => (function () use ($img, $destino) { imagesavealpha($img, true); return imagepng($img, $destino, 7); })(),
        'image/webp' => function_exists('imagewebp') && imagewebp($img, $destino, 82),
        default      => false,
    };
    imagedestroy($img);
    return (bool) $ok;
}

/** Elimina un archivo de /uploads de forma segura. */
function borrar_upload(?string $ruta): void
{
    if (!$ruta || !str_starts_with($ruta, 'uploads/')) {
        return;
    }
    $real = realpath(ROOT_PATH . '/' . $ruta);
    $base = realpath(UPLOADS_PATH);
    if ($real && $base && str_starts_with($real, $base . DIRECTORY_SEPARATOR) && is_file($real)) {
        @unlink($real);
    }
}

/* =====================================================================
 *  CONSULTAS DE CONTENIDO
 * ===================================================================*/

function servicios_activos(): array
{
    return db()->query('SELECT * FROM servicios WHERE activo = 1 ORDER BY orden, nombre')->fetchAll();
}

function paquetes_activos(): array
{
    $paquetes = db()->query('SELECT * FROM paquetes WHERE activo = 1 ORDER BY orden, nombre')->fetchAll();
    if (!$paquetes) {
        return [];
    }
    $incluidos = [];
    $st = db()->query(
        'SELECT ps.paquete_id, s.nombre FROM paquete_servicios ps
         JOIN servicios s ON s.id = ps.servicio_id
         WHERE s.activo = 1 ORDER BY ps.orden, s.orden'
    );
    foreach ($st as $f) {
        $incluidos[(int) $f['paquete_id']][] = $f['nombre'];
    }
    foreach ($paquetes as &$p) {
        $items = $incluidos[(int) $p['id']] ?? [];
        foreach (preg_split('/\R/', (string) $p['items_extra']) as $linea) {
            $linea = trim($linea);
            if ($linea !== '') {
                $items[] = $linea;
            }
        }
        $p['items'] = $items;
    }
    unset($p);
    return $paquetes;
}

/**
 * Trabajos publicados con sus fotos agrupadas.
 */
function trabajos_publicados(?int $limite = null): array
{
    $sql = 'SELECT t.*, s.nombre AS servicio_nombre FROM trabajos t
            LEFT JOIN servicios s ON s.id = t.servicio_id
            WHERE t.publicado = 1
              AND EXISTS (SELECT 1 FROM trabajo_fotos f WHERE f.trabajo_id = t.id)
            ORDER BY t.destacado DESC, t.orden, COALESCE(t.fecha_trabajo, t.creado_en) DESC, t.id DESC';
    if ($limite) {
        $sql .= ' LIMIT ' . (int) $limite;
    }
    $trabajos = db()->query($sql)->fetchAll();
    if (!$trabajos) {
        return [];
    }
    $ids = implode(',', array_map('intval', array_column($trabajos, 'id')));
    $fotos = [];
    foreach (db()->query("SELECT * FROM trabajo_fotos WHERE trabajo_id IN ($ids) ORDER BY orden, id") as $f) {
        $fotos[(int) $f['trabajo_id']][] = $f;
    }
    foreach ($trabajos as &$t) {
        $t['fotos']   = $fotos[(int) $t['id']] ?? [];
        $t['antes']   = array_values(array_filter($t['fotos'], fn($f) => $f['tipo'] === 'antes'));
        $t['despues'] = array_values(array_filter($t['fotos'], fn($f) => $f['tipo'] === 'despues'));
        $portada = $t['despues'][0] ?? null;
        foreach ($t['fotos'] as $f) {
            if ($f['tipo'] === 'general') { $portada ??= $f; }
        }
        $t['portada'] = $portada ?? $t['fotos'][0];
    }
    unset($t);
    return $trabajos;
}

/* =====================================================================
 *  TURNOS Y DISPONIBILIDAD
 * ===================================================================*/

function estados_turno(): array
{
    return [
        'pendiente'  => 'Pendiente',
        'confirmado' => 'Confirmado',
        'completado' => 'Completado',
        'rechazado'  => 'Rechazado',
        'cancelado'  => 'Cancelado',
    ];
}

/** Días de la semana con atención (según horarios cargados o configuración). */
function dias_con_atencion(): array
{
    $dias = db()->query('SELECT DISTINCT dia_semana FROM horarios_disponibles WHERE activo = 1')->fetchAll(PDO::FETCH_COLUMN);
    if ($dias) {
        return array_map('intval', $dias);
    }
    $cfg = array_filter(array_map('trim', explode(',', config('turnos_dias_atencion', ''))), 'is_numeric');
    $cfg = array_values(array_filter(array_map('intval', $cfg), fn($d) => $d >= 0 && $d <= 6));
    return $cfg ?: [0, 1, 2, 3, 4, 5, 6];
}

/**
 * Disponibilidad para una fecha.
 * modo: 'slots' (lista de horarios), 'libre' (el cliente propone hora) o 'cerrado'.
 */
function disponibilidad_fecha(string $fecha): array
{
    $res = ['modo' => 'cerrado', 'horarios' => [], 'mensaje' => ''];
    if (!fecha_valida($fecha)) {
        $res['mensaje'] = 'Fecha no válida.';
        return $res;
    }
    $hoy = new DateTimeImmutable('today');
    $f   = new DateTimeImmutable($fecha);
    $max = $hoy->modify('+' . max(1, (int) config('turnos_dias_max', '60')) . ' days');
    if ($f <= $hoy) {
        $res['mensaje'] = 'Elegí una fecha a partir de mañana.';
        return $res;
    }
    if ($f > $max) {
        $res['mensaje'] = 'Por el momento solo tomamos turnos hasta el ' . fecha_legible($max->format('Y-m-d'), false) . '.';
        return $res;
    }

    $st = db()->prepare('SELECT motivo FROM fechas_bloqueadas WHERE fecha = ?');
    $st->execute([$fecha]);
    if (($bloqueo = $st->fetch()) !== false) {
        $res['mensaje'] = 'No hay atención ese día' . ($bloqueo['motivo'] ? ' (' . $bloqueo['motivo'] . ')' : '') . '.';
        return $res;
    }

    $dia = (int) $f->format('w');
    if (!in_array($dia, dias_con_atencion(), true)) {
        $res['mensaje'] = 'No hay atención ese día de la semana.';
        return $res;
    }

    $hayHorarios = (int) db()->query('SELECT COUNT(*) FROM horarios_disponibles WHERE activo = 1')->fetchColumn() > 0;
    if (!$hayHorarios) {
        $res['modo'] = 'libre';
        $res['mensaje'] = 'Indicá el horario que prefieras y lo coordinamos.';
        return $res;
    }

    $st = db()->prepare(
        "SELECT TIME_FORMAT(h.hora, '%H:%i') AS hora FROM horarios_disponibles h
         WHERE h.activo = 1 AND h.dia_semana = ?
           AND NOT EXISTS (SELECT 1 FROM turnos t WHERE t.fecha = ? AND t.hora = h.hora AND t.estado IN ('confirmado','completado'))
         ORDER BY h.hora"
    );
    $st->execute([$dia, $fecha]);
    $res['horarios'] = $st->fetchAll(PDO::FETCH_COLUMN);
    if ($res['horarios']) {
        $res['modo'] = 'slots';
    } else {
        $res['mensaje'] = 'No quedan horarios disponibles para esa fecha. Probá con otro día.';
    }
    return $res;
}

/** ¿Hay otro turno confirmado/completado en esa fecha y hora? */
function horario_ocupado(string $fecha, string $hora, int $excluirId = 0): bool
{
    $st = db()->prepare(
        "SELECT COUNT(*) FROM turnos WHERE fecha = ? AND hora = ? AND estado IN ('confirmado','completado') AND id <> ?"
    );
    $st->execute([$fecha, strlen($hora) === 5 ? $hora . ':00' : $hora, $excluirId]);
    return (int) $st->fetchColumn() > 0;
}

/** Busca o crea un cliente por teléfono. Devuelve su id. */
function cliente_obtener_o_crear(string $nombre, string $telefono): int
{
    $st = db()->prepare('SELECT id FROM clientes WHERE telefono = ?');
    $st->execute([$telefono]);
    $id = $st->fetchColumn();
    if ($id) {
        db()->prepare('UPDATE clientes SET nombre = ? WHERE id = ?')->execute([$nombre, $id]);
        return (int) $id;
    }
    db()->prepare('INSERT INTO clientes (nombre, telefono) VALUES (?, ?)')->execute([$nombre, $telefono]);
    return (int) db()->lastInsertId();
}

/** Busca o crea un vehículo del cliente. Devuelve su id. */
function vehiculo_obtener_o_crear(int $clienteId, string $marca, string $modelo, ?int $anio): int
{
    $st = db()->prepare('SELECT id FROM vehiculos WHERE cliente_id = ? AND marca = ? AND modelo = ? AND (anio <=> ?) LIMIT 1');
    $st->execute([$clienteId, $marca, $modelo, $anio]);
    $id = $st->fetchColumn();
    if ($id) {
        return (int) $id;
    }
    db()->prepare('INSERT INTO vehiculos (cliente_id, marca, modelo, anio) VALUES (?, ?, ?, ?)')
        ->execute([$clienteId, $marca, $modelo, $anio]);
    return (int) db()->lastInsertId();
}

/* =====================================================================
 *  ÍCONOS SVG (línea fina, estilo de marca)
 * ===================================================================*/

function icono(string $nombre, string $clase = 'icon'): string
{
    $paths = [
        'interior'  => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.2"/><path d="M3.5 10.5h6.3M14.2 10.5h6.3M12 14.2V21"/>',
        'exterior'  => '<path d="M12 3.2s-6 6.6-6 10.6a6 6 0 0 0 12 0c0-4-6-10.6-6-10.6z"/><path d="M9.2 14.4a2.9 2.9 0 0 0 2.8 2.7"/>',
        'pulido'    => '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4.5"/><path d="M12 3.5V2M20.5 12H22M12 20.5V22M3.5 12H2"/><path d="m15.2 8.8 1.6-1.6"/>',
        'opticas'   => '<path d="M14 5.5c-5 0-9 2.9-9 6.5s4 6.5 9 6.5c2.2 0 3.5-2.9 3.5-6.5S16.2 5.5 14 5.5z"/><path d="M14 5.5c1.6 0 2.5 2.9 2.5 6.5s-.9 6.5-2.5 6.5"/><path d="M21 9.5h-1.2M21.5 12h-1.6M21 14.5h-1.2"/>',
        'whatsapp'  => '<path d="M3.5 20.5l1.3-4.2A8.5 8.5 0 1 1 8 19.3z"/><path d="M9 8.6c0 3.4 2.9 6.4 6.3 6.4l1.2-1.3-1.8-1.1-1 .7a4.6 4.6 0 0 1-2.4-2.4l.7-1-1.1-1.8z"/>',
        'instagram' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r=".6" fill="currentColor"/>',
        'pin'       => '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.4"/>',
        'clock'     => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'truck'     => '<path d="M2.5 6.5h11v9h-11zM13.5 9.5h4l3 3v3h-7"/><circle cx="6.5" cy="17" r="1.8"/><circle cx="17" cy="17" r="1.8"/>',
        'calendar'  => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 9.5h17M8 3v4M16 3v4"/>',
        'check'     => '<path d="m5 12.5 4.2 4.2L19 7"/>',
        'arrow'     => '<path d="M4 12h15M13 6l6 6-6 6"/>',
        'mail'      => '<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/>',
        'phone'     => '<path d="M5 3.5h3.5l1.5 4.5-2.2 1.4a11 11 0 0 0 4.8 4.8L14 12l4.5 1.5V17a2 2 0 0 1-2 2A13.5 13.5 0 0 1 3 5.5a2 2 0 0 1 2-2z"/>',
        'expand'    => '<path d="M14 4h6v6M10 20H4v-6M20 4l-7 7M4 20l7-7"/>',
        'shield'    => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.2 7.5 9.5 4.3-1.3 7.5-4.9 7.5-9.5V6z"/><path d="m8.8 12 2.2 2.2 4.2-4.4"/>',
        'spark'     => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6.3 6.3l2.5 2.5M15.2 15.2l2.5 2.5M6.3 17.7l2.5-2.5M15.2 8.8l2.5-2.5"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 20.5c1.3-3.6 4.3-5.5 8-5.5s6.7 1.9 8 5.5"/>',
    ];
    $p = $paths[$nombre] ?? $paths['spark'];
    return '<svg class="' . e($clase) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p . '</svg>';
}

function iconos_servicio(): array
{
    return ['interior' => 'Interior (volante)', 'exterior' => 'Exterior (gota)', 'pulido' => 'Pulido', 'opticas' => 'Ópticas', 'spark' => 'Brillo', 'shield' => 'Protección'];
}
require_once __DIR__ . '/components.php';

/** Link de WhatsApp hacia un cliente (teléfono argentino guardado en dígitos). */
function whatsapp_cliente(string $telefono, string $mensaje = ''): string
{
    $num = normalizar_telefono($telefono);
    if ($num === '') {
        return '';
    }
    if (!str_starts_with($num, '54')) {
        $num = '549' . ltrim($num, '0');
    }
    return 'https://wa.me/' . $num . ($mensaje !== '' ? '?text=' . rawurlencode($mensaje) : '');
}

/** ¿El error PDO es una violación de clave única/foránea? */
function es_violacion_unica(PDOException $e): bool
{
    return ($e->errorInfo[1] ?? 0) === 1062;
}

/** Convierte un precio ingresado ("15.000", "15000,50", "") a decimal o null. */
function parsear_precio(string $txt): ?string
{
    $txt = trim(str_replace(['$', ' '], '', $txt));
    if ($txt === '') {
        return null;
    }
    // Formato argentino: punto de miles y coma decimal
    if (str_contains($txt, ',')) {
        $txt = str_replace('.', '', $txt);
        $txt = str_replace(',', '.', $txt);
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $txt)) {
        $txt = str_replace('.', '', $txt);
    }
    if (!is_numeric($txt) || (float) $txt < 0 || (float) $txt > 9999999999) {
        throw new RuntimeException('El precio no es válido. Usá solo números (ej.: 25000).');
    }
    return number_format((float) $txt, 2, '.', '');
}

/** Genera un slug único para una tabla. */
function slug_unico(string $tabla, string $texto, int $excluirId = 0): string
{
    if (!in_array($tabla, ['servicios', 'paquetes'], true)) {
        throw new InvalidArgumentException('Tabla no válida');
    }
    $base = slugify($texto);
    $slug = $base;
    $n = 2;
    $st = db()->prepare("SELECT COUNT(*) FROM {$tabla} WHERE slug = ? AND id <> ?");
    while (true) {
        $st->execute([$slug, $excluirId]);
        if ((int) $st->fetchColumn() === 0) {
            return $slug;
        }
        $slug = $base . '-' . $n++;
    }
}

/** Precio para mostrar en el panel (siempre, ignore la config pública). */
function precio_admin($precio, bool $desde = false): string
{
    if ($precio === null || $precio === '') {
        return 'A consultar';
    }
    $v = (float) $precio;
    return ($desde ? 'Desde ' : '') . config('moneda', '$') . ' ' . number_format($v, fmod($v, 1.0) === 0.0 ? 0 : 2, ',', '.');
}

/** Valor de precio para un <input> del panel. */
function precio_input($precio): string
{
    if ($precio === null || $precio === '') {
        return '';
    }
    $v = (float) $precio;
    return fmod($v, 1.0) === 0.0 ? (string) (int) $v : number_format($v, 2, ',', '');
}

/** Reorganiza un input <input type="file" multiple name="x[]"> en una lista de archivos. */
function archivos_multiples(string $campo): array
{
    $f = $_FILES[$campo] ?? null;
    if (!$f || !is_array($f['name'])) {
        return [];
    }
    $lista = [];
    foreach ($f['name'] as $i => $nombre) {
        if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $lista[] = [
            'name' => $nombre, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i],
            'error' => $f['error'][$i], 'size' => $f['size'][$i],
        ];
    }
    return $lista;
}

/** Guarda un valor de configuración. */
function config_guardar(string $clave, string $valor): void
{
    db()->prepare('UPDATE configuracion SET valor = ? WHERE clave = ?')->execute([$valor, $clave]);
}
