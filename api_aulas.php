<?php
// --- INICIO DE CONFIGURACIÓN ---
// Permitir que React (desde localhost:3000) se conecte a esta API
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

// Configuración de la Base de Datos
$servidor = "localhost";
$usuario_db = "root";       // Usuario por defecto de XAMPP
$contrasena_db = "";        // Contraseña por defecto de XAMPP (vacía)
$nombre_db = "uaq_sistema"; // La BD que creamos en el Paso 2
// --- FIN DE CONFIGURACIÓN ---

// 1. Crear la conexión
$conexion = new mysqli($servidor, $usuario_db, $contrasena_db, $nombre_db);

// 2. Verificar conexión
if ($conexion->connect_error) {
    die(json_encode(["error" => "Conexión fallida: " . $conexion->connect_error]));
}

// 3. Ejecutar la consulta SQL (basada en tu Figma de "Gestión de Aulas")
$sql = "SELECT aula_id, nombre, edificio, capacidad, tipo FROM Aulas"; 
$resultado = $conexion->query($sql);

// 4. Procesar resultados y devolver JSON
$aulas = [];
if ($resultado && $resultado->num_rows > 0) {
    while($fila = $resultado->fetch_assoc()) {
        $aulas[] = $fila; // Añadir cada fila al array de aulas
    }
}

// 5. Devolver la respuesta en formato JSON
header("Content-Type: application/json; charset=UTF-8");
echo json_encode($aulas);

// 6. Cerrar conexión
$conexion->close();
?>