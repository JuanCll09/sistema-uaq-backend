<?php
// Este script es solo para desarrollo.
// Nos ayudará a crear un hash compatible con tu PHP.

$contrasena_plana = '123';

// BCRYPT es el algoritmo estándar y seguro
$hash_generado = password_hash($contrasena_plana, PASSWORD_BCRYPT);

echo "¡Copia esta línea entera y pégala en tu base de datos!";
echo "<br><br>";
// Usamos <input> para que sea fácil de copiar
echo "<input type='text' value='" . htmlspecialchars($hash_generado) . "' size='80'>";

?>