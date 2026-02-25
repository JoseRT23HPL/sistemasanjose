<?php
// file: /dashboard/ventas/historial.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

// Filtros
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');
$buscar = $_GET['buscar'] ?? '';

// Construir query
$where = ["DATE(v.fecha_venta) BETWEEN '$fecha_inicio' AND '$fecha_fin'"];

if (!empty($buscar)) {
    $buscar = $conn->real_escape_string($buscar);
    $where[] = "(v.folio LIKE '%$buscar%' OR u.username LIKE '%$buscar%' OR u.nombre_completo LIKE '%$buscar%')";
}

$where_clause = implode(" AND ", $where);

// Obtener ventas
$ventas = $conn->query("
    SELECT v.*, u.username, u.nombre_completo,
           (SELECT COUNT(*) FROM detalle_ventas WHERE id_venta = v.id) as total_productos
    FROM ventas v
    JOIN usuarios u ON v.id_usuario = u.id
    WHERE $where_clause
    ORDER BY v.fecha_venta DESC
");

// Calcular totales
$totales = $conn->query("
    SELECT 
        COUNT(*) as total_ventas,
        COALESCE(SUM(total), 0) as total_ingresos,
        COALESCE(AVG(total), 0) as promedio
    FROM ventas v
    WHERE $where_clause
")->fetch_assoc();

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-history text-primary"></i>
            Historial de Ventas
        </h1>
        <p class="text-gray-500 mt-1">Consulta todas las ventas realizadas</p>
    </div>
    <a href="/sistemasanjose/dashboard/ventas/index.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md">
        <i class="fas fa-plus"></i>
        <span>Nueva Venta</span>
    </a>
</div>

<!-- Filtros -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-8">
    <form method="GET" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Fecha inicio -->
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Fecha inicio</label>
                <input type="date" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>"
                       class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            </div>
            
            <!-- Fecha fin -->
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Fecha fin</label>
                <input type="date" name="fecha_fin" value="<?php echo $fecha_fin; ?>"
                       class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            </div>
            
            <!-- Buscar -->
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Buscar</label>
                <input type="text" name="buscar" value="<?php echo htmlspecialchars($buscar); ?>"
                       placeholder="Folio o cajero..."
                       class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            </div>
            
            <!-- Botones -->
            <div class="flex gap-2 items-end">
                <button type="submit" 
                        class="flex-1 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-search"></i>
                    <span>Filtrar</span>
                </button>
                
                <a href="/sistemasanjose/dashboard/ventas/historial.php" 
                   class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-times"></i>
                    <span>Limpiar</span>
                </a>
            </div>
        </div>
        
        <?php if (!empty($buscar)): ?>
            <p class="text-sm text-gray-500">
                <i class="fas fa-info-circle mr-1"></i>
                Buscando: <span class="font-semibold">"<?php echo htmlspecialchars($buscar); ?>"</span>
            </p>
        <?php endif; ?>
    </form>
</div>

<!-- Resumen de estadísticas -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
    <!-- Total ventas -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-blue-100 rounded-lg">
                <i class="fas fa-shopping-cart text-blue-600 text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 mb-1">Total de ventas</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo $totales['total_ventas']; ?></p>
            </div>
        </div>
    </div>
    
    <!-- Ingresos totales -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-green-100 rounded-lg">
                <i class="fas fa-dollar-sign text-green-600 text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 mb-1">Ingresos totales</p>
                <p class="text-3xl font-bold text-gray-800">$<?php echo number_format($totales['total_ingresos'], 2); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Ticket promedio -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-yellow-100 rounded-lg">
                <i class="fas fa-chart-line text-yellow-600 text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 mb-1">Ticket promedio</p>
                <p class="text-3xl font-bold text-gray-800">$<?php echo number_format($totales['promedio'], 2); ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Tabla de ventas -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Folio</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Fecha</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Cajero</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Productos</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Método</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Total</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if ($ventas->num_rows > 0): ?>
                    <?php while($v = $ventas->fetch_assoc()): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <span class="font-mono font-medium text-primary">#<?php echo $v['folio']; ?></span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <?php echo date('d/m/Y', strtotime($v['fecha_venta'])); ?>
                            <span class="text-xs text-gray-400 block"><?php echo date('H:i', strtotime($v['fecha_venta'])); ?></span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <?php echo htmlspecialchars($v['nombre_completo'] ?: $v['username']); ?>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-flex items-center px-3 py-1 bg-gray-100 rounded-full text-sm font-medium text-gray-700">
                                <?php echo $v['total_productos']; ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <?php
                            $metodo_class = '';
                            $metodo_text = '';
                            switch($v['metodo_pago']) {
                                case 'efectivo':
                                    $metodo_class = 'bg-green-100 text-green-600';
                                    $metodo_text = 'Efectivo';
                                    break;
                                case 'tarjeta':
                                    $metodo_class = 'bg-blue-100 text-blue-600';
                                    $metodo_text = 'Tarjeta';
                                    break;
                                case 'transferencia':
                                    $metodo_class = 'bg-purple-100 text-purple-600';
                                    $metodo_text = 'Transferencia';
                                    break;
                                default:
                                    $metodo_class = 'bg-gray-100 text-gray-600';
                                    $metodo_text = $v['metodo_pago'];
                            }
                            ?>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo $metodo_class; ?>">
                                <?php echo $metodo_text; ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right font-semibold text-green-600">
                            $<?php echo number_format($v['total'], 2); ?>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <a href="/sistemasanjose/dashboard/ventas/ticket.php?id=<?php echo $v['id']; ?>" 
                                   class="p-2 text-gray-400 hover:text-primary transition-colors"
                                   title="Ver ticket"
                                   target="_blank">
                                    <i class="fas fa-receipt"></i>
                                </a>
                                <a href="/sistemasanjose/dashboard/ventas/ver.php?id=<?php echo $v['id']; ?>" 
                                   class="p-2 text-gray-400 hover:text-primary transition-colors"
                                   title="Ver detalles">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-shopping-cart text-gray-400 text-3xl"></i>
                            </div>
                            <p class="text-gray-500 text-lg mb-2">No hay ventas en este período</p>
                            <p class="text-sm text-gray-400 mb-4">Prueba con otros filtros o realiza una nueva venta</p>
                            <a href="/sistemasanjose/dashboard/ventas/index.php" 
                               class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all">
                                <i class="fas fa-plus"></i>
                                <span>Nueva Venta</span>
                            </a>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Resumen de resultados -->
    <?php if ($ventas->num_rows > 0): ?>
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50">
            <p class="text-sm text-gray-600">
                <span class="font-semibold">Mostrando:</span> <?php echo $ventas->num_rows; ?> ventas
                <?php if ($fecha_inicio && $fecha_fin): ?>
                    del período <?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> al <?php echo date('d/m/Y', strtotime($fecha_fin)); ?>
                <?php endif; ?>
                <?php if (!empty($buscar)): ?>
                    con búsqueda "<?php echo htmlspecialchars($buscar); ?>"
                <?php endif; ?>
            </p>
        </div>
    <?php endif; ?>
</div>

<style>
/* Clases personalizadas */
.bg-primary { background-color: #2563eb; }
.bg-primary-dark { background-color: #1d4ed8; }
.text-primary { color: #2563eb; }

/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

tbody tr {
    animation: fadeIn 0.3s ease-out;
}
</style>

<?php include '../footer.php'; ?>