<?php
// file: /dashboard/ventas/ticket.php
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);

// Obtener datos de la venta
$venta = $conn->query("
    SELECT v.*, u.username, u.nombre_completo 
    FROM ventas v
    JOIN usuarios u ON v.id_usuario = u.id
    WHERE v.id = $id
")->fetch_assoc();

if (!$venta) {
    header('Location: historial.php');
    exit;
}

// Obtener detalles de la venta
$detalles = $conn->query("
    SELECT dv.*, p.nombre, p.codigo_barras 
    FROM detalle_ventas dv
    JOIN productos p ON dv.id_producto = p.id
    WHERE dv.id_venta = $id
");

// Obtener datos de la empresa
$empresa = $conn->query("SELECT * FROM empresa WHERE id = 1")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket de Venta #<?php echo $venta['folio']; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Courier New', monospace;
            background: #f0f2f5;
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
        }
        
        .ticket {
            width: 350px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .ticket-header {
            background: var(--primary, #667eea);
            color: white;
            padding: 1.5rem;
            text-align: center;
        }
        
        .ticket-header h1 {
            margin: 0;
            font-size: 1.5rem;
        }
        
        .ticket-header p {
            margin: 0.25rem 0 0;
            font-size: 0.8rem;
            opacity: 0.9;
        }
        
        .ticket-body {
            padding: 1.5rem;
        }
        
        .info-section {
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px dashed #e2e8f0;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.25rem;
            font-size: 0.9rem;
        }
        
        .info-label {
            color: #718096;
        }
        
        .info-value {
            font-weight: 600;
            color: #2d3748;
        }
        
        .productos-table {
            width: 100%;
            margin-bottom: 1rem;
        }
        
        .productos-table th {
            text-align: left;
            font-size: 0.8rem;
            color: #718096;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 0.5rem;
        }
        
        .productos-table td {
            padding: 0.5rem 0;
            font-size: 0.85rem;
        }
        
        .producto-nombre {
            font-weight: 600;
        }
        
        .producto-detalle {
            font-size: 0.7rem;
            color: #718096;
        }
        
        .text-right {
            text-align: right;
        }
        
        .totales {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 2px solid #e2e8f0;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.25rem;
            font-size: 0.95rem;
        }
        
        .total-final {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--primary, #667eea);
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px solid #e2e8f0;
        }
        
        .ticket-footer {
            background: #f7fafc;
            padding: 1rem;
            text-align: center;
            font-size: 0.8rem;
            color: #718096;
        }
        
        .actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 1rem;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: var(--primary, #667eea);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark, #5a67d8);
        }
        
        .btn-secondary {
            background: #e2e8f0;
            color: #2d3748;
        }
        
        .btn-secondary:hover {
            background: #cbd5e0;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .ticket {
                box-shadow: none;
                border-radius: 0;
            }
            
            .actions {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="ticket">
        <div class="ticket-header">
            <h1><?php echo $empresa['nombre']; ?></h1>
            <p><?php echo $empresa['direccion']; ?></p>
            <p>RFC: <?php echo $empresa['rfc']; ?> | Tel: <?php echo $empresa['telefono']; ?></p>
        </div>
        
        <div class="ticket-body">
            <div class="info-section">
                <div class="info-row">
                    <span class="info-label">Folio:</span>
                    <span class="info-value">#<?php echo $venta['folio']; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Fecha:</span>
                    <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($venta['fecha_venta'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Cajero:</span>
                    <span class="info-value"><?php echo $venta['nombre_completo'] ?: $venta['username']; ?></span>
                </div>
            </div>
            
            <table class="productos-table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th class="text-right">Cant.</th>
                        <th class="text-right">P.Unit</th>
                        <th class="text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($item = $detalles->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <span class="producto-nombre"><?php echo htmlspecialchars($item['nombre']); ?></span>
                            <?php if ($item['codigo_barras']): ?>
                                <br><span class="producto-detalle"><?php echo $item['codigo_barras']; ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right"><?php echo $item['cantidad']; ?></td>
                        <td class="text-right">$<?php echo number_format($item['precio_unitario'], 2); ?></td>
                        <td class="text-right">$<?php echo number_format($item['subtotal'], 2); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <div class="totales">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>$<?php echo number_format($venta['subtotal'], 2); ?></span>
                </div>
                <div class="total-row">
                    <span>IVA (16%):</span>
                    <span>$<?php echo number_format($venta['impuesto'], 2); ?></span>
                </div>
                <div class="total-row total-final">
                    <span>TOTAL:</span>
                    <span>$<?php echo number_format($venta['total'], 2); ?></span>
                </div>
                <div class="info-row" style="margin-top: 0.5rem;">
                    <span class="info-label">Método de pago:</span>
                    <span class="info-value"><?php 
                        echo $venta['metodo_pago'] == 'efectivo' ? 'Efectivo' : 
                            ($venta['metodo_pago'] == 'tarjeta' ? 'Tarjeta' : 'Transferencia'); 
                    ?></span>
                </div>
            </div>
        </div>
        
        <div class="ticket-footer">
            <p>¡Gracias por su compra!</p>
            <p style="font-size: 0.7rem;">Este documento es un comprobante de venta</p>
        </div>
        
        <div class="actions">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Imprimir
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-shopping-cart"></i> Nueva Venta
            </a>
            <a href="historial.php" class="btn btn-secondary">
                <i class="fas fa-history"></i> Historial
            </a>
        </div>
    </div>
    
    <script>
        // Auto-imprimir al cargar
        window.onload = function() {
            // Preguntar si quiere imprimir
            if (confirm('¿Deseas imprimir el ticket?')) {
                window.print();
            }
        }
    </script>
</body>
</html>