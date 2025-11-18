<?php
// --- INICIO DE CONFIGURACIÓN ---
// Esto es idéntico a tus otras APIs (login y crear)
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS, DELETE"); // ¡Añadimos DELETE, aunque usaremos POST!
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

// --- Manejo de la Petición "Pre-pregunta" (OPTIONS) ---
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}
// --- FIN DE MANEJO DE OPTIONS ---

// Configuración de la Base de Datos
$servidor = "localhost";
$usuario_db = "root";
$contrasena_db = "";
$nombre_db = "uaq_sistema";
// --- FIN DE CONFIGURACIÓN ---

// 1. Crear la conexión
$conexion = new mysqli($servidor, $usuario_db, $contrasena_db, $nombre_db);

// 2. Verificar conexión
if ($conexion->connect_error) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Conexión fallida: " . $conexion->connect_error]);
    die();
}

// 3. Leer los datos JSON enviados desde React
$datos = json_decode(file_get_contents("php://input"));

// 4. Validar que recibimos el 'aula_id'
if (!isset($datos->aula_id) || !is_numeric($datos->aula_id)) {
    http_response_code(400); // Bad Request
    echo json_encode([
        "success" => false, 
        "message" => "Error: Se requiere el 'aula_id' y debe ser numérico."
    ]);
    die();
}

// 5. Preparar la consulta SQL para ELIMINAR de forma segura
// ¡AQUÍ ESTÁ LA LÓGICA DE ELIMINAR!
$stmt = $conexion->prepare("DELETE FROM Aulas WHERE aula_id = ?");
// "i" significa que la variable es un Integer (entero)
$stmt->bind_param("i", $datos->aula_id);

// 6. Ejecutar la consulta y verificar si fue exitosa
if ($stmt->execute()) {
    // Verificamos si realmente se borró una fila
    if ($stmt->affected_rows > 0) {
        http_response_code(200); // OK
        echo json_encode([
            "success" => true,
            "message" => "Aula eliminada exitosamente."
        ]);
    } else {
        // No se encontró un aula con ese ID
        http_response_code(404); // Not Found
        echo json_encode([
            "success" => false, 
            "message" => "Error: No se encontró ningún aula con ese ID."
        ]);
    }
} else {
    // Error al ejecutar
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Error al eliminar el aula: " . $stmt->error
    ]);
}

// 7. Cerrar todo
$stmt->close();
$conexion->close();
?>