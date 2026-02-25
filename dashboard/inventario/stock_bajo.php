<?php
// file: /dashboard/inventario/stock_bajo.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

// Filtros
$categoria = $_GET['categoria'] ?? '';
$marca = $_GET['marca'] ?? '';
$tipo = $_GET['tipo'] ?? 'todos'; // todos, bajos, agotados

// Construir query
$where = ["p.activo = 1"];

if ($tipo == 'bajo') {
    $where[] = "p.stock_actual <= p.stock_minimo AND p.stock_actual > 0";
} elseif ($tipo == 'agotado') {
    $where[] = "p.stock_actual = 0";
} else {
    $where[] = "p.stock_actual <= p.stock_minimo";
}

if (!empty($categoria)) {
    $where[] = "p.id_categoria = " . (int)$categoria;
}

if (!empty($marca)) {
    $where[] = "p.id_marca = " . (int)$marca;
}

$where_clause = implode(" AND ", $where);

// Obtener productos
$productos = $conn->query("
    SELECT p.*, c.nombre as categoria, m.nombre as marca 
    FROM productos p
    LEFT JOIN categorias c ON p.id_categoria = c.id
    LEFT JOIN marcas m ON p.id_marca = m.id
    WHERE $where_clause
    ORDER BY p.stock_actual ASC
");

// Obtener categorías y marcas para filtros
$categorias = $conn->query("SELECT * FROM categorias WHERE activo = 1 ORDER BY nombre");
$marcas = $conn->query("SELECT * FROM marcas WHERE activo = 1 ORDER BY nombre");

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-exclamation-triangle text-yellow-500"></i>
            Productos con Stock Bajo
        </h1>
        <p class="text-gray-500 mt-1">Revisa los productos que necesitan reabastecimiento</p>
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
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <!-- Tipo de filtro -->
            <select name="tipo" 
                    class="px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                <option value="todos" <?php echo $tipo == 'todos' ? 'selected' : ''; ?>>📋 Todos (Bajo y Agotado)</option>
                <option value="bajo" <?php echo $tipo == 'bajo' ? 'selected' : ''; ?>>⚠️ Stock Bajo</option>
                <option value="agotado" <?php echo $tipo == 'agotado' ? 'selected' : ''; ?>>❌ Agotados</option>
            </select>
            
            <!-- Categorías -->
            <select name="categoria" 
                    class="px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                <option value="">📂 Todas las categorías</option>
                <?php 
                $categorias->data_seek(0);
                while($cat = $categorias->fetch_assoc()): 
                ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $categoria == $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo $cat['nombre']; ?>
                    </option>
                <?php endwhile; ?>
            </select>
            
            <!-- Marcas -->
            <select name="marca" 
                    class="px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                <option value="">🏷️ Todas las marcas</option>
                <?php 
                $marcas->data_seek(0);
                while($m = $marcas->fetch_assoc()): 
                ?>
                    <option value="<?php echo $m['id']; ?>" <?php echo $marca == $m['id'] ? 'selected' : ''; ?>>
                        <?php echo $m['nombre']; ?>
                    </option>
                <?php endwhile; ?>
            </select>
            
            <!-- Botón filtrar -->
            <button type="submit" 
                    class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all flex items-center justify-center gap-2">
                <i class="fas fa-filter"></i>
                <span>Filtrar</span>
            </button>
            
            <!-- Botón limpiar -->
            <a href="/sistemasanjose/dashboard/inventario/stock_bajo.php" 
               class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                <i class="fas fa-times"></i>
                <span>Limpiar</span>
            </a>
        </div>
    </form>
</div>

<!-- Tabla de productos -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Producto</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Categoría</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Marca</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Stock Actual</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Stock Mínimo</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Estado</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if ($productos->num_rows > 0): ?>
                    <?php while($p = $productos->fetch_assoc()): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div>
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($p['nombre']); ?></p>
                                <p class="text-xs text-gray-500 mt-0.5"><?php echo $p['codigo_barras'] ?: 'Sin código'; ?></p>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?php echo $p['categoria'] ?: '—'; ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?php echo $p['marca'] ?: '—'; ?></td>
                        <td class="px-6 py-4 text-center">
                            <span class="text-lg font-bold <?php echo $p['stock_actual'] == 0 ? 'text-red-600' : 'text-yellow-600'; ?>">
                                <?php echo $p['stock_actual']; ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center text-sm text-gray-600"><?php echo $p['stock_minimo']; ?></td>
                        <td class="px-6 py-4 text-center">
                            <?php if ($p['stock_actual'] == 0): ?>
                                <span class="inline-flex items-center px-3 py-1 bg-red-100 text-red-600 rounded-full text-xs font-semibold">
                                    <i class="fas fa-times-circle mr-1"></i>
                                    Agotado
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center px-3 py-1 bg-yellow-100 text-yellow-600 rounded-full text-xs font-semibold">
                                    <i class="fas fa-exclamation-triangle mr-1"></i>
                                    Stock Bajo
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center gap-2">
                                <a href="/sistemasanjose/dashboard/productos/ver.php?id=<?php echo $p['id']; ?>" 
                                   class="p-2 text-gray-400 hover:text-primary transition-colors"
                                   title="Ver producto">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="/sistemasanjose/dashboard/productos/ajustar_stock.php?id=<?php echo $p['id']; ?>" 
                                   class="p-2 text-gray-400 hover:text-primary transition-colors"
                                   title="Ajustar stock">
                                    <i class="fas fa-cubes"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-check-circle text-green-500 text-3xl"></i>
                            </div>
                            <p class="text-gray-600 text-lg font-medium mb-2">¡Excelente!</p>
                            <p class="text-gray-500 mb-4">No hay productos con problemas de stock</p>
                            <a href="/sistemasanjose/dashboard/inventario/index.php" 
                               class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all">
                                <i class="fas fa-arrow-left"></i>
                                <span>Volver al inventario</span>
                            </a>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Resumen (si hay productos) -->
    <?php if ($productos->num_rows > 0): ?>
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex justify-between items-center">
            <p class="text-sm text-gray-600">
                <span class="font-semibold">Mostrando:</span> <?php echo $productos->num_rows; ?> productos
            </p>
            <?php
            // Contar cuántos están agotados vs stock bajo
            $productos->data_seek(0);
            $agotados = 0;
            $bajos = 0;
            while($p = $productos->fetch_assoc()) {
                if ($p['stock_actual'] == 0) {
                    $agotados++;
                } else {
                    $bajos++;
                }
            }
            ?>
            <div class="flex gap-4">
                <span class="text-sm">
                    <span class="inline-block w-3 h-3 bg-yellow-500 rounded-full mr-1"></span>
                    Stock bajo: <span class="font-semibold"><?php echo $bajos; ?></span>
                </span>
                <span class="text-sm">
                    <span class="inline-block w-3 h-3 bg-red-500 rounded-full mr-1"></span>
                    Agotados: <span class="font-semibold"><?php echo $agotados; ?></span>
                </span>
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
</style>

<?php include '../footer.php'; ?>