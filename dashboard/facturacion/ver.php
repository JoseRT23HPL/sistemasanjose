<?php
// file: /dashboard/facturacion/ver.php
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);

$factura = $conn->query("
    SELECT f.*, c.nombre as cliente_nombre, c.apellidos, c.documento, c.direccion, 
           u.username as vendedor, u.nombre_completo as vendedor_nombre
    FROM facturas f
    LEFT JOIN clientes c ON f.id_cliente = c.id
    LEFT JOIN usuarios u ON f.id_usuario = u.id
    WHERE f.id = $id
")->fetch_assoc();

if (!$factura) {
    header('Location: index.php');
    exit;
}

$detalles = $conn->query("
    SELECT d.*, p.nombre as producto_nombre, p.codigo_barras
    FROM detalle_facturas d
    LEFT JOIN productos p ON d.id_producto = p.id
    WHERE d.id_factura = $id
");

include '../header.php';
?>

<div class="dashboard-header">
    <h1><i class="fas fa-file-invoice"></i> Factura #<?php echo $factura['folio']; ?></h1>
    <div>
        <a href="imprimir.php?id=<?php echo $id; ?>" class="btn btn-info" target="_blank">
            <i class="fas fa-print"></i> Imprimir
        </a>
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>
</div>

<div class="factura-ver">
    <div class="card">
        <div class="card-body">
            <div class="factura-header">
                <div class="empresa-info">
                    <h2><?php echo APP_NAME; ?></h2>
                    <p>RFC: <?php echo $empresa['rfc'] ?? 'N/A'; ?></p>
                    <p><?php echo $empresa['direccion'] ?? ''; ?></p>
                </div>
                <div class="factura-info">
                    <p><strong>Folio:</strong> <?php echo $factura['folio']; ?></p>
                    <p><strong>Fecha:</strong> <?php echo date('d/m/Y H:i', strtotime($factura['fecha_emision'])); ?></p>
                    <p><strong>Tipo:</strong> <?php echo ucfirst($factura['tipo']); ?></p>
                    <p><strong>Estado:</strong> 
                        <span class="badge badge-<?php 
                            echo $factura['estado'] == 'pagada' ? 'success' : 
                                ($factura['estado'] == 'anulada' ? 'danger' : 'warning'); 
                        ?>">
                            <?php echo ucfirst($factura['estado']); ?>
                        </span>
                    </p>
                </div>
            </div>
            
            <div class="cliente-info">
                <h3>Cliente</h3>
                <?php if ($factura['id_cliente']): ?>
                    <p><strong><?php echo htmlspecialchars($factura['cliente_nombre'] . ' ' . $factura['apellidos']); ?></strong></p>
                    <p>Documento: <?php echo htmlspecialchars($factura['documento']); ?></p>
                    <p>Dirección: <?php echo htmlspecialchars($factura['direccion'] ?: 'N/A'); ?></p>
                <?php else: ?>
                    <p>Consumidor Final</p>
                <?php endif; ?>
            </div>
            
            <div class="detalle-factura">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Cant.</th>
                            <th>Producto</th>
                            <th>Código</th>
                            <th>Precio Unit.</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($d = $detalles->fetch_assoc()): ?>
                        <tr>
                            <td class="text-center"><?php echo $d['cantidad']; ?></td>
                            <td><?php echo htmlspecialchars($d['producto_nombre'] ?: $d['descripcion']); ?></td>
                            <td><?php echo $d['codigo_barras'] ?: '-'; ?></td>
                            <td class="text-right">$<?php echo number_format($d['precio_unitario'], 2); ?></td>
                            <td class="text-right">$<?php echo number_format($d['subtotal'], 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4" class="text-right"><strong>Subtotal:</strong></td>
                            <td class="text-right">$<?php echo number_format($factura['subtotal'], 2); ?></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-right"><strong>IVA (16%):</strong></td>
                            <td class="text-right">$<?php echo number_format($factura['impuesto'], 2); ?></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-right"><strong>TOTAL:</strong></td>
                            <td class="text-right"><strong>$<?php echo number_format($factura['total'], 2); ?></strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <div class="factura-footer">
                <p><strong>Vendedor:</strong> <?php echo htmlspecialchars($factura['vendedor_nombre'] ?: $factura['vendedor']); ?></p>
                <p><em>Esta factura es un comprobante fiscal válido</em></p>
            </div>
            
            <?php if ($factura['estado'] == 'emitida'): ?>
            <div class="factura-acciones">
                <hr>
                <form method="POST" action="pagar.php" style="display: inline;">
                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-dollar-sign"></i> Registrar Pago
                    </button>
                </form>
                <form method="POST" action="anular.php" style="display: inline;" 
                      onsubmit="return confirm('¿Anular esta factura?')">
                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-ban"></i> Anular Factura
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.factura-ver {
    max-width: 900px;
    margin: 0 auto;
}

.factura-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid var(--primary);
}

.empresa-info h2 {
    color: var(--primary);
    margin-bottom: 0.5rem;
}

.empresa-info p,
.factura-info p {
    margin: 0.25rem 0;
    color: var(--gray);
}

.factura-info p strong {
    color: var(--dark);
}

.cliente-info {
    background: var(--light);
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 2rem;
}

.cliente-info h3 {
    margin: 0 0 0.5rem 0;
    color: var(--dark);
}

.cliente-info p {
    margin: 0.25rem 0;
}

.factura-footer {
    margin-top: 2rem;
    padding-top: 1rem;
    border-top: 1px solid #e2e8f0;
    text-align: center;
    color: var(--gray);
}

.factura-acciones {
    margin-top: 2rem;
    text-align: center;
}

.factura-acciones form {
    display: inline-block;
    margin: 0 0.5rem;
}
</style>

<?php include '../footer.php'; ?>