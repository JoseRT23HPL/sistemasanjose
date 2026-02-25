<?php
// file: /dashboard/productos/ver.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);

// Obtener producto con sus relaciones
$producto = $conn->query("
    SELECT p.*, 
           c.nombre as categoria_nombre,
           c.descripcion as categoria_descripcion,
           m.nombre as marca_nombre
    FROM productos p
    LEFT JOIN categorias c ON p.id_categoria = c.id
    LEFT JOIN marcas m ON p.id_marca = m.id
    WHERE p.id = $id
")->fetch_assoc();

if (!$producto) {
    header('Location: index.php');
    exit;
}

// Obtener movimientos de inventario
$movimientos = $conn->query("
    SELECT m.*, u.username 
    FROM movimientos_inventario m
    LEFT JOIN usuarios u ON m.id_usuario = u.id
    WHERE m.id_producto = $id
    ORDER BY m.fecha_movimiento DESC
    LIMIT 10
");

// Obtener ventas recientes de este producto
$ventas = $conn->query("
    SELECT dv.*, v.folio, v.fecha_venta, u.username as vendedor
    FROM detalle_ventas dv
    JOIN ventas v ON dv.id_venta = v.id
    JOIN usuarios u ON v.id_usuario = u.id
    WHERE dv.id_producto = $id
    ORDER BY v.fecha_venta DESC
    LIMIT 10
");

// Estadísticas
$total_vendido = $conn->query("
    SELECT COALESCE(SUM(cantidad), 0) as total FROM detalle_ventas WHERE id_producto = $id
")->fetch_assoc()['total'] ?? 0;

$ingresos = $conn->query("
    SELECT COALESCE(SUM(subtotal), 0) as total FROM detalle_ventas WHERE id_producto = $id
")->fetch_assoc()['total'] ?? 0;

// Datos para gráfico (últimos 6 meses)
$meses = [];
$ventas_mensuales = [];
for ($i = 5; $i >= 0; $i--) {
    $mes = date('Y-m', strtotime("-$i months"));
    $mes_nombre = date('M Y', strtotime("-$i months"));
    $meses[] = $mes_nombre;
    
    $result = $conn->query("
        SELECT COALESCE(SUM(dv.cantidad), 0) as total 
        FROM detalle_ventas dv
        JOIN ventas v ON dv.id_venta = v.id
        WHERE dv.id_producto = $id 
        AND DATE_FORMAT(v.fecha_venta, '%Y-%m') = '$mes'
    ")->fetch_assoc();
    $ventas_mensuales[] = $result['total'] ?? 0;
}

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-box text-primary"></i>
            Detalle del Producto
        </h1>
        <p class="text-gray-500 mt-1">Información completa y estadísticas del producto</p>
    </div>
    <div class="flex gap-3">
        <a href="/sistemasanjose/dashboard/productos/editar.php?id=<?php echo $id; ?>" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md">
            <i class="fas fa-edit"></i>
            <span>Editar</span>
        </a>
        <a href="/sistemasanjose/dashboard/productos/index.php" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
            <i class="fas fa-arrow-left"></i>
            <span>Volver</span>
        </a>
    </div>
</div>

<!-- Información principal del producto -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Columna izquierda - Imagen y acciones rápidas -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <!-- Imagen del producto -->
            <div class="bg-gray-50 rounded-lg p-4 mb-6 text-center">
                <img src="<?php echo $producto['imagen_url'] ?: '/sistemasanjose/assets/images/images.png'; ?>" 
                     alt="<?php echo htmlspecialchars($producto['nombre']); ?>"
                     class="max-w-full max-h-64 mx-auto object-contain">
            </div>
            
            <!-- Acciones rápidas -->
            <h4 class="font-semibold text-gray-700 mb-3">Acciones rápidas</h4>
            <div class="grid grid-cols-2 gap-3">
                <a href="/sistemasanjose/dashboard/productos/ajustar_stock.php?id=<?php echo $id; ?>" 
                   class="flex flex-col items-center p-3 bg-gray-50 rounded-lg hover:bg-primary hover:text-white transition-all group">
                    <i class="fas fa-cubes text-xl text-gray-500 group-hover:text-white mb-1"></i>
                    <span class="text-xs">Ajustar Stock</span>
                </a>
                
                <a href="/sistemasanjose/dashboard/ventas/agregar.php?id=<?php echo $id; ?>" 
                   class="flex flex-col items-center p-3 bg-gray-50 rounded-lg hover:bg-primary hover:text-white transition-all group">
                    <i class="fas fa-shopping-cart text-xl text-gray-500 group-hover:text-white mb-1"></i>
                    <span class="text-xs">Vender</span>
                </a>
                
                <a href="#" onclick="imprimirEtiqueta(<?php echo $id; ?>)" 
                   class="flex flex-col items-center p-3 bg-gray-50 rounded-lg hover:bg-primary hover:text-white transition-all group">
                    <i class="fas fa-tag text-xl text-gray-500 group-hover:text-white mb-1"></i>
                    <span class="text-xs">Etiqueta</span>
                </a>
                
                <a href="#" onclick="verHistorial(<?php echo $id; ?>)" 
                   class="flex flex-col items-center p-3 bg-gray-50 rounded-lg hover:bg-primary hover:text-white transition-all group">
                    <i class="fas fa-history text-xl text-gray-500 group-hover:text-white mb-1"></i>
                    <span class="text-xs">Historial</span>
                </a>
            </div>
        </div>
    </div>
    
    <!-- Columna derecha - Información detallada -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <!-- Header con título y estado -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 pb-6 mb-6 border-b border-gray-100">
                <h2 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($producto['nombre']); ?></h2>
                <span class="px-4 py-2 rounded-full text-sm font-semibold <?php echo $producto['activo'] ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'; ?>">
                    <?php echo $producto['activo'] ? 'Producto Activo' : 'Producto Inactivo'; ?>
                </span>
            </div>
            
            <!-- Grid de información -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Identificación -->
                <div class="space-y-4">
                    <h3 class="font-semibold text-gray-700 flex items-center gap-2">
                        <i class="fas fa-barcode text-primary"></i>
                        Identificación
                    </h3>
                    <div class="bg-gray-50 rounded-lg p-4 space-y-3">
                        <div>
                            <p class="text-xs text-gray-500 mb-1">ID Interno</p>
                            <p class="font-mono text-sm font-medium">#<?php echo str_pad($producto['id'], 6, '0', STR_PAD_LEFT); ?></p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 mb-1">Código de Barras</p>
                            <p class="font-mono text-sm font-medium bg-white px-3 py-2 rounded-lg inline-block">
                                <?php echo $producto['codigo_barras'] ?: '—'; ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Clasificación -->
                <div class="space-y-4">
                    <h3 class="font-semibold text-gray-700 flex items-center gap-2">
                        <i class="fas fa-tags text-primary"></i>
                        Clasificación
                    </h3>
                    <div class="bg-gray-50 rounded-lg p-4 space-y-3">
                        <div>
                            <p class="text-xs text-gray-500 mb-1">Categoría</p>
                            <?php if ($producto['categoria_nombre']): ?>
                                <p class="font-medium"><?php echo $producto['categoria_nombre']; ?></p>
                                <p class="text-xs text-gray-500 mt-1"><?php echo $producto['categoria_descripcion'] ?: 'Sin descripción'; ?></p>
                            <?php else: ?>
                                <p class="text-sm text-gray-400 italic">Sin categoría</p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 mb-1">Marca</p>
                            <?php if ($producto['marca_nombre']): ?>
                                <p class="font-medium"><?php echo $producto['marca_nombre']; ?></p>
                            <?php else: ?>
                                <p class="text-sm text-gray-400 italic">Sin marca</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Descripción (si existe) -->
                <?php if ($producto['descripcion']): ?>
                <div class="md:col-span-2">
                    <h3 class="font-semibold text-gray-700 flex items-center gap-2">
                        <i class="fas fa-align-left text-primary"></i>
                        Descripción
                    </h3>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-gray-700 whitespace-pre-line"><?php echo nl2br(htmlspecialchars($producto['descripcion'])); ?></p>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Precios -->
                <div class="md:col-span-2">
                    <h3 class="font-semibold text-gray-700 flex items-center gap-2 mb-4">
                        <i class="fas fa-dollar-sign text-primary"></i>
                        Precios
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <!-- Precio compra -->
                        <div class="bg-gray-50 rounded-lg p-4 text-center">
                            <p class="text-xs text-gray-500 mb-2">Precio de Compra</p>
                            <p class="text-xl font-bold text-yellow-600">$<?php echo number_format($producto['precio_compra'], 2); ?></p>
                        </div>
                        
                        <!-- Precio venta -->
                        <div class="bg-gray-50 rounded-lg p-4 text-center">
                            <p class="text-xs text-gray-500 mb-2">Precio de Venta</p>
                            <p class="text-xl font-bold text-green-600">$<?php echo number_format($producto['precio_venta'], 2); ?></p>
                        </div>
                        
                        <!-- Ganancia -->
                        <?php 
                        $ganancia = $producto['precio_venta'] - $producto['precio_compra'];
                        $porcentaje = $producto['precio_compra'] > 0 ? ($ganancia / $producto['precio_compra']) * 100 : 0;
                        ?>
                        <div class="bg-gray-50 rounded-lg p-4 text-center">
                            <p class="text-xs text-gray-500 mb-2">Ganancia Estimada</p>
                            <p class="text-xl font-bold <?php echo $ganancia >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                                $<?php echo number_format($ganancia, 2); ?>
                            </p>
                            <p class="text-xs <?php echo $ganancia >= 0 ? 'text-green-500' : 'text-red-500'; ?>">
                                (<?php echo number_format($porcentaje, 1); ?>%)
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Stock -->
                <div class="md:col-span-2">
                    <h3 class="font-semibold text-gray-700 flex items-center gap-2 mb-4">
                        <i class="fas fa-cubes text-primary"></i>
                        Inventario
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <!-- Stock actual -->
                        <div class="bg-gray-50 rounded-lg p-4 text-center">
                            <p class="text-xs text-gray-500 mb-2">Stock Actual</p>
                            <p class="text-2xl font-bold <?php 
                                echo $producto['stock_actual'] <= 0 ? 'text-red-600' : 
                                    ($producto['stock_actual'] <= $producto['stock_minimo'] ? 'text-yellow-600' : 'text-green-600'); 
                            ?>">
                                <?php echo $producto['stock_actual']; ?>
                            </p>
                            <p class="text-xs text-gray-500">unidades</p>
                        </div>
                        
                        <!-- Stock mínimo -->
                        <div class="bg-gray-50 rounded-lg p-4 text-center">
                            <p class="text-xs text-gray-500 mb-2">Stock Mínimo</p>
                            <p class="text-2xl font-bold text-gray-600"><?php echo $producto['stock_minimo']; ?></p>
                            <p class="text-xs text-gray-500">unidades</p>
                        </div>
                        
                        <!-- Estado del stock -->
                        <div class="bg-gray-50 rounded-lg p-4 text-center">
                            <p class="text-xs text-gray-500 mb-2">Estado</p>
                            <span class="inline-block px-3 py-2 rounded-lg text-sm font-semibold <?php 
                                echo $producto['stock_actual'] <= 0 ? 'bg-red-100 text-red-600' : 
                                    ($producto['stock_actual'] <= $producto['stock_minimo'] ? 'bg-yellow-100 text-yellow-600' : 'bg-green-100 text-green-600'); 
                            ?>">
                                <?php 
                                if ($producto['stock_actual'] <= 0) echo 'AGOTADO';
                                elseif ($producto['stock_actual'] <= $producto['stock_minimo']) echo 'STOCK BAJO';
                                else echo 'NORMAL';
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pestañas de información adicional -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="border-b border-gray-100">
        <nav class="flex flex-wrap">
            <button onclick="showTab('movimientos')" 
                    class="tab-btn active px-6 py-4 text-sm font-medium border-b-2 border-primary text-primary">
                <i class="fas fa-history mr-2"></i>
                Movimientos
            </button>
            <button onclick="showTab('ventas')" 
                    class="tab-btn px-6 py-4 text-sm font-medium text-gray-500 hover:text-gray-700">
                <i class="fas fa-shopping-cart mr-2"></i>
                Ventas
            </button>
            <button onclick="showTab('estadisticas')" 
                    class="tab-btn px-6 py-4 text-sm font-medium text-gray-500 hover:text-gray-700">
                <i class="fas fa-chart-line mr-2"></i>
                Estadísticas
            </button>
        </nav>
    </div>
    
    <!-- Contenido de pestañas -->
    <div class="p-6">
        <!-- Pestaña Movimientos -->
        <div id="tab-movimientos" class="tab-content block">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">Últimos movimientos de inventario</h3>
                <a href="/sistemasanjose/dashboard/inventario/movimientos.php?producto=<?php echo $id; ?>" 
                   class="text-sm text-primary hover:text-primary-dark flex items-center gap-1">
                    Ver todos <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>
            
            <?php if ($movimientos->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipo</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Cantidad</th>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Stock</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Motivo</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Usuario</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php while($mov = $movimientos->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-3 text-sm text-gray-600">
                                    <?php echo date('d/m/Y H:i', strtotime($mov['fecha_movimiento'])); ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?php
                                    $tipo_class = '';
                                    $tipo_text = '';
                                    switch($mov['tipo']) {
                                        case 'entrada':
                                            $tipo_class = 'bg-green-100 text-green-600';
                                            $tipo_text = '➕ Entrada';
                                            break;
                                        case 'salida':
                                            $tipo_class = 'bg-red-100 text-red-600';
                                            $tipo_text = '➖ Salida';
                                            break;
                                        default:
                                            $tipo_class = 'bg-yellow-100 text-yellow-600';
                                            $tipo_text = '✏️ Ajuste';
                                    }
                                    ?>
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $tipo_class; ?>">
                                        <?php echo $tipo_text; ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-bold <?php echo $mov['tipo'] == 'entrada' ? 'text-green-600' : 'text-red-600'; ?>">
                                    <?php echo $mov['cantidad']; ?>
                                </td>
                                <td class="px-4 py-3 text-center text-sm">
                                    <?php echo $mov['stock_anterior']; ?> → <?php echo $mov['stock_nuevo']; ?>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-600"><?php echo $mov['motivo'] ?: '-'; ?></td>
                                <td class="px-4 py-3 text-sm text-gray-600"><?php echo $mov['username'] ?: 'Sistema'; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-12">
                    <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-history text-gray-400 text-3xl"></i>
                    </div>
                    <p class="text-gray-500">No hay movimientos registrados</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Pestaña Ventas -->
        <div id="tab-ventas" class="tab-content hidden">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">Ventas recientes de este producto</h3>
                <a href="/sistemasanjose/dashboard/reportes/productos_mas_vendidos.php?producto=<?php echo $id; ?>" 
                   class="text-sm text-primary hover:text-primary-dark flex items-center gap-1">
                    Ver todas <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>
            
            <?php if ($ventas->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Folio</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Cantidad</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Precio Unit.</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Subtotal</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vendedor</th>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Acción</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php while($venta = $ventas->fetch_assoc()): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-3 text-sm text-gray-600">
                                    <?php echo date('d/m/Y', strtotime($venta['fecha_venta'])); ?>
                                </td>
                                <td class="px-4 py-3">
                                    <a href="/sistemasanjose/dashboard/ventas/ver.php?id=<?php echo $venta['id_venta']; ?>" 
                                       class="text-primary hover:text-primary-dark font-mono text-sm">
                                        #<?php echo $venta['folio']; ?>
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-gray-800"><?php echo $venta['cantidad']; ?></td>
                                <td class="px-4 py-3 text-right">$<?php echo number_format($venta['precio_unitario'], 2); ?></td>
                                <td class="px-4 py-3 text-right font-medium text-green-600">$<?php echo number_format($venta['subtotal'], 2); ?></td>
                                <td class="px-4 py-3 text-sm text-gray-600"><?php echo $venta['vendedor']; ?></td>
                                <td class="px-4 py-3 text-center">
                                    <a href="/sistemasanjose/dashboard/ventas/ver.php?id=<?php echo $venta['id_venta']; ?>" 
                                       class="p-2 text-gray-400 hover:text-primary transition-colors"
                                       title="Ver venta">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-12">
                    <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-shopping-cart text-gray-400 text-3xl"></i>
                    </div>
                    <p class="text-gray-500">No hay ventas registradas de este producto</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Pestaña Estadísticas -->
        <div id="tab-estadisticas" class="tab-content hidden">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                <div class="bg-gray-50 rounded-lg p-4">
                    <div class="flex items-center gap-3">
                        <div class="p-3 bg-primary/10 rounded-lg">
                            <i class="fas fa-chart-line text-primary text-xl"></i>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 mb-1">Ventas totales</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $total_vendido; ?></p>
                            <p class="text-xs text-gray-500">unidades vendidas</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                    <div class="flex items-center gap-3">
                        <div class="p-3 bg-green-100 rounded-lg">
                            <i class="fas fa-dollar-sign text-green-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 mb-1">Ingresos generados</p>
                            <p class="text-2xl font-bold text-gray-800">$<?php echo number_format($ingresos, 2); ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                    <div class="flex items-center gap-3">
                        <div class="p-3 bg-purple-100 rounded-lg">
                            <i class="fas fa-calendar text-purple-600 text-xl"></i>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 mb-1">Fecha de creación</p>
                            <p class="text-xl font-bold text-gray-800"><?php echo date('d/m/Y', strtotime($producto['fecha_creacion'])); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Gráfico de ventas -->
            <div class="mt-6">
                <h4 class="font-semibold text-gray-700 mb-4">Ventas por mes</h4>
                <div class="bg-gray-50 rounded-lg p-4" style="height: 300px;">
                    <canvas id="ventasChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Clases personalizadas */
.bg-primary { background-color: #2563eb; }
.text-primary { color: #2563eb; }
.border-primary { border-color: #2563eb; }

/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.tab-content {
    animation: fadeIn 0.3s ease-out;
}

/* Transiciones para pestañas */
.tab-btn {
    transition: all 0.2s;
    cursor: pointer;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Función para cambiar de pestaña
function showTab(tabName) {
    // Ocultar todos los contenidos
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.add('hidden');
        tab.classList.remove('block');
    });
    
    // Desactivar todos los botones
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active', 'border-primary', 'text-primary');
        btn.classList.add('text-gray-500');
    });
    
    // Mostrar el tab seleccionado
    const tabContent = document.getElementById('tab-' + tabName);
    tabContent.classList.remove('hidden');
    tabContent.classList.add('block');
    
    // Activar el botón clickeado
    event.target.classList.add('active', 'border-primary', 'text-primary');
    event.target.classList.remove('text-gray-500');
}

// Función para imprimir etiqueta
function imprimirEtiqueta(id) {
    window.open('etiqueta.php?id=' + id, '_blank', 'width=400,height=300');
}

// Función para ver historial
function verHistorial(id) {
    window.location.href = 'movimientos.php?id=' + id;
}

// Gráfico de ventas
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('ventasChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($meses); ?>,
                datasets: [{
                    label: 'Unidades vendidas',
                    data: <?php echo json_encode($ventas_mensuales); ?>,
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    borderWidth: 2,
                    pointBackgroundColor: 'white',
                    pointBorderColor: '#2563eb',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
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
                        bodyColor: '#e5e7eb'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#e5e7eb',
                            drawBorder: false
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
    }
});
</script>

<?php include '../footer.php'; ?>