<?php
// file: /dashboard/reportes/historial_cortes.php - VERSIÓN TAILWIND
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
$usuario = $_GET['usuario'] ?? '';

// Construir query con parámetros
$where = ["c.fecha_cierre IS NOT NULL"];
$params = [];
$types = "";

if (!empty($fecha_inicio) && !empty($fecha_fin)) {
    $where[] = "DATE(c.fecha_cierre) BETWEEN ? AND ?";
    $params[] = $fecha_inicio;
    $params[] = $fecha_fin;
    $types .= "ss";
}

if (!empty($usuario)) {
    $where[] = "c.id_usuario = ?";
    $params[] = $usuario;
    $types .= "i";
}

$where_clause = implode(" AND ", $where);

// Obtener cortes con consulta preparada
$sql = "SELECT c.*, u.username, u.nombre_completo 
        FROM cortes_caja c
        JOIN usuarios u ON c.id_usuario = u.id
        WHERE $where_clause
        ORDER BY c.fecha_cierre DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$cortes = $stmt->get_result();

// Obtener totales con consulta preparada
$sql_totales = "SELECT 
                    COUNT(*) as total_cortes,
                    COALESCE(SUM(ventas_totales), 0) as total_ventas,
                    COALESCE(SUM(monto_final - monto_inicial), 0) as total_ingresos
                FROM cortes_caja c
                WHERE $where_clause";

$stmt_totales = $conn->prepare($sql_totales);
if (!empty($params)) {
    $stmt_totales->bind_param($types, ...$params);
}
$stmt_totales->execute();
$totales = $stmt_totales->get_result()->fetch_assoc();

// Obtener usuarios para filtro
$usuarios = $conn->query("SELECT id, username FROM usuarios WHERE activo = 1 ORDER BY username");

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-history text-primary"></i>
            Historial de Cortes de Caja
        </h1>
        <p class="text-gray-500 mt-1">Consulta todos los cortes de caja realizados</p>
    </div>
    <a href="/sistemasanjose/dashboard/reportes/corte_caja.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md">
        <i class="fas fa-plus"></i>
        <span>Nuevo Corte</span>
    </a>
</div>

