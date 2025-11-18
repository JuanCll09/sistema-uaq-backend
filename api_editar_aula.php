<?php
// --- INICIO DE CONFIGURACIÓN ---
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, OPTIONS"); // Usaremos POST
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

// 4. Validar que recibimos TODOS los datos esperados
// ¡Para editar, también necesitamos el aula_id!
if (
    !isset($datos->aula_id) || !is_numeric($datos->aula_id) ||
    !isset($datos->nombre) || empty(trim($datos->nombre)) ||
    !isset($datos->edificio) || empty(trim($datos->edificio)) ||
    !isset($datos->capacidad) || !is_numeric($datos->capacidad) ||
    !isset($datos->tipo) || empty(trim($datos->tipo))
) {
    http_response_code(400); // Bad Request
    echo json_encode([
        "success" => false, 
        "message" => "Error: Faltan datos o el 'aula_id' es inválido."
    ]);
    die();
}

// 5. Preparar la consulta SQL para ACTUALIZAR (UPDATE)
$stmt = $conexion->prepare("UPDATE Aulas SET nombre = ?, edificio = ?, capacidad = ?, tipo = ? WHERE aula_id = ?");
// "ssisi" significa: String, String, Integer, String, Integer
$stmt->bind_param(
    "ssisi", 
    $datos->nombre, 
    $datos->edificio, 
    $datos->capacidad, 
    $datos->tipo,
    $datos->aula_id // El ID va al final para el WHERE
);

// 6. Ejecutar la consulta y verificar
if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        http_response_code(200); // OK
        echo json_encode([
            "success" => true,
            "message" => "Aula actualizada exitosamente."
        ]);
    } else {
        // No se encontró un aula con ese ID, o los datos eran iguales
        http_response_code(200); // Sigue siendo OK, solo que no cambió nada
        echo json_encode([
            "success" => true, // La operación no falló, aunque no cambió filas
            "message" => "Aula no encontrada o los datos son idénticos."
        ]);
    }
} else {
    // Error al ejecutar
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Error al actualizar el aula: " . $stmt->error
    ]);
}

// 7. Cerrar todo
$stmt->close();
$conexion->close();
?>