<?php
// file: /dashboard/reportes/index.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

// Obtener fechas
$hoy = date('Y-m-d');
$inicio_semana = date('Y-m-d', strtotime('monday this week'));
$inicio_mes = date('Y-m-01');

// Ventas de hoy
$ventas_hoy = $conn->query("
    SELECT 
        COUNT(*) as total_ventas,
        COALESCE(SUM(total), 0) as total_ingresos,
        COALESCE(SUM(CASE WHEN metodo_pago = 'efectivo' THEN total ELSE 0 END), 0) as efectivo,
        COALESCE(SUM(CASE WHEN metodo_pago = 'tarjeta' THEN total ELSE 0 END), 0) as tarjeta,
        COALESCE(SUM(CASE WHEN metodo_pago = 'transferencia' THEN total ELSE 0 END), 0) as transferencia
    FROM ventas 
    WHERE DATE(fecha_venta) = '$hoy'
")->fetch_assoc();

// Ventas de la semana
$ventas_semana = $conn->query("
    SELECT 
        COUNT(*) as total_ventas,
        COALESCE(SUM(total), 0) as total_ingresos
    FROM ventas 
    WHERE DATE(fecha_venta) BETWEEN '$inicio_semana' AND '$hoy'
")->fetch_assoc();

// Ventas del mes
$ventas_mes = $conn->query("
    SELECT 
        COUNT(*) as total_ventas,
        COALESCE(SUM(total), 0) as total_ingresos
    FROM ventas 
    WHERE DATE(fecha_venta) BETWEEN '$inicio_mes' AND '$hoy'
")->fetch_assoc();

// Productos más vendidos
$productos_top = $conn->query("
    SELECT 
        p.nombre,
        p.imagen_url,
        SUM(dv.cantidad) as total_vendido,
        SUM(dv.subtotal) as total_ingresos
    FROM detalle_ventas dv
    JOIN productos p ON dv.id_producto = p.id
    JOIN ventas v ON dv.id_venta = v.id
    WHERE DATE(v.fecha_venta) BETWEEN '$inicio_mes' AND '$hoy'
    GROUP BY dv.id_producto
    ORDER BY total_vendido DESC
    LIMIT 5
");

// Ventas por día (para gráfico)
$ventas_por_dia = $conn->query("
    SELECT 
        DATE(fecha_venta) as fecha,
        COUNT(*) as cantidad,
        SUM(total) as total
    FROM ventas 
    WHERE DATE(fecha_venta) BETWEEN DATE_SUB('$hoy', INTERVAL 7 DAY) AND '$hoy'
    GROUP BY DATE(fecha_venta)
    ORDER BY fecha
");

// Preparar datos para el gráfico
$fechas = [];
$totales = [];
while($row = $ventas_por_dia->fetch_assoc()) {
    $fechas[] = "'" . date('d/m', strtotime($row['fecha'])) . "'";
    $totales[] = $row['total'];
}

// Verificar si hay corte abierto
$corte_abierto = $conn->query("
    SELECT * FROM cortes_caja 
    WHERE id_usuario = {$_SESSION['user_id']} 
    AND fecha_cierre IS NULL
")->fetch_assoc();

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-chart-line text-primary"></i>
            Reportes y Estadísticas
        </h1>
        <p class="text-gray-500 mt-1">Visualiza el rendimiento de tu negocio</p>
    </div>
    <div class="flex gap-3">
        <?php if ($corte_abierto): ?>
            <a href="/sistemasanjose/dashboard/reportes/corte_caja.php?action=cerrar" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition-all shadow-sm hover:shadow-md">
                <i class="fas fa-cash-register"></i>
                <span>Cerrar Corte de Caja</span>
            </a>
        <?php else: ?>
            <a href="/sistemasanjose/dashboard/reportes/corte_caja.php?action=abrir" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-all shadow-sm hover:shadow-md">
                <i class="fas fa-cash-register"></i>
                <span>Abrir Corte de Caja</span>
            </a>
        <?php endif; ?>
        <a href="/sistemasanjose/dashboard/reportes/historial_cortes.php" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-purple-500 text-white rounded-lg hover:bg-purple-600 transition-all shadow-sm hover:shadow-md">
            <i class="fas fa-history"></i>
            <span>Historial de Cortes</span>
        </a>
    </div>
</div>

<!-- Resumen de ventas -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <!-- Ventas de Hoy -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center gap-4">
            <div class="p-4 bg-blue-100 rounded-xl">
                <i class="fas fa-calendar-day text-blue-600 text-2xl"></i>
            </div>
            <div class="flex-1">
                <p class="text-sm text-gray-500 mb-1">Ventas de Hoy</p>
                <p class="text-2xl font-bold text-gray-800">$<?php echo number_format($ventas_hoy['total_ingresos'], 2); ?></p>
                <p class="text-sm text-gray-500"><?php echo $ventas_hoy['total_ventas']; ?> ventas</p>
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-gray-100 grid grid-cols-3 gap-2 text-xs">
            <div class="text-center">
                <span class="block text-gray-500">Efectivo</span>
                <span class="font-semibold text-gray-800">$<?php echo number_format($ventas_hoy['efectivo'], 0); ?></span>
            </div>
            <div class="text-center">
                <span class="block text-gray-500">Tarjeta</span>
                <span class="font-semibold text-gray-800">$<?php echo number_format($ventas_hoy['tarjeta'], 0); ?></span>
            </div>
            <div class="text-center">
                <span class="block text-gray-500">Transfer</span>
                <span class="font-semibold text-gray-800">$<?php echo number_format($ventas_hoy['transferencia'], 0); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Ventas de la Semana -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center gap-4">
            <div class="p-4 bg-green-100 rounded-xl">
                <i class="fas fa-calendar-week text-green-600 text-2xl"></i>
            </div>
            <div class="flex-1">
                <p class="text-sm text-gray-500 mb-1">Esta Semana</p>
                <p class="text-2xl font-bold text-gray-800">$<?php echo number_format($ventas_semana['total_ingresos'], 2); ?></p>
                <p class="text-sm text-gray-500"><?php echo $ventas_semana['total_ventas']; ?> ventas</p>
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-gray-100">
            <p class="text-xs text-gray-500">
                Desde <?php echo date('d/m', strtotime($inicio_semana)); ?> al <?php echo date('d/m', strtotime($hoy)); ?>
            </p>
        </div>
    </div>
    
    <!-- Ventas del Mes -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center gap-4">
            <div class="p-4 bg-yellow-100 rounded-xl">
                <i class="fas fa-calendar-alt text-yellow-600 text-2xl"></i>
            </div>
            <div class="flex-1">
                <p class="text-sm text-gray-500 mb-1">Este Mes</p>
                <p class="text-2xl font-bold text-gray-800">$<?php echo number_format($ventas_mes['total_ingresos'], 2); ?></p>
                <p class="text-sm text-gray-500"><?php echo $ventas_mes['total_ventas']; ?> ventas</p>
            </div>
        </div>
        <div class="mt-4 pt-4 border-t border-gray-100">
            <p class="text-xs text-gray-500"><?php echo date('F Y'); ?></p>
        </div>
    </div>
</div>

<!-- Gráfico de ventas -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
        <h3 class="font-semibold text-gray-800 flex items-center gap-2">
            <i class="fas fa-chart-line text-primary"></i>
            Ventas de los Últimos 7 Días
        </h3>
        <a href="/sistemasanjose/dashboard/reportes/ventas.php" 
           class="text-sm text-primary hover:text-primary-dark flex items-center gap-1">
            Ver detalle <i class="fas fa-arrow-right text-xs"></i>
        </a>
    </div>
    <div class="p-6">
        <canvas id="ventasChart" style="height: 300px;"></canvas>
    </div>
</div>

<!-- Dos columnas -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Productos más vendidos -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-crown text-yellow-500"></i>
                Productos Más Vendidos
            </h3>
            <a href="/sistemasanjose/dashboard/reportes/productos_mas_vendidos.php" 
               class="text-sm text-primary hover:text-primary-dark flex items-center gap-1">
                Ver todos <i class="fas fa-arrow-right text-xs"></i>
            </a>
        </div>
        <div class="p-6">
            <?php if ($productos_top->num_rows > 0): ?>
                <div class="space-y-4">
                    <?php while($prod = $productos_top->fetch_assoc()): ?>
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                            <img src="<?php echo $prod['imagen_url'] ?: '/sistemasanjose/assets/images/no-image.png'; ?>" 
                                 alt="<?php echo htmlspecialchars($prod['nombre']); ?>"
                                 class="w-full h-full object-cover">
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-800 truncate"><?php echo htmlspecialchars($prod['nombre']); ?></p>
                            <div class="flex gap-4 text-xs text-gray-500 mt-1">
                                <span><i class="fas fa-shopping-cart mr-1"></i> <?php echo $prod['total_vendido']; ?> vendidos</span>
                                <span><i class="fas fa-dollar-sign mr-1"></i> $<?php echo number_format($prod['total_ingresos'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-shopping-cart text-gray-400 text-3xl"></i>
                    </div>
                    <p class="text-gray-500">No hay ventas en este período</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Últimos cortes de caja -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-cash-register text-green-500"></i>
                Últimos Cortes de Caja
            </h3>
            <a href="/sistemasanjose/dashboard/reportes/historial_cortes.php" 
               class="text-sm text-primary hover:text-primary-dark flex items-center gap-1">
                Ver todos <i class="fas fa-arrow-right text-xs"></i>
            </a>
        </div>
        <div class="p-6">
            <?php
            $ultimos_cortes = $conn->query("
                SELECT c.*, u.username 
                FROM cortes_caja c
                JOIN usuarios u ON c.id_usuario = u.id
                WHERE c.fecha_cierre IS NOT NULL
                ORDER BY c.fecha_cierre DESC
                LIMIT 5
            ");
            ?>
            
            <?php if ($ultimos_cortes->num_rows > 0): ?>
                <div class="space-y-4">
                    <?php while($corte = $ultimos_cortes->fetch_assoc()): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                        <div>
                            <p class="font-medium text-gray-800"><?php echo date('d/m/Y H:i', strtotime($corte['fecha_cierre'])); ?></p>
                            <p class="text-xs text-gray-500 mt-1"><?php echo $corte['username']; ?></p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-green-600">$<?php echo number_format($corte['monto_final'], 2); ?></p>
                            <p class="text-xs text-gray-500"><?php echo $corte['ventas_totales']; ?> ventas</p>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-cash-register text-gray-400 text-3xl"></i>
                    </div>
                    <p class="text-gray-500">No hay cortes registrados</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Accesos rápidos -->
<div class="mt-8">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">Reportes Detallados</h3>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <a href="/sistemasanjose/dashboard/reportes/ventas.php?periodo=hoy" 
           class="flex flex-col items-center p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
            <div class="p-3 bg-blue-100 rounded-lg group-hover:bg-blue-500 transition-colors mb-3">
                <i class="fas fa-calendar-day text-blue-600 group-hover:text-white"></i>
            </div>
            <span class="text-sm font-medium text-gray-700 text-center">Ventas de Hoy</span>
        </a>
        
        <a href="/sistemasanjose/dashboard/reportes/ventas.php?periodo=semana" 
           class="flex flex-col items-center p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
            <div class="p-3 bg-green-100 rounded-lg group-hover:bg-green-500 transition-colors mb-3">
                <i class="fas fa-calendar-week text-green-600 group-hover:text-white"></i>
            </div>
            <span class="text-sm font-medium text-gray-700 text-center">Ventas de la Semana</span>
        </a>
        
        <a href="/sistemasanjose/dashboard/reportes/ventas.php?periodo=mes" 
           class="flex flex-col items-center p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
            <div class="p-3 bg-yellow-100 rounded-lg group-hover:bg-yellow-500 transition-colors mb-3">
                <i class="fas fa-calendar-alt text-yellow-600 group-hover:text-white"></i>
            </div>
            <span class="text-sm font-medium text-gray-700 text-center">Ventas del Mes</span>
        </a>
        
        <a href="/sistemasanjose/dashboard/reportes/productos_mas_vendidos.php" 
           class="flex flex-col items-center p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
            <div class="p-3 bg-purple-100 rounded-lg group-hover:bg-purple-500 transition-colors mb-3">
                <i class="fas fa-chart-bar text-purple-600 group-hover:text-white"></i>
            </div>
            <span class="text-sm font-medium text-gray-700 text-center">Más Vendidos</span>
        </a>
        
        <a href="/sistemasanjose/dashboard/inventario/stock_bajo.php" 
           class="flex flex-col items-center p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
            <div class="p-3 bg-red-100 rounded-lg group-hover:bg-red-500 transition-colors mb-3">
                <i class="fas fa-exclamation-triangle text-red-600 group-hover:text-white"></i>
            </div>
            <span class="text-sm font-medium text-gray-700 text-center">Stock Bajo</span>
        </a>
        
        <a href="/sistemasanjose/dashboard/reportes/exportar.php" 
           class="flex flex-col items-center p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
            <div class="p-3 bg-gray-100 rounded-lg group-hover:bg-gray-500 transition-colors mb-3">
                <i class="fas fa-file-export text-gray-600 group-hover:text-white"></i>
            </div>
            <span class="text-sm font-medium text-gray-700 text-center">Exportar</span>
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const fechas = [<?php echo implode(',', $fechas); ?>];
    const ventas = [<?php echo implode(',', $totales); ?>];
    
    const ctx = document.getElementById('ventasChart').getContext('2d');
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
/* Clases personalizadas */
.bg-primary { background-color: #2563eb; }
.text-primary { color: #2563eb; }

/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.grid-cols-1 > div {
    animation: fadeIn 0.3s ease-out;
}
</style>

<?php include '../footer.php'; ?>