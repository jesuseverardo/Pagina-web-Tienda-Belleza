<?php

require_once __DIR__ . '/config.php';

$configuracion = cargar_configuracion();

foreach (['DB_HOST', 'DB_NAME', 'DB_USER'] as $claveObligatoria) {
    if (trim((string) $configuracion[$claveObligatoria]) === '') {
        error_log("Falta configurar {$claveObligatoria}.");
        http_response_code(500);
        echo json_encode(['error' => 'El servidor no esta configurado correctamente.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

mysqli_report(MYSQLI_REPORT_OFF);
$conexion = @new mysqli(
    (string) $configuracion['DB_HOST'],
    (string) $configuracion['DB_USER'],
    (string) $configuracion['DB_PASSWORD'],
    (string) $configuracion['DB_NAME'],
    (int) $configuracion['DB_PORT']
);

if ($conexion->connect_error) {
    error_log('Error de conexion MySQL: ' . $conexion->connect_error);
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo conectar con el servicio de datos.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!$conexion->set_charset('utf8mb4')) {
    error_log('No se pudo establecer utf8mb4: ' . $conexion->error);
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo preparar el servicio de datos.'], JSON_UNESCAPED_UNICODE);
    exit;
}

