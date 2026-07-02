<?php
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "Método no permitido."], JSON_UNESCAPED_UNICODE);
    exit;
}

include "conexion.php";
require_once "correo_helper.php";

$entrada = json_decode(file_get_contents("php://input"), true);

if (!isset($_SESSION["usuario"]) || !is_array($_SESSION["usuario"])) {
    http_response_code(401);
    echo json_encode(["error" => "Debes iniciar sesión antes de registrar un pedido."], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!$entrada || !isset($entrada["carrito"]) || !is_array($entrada["carrito"])) {
    http_response_code(400);
    echo json_encode(["error" => "Datos de pedido incompletos."], JSON_UNESCAPED_UNICODE);
    exit;
}

$usuario = $_SESSION["usuario"];
$carrito = $entrada["carrito"];

$idUsuario = isset($usuario["id_usuario"]) ? intval($usuario["id_usuario"]) : 0;
$nombreCliente = isset($usuario["nombre"]) ? trim($usuario["nombre"]) : "";
$correoCliente = isset($usuario["correo"]) ? trim($usuario["correo"]) : "";

$metodoPago = "Pago contra entrega";
$tipoEntrega = "Recoger en sucursal";
$sucursal = "Coyotepec, Centro";
$estado = "Pendiente";

if ($nombreCliente === "" || $correoCliente === "" || !filter_var($correoCliente, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["error" => "Datos de usuario inválidos."], JSON_UNESCAPED_UNICODE);
    exit;
}

if (count($carrito) === 0) {
    http_response_code(400);
    echo json_encode(["error" => "El carrito está vacío."], JSON_UNESCAPED_UNICODE);
    exit;
}

// Crear tablas necesarias para registrar pedidos.
$sqlPedidos = "CREATE TABLE IF NOT EXISTS pedidos (
    id_pedido INT NOT NULL AUTO_INCREMENT,
    numero_pedido VARCHAR(40) NOT NULL UNIQUE,
    id_usuario INT NULL,
    nombre_cliente VARCHAR(120) NOT NULL,
    correo_cliente VARCHAR(150) NOT NULL,
    metodo_pago VARCHAR(80) NOT NULL,
    tipo_entrega VARCHAR(80) NOT NULL,
    sucursal VARCHAR(120) NOT NULL,
    estado VARCHAR(40) NOT NULL DEFAULT 'Pendiente',
    total DECIMAL(10,2) NOT NULL,
    fecha_pedido DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pedido)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$sqlDetalle = "CREATE TABLE IF NOT EXISTS detalle_pedido (
    id_detalle INT NOT NULL AUTO_INCREMENT,
    id_pedido INT NOT NULL,
    id_producto INT NOT NULL,
    producto VARCHAR(150) NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id_detalle)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if (!$conexion->query($sqlPedidos) || !$conexion->query($sqlDetalle)) {
    error_log("No se pudieron preparar las tablas de pedidos: " . $conexion->error);
    http_response_code(500);
    echo json_encode(["error" => "No se pudo preparar el servicio de pedidos."], JSON_UNESCAPED_UNICODE);
    exit;
}

$detalle = [];
$total = 0;

$stmtProducto = $conexion->prepare("SELECT descripcion, precio, stock FROM productos WHERE id_producto = ? LIMIT 1");

