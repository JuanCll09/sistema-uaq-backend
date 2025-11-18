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
// ¡Para editar, también necesitamos el recurso_id!
if (
    !isset($datos->recurso_id) || !is_numeric($datos->recurso_id) ||
    !isset($datos->nombre) || empty(trim($datos->nombre)) ||
    !isset($datos->categoria) || empty(trim($datos->categoria)) ||
    !isset($datos->estado) || empty(trim($datos->estado))
) {
    http_response_code(400); // Bad Request
    echo json_encode([
        "success" => false, 
        "message" => "Error: Faltan datos o el 'recurso_id' es inválido. 'nombre', 'categoria' y 'estado' son obligatorios."
    ]);
    die();
}

// (NUEVO) Manejamos los campos opcionales (responsable y fecha)
$responsable = isset($datos->responsable) ? $datos->responsable : null;
$fecha_adquisicion = isset($datos->fecha_adquisicion) && !empty($datos->fecha_adquisicion) ? $datos->fecha_adquisicion : null;

// 5. Preparar la consulta SQL para ACTUALIZAR (UPDATE)
$stmt = $conexion->prepare("UPDATE Recursos SET nombre = ?, categoria = ?, estado = ?, responsable = ?, fecha_adquisicion = ? WHERE recurso_id = ?");
// "sssssi" significa: String, String, String, String, String, Integer
$stmt->bind_param(
    "sssssi", 
    $datos->nombre, 
    $datos->categoria, 
    $datos->estado,
    $responsable,
    $fecha_adquisicion,
    $datos->recurso_id // El ID va al final para el WHERE
);

// 6. Ejecutar la consulta y verificar
if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        http_response_code(200); // OK
        echo json_encode([
            "success" => true,
            "message" => "Recurso actualizado exitosamente."
        ]);
    } else {
        http_response_code(200); // Sigue siendo OK
        echo json_encode([
            "success" => true, 
            "message" => "Recurso no encontrado o los datos son idénticos."
        ]);
    }
} else {
    // Error al ejecutar
    http_response_code(500);
    echo json_encode([
        "success" => false, 
        "message" => "Error al actualizar el recurso: " . $stmt->error
    ]);
}

// 7. Cerrar todo
$stmt->close();
$conexion->close();
?>