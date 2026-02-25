<?php
// file: /dashboard/ventas/procesar.php
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id']) || empty($_SESSION['carrito'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metodo_pago = $_POST['metodo_pago'] ?? 'efectivo';
    $total = floatval($_POST['total'] ?? 0);
    $subtotal = floatval($_POST['subtotal'] ?? 0);
    $iva = floatval($_POST['iva'] ?? 0);
    
    // Verificar que el total coincida
    $total_calculado = 0;
    foreach ($_SESSION['carrito'] as $item) {
        $total_calculado += $item['precio'] * $item['cantidad'];
    }
    $total_calculado += $total_calculado * 0.16; // IVA
    
    if (abs($total_calculado - $total) > 0.01) {
        $error = 'Error en el cálculo del total';
    } else {
        // Iniciar transacción
        $conn->begin_transaction();
        
        try {
            // Generar folio único
            $folio = 'V-' . date('Ymd') . '-' . rand(1000, 9999);
            
            // Insertar venta
            $stmt = $conn->prepare("
                INSERT INTO ventas (folio, id_usuario, subtotal, impuesto, total, metodo_pago) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("siddds", $folio, $_SESSION['user_id'], $subtotal, $iva, $total, $metodo_pago);
            $stmt->execute();
            $venta_id = $conn->insert_id;
            
            // Insertar detalles y actualizar stock
            foreach ($_SESSION['carrito'] as $item) {
                // Verificar stock actual
                $check_stock = $conn->query("SELECT stock_actual FROM productos WHERE id = {$item['id']}")->fetch_assoc();
                if ($check_stock['stock_actual'] < $item['cantidad']) {
                    throw new Exception("Stock insuficiente para {$item['nombre']}");
                }
                
                // Insertar detalle
                $detalle = $conn->prepare("
                    INSERT INTO detalle_ventas (id_venta, id_producto, cantidad, precio_unitario, subtotal) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $subtotal_item = $item['precio'] * $item['cantidad'];
                $detalle->bind_param("iiidd", $venta_id, $item['id'], $item['cantidad'], $item['precio'], $subtotal_item);
                $detalle->execute();
                
                // Actualizar stock
                $nuevo_stock = $check_stock['stock_actual'] - $item['cantidad'];
                $conn->query("UPDATE productos SET stock_actual = $nuevo_stock WHERE id = {$item['id']}");
                
                // Registrar movimiento de inventario
                $movimiento = $conn->prepare("
                    INSERT INTO movimientos_inventario 
                    (id_producto, tipo, cantidad, stock_anterior, stock_nuevo, motivo, id_usuario) 
                    VALUES (?, 'salida', ?, ?, ?, ?, ?)
                ");
                $motivo = "Venta #$folio";
                $movimiento->bind_param("iiiiis", 
                    $item['id'], 
                    $item['cantidad'], 
                    $check_stock['stock_actual'], 
                    $nuevo_stock, 
                    $motivo, 
                    $_SESSION['user_id']
                );
                $movimiento->execute();
            }
            
            $conn->commit();
            
            // Guardar ID de venta en sesión para el ticket
            $_SESSION['ultima_venta'] = $venta_id;
            
            // Limpiar carrito
            $_SESSION['carrito'] = [];
            
            // Redirigir al ticket
            header('Location: ticket.php?id=' . $venta_id);
            exit;
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Error al procesar la venta: ' . $e->getMessage();
        }
    }
}

// Si hay error, volver al punto de venta
if ($error) {
    $_SESSION['error_venta'] = $error;
    header('Location: index.php');
    exit;
}
?>