<!-- Filtros -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-8">
    <form method="GET" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Fecha inicio -->
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Fecha inicio</label>
                <input type="date" name="fecha_inicio" value="<?php echo htmlspecialchars($fecha_inicio); ?>"
                       class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            </div>
            
            <!-- Fecha fin -->
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Fecha fin</label>
                <input type="date" name="fecha_fin" value="<?php echo htmlspecialchars($fecha_fin); ?>"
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
                            <?php echo htmlspecialchars($u['username']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <!-- Botones -->
            <div class="flex gap-2 items-end">
                <button type="submit" 
                        class="flex-1 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-search"></i>
                    <span>Filtrar</span>
                </button>
                
                <a href="/sistemasanjose/dashboard/reportes/historial_cortes.php" 
                   class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-times"></i>
                    <span>Limpiar</span>
                </a>
            </div>
        </div>
    </form>
</div>

<!-- Resumen de estadísticas -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
    <!-- Total cortes -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-blue-100 rounded-lg">
                <i class="fas fa-cash-register text-blue-600 text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 mb-1">Total de cortes</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo $totales['total_cortes'] ?? 0; ?></p>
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
                <p class="text-3xl font-bold text-gray-800">$<?php echo number_format($totales['total_ingresos'] ?? 0, 2); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Ventas totales -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-yellow-100 rounded-lg">
                <i class="fas fa-shopping-cart text-yellow-600 text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 mb-1">Ventas totales</p>
                <p class="text-3xl font-bold text-gray-800">$<?php echo number_format($totales['total_ventas'] ?? 0, 2); ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Tabla de cortes -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Apertura</th>
                    <th class="px-4 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Cierre</th>
                    <th class="px-4 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Usuario</th>
                    <th class="px-4 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Inicial</th>
                    <th class="px-4 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Final</th>
                    <th class="px-4 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Ventas</th>
                    <th class="px-4 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Efectivo</th>
                    <th class="px-4 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Tarjeta</th>
                    <th class="px-4 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Transfer</th>
                    <th class="px-4 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Diferencia</th>
                    <th class="px-4 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider whitespace-nowrap">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if ($cortes && $cortes->num_rows > 0): ?>
                    <?php while($c = $cortes->fetch_assoc()): 
                        $esperado = $c['monto_inicial'] + ($c['total_efectivo'] ?? 0);
                        $diferencia = $c['monto_final'] - $esperado;
                    ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-4 py-4 text-sm text-gray-600 whitespace-nowrap">
                            <?php echo date('d/m/Y', strtotime($c['fecha_apertura'])); ?>
                            <span class="text-xs text-gray-400 block"><?php echo date('H:i', strtotime($c['fecha_apertura'])); ?></span>
                        </td>
                        <td class="px-4 py-4 text-sm text-gray-600 whitespace-nowrap">
                            <?php echo date('d/m/Y', strtotime($c['fecha_cierre'])); ?>
                            <span class="text-xs text-gray-400 block"><?php echo date('H:i', strtotime($c['fecha_cierre'])); ?></span>
                        </td>
                        <td class="px-4 py-4 text-sm text-gray-600">
                            <?php echo htmlspecialchars($c['nombre_completo'] ?: $c['username']); ?>
                        </td>
                        <td class="px-4 py-4 text-right text-sm font-mono">$<?php echo number_format($c['monto_inicial'], 2); ?></td>
                        <td class="px-4 py-4 text-right text-sm font-mono font-semibold text-green-600">$<?php echo number_format($c['monto_final'], 2); ?></td>
                        <td class="px-4 py-4 text-right text-sm font-mono">$<?php echo number_format($c['ventas_totales'] ?? 0, 2); ?></td>
                        <td class="px-4 py-4 text-right text-sm font-mono">$<?php echo number_format($c['total_efectivo'] ?? 0, 2); ?></td>
                        <td class="px-4 py-4 text-right text-sm font-mono">$<?php echo number_format($c['total_tarjeta'] ?? 0, 2); ?></td>
                        <td class="px-4 py-4 text-right text-sm font-mono">$<?php echo number_format($c['total_transferencia'] ?? 0, 2); ?></td>
                        <td class="px-4 py-4 text-center">
                            <?php
                            $diferencia_class = '';
                            $diferencia_texto = '';
                            if (abs($diferencia) > 0.01) {
                                if ($diferencia > 0) {
                                    $diferencia_class = 'text-green-600 bg-green-50';
                                    $diferencia_texto = '+$' . number_format($diferencia, 2) . ' (Sobra)';
                                } else {
                                    $diferencia_class = 'text-red-600 bg-red-50';
                                    $diferencia_texto = '-$' . number_format(abs($diferencia), 2) . ' (Falta)';
                                }
                            } else {
                                $diferencia_class = 'text-gray-500 bg-gray-50';
                                $diferencia_texto = '$0.00';
                            }
                            ?>
                            <span class="px-2 py-1 rounded-lg text-xs font-semibold <?php echo $diferencia_class; ?>">
                                <?php echo $diferencia_texto; ?>
                            </span>
                        </td>
                        <td class="px-4 py-4 text-center">
                            <a href="/sistemasanjose/dashboard/reportes/corte_detalle.php?id=<?php echo $c['id']; ?>" 
                               class="p-2 text-gray-400 hover:text-primary transition-colors"
                               title="Ver detalle">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="11" class="px-4 py-12 text-center">
                            <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-cash-register text-gray-400 text-3xl"></i>
                            </div>
                            <p class="text-gray-500 text-lg mb-2">No hay cortes de caja registrados</p>
                            <p class="text-sm text-gray-400 mb-4">Prueba con otros filtros o realiza tu primer corte</p>
                            <a href="/sistemasanjose/dashboard/reportes/corte_caja.php" 
                               class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all">
                                <i class="fas fa-plus"></i>
                                <span>Nuevo Corte</span>
                            </a>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Resumen de resultados -->
    <?php if ($cortes && $cortes->num_rows > 0): ?>
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50">
            <p class="text-sm text-gray-600">
                <span class="font-semibold">Mostrando:</span> <?php echo $cortes->num_rows; ?> cortes
                <?php if (!empty($fecha_inicio) && !empty($fecha_fin)): ?>
                    del período <?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> al <?php echo date('d/m/Y', strtotime($fecha_fin)); ?>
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

/* Whitespace para tablas */
.whitespace-nowrap {
    white-space: nowrap;
}

/* Scroll horizontal en tablas */
.overflow-x-auto {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
</style>

<?php include '../footer.php'; ?>