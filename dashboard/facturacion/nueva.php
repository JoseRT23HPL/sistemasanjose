<?php
// file: /dashboard/facturacion/nueva.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

// Inicializar carrito de factura si no existe
if (!isset($_SESSION['factura_temp'])) {
    $_SESSION['factura_temp'] = [
        'id_cliente' => null,
        'items' => [],
        'subtotal' => 0,
        'impuesto' => 0,
        'total' => 0
    ];
}

// Obtener clientes para el selector
$clientes = $conn->query("SELECT id, nombre, apellidos, documento FROM clientes WHERE activo = 1 ORDER BY nombre");

// Agregar producto (por GET para escáner)
if (isset($_GET['agregar'])) {
    $codigo = $_GET['agregar'];
    $producto = $conn->query("
        SELECT * FROM productos 
        WHERE (codigo_barras = '$codigo' OR id = '$codigo') AND activo = 1
    ")->fetch_assoc();
    
    if ($producto) {
        $encontrado = false;
        foreach ($_SESSION['factura_temp']['items'] as &$item) {
            if ($item['id'] == $producto['id']) {
                $item['cantidad']++;
                $encontrado = true;
                break;
            }
        }
        if (!$encontrado) {
            $_SESSION['factura_temp']['items'][] = [
                'id' => $producto['id'],
                'codigo' => $producto['codigo_barras'],
                'nombre' => $producto['nombre'],
                'precio' => $producto['precio_venta'],
                'cantidad' => 1,
                'stock' => $producto['stock_actual']
            ];
        }
        recalcularTotales();
    }
}

// Quitar producto
if (isset($_GET['quitar'])) {
    $index = (int)$_GET['quitar'];
    if (isset($_SESSION['factura_temp']['items'][$index])) {
        unset($_SESSION['factura_temp']['items'][$index]);
        $_SESSION['factura_temp']['items'] = array_values($_SESSION['factura_temp']['items']);
        recalcularTotales();
    }
}

// Vaciar factura
if (isset($_GET['vaciar'])) {
    $_SESSION['factura_temp'] = [
        'id_cliente' => null,
        'items' => [],
        'subtotal' => 0,
        'impuesto' => 0,
        'total' => 0
    ];
}

// Actualizar cliente
if (isset($_POST['id_cliente'])) {
    $_SESSION['factura_temp']['id_cliente'] = $_POST['id_cliente'] ?: null;
}

// Actualizar cantidades
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar'])) {
    foreach ($_POST['cantidad'] as $index => $cantidad) {
        if (isset($_SESSION['factura_temp']['items'][$index])) {
            $cantidad = max(1, min($cantidad, $_SESSION['factura_temp']['items'][$index]['stock']));
            $_SESSION['factura_temp']['items'][$index]['cantidad'] = $cantidad;
        }
    }
    recalcularTotales();
}

