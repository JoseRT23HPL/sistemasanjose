<?php
// file: /dashboard/inventario/index.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

// Estadísticas de inventario
$total_productos = $conn->query("SELECT COUNT(*) as total FROM productos WHERE activo = 1")->fetch_assoc()['total'];
$stock_bajo = $conn->query("SELECT COUNT(*) as total FROM productos WHERE stock_actual <= stock_minimo AND activo = 1")->fetch_assoc()['total'];
$stock_cero = $conn->query("SELECT COUNT(*) as total FROM productos WHERE stock_actual = 0 AND activo = 1")->fetch_assoc()['total'];
$total_valor = $conn->query("SELECT COALESCE(SUM(precio_compra * stock_actual), 0) as total FROM productos WHERE activo = 1")->fetch_assoc()['total'];

// Últimos movimientos
$movimientos = $conn->query("
    SELECT m.*, p.nombre as producto, u.username 
    FROM movimientos_inventario m
    JOIN productos p ON m.id_producto = p.id
    LEFT JOIN usuarios u ON m.id_usuario = u.id
    ORDER BY m.fecha_movimiento DESC
    LIMIT 10
");

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-warehouse text-primary"></i>
            Panel de Inventario
        </h1>
        <p class="text-gray-500 mt-1">Gestiona el stock y movimientos de tus productos</p>
    </div>
    <div class="flex gap-3">
        <a href="/sistemasanjose/dashboard/productos/entrada_rapida.php" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md">
            <i class="fas fa-barcode"></i>
            <span>Entrada Rápida</span>
        </a>
        <a href="/sistemasanjose/dashboard/inventario/ajuste_masivo.php" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-purple-500 text-white rounded-lg hover:bg-purple-600 transition-all shadow-sm hover:shadow-md">
            <i class="fas fa-cubes"></i>
            <span>Ajuste Masivo</span>
        </a>
    </div>
</div>

<!-- Tarjetas de resumen -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Total Productos -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-blue-100 rounded-lg">
                <i class="fas fa-box text-blue-600 text-xl"></i>
            </div>
            <span class="text-xs font-medium px-2 py-1 bg-blue-50 text-blue-600 rounded-full">Activos</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-800"><?php echo number_format($total_productos); ?></h3>
        <p class="text-sm text-gray-500 mt-1">Total Productos</p>
        <div class="mt-4 pt-4 border-t border-gray-100">
            <span class="text-xs text-gray-500">En inventario</span>
        </div>
    </div>
    
    <!-- Stock Bajo -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-yellow-100 rounded-lg">
                <i class="fas fa-exclamation-triangle text-yellow-600 text-xl"></i>
            </div>
            <span class="text-xs font-medium px-2 py-1 bg-yellow-50 text-yellow-600 rounded-full">Alerta</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-800"><?php echo number_format($stock_bajo); ?></h3>
        <p class="text-sm text-gray-500 mt-1">Stock Bajo</p>
        <?php if ($stock_bajo > 0): ?>
            <a href="/sistemasanjose/dashboard/inventario/stock_bajo.php" 
               class="mt-4 inline-flex items-center text-sm text-yellow-600 hover:text-yellow-700 font-medium">
                Ver lista <i class="fas fa-arrow-right ml-1 text-xs"></i>
            </a>
        <?php endif; ?>
    </div>
    
    <!-- Stock Cero -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-red-100 rounded-lg">
                <i class="fas fa-times-circle text-red-600 text-xl"></i>
            </div>
            <span class="text-xs font-medium px-2 py-1 bg-red-50 text-red-600 rounded-full">Crítico</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-800"><?php echo number_format($stock_cero); ?></h3>
        <p class="text-sm text-gray-500 mt-1">Stock Cero</p>
        <?php if ($stock_cero > 0): ?>
            <a href="/sistemasanjose/dashboard/inventario/stock_bajo.php?tipo=agotado" 
               class="mt-4 inline-flex items-center text-sm text-red-600 hover:text-red-700 font-medium">
                Revisar urgentes <i class="fas fa-arrow-right ml-1 text-xs"></i>
            </a>
        <?php endif; ?>
    </div>
    
    <!-- Valor del Inventario -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-green-100 rounded-lg">
                <i class="fas fa-dollar-sign text-green-600 text-xl"></i>
            </div>
            <span class="text-xs font-medium px-2 py-1 bg-green-50 text-green-600 rounded-full">Capital</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-800">$<?php echo number_format($total_valor, 2); ?></h3>
        <p class="text-sm text-gray-500 mt-1">Valor del Inventario</p>
        <div class="mt-4 pt-4 border-t border-gray-100">
            <span class="text-xs text-gray-500">Costo de compra</span>
        </div>
    </div>
</div>

<!-- Grid principal (2 columnas) -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Productos con Stock Bajo -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-exclamation-circle text-yellow-500"></i>
                Productos con Stock Bajo
            </h3>
            <a href="/sistemasanjose/dashboard/inventario/stock_bajo.php" 
               class="text-sm text-primary hover:text-primary-dark flex items-center gap-1">
                Ver todos <i class="fas fa-arrow-right text-xs"></i>
            </a>
        </div>
        <div class="p-6">
            <?php
            $bajo_stock = $conn->query("
                SELECT * FROM productos 
                WHERE stock_actual <= stock_minimo AND activo = 1 
                ORDER BY stock_actual ASC 
                LIMIT 5
            ");
            ?>
            
            <?php if ($bajo_stock->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">
                                <th class="pb-3">Producto</th>
                                <th class="pb-3 text-center">Stock</th>
                                <th class="pb-3 text-center">Mínimo</th>
                                <th class="pb-3">Estado</th>
                                <th class="pb-3">Acción</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php while($p = $bajo_stock->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="py-3">
                                    <div>
                                        <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($p['nombre']); ?></p>
                                        <p class="text-xs text-gray-500 mt-0.5"><?php echo $p['codigo_barras'] ?: 'Sin código'; ?></p>
                                    </div>
                                </td>
                                <td class="py-3 text-center">
                                    <span class="text-sm font-bold <?php echo $p['stock_actual'] == 0 ? 'text-red-600' : 'text-yellow-600'; ?>">
                                        <?php echo $p['stock_actual']; ?>
                                    </span>
                                </td>
                                <td class="py-3 text-center text-sm text-gray-600"><?php echo $p['stock_minimo']; ?></td>
                                <td class="py-3">
                                    <?php if ($p['stock_actual'] == 0): ?>
                                        <span class="px-2 py-1 text-xs font-semibold bg-red-100 text-red-600 rounded-full">Agotado</span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 text-xs font-semibold bg-yellow-100 text-yellow-600 rounded-full">Stock Bajo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3">
                                    <a href="/sistemasanjose/dashboard/productos/ajustar_stock.php?id=<?php echo $p['id']; ?>" 
                                       class="p-2 text-gray-400 hover:text-primary transition-colors"
                                       title="Ajustar stock">
                                        <i class="fas fa-cubes"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-check-circle text-green-500 text-3xl"></i>
                    </div>
                    <p class="text-gray-600 font-medium">¡Todo bien!</p>
                    <p class="text-sm text-gray-500 mt-1">No hay productos con stock bajo</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Últimos Movimientos -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-history text-primary"></i>
                Últimos Movimientos
            </h3>
            <a href="/sistemasanjose/dashboard/inventario/movimientos.php" 
               class="text-sm text-primary hover:text-primary-dark flex items-center gap-1">
                Ver todos <i class="fas fa-arrow-right text-xs"></i>
            </a>
        </div>
        <div class="p-6">
            <?php if ($movimientos->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">
                                <th class="pb-3">Fecha</th>
                                <th class="pb-3">Producto</th>
                                <th class="pb-3">Tipo</th>
                                <th class="pb-3 text-center">Cant.</th>
                                <th class="pb-3 text-center">Stock</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php while($m = $movimientos->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="py-3 text-sm text-gray-600">
                                    <?php echo date('d/m H:i', strtotime($m['fecha_movimiento'])); ?>
                                </td>
                                <td class="py-3">
                                    <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($m['producto']); ?></p>
                                    <p class="text-xs text-gray-500 mt-0.5"><?php echo $m['username'] ?: 'Sistema'; ?></p>
                                </td>
                                <td class="py-3">
                                    <?php
                                    $tipo_class = '';
                                    $tipo_text = '';
                                    switch($m['tipo']) {
                                        case 'entrada':
                                            $tipo_class = 'bg-green-100 text-green-600';
                                            $tipo_text = 'Entrada';
                                            break;
                                        case 'salida':
                                            $tipo_class = 'bg-red-100 text-red-600';
                                            $tipo_text = 'Salida';
                                            break;
                                        default:
                                            $tipo_class = 'bg-yellow-100 text-yellow-600';
                                            $tipo_text = 'Ajuste';
                                    }
                                    ?>
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $tipo_class; ?>">
                                        <?php echo $tipo_text; ?>
                                    </span>
                                </td>
                                <td class="py-3 text-center text-sm font-bold <?php echo $m['tipo'] == 'entrada' ? 'text-green-600' : 'text-red-600'; ?>">
                                    <?php echo $m['cantidad']; ?>
                                </td>
                                <td class="py-3 text-center">
                                    <span class="text-sm text-gray-600">
                                        <?php echo $m['stock_anterior']; ?> → <?php echo $m['stock_nuevo']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-history text-gray-400 text-3xl"></i>
                    </div>
                    <p class="text-gray-500">No hay movimientos registrados</p>
                    <p class="text-xs text-gray-400 mt-1">Realiza entradas o salidas para ver el historial</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Acciones rápidas de inventario -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <a href="/sistemasanjose/dashboard/productos/nuevo.php" 
       class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
        <div class="p-3 bg-blue-100 rounded-lg group-hover:bg-blue-500 transition-colors">
            <i class="fas fa-box text-blue-600 group-hover:text-white text-xl"></i>
        </div>
        <div>
            <h4 class="font-semibold text-gray-800">Nuevo Producto</h4>
            <p class="text-xs text-gray-500 mt-1">Agregar al inventario</p>
        </div>
    </a>
    
    <a href="/sistemasanjose/dashboard/productos/entrada_rapida.php" 
       class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
        <div class="p-3 bg-green-100 rounded-lg group-hover:bg-green-500 transition-colors">
            <i class="fas fa-barcode text-green-600 group-hover:text-white text-xl"></i>
        </div>
        <div>
            <h4 class="font-semibold text-gray-800">Entrada Rápida</h4>
            <p class="text-xs text-gray-500 mt-1">Escanear y agregar stock</p>
        </div>
    </a>
    
    <a href="/sistemasanjose/dashboard/inventario/stock_bajo.php" 
       class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
        <div class="p-3 bg-yellow-100 rounded-lg group-hover:bg-yellow-500 transition-colors">
            <i class="fas fa-exclamation-triangle text-yellow-600 group-hover:text-white text-xl"></i>
        </div>
        <div>
            <h4 class="font-semibold text-gray-800">Stock Bajo</h4>
            <p class="text-xs text-gray-500 mt-1">Revisar productos críticos</p>
        </div>
    </a>
</div>

<style>
/* Animaciones suaves */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.grid-cols-1 > div {
    animation: fadeInUp 0.5s ease-out;
    animation-fill-mode: both;
}

.grid-cols-1 > div:nth-child(1) { animation-delay: 0.1s; }
.grid-cols-1 > div:nth-child(2) { animation-delay: 0.2s; }
.grid-cols-1 > div:nth-child(3) { animation-delay: 0.3s; }
.grid-cols-1 > div:nth-child(4) { animation-delay: 0.4s; }
</style>

<?php include '../footer.php'; ?>