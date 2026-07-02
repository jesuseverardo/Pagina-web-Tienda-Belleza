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

$nombre = isset($_POST["nombre"]) ? trim($_POST["nombre"]) : "";
$correo = isset($_POST["correo"]) ? trim($_POST["correo"]) : "";
$password = isset($_POST["password"]) ? (string) $_POST["password"] : "";

if ($nombre === "" || $correo === "" || $password === "") {
    http_response_code(400);
    echo json_encode(["error" => "Todos los campos son obligatorios."], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["error" => "El correo electrónico no es válido."], JSON_UNESCAPED_UNICODE);
    exit;
}

if (mb_strlen($nombre) > 120 || strlen($password) < 8 || strlen($password) > 255) {
    http_response_code(400);
    echo json_encode(["error" => "Usa un nombre de hasta 120 caracteres y una contraseña de 8 a 255 caracteres."], JSON_UNESCAPED_UNICODE);
    exit;
}

$crearTabla = "CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario INT NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(120) NOT NULL,
    correo VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usuario)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if (!$conexion->query($crearTabla)) {
    error_log("No se pudo preparar usuarios: " . $conexion->error);
    http_response_code(500);
    echo json_encode(["error" => "No se pudo preparar el servicio de usuarios."], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = $conexion->prepare("SELECT id_usuario, nombre, password FROM usuarios WHERE correo = ? LIMIT 1");
$stmt->bind_param("s", $correo);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->bind_result($idUsuario, $nombreBD, $hashBD);
    $stmt->fetch();

    if (!password_verify($password, $hashBD)) {
        http_response_code(401);
        echo json_encode(["error" => "La contraseña es incorrecta."], JSON_UNESCAPED_UNICODE);
        exit;
    }

    session_regenerate_id(true);
    $_SESSION["usuario"] = [
        "id_usuario" => (int) $idUsuario,
        "nombre" => $nombreBD,
        "correo" => $correo,
    ];

    echo json_encode([
        "status" => "login",
        "mensaje" => "Inicio de sesión exitoso.",
        "id_usuario" => $idUsuario,
        "nombre" => $nombreBD,
        "correo" => $correo
    ], JSON_UNESCAPED_UNICODE);

    $stmt->close();
    $conexion->close();
    exit;
}

$stmt->close();

$hash = password_hash($password, PASSWORD_DEFAULT);

$insert = $conexion->prepare("INSERT INTO usuarios (nombre, correo, password) VALUES (?, ?, ?)");
$insert->bind_param("sss", $nombre, $correo, $hash);

if (!$insert->execute()) {
    error_log("No se pudo registrar el usuario: " . $conexion->error);
    http_response_code(500);
    echo json_encode(["error" => "No se pudo registrar el usuario."], JSON_UNESCAPED_UNICODE);
    exit;
}

$idNuevo = $insert->insert_id;

session_regenerate_id(true);
$_SESSION["usuario"] = [
    "id_usuario" => (int) $idNuevo,
    "nombre" => $nombre,
    "correo" => $correo,
];

// Correo automático de confirmación de registro.
$asunto = "Confirmación de registro - Tienda de Belleza";
$htmlCorreo = "
    <h2>¡Bienvenida a Tienda de Belleza!</h2>
    <p>Hola <strong>" . htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') . "</strong>,</p>
    <p>Tu cuenta en <strong>Tienda de Belleza</strong> se creó correctamente.</p>
    <p>Ya puedes iniciar sesión con tu correo y contraseña para ver el catálogo y realizar tus pedidos.</p>
    <p>Gracias por registrarte.</p>
    <p>Atentamente,<br><strong>Tienda de Belleza</strong></p>
";

$textoCorreo = "Hola $nombre,\n\n";
$textoCorreo .= "Tu cuenta en Tienda de Belleza se creó correctamente.\n\n";
$textoCorreo .= "Ya puedes iniciar sesión con tu correo y contraseña para ver el catálogo y realizar tus pedidos.\n\n";
$textoCorreo .= "Gracias por registrarte.\n\n";
$textoCorreo .= "Atentamente,\nTienda de Belleza";

$correoEnviado = enviar_correo_tienda($correo, $asunto, $htmlCorreo, $textoCorreo);

echo json_encode([
    "status" => "registered",
    "mensaje" => $correoEnviado ? "Registro exitoso. Se envió un correo de confirmación." : "Registro exitoso. No se pudo confirmar el envío del correo.",
    "id_usuario" => $idNuevo,
    "nombre" => $nombre,
    "correo" => $correo,
    "correo_enviado" => $correoEnviado
], JSON_UNESCAPED_UNICODE);

$insert->close();
$conexion->close();
?>
