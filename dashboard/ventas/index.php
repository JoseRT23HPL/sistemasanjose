<?php
// file: /dashboard/ventas/index.php - VERSIÓN COMPLETA CORREGIDA
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

// Inicializar carrito si no existe
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// Agregar producto al carrito (vía GET por escáner o búsqueda)
if (isset($_GET['agregar'])) {
    $codigo = $_GET['agregar'];
    
    // Buscar producto por código de barras o ID
    $producto = $conn->query("
        SELECT p.*, c.nombre as categoria, m.nombre as marca 
        FROM productos p
        LEFT JOIN categorias c ON p.id_categoria = c.id
        LEFT JOIN marcas m ON p.id_marca = m.id
        WHERE (p.codigo_barras = '$codigo' OR p.id = '$codigo') 
        AND p.activo = 1 AND p.stock_actual > 0
    ")->fetch_assoc();
    
    if ($producto) {
        $encontrado = false;
        $indice = 0;
        
        // Buscar si ya está en el carrito (SIN usar &)
        foreach ($_SESSION['carrito'] as $indice => $item) {
            if ($item['id'] == $producto['id']) {
                $encontrado = true;
                break;
            }
        }
        
        if ($encontrado) {
            // Incrementar cantidad usando índice
            $_SESSION['carrito'][$indice]['cantidad']++;
        } else {
            // Agregar nuevo producto
            $_SESSION['carrito'][] = [
                'id' => $producto['id'],
                'codigo' => $producto['codigo_barras'],
                'nombre' => $producto['nombre'],
                'precio' => $producto['precio_venta'],
                'cantidad' => 1,
                'stock' => $producto['stock_actual'],
                'imagen' => $producto['imagen_url']
            ];
        }
    }
}

// Quitar producto del carrito
if (isset($_GET['quitar'])) {
    $index = (int)$_GET['quitar'];
    if (isset($_SESSION['carrito'][$index])) {
        unset($_SESSION['carrito'][$index]);
        $_SESSION['carrito'] = array_values($_SESSION['carrito']); // Reindexar
    }
}

// Vaciar carrito
if (isset($_GET['vaciar'])) {
    $_SESSION['carrito'] = [];
}

// Actualizar cantidades (vía POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar'])) {
    foreach ($_POST['cantidad'] as $index => $cantidad) {
        if (isset($_SESSION['carrito'][$index])) {
            $cantidad = max(1, min($cantidad, $_SESSION['carrito'][$index]['stock']));
            $_SESSION['carrito'][$index]['cantidad'] = $cantidad;
        }
    }
}

// Calcular totales
$subtotal = 0;
foreach ($_SESSION['carrito'] as $item) {
    $subtotal += $item['precio'] * $item['cantidad'];
}
$iva = $subtotal * 0.16; // 16% de IVA
$total = $subtotal + $iva;

include '../header.php';
?>

