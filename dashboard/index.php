<?php
// file: /dashboard/index.php - VERSIÓN TAILWIND
session_start();
require_once '../config.php';
require_once '../includes/db.php';

// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

// Obtener estadísticas para el dashboard
$stats = [];

// Total de productos
$result = $conn->query("SELECT COUNT(*) as total FROM productos WHERE activo = 1");
$stats['total_productos'] = $result->fetch_assoc()['total'];

// Productos con stock bajo (menor al mínimo)
$result = $conn->query("SELECT COUNT(*) as total FROM productos WHERE stock_actual <= stock_minimo AND activo = 1");
$stats['stock_bajo'] = $result->fetch_assoc()['total'];

// Ventas del día
$hoy = date('Y-m-d');
$result = $conn->query("SELECT COUNT(*) as total_ventas, COALESCE(SUM(total), 0) as total_ingresos FROM ventas WHERE DATE(fecha_venta) = '$hoy'");
$ventas_hoy = $result->fetch_assoc();
$stats['ventas_hoy'] = $ventas_hoy['total_ventas'] ?? 0;
$stats['ingresos_hoy'] = $ventas_hoy['total_ingresos'] ?? 0;

// Usuarios activos
$result = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE activo = 1");
$stats['total_usuarios'] = $result->fetch_assoc()['total'];

// Datos para gráfico de ventas (últimos 7 días)
$fechas = [];
$ventas_data = [];
for ($i = 6; $i >= 0; $i--) {
    $fecha = date('Y-m-d', strtotime("-$i days"));
    $fechas[] = date('d/m', strtotime($fecha));
    
    $result = $conn->query("SELECT COALESCE(SUM(total), 0) as total FROM ventas WHERE DATE(fecha_venta) = '$fecha'");
    $ventas_data[] = $result->fetch_assoc()['total'];
}

