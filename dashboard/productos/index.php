<?php
// file: /dashboard/productos/index.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

// Obtener parámetros de búsqueda
$search = $_GET['search'] ?? '';
$categoria = $_GET['categoria'] ?? '';
$marca = $_GET['marca'] ?? '';
$stock = $_GET['stock'] ?? '';

// Construir query con filtros
$where = ["p.activo = 1"];
$params = [];
$types = "";

if (!empty($search)) {
    $where[] = "(p.nombre LIKE ? OR p.codigo_barras LIKE ? OR p.descripcion LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if (!empty($categoria)) {
    $where[] = "p.id_categoria = ?";
    $params[] = $categoria;
    $types .= "i";
}

if (!empty($marca)) {
    $where[] = "p.id_marca = ?";
    $params[] = $marca;
    $types .= "i";
}

if ($stock == 'bajo') {
    $where[] = "p.stock_actual <= p.stock_minimo";
} elseif ($stock == 'agotado') {
    $where[] = "p.stock_actual = 0";
}

$where_clause = implode(" AND ", $where);

// Paginación
$page = (int)($_GET['page'] ?? 1);
$limit = 20;
$offset = ($page - 1) * $limit;

// Contar total de registros
$count_sql = "SELECT COUNT(*) as total FROM productos p WHERE $where_clause";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

// Obtener productos
$sql = "SELECT p.*, c.nombre as categoria, m.nombre as marca 
        FROM productos p 
        LEFT JOIN categorias c ON p.id_categoria = c.id 
        LEFT JOIN marcas m ON p.id_marca = m.id 
        WHERE $where_clause 
        ORDER BY p.fecha_creacion DESC 
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $params[] = $limit;
    $params[] = $offset;
    $stmt->bind_param($types . "ii", ...$params);
} else {
    $stmt->bind_param("ii", $limit, $offset);
}
$stmt->execute();
$productos = $stmt->get_result();

// Obtener categorías y marcas para los filtros
$categorias = $conn->query("SELECT * FROM categorias WHERE activo = 1 ORDER BY nombre");
$marcas = $conn->query("SELECT * FROM marcas WHERE activo = 1 ORDER BY nombre");

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-box text-primary"></i>
            Productos
        </h1>
        <p class="text-gray-500 mt-1">Gestiona el catálogo de productos de tu ferretería</p>
    </div>
    <a href="/sistemasanjose/dashboard/productos/nuevo.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md">
        <i class="fas fa-plus"></i>
        <span>Nuevo Producto</span>
    </a>
</div>

