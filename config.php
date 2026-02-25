<?php
// Configuración de base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ferreteria_ferreteriasanjose');

// Conexión a la base de datos
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('Error de conexión: ' . $conn->connect_error);
}

// Configurar juego de caracteres
$conn->set_charset('utf8mb4');

// Configuración de la aplicación
define('APP_NAME', 'San Jose');
define('APP_VERSION', '1.0.0');

// URL base de la aplicación
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$scriptName = $_SERVER['SCRIPT_NAME'];
$baseDir = rtrim(dirname($scriptName), '/\\');
define('APP_URL', $protocol . '://' . $host . $baseDir);
// URL base para rutas absolutas
define('BASE_URL', '/sistemasanjose');
// Zona horaria
date_default_timezone_set('America/Mexico_City');

// Iniciar sesión si no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Reportar errores (desactivar en producción)
error_reporting(E_ALL);
ini_set('display_errors', 1);
