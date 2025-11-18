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
    !isset($datos->usuario_id) || !is_numeric($datos->usuario_id) ||
    !isset($datos->nombre_completo) || empty(trim($datos->nombre_completo)) ||
    !isset($datos->email) || empty(trim($datos->email)) ||
    !isset($datos->rol) || empty(trim($datos->rol))
) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Error: 'usuario_id', 'nombre_completo', 'email' y 'rol' son obligatorios."]);
    die();
}

// 2. Preparar la consulta SQL para ACTUALIZAR
// (No actualizamos la contraseña por seguridad)
$stmt = $conexion->prepare("UPDATE Usuarios SET nombre_completo = ?, email = ?, rol = ? WHERE usuario_id = ?");
// "sssi" = String, String, String, Integer
$stmt->bind_param(
    "sssi", 
    $datos->nombre_completo, 
    $datos->email, 
    $datos->rol,
    $datos->usuario_id
);

// 3. Ejecutar y manejar errores (incluyendo email duplicado)
if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        http_response_code(200); // OK
        echo json_encode([
            "success" => true,
            "message" => "Usuario actualizado exitosamente."
        ]);
    } else {
        http_response_code(200); // OK
        echo json_encode([
            "success" => true, 
            "message" => "Datos idénticos, no se realizó ningún cambio."
        ]);
    }
} else {
    // Revisamos si el error es por "Llave Duplicada" (email)
    if ($conexion->errno == 1062) {
        http_response_code(409); // Conflict
        echo json_encode([
            "success" => false, 
            "message" => "Error: El email '" . $datos->email . "' ya está registrado por otro usuario."
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            "success" => false, 
            "message" => "Error al actualizar el usuario: " . $stmt->error
        ]);
    }
}

// 4. Cerrar todo
$stmt->close();
$conexion->close();
?>