<!-- Filtros y búsqueda -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-8">
    <form method="GET" class="space-y-4">
        <!-- Búsqueda -->
        <div class="relative">
            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
            <input type="text" name="search" 
                   value="<?php echo htmlspecialchars($search); ?>"
                   placeholder="Buscar por nombre, código o descripción..." 
                   class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
        </div>
        
        <!-- Filtros -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <select name="categoria" class="px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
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
            
            <select name="marca" class="px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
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
            
            <select name="stock" class="px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                <option value="">📦 Todos los stocks</option>
                <option value="bajo" <?php echo $stock == 'bajo' ? 'selected' : ''; ?>>⚠️ Stock bajo</option>
                <option value="agotado" <?php echo $stock == 'agotado' ? 'selected' : ''; ?>>❌ Agotados</option>
            </select>
            
            <button type="submit" 
                    class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all flex items-center justify-center gap-2">
                <i class="fas fa-filter"></i>
                <span>Filtrar</span>
            </button>
            
            <a href="/sistemasanjose/dashboard/productos/index.php" 
               class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                <i class="fas fa-times"></i>
                <span>Limpiar</span>
            </a>
        </div>
        
        <!-- Resultados de búsqueda -->
        <div class="text-sm text-gray-500">
            <i class="fas fa-info-circle mr-1"></i>
            Se encontraron <span class="font-semibold text-primary"><?php echo $total; ?></span> productos
            <?php if (!empty($search) || !empty($categoria) || !empty($marca) || !empty($stock)): ?>
                con los filtros aplicados
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Tabla de productos -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Imagen</th>
                    <th class="px-4 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Código</th>
                    <th class="px-4 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Producto</th>
                    <th class="px-4 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Categoría</th>
                    <th class="px-4 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Marca</th>
                    <th class="px-4 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Precio</th>
                    <th class="px-4 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Stock</th>
                    <th class="px-4 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Estado</th>
                    <th class="px-4 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if ($productos->num_rows > 0): ?>
                    <?php while($p = $productos->fetch_assoc()): ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <!-- Imagen -->
                            <td class="px-4 py-3">
                                <div class="w-12 h-12 bg-gray-100 rounded-lg overflow-hidden border border-gray-200">
                                    <img src="<?php echo $p['imagen_url'] ?: '/sistemasanjose/assets/images/images.png'; ?>" 
                                         alt="<?php echo htmlspecialchars($p['nombre']); ?>"
                                         class="w-full h-full object-cover">
                                </div>
                            </td>
                            
                            <!-- Código -->
                            <td class="px-4 py-3">
                                <span class="text-sm font-mono text-gray-600">
                                    <?php echo $p['codigo_barras'] ?: '—'; ?>
                                </span>
                            </td>
                            
                            <!-- Producto -->
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($p['nombre']); ?></p>
                                <?php if ($p['descripcion']): ?>
                                    <p class="text-xs text-gray-500 mt-1 truncate max-w-xs">
                                        <?php echo htmlspecialchars(substr($p['descripcion'], 0, 60)); ?>...
                                    </p>
                                <?php endif; ?>
                            </td>
                            
                            <!-- Categoría -->
                            <td class="px-4 py-3">
                                <span class="text-sm text-gray-600"><?php echo $p['categoria'] ?: '—'; ?></span>
                            </td>
                            
                            <!-- Marca -->
                            <td class="px-4 py-3">
                                <span class="text-sm text-gray-600"><?php echo $p['marca'] ?: '—'; ?></span>
                            </td>
                            
                            <!-- Precio -->
                            <td class="px-4 py-3 text-right">
                                <span class="font-semibold text-primary">$<?php echo number_format($p['precio_venta'], 2); ?></span>
                            </td>
                            
                            <!-- Stock -->
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-center">
                                    <?php
                                    $stock_class = '';
                                    $stock_text = '';
                                    if ($p['stock_actual'] <= 0) {
                                        $stock_class = 'bg-red-100 text-red-600';
                                    } elseif ($p['stock_actual'] <= $p['stock_minimo']) {
                                        $stock_class = 'bg-yellow-100 text-yellow-600';
                                    } else {
                                        $stock_class = 'bg-green-100 text-green-600';
                                    }
                                    ?>
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo $stock_class; ?>">
                                        <?php echo $p['stock_actual']; ?> / <?php echo $p['stock_minimo']; ?>
                                    </span>
                                </div>
                            </td>
                            
                            <!-- Estado -->
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-center">
                                    <?php if ($p['activo']): ?>
                                        <span class="px-3 py-1 bg-green-100 text-green-600 rounded-full text-xs font-semibold">
                                            Activo
                                        </span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 bg-gray-100 text-gray-600 rounded-full text-xs font-semibold">
                                            Inactivo
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            
                            <!-- Acciones -->
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="ver.php?id=<?php echo $p['id']; ?>" 
                                       class="p-2 text-gray-400 hover:text-primary transition-colors"
                                       title="Ver detalles">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="editar.php?id=<?php echo $p['id']; ?>" 
                                       class="p-2 text-gray-400 hover:text-primary transition-colors"
                                       title="Editar">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="ajustar_stock.php?id=<?php echo $p['id']; ?>" 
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
                        <td colspan="9" class="px-4 py-12 text-center">
                            <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-box-open text-gray-400 text-4xl"></i>
                            </div>
                            <p class="text-gray-500 text-lg mb-2">No se encontraron productos</p>
                            <p class="text-sm text-gray-400 mb-4">Intenta con otros filtros o crea un nuevo producto</p>
                            <a href="/sistemasanjose/dashboard/productos/nuevo.php" 
                               class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all">
                                <i class="fas fa-plus"></i>
                                <span>Nuevo Producto</span>
                            </a>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Paginación -->
    <?php if ($total_pages > 1): ?>
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-sm text-gray-600">
                    Mostrando <span class="font-semibold"><?php echo $offset + 1; ?></span> 
                    - <span class="font-semibold"><?php echo min($offset + $limit, $total); ?></span> 
                    de <span class="font-semibold"><?php echo $total; ?></span> productos
                </p>
                
                <div class="flex gap-2">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&categoria=<?php echo $categoria; ?>&marca=<?php echo $marca; ?>&stock=<?php echo $stock; ?>" 
                           class="px-4 py-2 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition-all flex items-center gap-2">
                            <i class="fas fa-chevron-left text-xs"></i>
                            <span>Anterior</span>
                        </a>
                    <?php endif; ?>
                    
                    <div class="flex gap-1">
                        <?php
                        $start = max(1, $page - 2);
                        $end = min($total_pages, $page + 2);
                        for ($i = $start; $i <= $end; $i++):
                        ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&categoria=<?php echo $categoria; ?>&marca=<?php echo $marca; ?>&stock=<?php echo $stock; ?>" 
                               class="w-10 h-10 flex items-center justify-center rounded-lg transition-all
                                      <?php echo $i == $page 
                                          ? 'bg-primary text-white' 
                                          : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50'; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&categoria=<?php echo $categoria; ?>&marca=<?php echo $marca; ?>&stock=<?php echo $stock; ?>" 
                           class="px-4 py-2 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 transition-all flex items-center gap-2">
                            <span>Siguiente</span>
                            <i class="fas fa-chevron-right text-xs"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
/* Animaciones suaves */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

tr {
    animation: fadeIn 0.3s ease-out;
}

/* Clases personalizadas */
.bg-primary { background-color: #2563eb; }
.bg-primary-dark { background-color: #1d4ed8; }
.text-primary { color: #2563eb; }
.hover\:bg-primary:hover { background-color: #2563eb; }
</style>

<script>
function ajustarStock(id) {
    window.location.href = 'ajustar_stock.php?id=' + id;
}
</script>

<?php include '../footer.php'; ?>