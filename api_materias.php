<?php
// --- Líneas de depuración ---
ini_set('display_errors', 1);
error_reporting(E_ALL);
// ---------------------------------

// --- INICIO DE CONFIGURACIÓN ---
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

// Manejo de la Petición "Pre-pregunta" (OPTIONS)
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

$conexion = new mysqli($servidor, $usuario_db, $contrasena_db, $nombre_db);
$conexion->set_charset("utf8mb4");

// Verificar conexión
if ($conexion->connect_error) {
    http_response_code(500);
    die(json_encode(["success" => false, "message" => "Conexión fallida: " . $conexion->connect_error]));
}

// --- CORRECCIÓN ---
// Se eliminó la columna 'creditos' que no existe
$sql = "SELECT materia_id, clave, nombre FROM Materias";
$resultado = $conexion->query($sql);

if ($resultado === false) {
    http_response_code(500);
    die(json_encode(["success" => false, "message" => "Error en la consulta SQL: " . $conexion->error]));
}

$materias = [];
if ($resultado->num_rows > 0) {
    while($fila = $resultado->fetch_assoc()) {
        $materias[] = $fila;
    }
}

http_response_code(200);
echo json_encode($materias);

$conexion->close();
?>