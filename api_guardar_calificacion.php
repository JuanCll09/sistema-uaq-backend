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
    !isset($datos->inscripcion_id) || !is_numeric($datos->inscripcion_id) ||
    !isset($datos->calificacion) || !is_numeric($datos->calificacion)
) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Error: Se requiere 'inscripcion_id' y 'calificacion' (numérica)."]);
    die();
}

// Campo opcional
$comentarios = isset($datos->comentarios) ? $datos->comentarios : null;

// 2. Preparar la consulta SQL (INSERT ... ON DUPLICATE KEY UPDATE)
// Esto intentará insertar una nueva fila.
// Si falla porque la 'inscripcion_id' ya existe (gracias a nuestra UNIQUE KEY del PASO 53),
// entonces ejecutará la parte 'UPDATE' en su lugar.
$stmt = $conexion->prepare("
    INSERT INTO Calificaciones (inscripcion_id, calificacion, comentarios) 
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE
        calificacion = VALUES(calificacion),
        comentarios = VALUES(comentarios)
");

// "ids" = Integer, Decimal, String
$stmt->bind_param(
    "ids", 
    $datos->inscripcion_id,
    $datos->calificacion,
    $comentarios
);

// 3. Ejecutar y verificar
if ($stmt->execute()) {
    http_response_code(200); // 200 OK (Sirve para Crear y Actualizar)
    echo json_encode([
        "success" => true,
        "message" => "Calificación guardada exitosamente."
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Error al guardar la calificación: " . $stmt->error
    ]);
}

// 4. Cerrar todo
$stmt->close();
$conexion->close();
?>