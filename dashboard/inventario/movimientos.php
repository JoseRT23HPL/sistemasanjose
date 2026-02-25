<?php
// file: /dashboard/inventario/movimientos.php - VERSIÓN TAILWIND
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
$tipo = $_GET['tipo'] ?? '';
$producto = $_GET['producto'] ?? '';

$where = ["1=1"];
$params = [];
$types = "";

if (!empty($fecha_inicio) && !empty($fecha_fin)) {
    $where[] = "DATE(m.fecha_movimiento) BETWEEN ? AND ?";
    $params[] = $fecha_inicio;
    $params[] = $fecha_fin;
    $types .= "ss";
}

if (!empty($tipo)) {
    $where[] = "m.tipo = ?";
    $params[] = $tipo;
    $types .= "s";
}

if (!empty($producto)) {
    $where[] = "p.nombre LIKE ?";
    $params[] = "%$producto%";
    $types .= "s";
}

$where_clause = implode(" AND ", $where);

// Obtener movimientos
$sql = "SELECT m.*, p.nombre as producto, p.codigo_barras, u.username 
        FROM movimientos_inventario m
        JOIN productos p ON m.id_producto = p.id
        LEFT JOIN usuarios u ON m.id_usuario = u.id
        WHERE $where_clause
        ORDER BY m.fecha_movimiento DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$movimientos = $stmt->get_result();

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-history text-primary"></i>
            Historial de Movimientos
        </h1>
        <p class="text-gray-500 mt-1">Consulta todas las entradas, salidas y ajustes de inventario</p>
    </div>
    <a href="/sistemasanjose/dashboard/inventario/index.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
        <i class="fas fa-arrow-left"></i>
        <span>Volver a Inventario</span>
    </a>
</div>

<!-- Filtros -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-8">
    <form method="GET" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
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
            
            <!-- Tipo -->
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Tipo</label>
                <select name="tipo" 
                        class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    <option value="">Todos los tipos</option>
                    <option value="entrada" <?php echo $tipo == 'entrada' ? 'selected' : ''; ?>>✅ Entradas</option>
                    <option value="salida" <?php echo $tipo == 'salida' ? 'selected' : ''; ?>>❌ Salidas</option>
                    <option value="ajuste" <?php echo $tipo == 'ajuste' ? 'selected' : ''; ?>>⚖️ Ajustes</option>
                </select>
            </div>
            
            <!-- Producto -->
            <div class="lg:col-span-2">
                <label class="block text-xs font-medium text-gray-500 mb-1">Producto</label>
                <input type="text" name="producto" placeholder="Buscar producto..." 
                       value="<?php echo htmlspecialchars($producto); ?>"
                       class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            </div>
            
            <!-- Botones -->
            <div class="flex gap-2 items-end">
                <button type="submit" 
                        class="flex-1 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-search"></i>
                    <span>Filtrar</span>
                </button>
                
                <a href="/sistemasanjose/dashboard/inventario/movimientos.php" 
                   class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-times"></i>
                    <span>Limpiar</span>
                </a>
            </div>
        </div>
    </form>
</div>