<!-- Dashboard Header (simplificado para punto de venta) -->
<div class="mb-6 flex justify-between items-center">
    <h1 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
        <i class="fas fa-cash-register text-primary"></i>
        Punto de Venta
    </h1>
    <a href="/sistemasanjose/dashboard/ventas/historial.php" 
       class="text-sm text-primary hover:text-primary-dark flex items-center gap-1">
        <i class="fas fa-history"></i>
        Ver Historial
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 h-[calc(100vh-12rem)]">
    <!-- Panel izquierdo - Búsqueda y productos sugeridos (ocupa 1 columna) -->
    <div class="lg:col-span-1 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col h-full">
        <!-- Header del panel -->
        <div class="px-4 py-3 bg-gradient-to-r from-primary to-secondary text-white">
            <h2 class="font-semibold flex items-center gap-2">
                <i class="fas fa-search"></i>
                Buscar Productos
            </h2>
        </div>
        
        <!-- Búsqueda -->
        <div class="p-4 border-b border-gray-100">
            <div class="relative">
                <i class="fas fa-barcode absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" id="buscarProducto" 
                       placeholder="Código o nombre del producto..."
                       class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                       autofocus>
            </div>
            <div id="resultadosBusqueda" class="mt-2 max-h-80 overflow-y-auto border border-gray-100 rounded-lg hidden absolute z-50 bg-white shadow-lg w-96"></div>
        </div>
        
        <!-- Productos con stock bajo (sugerencias) -->
        <div class="flex-1 overflow-y-auto p-4">
            <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">
                Productos con stock bajo
            </h3>
            <div class="space-y-2">
                <?php
                $bajo_stock = $conn->query("
                    SELECT * FROM productos 
                    WHERE stock_actual <= stock_minimo 
                    AND activo = 1 
                    ORDER BY stock_actual ASC 
                    LIMIT 6
                ");
                
                while($prod = $bajo_stock->fetch_assoc()):
                ?>
                <div onclick="agregarAlCarrito(<?php echo $prod['id']; ?>)" 
                     class="flex items-center gap-3 p-2 bg-gray-50 rounded-lg hover:bg-primary hover:text-white transition-all cursor-pointer group">
                    <!-- IMAGEN CORREGIDA -->
                    <div class="w-12 h-12 bg-gray-200 rounded-lg flex-shrink-0 flex items-center justify-center overflow-hidden">
                        <img src="<?php echo $prod['imagen_url'] ?: '/sistemasanjose/assets/images/no-image.png'; ?>" 
                             alt="<?php echo htmlspecialchars($prod['nombre']); ?>"
                             class="w-full h-full object-cover">
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium truncate group-hover:text-white"><?php echo htmlspecialchars($prod['nombre']); ?></p>
                        <p class="text-xs group-hover:text-white/80">Stock: <?php echo $prod['stock_actual']; ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-bold text-primary group-hover:text-white">$<?php echo number_format($prod['precio_venta'], 2); ?></p>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
    
    <!-- Panel derecho - Carrito de ventas (ocupa 2 columnas) con SCROLL y BOTONES FIJOS -->
    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col h-full">
        <!-- Header del carrito -->
        <div class="px-4 py-3 bg-gradient-to-r from-green-500 to-green-600 text-white flex justify-between items-center flex-shrink-0">
            <h2 class="font-semibold flex items-center gap-2">
                <i class="fas fa-shopping-cart"></i>
                Venta Actual
            </h2>
            <?php if (!empty($_SESSION['carrito'])): ?>
                <a href="?vaciar=1" 
                   class="px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-all text-sm flex items-center gap-1"
                   onclick="return confirm('¿Vaciar carrito?')">
                    <i class="fas fa-trash"></i>
                    Vaciar
                </a>
            <?php endif; ?>
        </div>
        
        <?php if (empty($_SESSION['carrito'])): ?>
            <!-- Carrito vacío -->
            <div class="flex-1 flex flex-col items-center justify-center p-8">
                <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-shopping-cart text-gray-400 text-4xl"></i>
                </div>
                <p class="text-gray-500 text-lg mb-2">El carrito está vacío</p>
                <p class="text-sm text-gray-400">Busca productos y agrégalos aquí</p>
            </div>
        <?php else: ?>
            <!-- Items del carrito con SCROLL y botones FIJOS -->
            <form method="POST" id="carritoForm" class="flex-1 flex flex-col h-full">
                <!-- Área de productos con scroll -->
                <div class="flex-1 overflow-y-auto p-4 space-y-3" style="max-height: calc(100vh - 280px);">
                    <?php foreach ($_SESSION['carrito'] as $index => $item): ?>
                    <div class="flex gap-3 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                        <!-- IMAGEN -->
                        <div class="w-16 h-16 bg-gray-200 rounded-lg flex-shrink-0 flex items-center justify-center overflow-hidden">
                            <img src="<?php echo $item['imagen'] ?: '/sistemasanjose/assets/images/no-image.png'; ?>" 
                                 alt="<?php echo htmlspecialchars($item['nombre']); ?>"
                                 class="w-full h-full object-cover">
                        </div>
                        
                        <!-- Información -->
                        <div class="flex-1 min-w-0">
                            <div class="flex justify-between items-start">
                                <p class="font-medium text-gray-800 truncate"><?php echo htmlspecialchars($item['nombre']); ?></p>
                                <a href="?quitar=<?php echo $index; ?>" 
                                   class="p-1 text-gray-400 hover:text-red-600 transition-colors"
                                   onclick="return confirm('¿Quitar producto?')">
                                    <i class="fas fa-times"></i>
                                </a>
                            </div>
                            
                            <div class="flex flex-wrap items-center gap-3 mt-2">
                                <span class="text-sm font-semibold text-primary">$<?php echo number_format($item['precio'], 2); ?></span>
                                
                                <div class="flex items-center gap-1">
                                    <button type="button" 
                                            onclick="cambiarCantidad(<?php echo $index; ?>, -1)"
                                            class="w-7 h-7 flex items-center justify-center bg-white border border-gray-200 rounded-lg hover:bg-primary hover:text-white transition-colors">
                                        <i class="fas fa-minus text-xs"></i>
                                    </button>
                                    <input type="number" name="cantidad[<?php echo $index; ?>]" 
                                           value="<?php echo $item['cantidad']; ?>" 
                                           min="1" max="<?php echo $item['stock']; ?>"
                                           class="w-14 h-7 text-center border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20"
                                           onchange="actualizarSubtotal()">
                                    <button type="button" 
                                            onclick="cambiarCantidad(<?php echo $index; ?>, 1)"
                                            class="w-7 h-7 flex items-center justify-center bg-white border border-gray-200 rounded-lg hover:bg-primary hover:text-white transition-colors">
                                        <i class="fas fa-plus text-xs"></i>
                                    </button>
                                </div>
                                
                                <span class="text-sm font-bold text-green-600 ml-auto">
                                    $<?php echo number_format($item['precio'] * $item['cantidad'], 2); ?>
                                </span>
                            </div>
                            
                            <p class="text-xs text-gray-500 mt-1">Stock disponible: <?php echo $item['stock']; ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Totales y botones - SIEMPRE VISIBLES -->
                <div class="border-t border-gray-100 bg-gray-50 p-4 space-y-3 sticky bottom-0">
                    <div class="space-y-1">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Subtotal:</span>
                            <span class="font-medium">$<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">IVA (16%):</span>
                            <span class="font-medium">$<?php echo number_format($iva, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-lg font-bold pt-2 border-t border-gray-200">
                            <span class="text-gray-800">TOTAL:</span>
                            <span class="text-primary">$<?php echo number_format($total, 2); ?></span>
                        </div>
                    </div>
                    
                    <div class="flex gap-3">
                        <button type="submit" name="actualizar" 
                                class="flex-1 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-all flex items-center justify-center gap-2">
                            <i class="fas fa-sync-alt"></i>
                            Actualizar
                        </button>
                        <button type="button" onclick="procesarVenta()" 
                                class="flex-1 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md flex items-center justify-center gap-2">
                            <i class="fas fa-cash-register"></i>
                            Cobrar
                        </button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Modal para procesar pago -->
<div id="pagoModal" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-50">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full mx-4 animate-fadeIn">
        <div class="flex justify-between items-center p-4 border-b border-gray-100">
            <h2 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-cash-register text-primary"></i>
                Procesar Pago
            </h2>
            <button onclick="cerrarModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="p-4">
            <div class="bg-blue-50 rounded-lg p-4 mb-4 text-center">
                <p class="text-sm text-gray-600 mb-1">Total a cobrar</p>
                <p class="text-3xl font-bold text-primary">$<?php echo number_format($total, 2); ?></p>
            </div>
            
            <form id="pagoForm" method="POST" action="procesar.php">
                <input type="hidden" name="total" value="<?php echo $total; ?>">
                <input type="hidden" name="subtotal" value="<?php echo $subtotal; ?>">
                <input type="hidden" name="iva" value="<?php echo $iva; ?>">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Método de pago</label>
                    <select name="metodo_pago" id="metodoPago" 
                            class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                        <option value="efectivo">💰 Efectivo</option>
                        <option value="tarjeta">💳 Tarjeta</option>
                        <option value="transferencia">📱 Transferencia</option>
                        <option value="mixto">🔄 Mixto</option>
                    </select>
                </div>
                
                <div id="efectivoFields">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Monto recibido</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">$</span>
                            <input type="number" name="monto_recibido" step="0.01" min="<?php echo $total; ?>"
                                   value="<?php echo $total; ?>"
                                   class="w-full pl-8 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                        </div>
                    </div>
                    
                    <div class="mb-4 p-3 bg-green-50 rounded-lg">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Cambio</label>
                        <div id="cambioDisplay" class="text-2xl font-bold text-green-600 text-center">$0.00</div>
                    </div>
                </div>
                
                <div id="tarjetaFields" class="hidden">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Número de autorización</label>
                        <input type="text" name="autorizacion" placeholder="Código de autorización"
                               class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    </div>
                </div>
                
                <div id="mixtoFields" class="hidden">
                    <div class="grid grid-cols-2 gap-3 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Efectivo</label>
                            <input type="number" name="efectivo_mixto" step="0.01" min="0"
                                   class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tarjeta</label>
                            <input type="number" name="tarjeta_mixto" step="0.01" min="0"
                                   class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                        </div>
                    </div>
                </div>
                
                <button type="submit" 
                        class="w-full px-4 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md flex items-center justify-center gap-2">
                    <i class="fas fa-check"></i>
                    Confirmar Venta
                </button>
            </form>
        </div>
    </div>
</div>

<style>
/* Resultados de búsqueda */
.resultado-item {
    @apply p-3 border-b border-gray-100 cursor-pointer hover:bg-gray-50 transition-colors flex items-center gap-3;
}

.resultado-item img {
    @apply w-10 h-10 rounded-lg object-cover;
}

.resultado-info {
    @apply flex-1;
}

.resultado-info small {
    @apply text-gray-500 block;
}

/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}

.animate-fadeIn {
    animation: fadeIn 0.3s ease-out;
}

/* Asegurar que el sticky funcione */
.sticky {
    position: sticky;
    bottom: 0;
    z-index: 10;
}
</style>

<script>
let timeoutId;

// Búsqueda en tiempo real
document.getElementById('buscarProducto').addEventListener('input', function() {
    clearTimeout(timeoutId);
    const termino = this.value;
    
    if (termino.length >= 2) {
        timeoutId = setTimeout(() => {
            fetch(`ajax.php?buscar=${encodeURIComponent(termino)}`)
                .then(response => response.json())
                .then(data => {
                    const resultados = document.getElementById('resultadosBusqueda');
                    if (data.length > 0) {
                       resultados.innerHTML = data.map(p => `
                            <div class="resultado-item" onclick="agregarAlCarrito(${p.id})">
                                <div class="w-10 h-10 bg-gray-200 rounded-lg flex-shrink-0 flex items-center justify-center overflow-hidden">
                                    <img src="${p.imagen || '/sistemasanjose/assets/images/no-image.png'}" 
                                        alt="${p.nombre}"
                                        class="w-full h-full object-cover">
                                </div>
                                <div class="resultado-info flex-1 min-w-0">
                                    <strong class="block truncate">${p.nombre}</strong>
                                    <small class="text-gray-500 block">$${p.precio} | Stock: ${p.stock}</small>
                                </div>
                            </div>
                        `).join('');
                        resultados.style.display = 'block';
                    } else {
                        resultados.style.display = 'none';
                    }
                });
        }, 300);
    } else {
        document.getElementById('resultadosBusqueda').style.display = 'none';
    }
});

function agregarAlCarrito(id) {
    window.location.href = `?agregar=${id}`;
}

function cambiarCantidad(index, cambio) {
    const input = document.querySelector(`input[name="cantidad[${index}]"]`);
    let nuevaCantidad = parseInt(input.value) + cambio;
    const max = parseInt(input.max);
    
    if (nuevaCantidad >= 1 && nuevaCantidad <= max) {
        input.value = nuevaCantidad;
        actualizarSubtotal();
    }
}

function actualizarSubtotal() {
    document.getElementById('carritoForm').submit();
}

function procesarVenta() {
    document.getElementById('pagoModal').classList.remove('hidden');
}

function cerrarModal() {
    document.getElementById('pagoModal').classList.add('hidden');
}

// Calcular cambio
document.querySelector('input[name="monto_recibido"]')?.addEventListener('input', function() {
    const total = <?php echo $total; ?>;
    const monto = parseFloat(this.value) || 0;
    const cambio = monto - total;
    document.getElementById('cambioDisplay').textContent = '$' + cambio.toFixed(2);
});

// Cambiar método de pago
document.getElementById('metodoPago')?.addEventListener('change', function() {
    const metodo = this.value;
    document.getElementById('efectivoFields').style.display = metodo === 'efectivo' ? 'block' : 'none';
    document.getElementById('tarjetaFields').style.display = metodo === 'tarjeta' ? 'block' : 'none';
    document.getElementById('mixtoFields').style.display = metodo === 'mixto' ? 'block' : 'none';
    
    if (metodo === 'mixto') {
        document.getElementById('efectivoFields').style.display = 'none';
        document.getElementById('tarjetaFields').style.display = 'none';
    }
});

// Cerrar modal al hacer clic fuera
window.onclick = function(event) {
    const modal = document.getElementById('pagoModal');
    if (event.target == modal) {
        cerrarModal();
    }
}
</script>

<?php include '../footer.php'; ?>