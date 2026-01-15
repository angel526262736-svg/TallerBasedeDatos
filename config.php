<?php
// config.php - Configuración de la base de datos
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Cambia a tu usuario de DB
define('DB_PASSWORD', ''); // Cambia a tu contraseña de DB
define('DB_NAME', 'agua_db');

// Función para conectar a la DB
function connectDB() {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    if ($conn->connect_error) {
        die("Conexión fallida: " . $conn->connect_error);
    }
    return $conn;
}

// Función para generar código único
function generateUniqueCode() {
    return bin2hex(random_bytes(8)); // Código único de 16 caracteres hex
}
?>