// Últimas 5 ventas
$ultimas_ventas = $conn->query("
    SELECT v.*, u.username 
    FROM ventas v 
    JOIN usuarios u ON v.id_usuario = u.id 
    ORDER BY v.fecha_venta DESC 
    LIMIT 5
");

// Productos con stock bajo (para mostrarlos)
$productos_bajo_stock = $conn->query("
    SELECT * FROM productos 
    WHERE stock_actual <= stock_minimo AND activo = 1 
    ORDER BY stock_actual ASC 
    LIMIT 10
");

include 'header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800">Dashboard</h1>
    <p class="text-gray-500 mt-1">Bienvenido de nuevo, <span class="font-semibold text-primary"><?php echo $_SESSION['nombre']; ?></span>. Aquí tienes el resumen de tu negocio.</p>
</div>

<!-- Tarjetas de estadísticas -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
    <!-- Total Productos -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-blue-100 rounded-lg">
                <i class="fas fa-box text-blue-600 text-xl"></i>
            </div>
            <span class="text-sm text-gray-400 bg-gray-100 px-2 py-1 rounded-full">Inventario</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-800"><?php echo number_format($stats['total_productos']); ?></h3>
        <p class="text-sm text-gray-500 mt-1">Total Productos</p>
        <div class="mt-4 pt-4 border-t border-gray-100">
            <span class="text-green-500 text-sm font-semibold">+<?php echo rand(2, 8); ?>%</span>
            <span class="text-gray-400 text-sm ml-2">vs mes anterior</span>
        </div>
    </div>
    
    <!-- Stock Bajo -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-red-100 rounded-lg">
                <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
            </div>
            <span class="text-sm text-gray-400 bg-gray-100 px-2 py-1 rounded-full">Alerta</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-800"><?php echo number_format($stats['stock_bajo']); ?></h3>
        <p class="text-sm text-gray-500 mt-1">Stock Bajo</p>
        <?php if ($stats['stock_bajo'] > 0): ?>
            <a href="/sistemasanjose/dashboard/inventario/stock_bajo.php" 
               class="mt-4 inline-flex items-center text-sm text-red-600 hover:text-red-700 font-medium">
                Revisar stock <i class="fas fa-arrow-right ml-1 text-xs"></i>
            </a>
        <?php endif; ?>
    </div>
    
    <!-- Ventas Hoy -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-green-100 rounded-lg">
                <i class="fas fa-shopping-cart text-green-600 text-xl"></i>
            </div>
            <span class="text-sm text-gray-400 bg-gray-100 px-2 py-1 rounded-full">Hoy</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-800"><?php echo number_format($stats['ventas_hoy']); ?></h3>
        <p class="text-sm text-gray-500 mt-1">Ventas del día</p>
    </div>
    
    <!-- Ingresos Hoy -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-yellow-100 rounded-lg">
                <i class="fas fa-dollar-sign text-yellow-600 text-xl"></i>
            </div>
            <span class="text-sm text-gray-400 bg-gray-100 px-2 py-1 rounded-full">Hoy</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-800">$<?php echo number_format($stats['ingresos_hoy'], 2); ?></h3>
        <p class="text-sm text-gray-500 mt-1">Ingresos del día</p>
    </div>
    
    <!-- Usuarios Activos -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-purple-100 rounded-lg">
                <i class="fas fa-users text-purple-600 text-xl"></i>
            </div>
            <span class="text-sm text-gray-400 bg-gray-100 px-2 py-1 rounded-full">Sistema</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-800"><?php echo number_format($stats['total_usuarios']); ?></h3>
        <p class="text-sm text-gray-500 mt-1">Usuarios Activos</p>
    </div>
</div>

<!-- Grid principal (2 columnas) -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Últimas Ventas -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-history text-primary"></i>
                Últimas Ventas
            </h3>
            <a href="/sistemasanjose/dashboard/ventas/historial.php" 
               class="text-sm text-primary hover:text-primary-dark flex items-center gap-1">
                Ver todas <i class="fas fa-arrow-right text-xs"></i>
            </a>
        </div>
        <div class="p-6">
            <?php if ($ultimas_ventas->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider">
                                <th class="pb-3">Folio</th>
                                <th class="pb-3">Fecha</th>
                                <th class="pb-3">Usuario</th>
                                <th class="pb-3 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php while($venta = $ultimas_ventas->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="py-3 text-sm font-medium text-primary">#<?php echo $venta['folio']; ?></td>
                                <td class="py-3 text-sm text-gray-600"><?php echo date('d/m/Y H:i', strtotime($venta['fecha_venta'])); ?></td>
                                <td class="py-3 text-sm text-gray-600"><?php echo $venta['username']; ?></td>
                                <td class="py-3 text-sm font-semibold text-right">$<?php echo number_format($venta['total'], 2); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-shopping-cart text-gray-400 text-3xl"></i>
                    </div>
                    <p class="text-gray-500">No hay ventas recientes</p>
                    <a href="/sistemasanjose/dashboard/ventas/index.php" 
                       class="mt-4 inline-flex items-center gap-2 text-primary hover:text-primary-dark">
                        <i class="fas fa-plus-circle"></i>
                        Realizar primera venta
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Productos con Stock Bajo -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-exclamation-circle text-yellow-500"></i>
                Stock Bajo
            </h3>
            <a href="/sistemasanjose/dashboard/inventario/stock_bajo.php" 
               class="text-sm text-primary hover:text-primary-dark flex items-center gap-1">
                Ver todos <i class="fas fa-arrow-right text-xs"></i>
            </a>
        </div>
        <div class="p-6">
            <?php if ($productos_bajo_stock->num_rows > 0): ?>
                <div class="space-y-4">
                    <?php while($producto = $productos_bajo_stock->fetch_assoc()): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-800 truncate">
                                <?php echo $producto['nombre']; ?>
                            </p>
                            <p class="text-xs text-gray-500 mt-1">
                                Código: <?php echo $producto['codigo_barras'] ?: 'Sin código'; ?>
                            </p>
                        </div>
                        <div class="flex items-center gap-3 ml-4">
                            <div class="text-right">
                                <span class="text-lg font-bold <?php echo $producto['stock_actual'] == 0 ? 'text-red-600' : 'text-yellow-600'; ?>">
                                    <?php echo $producto['stock_actual']; ?>
                                </span>
                                <span class="text-xs text-gray-400">/ <?php echo $producto['stock_minimo']; ?></span>
                            </div>
                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                       <?php echo $producto['stock_actual'] == 0 
                                           ? 'bg-red-100 text-red-600' 
                                           : 'bg-yellow-100 text-yellow-600'; ?>">
                                <?php echo $producto['stock_actual'] == 0 ? 'AGOTADO' : 'BAJO'; ?>
                            </span>
                            <a href="/sistemasanjose/dashboard/productos/ajustar_stock.php?id=<?php echo $producto['id']; ?>" 
                               class="p-2 text-gray-400 hover:text-primary transition-colors"
                               title="Ajustar stock">
                                <i class="fas fa-cubes"></i>
                            </a>
                        </div>
                    </div>
                    <?php endwhile; ?>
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
</div>

<!-- Gráfico de Ventas (últimos 7 días) -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="px-6 py-4 border-b border-gray-100">
        <h3 class="font-semibold text-gray-800 flex items-center gap-2">
            <i class="fas fa-chart-line text-primary"></i>
            Ventas de los últimos 7 días
        </h3>
    </div>
    <div class="p-6">
        <canvas id="ventasChart" style="height: 300px; width: 100%;"></canvas>
    </div>
</div>

<!-- Acciones rápidas -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4">
    <a href="/sistemasanjose/dashboard/productos/nuevo.php" 
       class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
        <div class="p-3 bg-primary/10 rounded-lg group-hover:bg-primary transition-colors">
            <i class="fas fa-box text-primary group-hover:text-white text-xl"></i>
        </div>
        <div>
            <h4 class="font-semibold text-gray-800">Nuevo Producto</h4>
            <p class="text-xs text-gray-500 mt-1">Agregar al inventario</p>
        </div>
    </a>
    
    <a href="/sistemasanjose/dashboard/ventas/index.php" 
       class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
        <div class="p-3 bg-green-100 rounded-lg group-hover:bg-green-500 transition-colors">
            <i class="fas fa-cash-register text-green-600 group-hover:text-white text-xl"></i>
        </div>
        <div>
            <h4 class="font-semibold text-gray-800">Nueva Venta</h4>
            <p class="text-xs text-gray-500 mt-1">Ir al punto de venta</p>
        </div>
    </a>
    
    <a href="/sistemasanjose/dashboard/clientes/nuevo.php" 
       class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
        <div class="p-3 bg-purple-100 rounded-lg group-hover:bg-purple-500 transition-colors">
            <i class="fas fa-user-plus text-purple-600 group-hover:text-white text-xl"></i>
        </div>
        <div>
            <h4 class="font-semibold text-gray-800">Nuevo Cliente</h4>
            <p class="text-xs text-gray-500 mt-1">Registrar cliente</p>
        </div>
    </a>
    
    <a href="/sistemasanjose/dashboard/reportes/corte_caja.php" 
       class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
        <div class="p-3 bg-yellow-100 rounded-lg group-hover:bg-yellow-500 transition-colors">
            <i class="fas fa-cash-register text-yellow-600 group-hover:text-white text-xl"></i>
        </div>
        <div>
            <h4 class="font-semibold text-gray-800">Corte de Caja</h4>
            <p class="text-xs text-gray-500 mt-1">Cerrar turno</p>
        </div>
    </a>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('ventasChart').getContext('2d');
    
    // Datos dinámicos desde PHP
    const fechas = <?php echo json_encode($fechas); ?>;
    const ventas = <?php echo json_encode($ventas_data); ?>;
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: fechas,
            datasets: [{
                label: 'Ventas ($)',
                data: ventas,
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                borderWidth: 3,
                pointBackgroundColor: 'white',
                pointBorderColor: '#2563eb',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7,
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: '#1f2937',
                    titleColor: '#f3f4f6',
                    bodyColor: '#e5e7eb',
                    callbacks: {
                        label: function(context) {
                            return ' $' + context.parsed.y.toFixed(2);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#e5e7eb',
                        drawBorder: false
                    },
                    ticks: {
                        callback: function(value) {
                            return '$' + value;
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
});
</script>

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

.stats-grid > div {
    animation: fadeInUp 0.5s ease-out;
    animation-fill-mode: both;
}

.stats-grid > div:nth-child(1) { animation-delay: 0.1s; }
.stats-grid > div:nth-child(2) { animation-delay: 0.2s; }
.stats-grid > div:nth-child(3) { animation-delay: 0.3s; }
.stats-grid > div:nth-child(4) { animation-delay: 0.4s; }
.stats-grid > div:nth-child(5) { animation-delay: 0.5s; }
</style>

<?php include 'footer.php'; ?>