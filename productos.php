<?php
header("Content-Type: application/json; charset=UTF-8");

include "conexion.php";

$checkColumn = $conexion->query("SHOW COLUMNS FROM productos LIKE 'descripcion_larga'");

if ($checkColumn && $checkColumn->num_rows === 0) {
    $conexion->query("ALTER TABLE productos ADD COLUMN descripcion_larga TEXT NULL AFTER descripcion");
}

$sql = "SELECT id_producto, descripcion, descripcion_larga, categoria, precio, stock, imagen
        FROM productos
        ORDER BY categoria, descripcion";

$resultado = $conexion->query($sql);

$productos = [];

if (!$resultado) {
    error_log("Error al consultar productos: " . $conexion->error);
    http_response_code(500);
    echo json_encode(["error" => "No se pudo consultar el catálogo."], JSON_UNESCAPED_UNICODE);
    $conexion->close();
    exit;
}

while ($fila = $resultado->fetch_assoc()) {
    $fila["descripcion_larga"] = $fila["descripcion_larga"] ?? "";
    $productos[] = $fila;
}

echo json_encode($productos, JSON_UNESCAPED_UNICODE);

$conexion->close();
?>