// Guardar factura
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar'])) {
    if (empty($_SESSION['factura_temp']['items'])) {
        $error = 'Agrega al menos un producto';
    } else {
        $conn->begin_transaction();
        try {
            $folio = 'F-' . date('Ymd') . '-' . rand(1000, 9999);
            
            $stmt = $conn->prepare("
                INSERT INTO facturas (folio, id_cliente, id_usuario, subtotal, impuesto, total, tipo) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $tipo = $_POST['tipo'] ?? 'factura';
            $stmt->bind_param(
                "siiddds",
                $folio,
                $_SESSION['factura_temp']['id_cliente'],
                $_SESSION['user_id'],
                $_SESSION['factura_temp']['subtotal'],
                $_SESSION['factura_temp']['impuesto'],
                $_SESSION['factura_temp']['total'],
                $tipo
            );
            $stmt->execute();
            $factura_id = $conn->insert_id;
            
            foreach ($_SESSION['factura_temp']['items'] as $item) {
                $detalle = $conn->prepare("
                    INSERT INTO detalle_facturas (id_factura, id_producto, descripcion, cantidad, precio_unitario, subtotal) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $descripcion = $item['nombre'];
                $detalle->bind_param(
                    "iisidd",
                    $factura_id,
                    $item['id'],
                    $descripcion,
                    $item['cantidad'],
                    $item['precio'],
                    $item['precio'] * $item['cantidad']
                );
                $detalle->execute();
            }
            
            $conn->commit();
            unset($_SESSION['factura_temp']);
            
            $success = 'Factura guardada correctamente';
            $factura_guardada = $factura_id;
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Error al guardar: ' . $e->getMessage();
        }
    }
}

function recalcularTotales() {
    $subtotal = 0;
    foreach ($_SESSION['factura_temp']['items'] as $item) {
        $subtotal += $item['precio'] * $item['cantidad'];
    }
    $impuesto = $subtotal * 0.16;
    $_SESSION['factura_temp']['subtotal'] = $subtotal;
    $_SESSION['factura_temp']['impuesto'] = $impuesto;
    $_SESSION['factura_temp']['total'] = $subtotal + $impuesto;
}

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-plus-circle text-primary"></i>
            Nueva Factura
        </h1>
        <p class="text-gray-500 mt-1">Crea una nueva factura para tu cliente</p>
    </div>
    <a href="/sistemasanjose/dashboard/facturacion/index.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
        <i class="fas fa-arrow-left"></i>
        <span>Volver a Facturación</span>
    </a>
</div>

<?php if (isset($error)): ?>
    <div class="bg-red-50 border-l-4 border-red-500 rounded-lg p-4 mb-6 flex items-start gap-3">
        <i class="fas fa-exclamation-circle text-red-500 text-xl mt-0.5"></i>
        <p class="text-red-700"><?php echo $error; ?></p>
    </div>
<?php endif; ?>

<?php if (isset($success)): ?>
    <div class="bg-green-50 border-l-4 border-green-500 rounded-lg p-6 mb-6">
        <div class="flex items-start gap-3">
            <i class="fas fa-check-circle text-green-500 text-xl mt-0.5"></i>
            <div class="flex-1">
                <p class="text-green-700 font-medium mb-3"><?php echo $success; ?></p>
                <div class="flex gap-3">
                    <a href="/sistemasanjose/dashboard/facturacion/ver.php?id=<?php echo $factura_guardada; ?>" 
                       class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all">
                        <i class="fas fa-eye"></i>
                        <span>Ver Factura</span>
                    </a>
                    <a href="/sistemasanjose/dashboard/facturacion/nueva.php" 
                       class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
                        <i class="fas fa-plus-circle"></i>
                        <span>Nueva Factura</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if (!isset($success)): ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Panel izquierdo - Búsqueda y cliente -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden sticky top-20">
            <div class="p-4 border-b border-gray-100 bg-gray-50">
                <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-search text-primary"></i>
                    Agregar Productos
                </h3>
            </div>
            <div class="p-4">
                <!-- Buscador -->
                <div class="mb-4">
                    <div class="relative">
                        <i class="fas fa-barcode absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="text" id="buscarProducto" 
                               placeholder="Código o nombre del producto..."
                               class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                               autofocus>
                    </div>
                    <div id="resultadosBusqueda" class="mt-2 max-h-80 overflow-y-auto border border-gray-100 rounded-lg hidden"></div>
                </div>
                
                <!-- Selección de cliente -->
                <div class="pt-4 border-t border-gray-100">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Cliente</label>
                    <select name="id_cliente" id="selectCliente" 
                            class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                        <option value="">👤 Consumidor Final</option>
                        <?php while($c = $clientes->fetch_assoc()): ?>
                            <option value="<?php echo $c['id']; ?>" 
                                <?php echo ($_SESSION['factura_temp']['id_cliente'] ?? '') == $c['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['nombre'] . ' ' . ($c['apellidos'] ?? '') . ' - ' . $c['documento']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <form id="clienteForm" method="POST" class="hidden">
                        <input type="hidden" name="id_cliente" id="id_cliente_input">
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Panel derecho - Items de factura -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 border-b border-gray-100 bg-gray-50 flex justify-between items-center">
                <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-list text-primary"></i>
                    Items de Factura
                </h3>
                <?php if (!empty($_SESSION['factura_temp']['items'])): ?>
                    <a href="?vaciar=1" 
                       class="px-3 py-1 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transition-all text-sm flex items-center gap-1"
                       onclick="return confirm('¿Vaciar factura?')">
                        <i class="fas fa-trash"></i>
                        Vaciar
                    </a>
                <?php endif; ?>
            </div>
            
            <div class="p-4">
                <?php if (empty($_SESSION['factura_temp']['items'])): ?>
                    <div class="text-center py-12">
                        <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-shopping-cart text-gray-400 text-3xl"></i>
                        </div>
                        <p class="text-gray-500">Agrega productos para comenzar</p>
                        <p class="text-sm text-gray-400 mt-1">Busca productos en el panel izquierdo</p>
                    </div>
                <?php else: ?>
                    <form method="POST" id="itemsForm">
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Producto</th>
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Cant.</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Precio</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Subtotal</th>
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php foreach ($_SESSION['factura_temp']['items'] as $index => $item): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-4 py-3">
                                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($item['nombre']); ?></p>
                                            <p class="text-xs text-gray-500"><?php echo $item['codigo'] ?: 'Sin código'; ?></p>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <input type="number" name="cantidad[<?php echo $index; ?>]" 
                                                   value="<?php echo $item['cantidad']; ?>" 
                                                   min="1" max="<?php echo $item['stock']; ?>"
                                                   class="w-16 px-2 py-1 text-center border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                                                   onchange="this.form.submit()">
                                            <p class="text-xs text-gray-400 mt-1">Stock: <?php echo $item['stock']; ?></p>
                                        </td>
                                        <td class="px-4 py-3 text-right font-medium">$<?php echo number_format($item['precio'], 2); ?></td>
                                        <td class="px-4 py-3 text-right font-semibold text-green-600">
                                            $<?php echo number_format($item['precio'] * $item['cantidad'], 2); ?>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <a href="?quitar=<?php echo $index; ?>" 
                                               class="p-1 text-gray-400 hover:text-red-600 transition-colors"
                                               onclick="return confirm('¿Quitar producto?')">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <input type="hidden" name="actualizar" value="1">
                    </form>
                    
                    <!-- Totales -->
                    <div class="mt-6 pt-4 border-t border-gray-100">
                        <div class="flex justify-end">
                            <div class="w-full sm:w-64 space-y-2">
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">Subtotal:</span>
                                    <span class="font-medium">$<?php echo number_format($_SESSION['factura_temp']['subtotal'], 2); ?></span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">IVA (16%):</span>
                                    <span class="font-medium">$<?php echo number_format($_SESSION['factura_temp']['impuesto'], 2); ?></span>
                                </div>
                                <div class="flex justify-between text-lg font-bold pt-2 border-t border-gray-200">
                                    <span class="text-gray-800">TOTAL:</span>
                                    <span class="text-primary">$<?php echo number_format($_SESSION['factura_temp']['total'], 2); ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-6 flex justify-end">
                            <button type="button" onclick="mostrarModalPago()" 
                                    class="px-6 py-3 bg-success text-white rounded-lg hover:bg-green-600 transition-all shadow-sm hover:shadow-md flex items-center gap-2">
                                <i class="fas fa-save"></i>
                                <span>Guardar Factura</span>
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal para tipo de factura -->
<div id="modalTipo" class="fixed inset-0 bg-black/50 flex items-center justify-center hidden z-50">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full mx-4 animate-fadeIn">
        <div class="flex justify-between items-center p-4 border-b border-gray-100">
            <h3 class="text-lg font-semibold text-gray-800">Tipo de Factura</h3>
            <button onclick="cerrarModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-4">
            <form method="POST" id="guardarForm">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Selecciona el tipo:</label>
                    <select name="tipo" 
                            class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                        <option value="factura">📄 Factura (Completa)</option>
                        <option value="boleta">🧾 Boleta (Simplificada)</option>
                        <option value="ticket">🎫 Ticket (Sin RUT)</option>
                    </select>
                </div>
                <button type="submit" name="guardar" 
                        class="w-full px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-check"></i>
                    <span>Confirmar</span>
                </button>
            </form>
        </div>
    </div>
</div>

<style>
/* Resultados de búsqueda */
.resultado-item {
    @apply p-3 border-b border-gray-100 cursor-pointer hover:bg-gray-50 transition-colors flex justify-between items-center;
}

.resultado-item small {
    @apply text-gray-500;
}

/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}

.animate-fadeIn {
    animation: fadeIn 0.3s ease-out;
}

/* Sticky panel */
.sticky {
    position: sticky;
    top: 5rem;
}
</style>

<script>
let timeoutId;

document.getElementById('buscarProducto').addEventListener('input', function() {
    clearTimeout(timeoutId);
    const termino = this.value;
    
    if (termino.length >= 2) {
        timeoutId = setTimeout(() => {
            fetch(`buscar_productos.php?q=${encodeURIComponent(termino)}`)
                .then(response => response.json())
                .then(data => {
                    const resultados = document.getElementById('resultadosBusqueda');
                    if (data.length > 0) {
                        resultados.innerHTML = data.map(p => `
                            <div class="resultado-item" onclick="agregarProducto(${p.id})">
                                <span>${p.nombre}</span>
                                <small>$${p.precio} | Stock: ${p.stock}</small>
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

function agregarProducto(id) {
    window.location.href = `?agregar=${id}`;
}

// Actualizar cliente
document.getElementById('selectCliente').addEventListener('change', function() {
    document.getElementById('id_cliente_input').value = this.value;
    document.getElementById('clienteForm').submit();
});

function mostrarModalPago() {
    document.getElementById('modalTipo').classList.remove('hidden');
}

function cerrarModal() {
    document.getElementById('modalTipo').classList.add('hidden');
}

// Cerrar modal al hacer clic fuera
window.onclick = function(event) {
    const modal = document.getElementById('modalTipo');
    if (event.target == modal) {
        cerrarModal();
    }
}
</script>

<?php endif; ?>

<?php include '../footer.php'; ?>