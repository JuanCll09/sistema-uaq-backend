<?php
// --- INICIO DE CONFIGURACIÓN ---
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

$servidor = "localhost";
$usuario_db = "root";
$contrasena_db = "";
$nombre_db = "uaq_sistema";
// --- FIN DE CONFIGURACIÓN ---

$conexion = new mysqli($servidor, $usuario_db, $contrasena_db, $nombre_db);

if ($conexion->connect_error) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Conexión fallida: " . $conexion->connect_error]);
    die();
}

$datos = json_decode(file_get_contents("php://input"));

// 1. Validar datos de entrada
if (
    !isset($datos->creador_id) || !is_numeric($datos->creador_id) ||
    !isset($datos->titulo) || empty(trim($datos->titulo)) ||
    !isset($datos->mensaje) || empty(trim($datos->mensaje)) ||
    !isset($datos->tipo) || empty(trim($datos->tipo)) ||
    !isset($datos->destinatarios_desc) || empty(trim($datos->destinatarios_desc))
) {
    http_response_code(400); // Bad Request
    echo json_encode([
        "success" => false, 
        "message" => "Error: Todos los campos son obligatorios (creador_id, titulo, mensaje, tipo, destinatarios)."
    ]);
    die();
}

// 2. Preparar la consulta SQL para INSERTAR de forma segura
$stmt = $conexion->prepare("INSERT INTO Notificaciones (creador_id, titulo, mensaje, tipo, destinatarios_desc) VALUES (?, ?, ?, ?, ?)");
// "issss" = Integer, String, String, String, String
$stmt->bind_param(
    "issss", 
    $datos->creador_id,
    $datos->titulo, 
    $datos->mensaje,
    $datos->tipo,
    $datos->destinatarios_desc
);

// 3. Ejecutar y verificar
if ($stmt->execute()) {
    http_response_code(201); // Created
    echo json_encode([
        "success" => true,
        "message" => "Notificación creada exitosamente.",
        "nuevo_id" => $conexion->insert_id 
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Error al guardar la notificación: " . $stmt->error
    ]);
}

// 4. Cerrar todo
$stmt->close();
$conexion->close();
?>