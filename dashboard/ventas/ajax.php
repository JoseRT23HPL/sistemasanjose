<?php
// file: /dashboard/ventas/ajax.php
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$buscar = $_GET['buscar'] ?? '';

if (strlen($buscar) < 2) {
    echo json_encode([]);
    exit;
}

// Buscar productos por nombre o código de barras
$buscar = $conn->real_escape_string($buscar);
$productos = $conn->query("
    SELECT 
        id,
        codigo_barras,
        nombre,
        precio_venta as precio,
        stock_actual as stock,
        imagen_url as imagen
    FROM productos 
    WHERE (nombre LIKE '%$buscar%' OR codigo_barras LIKE '%$buscar%') 
    AND activo = 1 
    AND stock_actual > 0
    LIMIT 10
");

$resultados = [];
while ($row = $productos->fetch_assoc()) {
    $resultados[] = [
        'id' => $row['id'],
        'codigo' => $row['codigo_barras'],
        'nombre' => $row['nombre'],
        'precio' => $row['precio'],
        'stock' => $row['stock'],
        'imagen' => $row['imagen'] ?: '/sistemasanjose/assets/images/no-image.png'
    ];
}

header('Content-Type: application/json');
echo json_encode($resultados);
?>