foreach ($carrito as $item) {
    $idProducto = isset($item["id_producto"]) ? intval($item["id_producto"]) : 0;
    $cantidad = isset($item["cantidad"]) ? intval($item["cantidad"]) : 0;

    if ($idProducto <= 0 || $cantidad <= 0) {
        http_response_code(400);
        echo json_encode(["error" => "Hay productos inválidos en el carrito."], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmtProducto->bind_param("i", $idProducto);
    $stmtProducto->execute();
    $stmtProducto->store_result();

    if ($stmtProducto->num_rows === 0) {
        http_response_code(404);
        echo json_encode(["error" => "Uno de los productos ya no existe."], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmtProducto->bind_result($productoBD, $precioBD, $stockBD);
    $stmtProducto->fetch();

    if ($stockBD < $cantidad) {
        http_response_code(400);
        echo json_encode([
            "error" => "No hay suficiente stock para el producto: " . $productoBD,
            "producto" => $productoBD,
            "stock_disponible" => $stockBD
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $precioUnitario = floatval($precioBD);
    $subtotal = $precioUnitario * $cantidad;
    $total += $subtotal;

    $detalle[] = [
        "id_producto" => $idProducto,
        "producto" => $productoBD,
        "cantidad" => $cantidad,
        "precio_unitario" => $precioUnitario,
        "subtotal" => $subtotal
    ];

    $stmtProducto->free_result();
}

$stmtProducto->close();

$numeroPedido = "TB-" . date("Ymd-His") . "-" . strtoupper(bin2hex(random_bytes(3)));

$stmtPedido = $conexion->prepare("INSERT INTO pedidos (numero_pedido, id_usuario, nombre_cliente, correo_cliente, metodo_pago, tipo_entrega, sucursal, estado, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmtPedido->bind_param("sissssssd", $numeroPedido, $idUsuario, $nombreCliente, $correoCliente, $metodoPago, $tipoEntrega, $sucursal, $estado, $total);

if (!$stmtPedido->execute()) {
    error_log("No se pudo registrar el pedido: " . $conexion->error);
    http_response_code(500);
    echo json_encode(["error" => "No se pudo registrar el pedido."], JSON_UNESCAPED_UNICODE);
    exit;
}

$idPedido = $stmtPedido->insert_id;
$stmtPedido->close();

$stmtDetalle = $conexion->prepare("INSERT INTO detalle_pedido (id_pedido, id_producto, producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
$stmtStock = $conexion->prepare("UPDATE productos SET stock = stock - ? WHERE id_producto = ? AND stock >= ?");

foreach ($detalle as $d) {
    $stmtDetalle->bind_param("iisidd", $idPedido, $d["id_producto"], $d["producto"], $d["cantidad"], $d["precio_unitario"], $d["subtotal"]);
    if (!$stmtDetalle->execute()) {
        error_log("No se pudo guardar el detalle del pedido: " . $conexion->error);
        http_response_code(500);
        echo json_encode(["error" => "No se pudo guardar el detalle del pedido."], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmtStock->bind_param("iii", $d["cantidad"], $d["id_producto"], $d["cantidad"]);
    $stmtStock->execute();
}

$stmtDetalle->close();
$stmtStock->close();

// Preparar correo de confirmación de pedido.
$filasHTML = "";
$filasTexto = "";
foreach ($detalle as $d) {
    $productoSeguro = htmlspecialchars($d["producto"], ENT_QUOTES, 'UTF-8');
    $filasHTML .= "<tr>";
    $filasHTML .= "<td style='padding:8px;border-bottom:1px solid #eee;'>" . $productoSeguro . "</td>";
    $filasHTML .= "<td style='padding:8px;border-bottom:1px solid #eee;text-align:center;'>" . intval($d["cantidad"]) . "</td>";
    $filasHTML .= "<td style='padding:8px;border-bottom:1px solid #eee;text-align:right;'>$" . number_format($d["precio_unitario"], 2) . "</td>";
    $filasHTML .= "<td style='padding:8px;border-bottom:1px solid #eee;text-align:right;'>$" . number_format($d["subtotal"], 2) . "</td>";
    $filasHTML .= "</tr>";

    $filasTexto .= "- " . $d["producto"] . " x" . $d["cantidad"] . " = $" . number_format($d["subtotal"], 2) . "\n";
}

$nombreSeguro = htmlspecialchars($nombreCliente, ENT_QUOTES, 'UTF-8');
$asuntoPedido = "Confirmación de pedido " . $numeroPedido . " - Tienda de Belleza";
$htmlPedido = "
    <div style='font-family:Arial,Helvetica,sans-serif;color:#111;'>
        <h2>Pedido registrado correctamente</h2>
        <p>Hola <strong>$nombreSeguro</strong>, gracias por realizar tu pedido en <strong>Tienda de Belleza</strong>.</p>
        <p><strong>Número de pedido:</strong> $numeroPedido</p>
        <p><strong>ID de pedido:</strong> $idPedido</p>
        <p><strong>Método de pago:</strong> $metodoPago</p>
        <p><strong>Entrega:</strong> $tipoEntrega</p>
        <p><strong>Sucursal:</strong> $sucursal</p>
        <p><strong>Estado:</strong> $estado</p>
        <table style='border-collapse:collapse;width:100%;max-width:700px;'>
            <thead>
                <tr>
                    <th style='padding:8px;text-align:left;border-bottom:2px solid #111;'>Producto</th>
                    <th style='padding:8px;text-align:center;border-bottom:2px solid #111;'>Cantidad</th>
                    <th style='padding:8px;text-align:right;border-bottom:2px solid #111;'>Precio</th>
                    <th style='padding:8px;text-align:right;border-bottom:2px solid #111;'>Subtotal</th>
                </tr>
            </thead>
            <tbody>$filasHTML</tbody>
        </table>
        <h3>Total: $" . number_format($total, 2) . "</h3>
        <p>Tu pedido será preparado para recoger en sucursal. El pago se realizará contra entrega.</p>
        <p>Atentamente,<br><strong>Tienda de Belleza</strong></p>
    </div>
";

$textoPedido = "Hola $nombreCliente,\n\n";
$textoPedido .= "Tu pedido se registró correctamente.\n\n";
$textoPedido .= "Número de pedido: $numeroPedido\n";
$textoPedido .= "ID de pedido: $idPedido\n";
$textoPedido .= "Método de pago: $metodoPago\n";
$textoPedido .= "Entrega: $tipoEntrega\n";
$textoPedido .= "Sucursal: $sucursal\n";
$textoPedido .= "Estado: $estado\n\n";
$textoPedido .= "Productos:\n" . $filasTexto . "\n";
$textoPedido .= "Total: $" . number_format($total, 2) . "\n\n";
$textoPedido .= "Tu pedido será preparado para recoger en sucursal. El pago se realizará contra entrega.\n\n";
$textoPedido .= "Atentamente,\nTienda de Belleza";

$correoEnviado = enviar_correo_tienda($correoCliente, $asuntoPedido, $htmlPedido, $textoPedido);

echo json_encode([
    "status" => "ok",
    "mensaje" => "Pedido registrado correctamente.",
    "id_pedido" => $idPedido,
    "numero_pedido" => $numeroPedido,
    "correo_cliente" => $correoCliente,
    "metodo_pago" => $metodoPago,
    "tipo_entrega" => $tipoEntrega,
    "sucursal" => $sucursal,
    "estado" => $estado,
    "total" => number_format($total, 2, '.', ''),
    "detalle" => $detalle,
    "correo_enviado" => $correoEnviado
], JSON_UNESCAPED_UNICODE);

$conexion->close();
?>
