<?php
/**
 * Devuelve en JSON los horarios disponibles para una fecha.
 * GET api/disponibilidad.php?fecha=YYYY-MM-DD
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$fecha = is_string($_GET['fecha'] ?? null) ? $_GET['fecha'] : '';
echo json_encode(disponibilidad_fecha($fecha), JSON_UNESCAPED_UNICODE);