<!-- Tabla de movimientos -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Fecha</th>
                    <th class="px-4 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Producto</th>
                    <th class="px-4 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Código</th>
                    <th class="px-4 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Tipo</th>
                    <th class="px-4 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Cantidad</th>
                    <th class="px-4 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Stock Anterior</th>
                    <th class="px-4 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Stock Nuevo</th>
                    <th class="px-4 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Motivo</th>
                    <th class="px-4 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Usuario</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if ($movimientos->num_rows > 0): ?>
                    <?php while($m = $movimientos->fetch_assoc()): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">
                            <?php echo date('d/m/Y', strtotime($m['fecha_movimiento'])); ?>
                            <span class="text-xs text-gray-400 block"><?php echo date('H:i', strtotime($m['fecha_movimiento'])); ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($m['producto']); ?></p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="font-mono text-xs text-gray-500"><?php echo $m['codigo_barras'] ?: '—'; ?></span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <?php
                            $tipo_class = '';
                            $tipo_text = '';
                            $tipo_icon = '';
                            switch($m['tipo']) {
                                case 'entrada':
                                    $tipo_class = 'bg-green-100 text-green-600';
                                    $tipo_text = 'Entrada';
                                    $tipo_icon = 'fa-arrow-down';
                                    break;
                                case 'salida':
                                    $tipo_class = 'bg-red-100 text-red-600';
                                    $tipo_text = 'Salida';
                                    $tipo_icon = 'fa-arrow-up';
                                    break;
                                default:
                                    $tipo_class = 'bg-yellow-100 text-yellow-600';
                                    $tipo_text = 'Ajuste';
                                    $tipo_icon = 'fa-balance-scale';
                            }
                            ?>
                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold <?php echo $tipo_class; ?>">
                                <i class="fas <?php echo $tipo_icon; ?>"></i>
                                <?php echo $tipo_text; ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right font-bold <?php echo $m['tipo'] == 'entrada' ? 'text-green-600' : ($m['tipo'] == 'salida' ? 'text-red-600' : 'text-yellow-600'); ?>">
                            <?php echo $m['cantidad']; ?>
                        </td>
                        <td class="px-4 py-3 text-right text-sm text-gray-600"><?php echo $m['stock_anterior']; ?></td>
                        <td class="px-4 py-3 text-right text-sm font-semibold <?php echo $m['stock_nuevo'] > $m['stock_anterior'] ? 'text-green-600' : ($m['stock_nuevo'] < $m['stock_anterior'] ? 'text-red-600' : 'text-gray-600'); ?>">
                            <?php echo $m['stock_nuevo']; ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600 max-w-xs truncate" title="<?php echo htmlspecialchars($m['motivo']); ?>">
                            <?php echo $m['motivo'] ?: '-'; ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600"><?php echo $m['username'] ?: 'Sistema'; ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="px-4 py-12 text-center">
                            <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-history text-gray-400 text-3xl"></i>
                            </div>
                            <p class="text-gray-500 text-lg mb-2">No hay movimientos registrados</p>
                            <p class="text-sm text-gray-400 mb-4">Prueba con otros filtros o realiza algún movimiento</p>
                            <div class="flex gap-3 justify-center">
                                <a href="/sistemasanjose/dashboard/inventario/index.php" 
                                   class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all">
                                    <i class="fas fa-arrow-left"></i>
                                    <span>Volver al inventario</span>
                                </a>
                                <a href="/sistemasanjose/dashboard/productos/entrada_rapida.php" 
                                   class="inline-flex items-center gap-2 px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-all">
                                    <i class="fas fa-barcode"></i>
                                    <span>Registrar entrada</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Resumen (si hay movimientos) -->
    <?php if ($movimientos->num_rows > 0): ?>
        <?php
        // Calcular estadísticas de los movimientos mostrados
        $movimientos->data_seek(0);
        $total_entradas = 0;
        $total_salidas = 0;
        $total_ajustes = 0;
        while($m = $movimientos->fetch_assoc()) {
            switch($m['tipo']) {
                case 'entrada': $total_entradas++; break;
                case 'salida': $total_salidas++; break;
                case 'ajuste': $total_ajustes++; break;
            }
        }
        ?>
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50">
            <div class="flex flex-col sm:flex-row justify-between items-center gap-4">
                <p class="text-sm text-gray-600">
                    <span class="font-semibold">Total de movimientos:</span> <?php echo $movimientos->num_rows; ?>
                </p>
                <div class="flex gap-6">
                    <span class="text-sm flex items-center gap-1">
                        <span class="inline-block w-3 h-3 bg-green-500 rounded-full"></span>
                        Entradas: <span class="font-semibold"><?php echo $total_entradas; ?></span>
                    </span>
                    <span class="text-sm flex items-center gap-1">
                        <span class="inline-block w-3 h-3 bg-red-500 rounded-full"></span>
                        Salidas: <span class="font-semibold"><?php echo $total_salidas; ?></span>
                    </span>
                    <span class="text-sm flex items-center gap-1">
                        <span class="inline-block w-3 h-3 bg-yellow-500 rounded-full"></span>
                        Ajustes: <span class="font-semibold"><?php echo $total_ajustes; ?></span>
                    </span>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
/* Clases personalizadas */
.bg-primary { background-color: #2563eb; }
.bg-primary-dark { background-color: #1d4ed8; }
.text-primary { color: #2563eb; }
.border-primary { border-color: #2563eb; }

/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

tbody tr {
    animation: fadeIn 0.3s ease-out;
}

/* Tooltip personalizado */
[title] {
    position: relative;
    cursor: help;
}
</style>

<?php include '../footer.php'; ?>