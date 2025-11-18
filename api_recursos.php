<?php
// --- INICIO DE CONFIGURACIÓN ---
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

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
    echo json_encode(["error" => "Conexión fallida: " . $conexion->connect_error]);
    die();
}

// 3. Ejecutar la consulta SQL (¡Esta es la única línea que cambia!)
// Leemos de la tabla "Recursos" en lugar de "Aulas"
$sql = "SELECT recurso_id, nombre, categoria, estado, responsable, fecha_adquisicion FROM Recursos";
$resultado = $conexion->query($sql);

// 4. Procesar resultados y devolver JSON
$recursos = [];
if ($resultado && $resultado->num_rows > 0) {
    while($fila = $resultado->fetch_assoc()) {
        $recursos[] = $fila; // Añadir cada fila al array de recursos
    }
}

// 5. Devolver la respuesta en formato JSON
echo json_encode($recursos);

// 6. Cerrar conexión
$conexion->close();
?>