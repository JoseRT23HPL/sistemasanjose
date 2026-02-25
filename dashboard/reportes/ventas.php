<?php
// file: /dashboard/reportes/ventas.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

// Obtener parámetros de filtro
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');
$usuario = $_GET['usuario'] ?? '';
$metodo_pago = $_GET['metodo_pago'] ?? '';

// Construir condiciones WHERE
$where = ["DATE(v.fecha_venta) BETWEEN '$fecha_inicio' AND '$fecha_fin'"];

if (!empty($usuario)) {
    $where[] = "v.id_usuario = " . (int)$usuario;
}

if (!empty($metodo_pago)) {
    $where[] = "v.metodo_pago = '$metodo_pago'";
}

$where_clause = implode(" AND ", $where);

// Obtener resumen de ventas
$resumen = $conn->query("
    SELECT 
        COUNT(*) as total_ventas,
        COALESCE(SUM(total), 0) as total_ingresos,
        COALESCE(AVG(total), 0) as ticket_promedio,
        COALESCE(SUM(CASE WHEN metodo_pago = 'efectivo' THEN total ELSE 0 END), 0) as total_efectivo,
        COALESCE(SUM(CASE WHEN metodo_pago = 'tarjeta' THEN total ELSE 0 END), 0) as total_tarjeta,
        COALESCE(SUM(CASE WHEN metodo_pago = 'transferencia' THEN total ELSE 0 END), 0) as total_transferencia
    FROM ventas v
    WHERE $where_clause
")->fetch_assoc();

// Obtener ventas por día para el gráfico
$ventas_por_dia = $conn->query("
    SELECT 
        DATE(fecha_venta) as fecha,
        COUNT(*) as cantidad,
        SUM(total) as total
    FROM ventas v
    WHERE $where_clause
    GROUP BY DATE(fecha_venta)
    ORDER BY fecha
");

// Obtener ventas por usuario
$ventas_por_usuario = $conn->query("
    SELECT 
        u.username,
        u.nombre_completo,
        COUNT(*) as total_ventas,
        COALESCE(SUM(v.total), 0) as total_ingresos
    FROM ventas v
    JOIN usuarios u ON v.id_usuario = u.id
    WHERE $where_clause
    GROUP BY v.id_usuario
    ORDER BY total_ingresos DESC
");

// Obtener ventas por método de pago
$ventas_por_metodo = $conn->query("
    SELECT 
        metodo_pago,
        COUNT(*) as cantidad,
        COALESCE(SUM(total), 0) as total
    FROM ventas v
    WHERE $where_clause
    GROUP BY metodo_pago
");

// Obtener lista de usuarios para el filtro
$usuarios = $conn->query("SELECT id, username, nombre_completo FROM usuarios WHERE activo = 1 ORDER BY username");

// Obtener últimas ventas (detalle)
$ultimas_ventas = $conn->query("
    SELECT v.*, u.username 
    FROM ventas v
    JOIN usuarios u ON v.id_usuario = u.id
    WHERE $where_clause
    ORDER BY v.fecha_venta DESC
    LIMIT 20
");

// Preparar datos para el gráfico
$fechas = [];
$totales = [];
while($row = $ventas_por_dia->fetch_assoc()) {
    $fechas[] = "'" . date('d/m', strtotime($row['fecha'])) . "'";
    $totales[] = $row['total'];
}
$ventas_por_dia->data_seek(0); // Reiniciar puntero

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-chart-line text-primary"></i>
            Reporte de Ventas
        </h1>
        <p class="text-gray-500 mt-1">Analiza las ventas por período, usuario y método de pago</p>
    </div>
    <div class="flex gap-3">
        <a href="/sistemasanjose/dashboard/reportes/exportar.php?tipo=ventas&inicio=<?php echo $fecha_inicio; ?>&fin=<?php echo $fecha_fin; ?>" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-all shadow-sm hover:shadow-md">
            <i class="fas fa-file-excel"></i>
            <span>Exportar</span>
        </a>
        <a href="/sistemasanjose/dashboard/reportes/index.php" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
            <i class="fas fa-arrow-left"></i>
            <span>Volver</span>
        </a>
    </div>
</div>

<!-- Filtros -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-8">
    <form method="GET" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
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
            
            <!-- Usuario -->
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Usuario</label>
                <select name="usuario" 
                        class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    <option value="">Todos los usuarios</option>
                    <?php while($u = $usuarios->fetch_assoc()): ?>
                        <option value="<?php echo $u['id']; ?>" <?php echo $usuario == $u['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($u['nombre_completo'] ?: $u['username']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <!-- Método de pago -->
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Método de pago</label>
                <select name="metodo_pago" 
                        class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    <option value="">Todos</option>
                    <option value="efectivo" <?php echo $metodo_pago == 'efectivo' ? 'selected' : ''; ?>>💰 Efectivo</option>
                    <option value="tarjeta" <?php echo $metodo_pago == 'tarjeta' ? 'selected' : ''; ?>>💳 Tarjeta</option>
                    <option value="transferencia" <?php echo $metodo_pago == 'transferencia' ? 'selected' : ''; ?>>📱 Transferencia</option>
                </select>
            </div>
            
            <!-- Botones -->
            <div class="flex gap-2 items-end">
                <button type="submit" 
                        class="flex-1 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-search"></i>
                    <span>Filtrar</span>
                </button>
                
                <a href="/sistemasanjose/dashboard/reportes/ventas.php" 
                   class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-times"></i>
                    <span>Limpiar</span>
                </a>
            </div>
        </div>
    </form>
</div>

<!-- Resumen de ventas -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
    <!-- Total Ventas -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-blue-100 rounded-lg">
                <i class="fas fa-shopping-cart text-blue-600 text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 mb-1">Total Ventas</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo number_format($resumen['total_ventas']); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Ingresos Totales -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-green-100 rounded-lg">
                <i class="fas fa-dollar-sign text-green-600 text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 mb-1">Ingresos Totales</p>
                <p class="text-3xl font-bold text-gray-800">$<?php echo number_format($resumen['total_ingresos'], 2); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Ticket Promedio -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-yellow-100 rounded-lg">
                <i class="fas fa-chart-line text-yellow-600 text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 mb-1">Ticket Promedio</p>
                <p class="text-3xl font-bold text-gray-800">$<?php echo number_format($resumen['ticket_promedio'], 2); ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Gráfico de ventas -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="px-6 py-4 border-b border-gray-100">
        <h3 class="font-semibold text-gray-800 flex items-center gap-2">
            <i class="fas fa-chart-bar text-primary"></i>
            Ventas por Día
        </h3>
    </div>
    <div class="p-6">
        <canvas id="ventasChart" style="height: 300px;"></canvas>
    </div>
</div>

<!-- Dos columnas -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Ventas por método de pago -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-credit-card text-primary"></i>
                Ventas por Método de Pago
            </h3>
        </div>
        <div class="p-6">
            <?php if ($ventas_por_metodo->num_rows > 0): ?>
                <div class="space-y-4">
                    <?php 
                    $metodos = [
                        'efectivo' => ['icon' => 'money-bill-wave', 'color' => 'green', 'bg' => 'bg-green-100', 'text' => 'text-green-600'],
                        'tarjeta' => ['icon' => 'credit-card', 'color' => 'blue', 'bg' => 'bg-blue-100', 'text' => 'text-blue-600'],
                        'transferencia' => ['icon' => 'mobile-alt', 'color' => 'purple', 'bg' => 'bg-purple-100', 'text' => 'text-purple-600']
                    ];
                    
                    while($mp = $ventas_por_metodo->fetch_assoc()): 
                        $metodo = $mp['metodo_pago'];
                        $icono = $metodos[$metodo]['icon'] ?? 'money-bill';
                        $bg = $metodos[$metodo]['bg'] ?? 'bg-gray-100';
                        $text = $metodos[$metodo]['text'] ?? 'text-gray-600';
                        $porcentaje = $resumen['total_ingresos'] > 0 ? ($mp['total'] / $resumen['total_ingresos']) * 100 : 0;
                    ?>
                    <div>
                        <div class="flex items-center gap-3 mb-2">
                            <div class="p-2 <?php echo $bg; ?> rounded-lg">
                                <i class="fas fa-<?php echo $icono; ?> <?php echo $text; ?>"></i>
                            </div>
                            <div class="flex-1">
                                <span class="font-medium text-gray-800"><?php echo ucfirst($metodo); ?></span>
                                <span class="text-sm text-gray-500 ml-2">(<?php echo $mp['cantidad']; ?> ventas)</span>
                            </div>
                            <span class="font-bold <?php echo $text; ?>">$<?php echo number_format($mp['total'], 2); ?></span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="h-2 rounded-full <?php echo str_replace('text', 'bg', $text); ?>" 
                                 style="width: <?php echo $porcentaje; ?>%"></div>
                        </div>
                        <p class="text-xs text-gray-500 mt-1 text-right"><?php echo number_format($porcentaje, 1); ?>% del total</p>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="text-center text-gray-500 py-4">No hay datos de métodos de pago</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Ventas por usuario -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-users text-primary"></i>
                Ventas por Usuario
            </h3>
        </div>
        <div class="p-6">
            <?php if ($ventas_por_usuario->num_rows > 0): ?>
                <div class="space-y-3">
                    <?php while($vu = $ventas_por_usuario->fetch_assoc()): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                        <div>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($vu['nombre_completo'] ?: $vu['username']); ?></p>
                            <p class="text-xs text-gray-500"><?php echo $vu['total_ventas']; ?> ventas</p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-green-600">$<?php echo number_format($vu['total_ingresos'], 2); ?></p>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="text-center text-gray-500 py-4">No hay datos de usuarios</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Últimas ventas del período -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100">
        <h3 class="font-semibold text-gray-800 flex items-center gap-2">
            <i class="fas fa-history text-primary"></i>
            Últimas Ventas del Período
        </h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Folio</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Fecha</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Usuario</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Método</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Total</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if ($ultimas_ventas->num_rows > 0): ?>
                    <?php while($v = $ultimas_ventas->fetch_assoc()): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4 font-mono text-sm text-primary">#<?php echo $v['folio']; ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <?php echo date('d/m/Y', strtotime($v['fecha_venta'])); ?>
                            <span class="text-xs text-gray-400 block"><?php echo date('H:i', strtotime($v['fecha_venta'])); ?></span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?php echo htmlspecialchars($v['username']); ?></td>
                        <td class="px-6 py-4 text-sm">
                            <?php
                            $metodo_class = '';
                            $metodo_text = $v['metodo_pago'];
                            switch($v['metodo_pago']) {
                                case 'efectivo':
                                    $metodo_class = 'bg-green-100 text-green-600';
                                    break;
                                case 'tarjeta':
                                    $metodo_class = 'bg-blue-100 text-blue-600';
                                    break;
                                case 'transferencia':
                                    $metodo_class = 'bg-purple-100 text-purple-600';
                                    break;
                                default:
                                    $metodo_class = 'bg-gray-100 text-gray-600';
                            }
                            ?>
                            <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $metodo_class; ?>">
                                <?php echo ucfirst($metodo_text); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right font-semibold text-green-600">$<?php echo number_format($v['total'], 2); ?></td>
                        <td class="px-6 py-4 text-center">
                            <a href="/sistemasanjose/dashboard/ventas/ticket.php?id=<?php echo $v['id']; ?>" 
                               class="p-2 text-gray-400 hover:text-primary transition-colors"
                               title="Ver ticket"
                               target="_blank">
                                <i class="fas fa-receipt"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-shopping-cart text-gray-400 text-3xl"></i>
                            </div>
                            <p class="text-gray-500 text-lg mb-2">No hay ventas en este período</p>
                            <p class="text-sm text-gray-400">Prueba con otros filtros</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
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
.bg-primary-dark { background-color: #1d4ed8; }
.text-primary { color: #2563eb; }

/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.grid-cols-1 > div, tbody tr {
    animation: fadeIn 0.3s ease-out;
}

/* Barras de progreso */
.bg-green-600 { background-color: #059669; }
.bg-blue-600 { background-color: #2563eb; }
.bg-purple-600 { background-color: #7c3aed; }
</style>

<?php include '../footer.php'; ?>