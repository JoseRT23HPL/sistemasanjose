<?php
// file: /dashboard/reportes/productos_mas_vendidos.php - VERSIÓN TAILWIND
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
$categoria = $_GET['categoria'] ?? '';
$marca = $_GET['marca'] ?? '';
$limite = (int)($_GET['limite'] ?? 20);

// Construir condiciones WHERE
$where = ["DATE(v.fecha_venta) BETWEEN '$fecha_inicio' AND '$fecha_fin'"];

if (!empty($categoria)) {
    $where[] = "p.id_categoria = " . (int)$categoria;
}

if (!empty($marca)) {
    $where[] = "p.id_marca = " . (int)$marca;
}

$where_clause = implode(" AND ", $where);

// Obtener productos más vendidos por cantidad
$top_cantidad = $conn->query("
    SELECT 
        p.id,
        p.nombre,
        p.codigo_barras,
        p.imagen_url,
        c.nombre as categoria,
        m.nombre as marca,
        COUNT(DISTINCT v.id) as veces_vendido,
        SUM(dv.cantidad) as total_unidades,
        SUM(dv.subtotal) as total_ingresos,
        AVG(dv.precio_unitario) as precio_promedio
    FROM detalle_ventas dv
    JOIN productos p ON dv.id_producto = p.id
    JOIN ventas v ON dv.id_venta = v.id
    LEFT JOIN categorias c ON p.id_categoria = c.id
    LEFT JOIN marcas m ON p.id_marca = m.id
    WHERE $where_clause
    GROUP BY p.id
    ORDER BY total_unidades DESC
    LIMIT $limite
");

// Obtener productos más vendidos por ingresos
$top_ingresos = $conn->query("
    SELECT 
        p.id,
        p.nombre,
        p.codigo_barras,
        p.imagen_url,
        c.nombre as categoria,
        m.nombre as marca,
        COUNT(DISTINCT v.id) as veces_vendido,
        SUM(dv.cantidad) as total_unidades,
        SUM(dv.subtotal) as total_ingresos
    FROM detalle_ventas dv
    JOIN productos p ON dv.id_producto = p.id
    JOIN ventas v ON dv.id_venta = v.id
    LEFT JOIN categorias c ON p.id_categoria = c.id
    LEFT JOIN marcas m ON p.id_marca = m.id
    WHERE $where_clause
    GROUP BY p.id
    ORDER BY total_ingresos DESC
    LIMIT $limite
");

// Obtener resumen general
$resumen = $conn->query("
    SELECT 
        COUNT(DISTINCT dv.id_producto) as total_productos_vendidos,
        SUM(dv.cantidad) as total_unidades_vendidas,
        SUM(dv.subtotal) as total_ingresos,
        AVG(dv.cantidad) as promedio_unidades_por_venta
    FROM detalle_ventas dv
    JOIN ventas v ON dv.id_venta = v.id
    WHERE $where_clause
")->fetch_assoc();

// Obtener categorías y marcas para filtros
$categorias = $conn->query("SELECT * FROM categorias WHERE activo = 1 ORDER BY nombre");
$marcas = $conn->query("SELECT * FROM marcas WHERE activo = 1 ORDER BY nombre");

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-chart-bar text-primary"></i>
            Productos Más Vendidos
        </h1>
        <p class="text-gray-500 mt-1">Analiza los productos con mejor rendimiento</p>
    </div>
    <div class="flex gap-3">
        <a href="/sistemasanjose/dashboard/reportes/exportar.php?tipo=productos&inicio=<?php echo $fecha_inicio; ?>&fin=<?php echo $fecha_fin; ?>" 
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
            
            <!-- Categoría -->
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Categoría</label>
                <select name="categoria" 
                        class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    <option value="">📂 Todas las categorías</option>
                    <?php while($cat = $categorias->fetch_assoc()): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $categoria == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['nombre']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <!-- Marca -->
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Marca</label>
                <select name="marca" 
                        class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    <option value="">🏷️ Todas las marcas</option>
                    <?php while($m = $marcas->fetch_assoc()): ?>
                        <option value="<?php echo $m['id']; ?>" <?php echo $marca == $m['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($m['nombre']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <!-- Límite -->
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Mostrar</label>
                <select name="limite" 
                        class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    <option value="10" <?php echo $limite == 10 ? 'selected' : ''; ?>>10 productos</option>
                    <option value="20" <?php echo $limite == 20 ? 'selected' : ''; ?>>20 productos</option>
                    <option value="50" <?php echo $limite == 50 ? 'selected' : ''; ?>>50 productos</option>
                    <option value="100" <?php echo $limite == 100 ? 'selected' : ''; ?>>100 productos</option>
                </select>
            </div>
            
            <!-- Botones -->
            <div class="flex gap-2 items-end">
                <button type="submit" 
                        class="flex-1 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-search"></i>
                    <span>Filtrar</span>
                </button>
                
                <a href="/sistemasanjose/dashboard/reportes/productos_mas_vendidos.php" 
                   class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-times"></i>
                    <span>Limpiar</span>
                </a>
            </div>
        </div>
    </form>
</div>

<!-- Resumen general -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Productos vendidos -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-blue-100 rounded-lg">
                <i class="fas fa-box text-blue-600 text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 mb-1">Productos Vendidos</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo number_format($resumen['total_productos_vendidos']); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Unidades vendidas -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-green-100 rounded-lg">
                <i class="fas fa-cubes text-green-600 text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 mb-1">Unidades Vendidas</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo number_format($resumen['total_unidades_vendidas']); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Ingresos totales -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-yellow-100 rounded-lg">
                <i class="fas fa-dollar-sign text-yellow-600 text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 mb-1">Ingresos Totales</p>
                <p class="text-3xl font-bold text-gray-800">$<?php echo number_format($resumen['total_ingresos'], 2); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Unidades por venta -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center gap-4">
            <div class="p-3 bg-purple-100 rounded-lg">
                <i class="fas fa-chart-line text-purple-600 text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 mb-1">Unidades por Venta</p>
                <p class="text-3xl font-bold text-gray-800"><?php echo number_format($resumen['promedio_unidades_por_venta'], 1); ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Dos tablas comparativas -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Top por cantidad vendida -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-yellow-50 to-yellow-100">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-crown text-yellow-500"></i>
                Top <?php echo $limite; ?> - Más Vendidos (por Unidades)
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">#</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Producto</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Categoría</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Vendido</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Unidades</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Ingresos</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if ($top_cantidad->num_rows > 0): 
                        $posicion = 1;
                        while($p = $top_cantidad->fetch_assoc()): 
                    ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-4 py-3 text-center">
                            <?php if ($posicion == 1): ?>
                                <span class="inline-flex items-center justify-center w-8 h-8 bg-yellow-400 text-yellow-900 rounded-full font-bold">🥇</span>
                            <?php elseif ($posicion == 2): ?>
                                <span class="inline-flex items-center justify-center w-8 h-8 bg-gray-300 text-gray-700 rounded-full font-bold">🥈</span>
                            <?php elseif ($posicion == 3): ?>
                                <span class="inline-flex items-center justify-center w-8 h-8 bg-amber-700 text-amber-100 rounded-full font-bold">🥉</span>
                            <?php else: ?>
                                <span class="inline-flex items-center justify-center w-8 h-8 bg-gray-100 text-gray-600 rounded-full font-bold"><?php echo $posicion; ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                                    <img src="<?php echo $p['imagen_url'] ?: '/sistemasanjose/assets/images/no-image.png'; ?>" 
                                         alt="<?php echo htmlspecialchars($p['nombre']); ?>"
                                         class="w-full h-full object-cover">
                                </div>
                                <div>
                                    <p class="font-medium text-gray-800"><?php echo htmlspecialchars($p['nombre']); ?></p>
                                    <p class="text-xs text-gray-500"><?php echo $p['codigo_barras'] ?: 'Sin código'; ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600"><?php echo $p['categoria'] ?: '-'; ?></td>
                        <td class="px-4 py-3 text-center text-sm text-gray-600"><?php echo $p['veces_vendido']; ?>x</td>
                        <td class="px-4 py-3 text-right font-semibold text-gray-800"><?php echo number_format($p['total_unidades']); ?></td>
                        <td class="px-4 py-3 text-right font-medium text-green-600">$<?php echo number_format($p['total_ingresos'], 2); ?></td>
                        <td class="px-4 py-3 text-center">
                            <a href="/sistemasanjose/dashboard/productos/ver.php?id=<?php echo $p['id']; ?>" 
                               class="p-1 text-gray-400 hover:text-primary transition-colors"
                               title="Ver producto">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php 
                        $posicion++;
                        endwhile; 
                    else: ?>
                    <tr>
                        <td colspan="7" class="px-4 py-12 text-center">
                            <p class="text-gray-500">No hay datos en este período</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Top por ingresos generados -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-green-50 to-green-100">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-dollar-sign text-green-500"></i>
                Top <?php echo $limite; ?> - Más Vendidos (por Ingresos)
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">#</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Producto</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Categoría</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Unidades</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Precio Prom.</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Ingresos</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase">%</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if ($top_ingresos->num_rows > 0): 
                        $posicion = 1;
                        while($p = $top_ingresos->fetch_assoc()): 
                        $porcentaje = ($p['total_ingresos'] / $resumen['total_ingresos']) * 100;
                    ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-4 py-3 text-center">
                            <?php if ($posicion == 1): ?>
                                <span class="inline-flex items-center justify-center w-8 h-8 bg-yellow-400 text-yellow-900 rounded-full font-bold">🥇</span>
                            <?php elseif ($posicion == 2): ?>
                                <span class="inline-flex items-center justify-center w-8 h-8 bg-gray-300 text-gray-700 rounded-full font-bold">🥈</span>
                            <?php elseif ($posicion == 3): ?>
                                <span class="inline-flex items-center justify-center w-8 h-8 bg-amber-700 text-amber-100 rounded-full font-bold">🥉</span>
                            <?php else: ?>
                                <span class="inline-flex items-center justify-center w-8 h-8 bg-gray-100 text-gray-600 rounded-full font-bold"><?php echo $posicion; ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                                    <img src="<?php echo $p['imagen_url'] ?: '/sistemasanjose/assets/images/no-image.png'; ?>" 
                                         alt="<?php echo htmlspecialchars($p['nombre']); ?>"
                                         class="w-full h-full object-cover">
                                </div>
                                <div>
                                    <p class="font-medium text-gray-800"><?php echo htmlspecialchars($p['nombre']); ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600"><?php echo $p['categoria'] ?: '-'; ?></td>
                        <td class="px-4 py-3 text-center text-sm text-gray-600"><?php echo number_format($p['total_unidades']); ?></td>
                        <td class="px-4 py-3 text-right text-sm text-gray-600">$<?php echo number_format($p['precio_promedio'] ?? 0, 2); ?></td>
                        <td class="px-4 py-3 text-right font-semibold text-green-600">$<?php echo number_format($p['total_ingresos'], 2); ?></td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center gap-1">
                                <div class="w-16 bg-gray-200 rounded-full h-2">
                                    <div class="h-2 rounded-full bg-green-500" style="width: <?php echo $porcentaje; ?>%"></div>
                                </div>
                                <span class="text-xs text-gray-500"><?php echo number_format($porcentaje, 1); ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php 
                        $posicion++;
                        endwhile; 
                    else: ?>
                    <tr>
                        <td colspan="7" class="px-4 py-12 text-center">
                            <p class="text-gray-500">No hay datos en este período</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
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

.grid-cols-1 > div, tbody tr {
    animation: fadeIn 0.3s ease-out;
}

/* Medallas */
.bg-yellow-400 { background-color: #fbbf24; }
.bg-gray-300 { background-color: #d1d5db; }
.bg-amber-700 { background-color: #b45309; }
</style>

<?php include '../footer.php'; ?>