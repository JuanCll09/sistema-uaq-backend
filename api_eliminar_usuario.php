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

// 1. Validar que recibimos el 'usuario_id'
if (!isset($datos->usuario_id) || !is_numeric($datos->usuario_id)) {
    http_response_code(400); // Bad Request
    echo json_encode([
        "success" => false, 
        "message" => "Error: Se requiere el 'usuario_id' y debe ser numérico."
    ]);
    die();
}

// 2. Preparar la consulta SQL para ELIMINAR de forma segura
// ¡CUIDADO! Esta consulta fallará si el usuario está siendo
// usado en otra tabla (como 'Clases' o 'Inscripciones')
// debido a las llaves foráneas (FOREIGN KEYs).
// En un proyecto real, primero re-asignaríamos sus clases o las borraríamos.
$stmt = $conexion->prepare("DELETE FROM Usuarios WHERE usuario_id = ?");
$stmt->bind_param("i", $datos->usuario_id);

// 3. Ejecutar la consulta y verificar
if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        http_response_code(200); // OK
        echo json_encode([
            "success" => true,
            "message" => "Usuario eliminado exitosamente."
        ]);
    } else {
        http_response_code(404); // Not Found
        echo json_encode([
            "success" => false, 
            "message" => "Error: No se encontró ningún usuario con ese ID."
        ]);
    }
} else {
    // Manejar error de llave foránea (si el usuario no se puede borrar)
    if ($conexion->errno == 1451) { // Error de restricción de FK
         http_response_code(409); // Conflict
         echo json_encode([
            "success" => false, 
            "message" => "Error: No se puede eliminar a este usuario porque está asignado a una o más clases. Re-asigne esas clases primero."
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            "success" => false, 
            "message" => "Error al eliminar el usuario: " . $stmt->error
        ]);
    }
}

// 4. Cerrar todo
$stmt->close();
$conexion->close();
?>