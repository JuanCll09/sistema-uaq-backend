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

// 3. Ejecutar la consulta SQL (¡AQUÍ ESTÁ LA MAGIA!)
// Esta consulta une 4 tablas para obtener los nombres en lugar de solo los IDs.
$sql = "
    SELECT 
        Clases.clase_id,
        Clases.dia,
        Clases.hora_inicio,
        Clases.hora_fin,
        Materias.materia_id,
        Aulas.aula_id,
        Usuarios.usuario_id AS docente_id,
        Materias.nombre AS materia_nombre,
        Aulas.nombre AS aula_nombre,
        Usuarios.nombre_completo AS docente_nombre
    FROM 
        Clases
    JOIN 
        Materias ON Clases.materia_id = Materias.materia_id
    JOIN 
        Aulas ON Clases.aula_id = Aulas.aula_id
    JOIN 
        Usuarios ON Clases.docente_id = Usuarios.usuario_id
    ORDER BY 
        Clases.dia, Clases.hora_inicio; 
";

$resultado = $conexion->query($sql);

// 4. Procesar resultados y devolver JSON
$horarios = [];
if ($resultado && $resultado->num_rows > 0) {
    while($fila = $resultado->fetch_assoc()) {
        $horarios[] = $fila; // Añadir cada fila al array de horarios
    }
}

// 5. Devolver la respuesta en formato JSON
echo json_encode($horarios);

// 6. Cerrar conexión
$conexion->close();
?>