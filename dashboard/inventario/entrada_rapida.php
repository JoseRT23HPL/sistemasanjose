<?php
// file: /dashboard/productos/entrada_rapida.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

$error = '';
$success = '';
$producto_encontrado = null;

// Buscar por código de barras (viene del escáner)
if (isset($_GET['codigo'])) {
    $codigo = trim($_GET['codigo']);
    
    $producto_encontrado = $conn->query("
        SELECT * FROM productos 
        WHERE codigo_barras = '$codigo' AND activo = 1
    ")->fetch_assoc();
    
    if (!$producto_encontrado) {
        $error = "Producto no encontrado con código: $codigo";
    }
}

// Procesar entrada
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_producto = (int)($_POST['id_producto'] ?? 0);
    $cantidad = (int)($_POST['cantidad'] ?? 0);
    $motivo = trim($_POST['motivo'] ?? 'Entrada por escáner');
    
    if ($cantidad <= 0) {
        $error = 'La cantidad debe ser mayor a cero';
    } else {
        // Obtener producto
        $producto = $conn->query("SELECT * FROM productos WHERE id = $id_producto")->fetch_assoc();
        
        if ($producto) {
            $stock_anterior = $producto['stock_actual'];
            $stock_nuevo = $stock_anterior + $cantidad;
            
            // Iniciar transacción
            $conn->begin_transaction();
            
            try {
                // Actualizar stock
                $conn->query("UPDATE productos SET stock_actual = $stock_nuevo WHERE id = $id_producto");
                
                // Registrar movimiento
                $stmt = $conn->prepare("
                    INSERT INTO movimientos_inventario 
                    (id_producto, tipo, cantidad, stock_anterior, stock_nuevo, motivo, id_usuario) 
                    VALUES (?, 'entrada', ?, ?, ?, ?, ?)
                ");
                $stmt->bind_param("iiiisi", $id_producto, $cantidad, $stock_anterior, $stock_nuevo, $motivo, $_SESSION['user_id']);
                $stmt->execute();
                
                $conn->commit();
                $success = "Entrada registrada: +$cantidad unidades a " . $producto['nombre'];
                
                // Limpiar para siguiente entrada
                $producto_encontrado = null;
                
            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Error al registrar entrada: ' . $e->getMessage();
            }
        }
    }
}

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-barcode text-primary"></i>
            Entrada Rápida por Escáner
        </h1>
        <p class="text-gray-500 mt-1">Escanea productos y registra entradas de stock en segundos</p>
    </div>
    <a href="/sistemasanjose/dashboard/productos/index.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
        <i class="fas fa-arrow-left"></i>
        <span>Volver a Productos</span>
    </a>
</div>

<div class="max-w-3xl mx-auto">
    <!-- Instrucciones -->
    <div class="bg-blue-50 border-l-4 border-primary rounded-lg p-4 mb-6 flex items-start gap-4">
        <div class="p-2 bg-primary/10 rounded-lg">
            <i class="fas fa-info-circle text-primary text-2xl"></i>
        </div>
        <div>
            <h4 class="font-semibold text-gray-800 mb-2">Modo de uso:</h4>
            <ul class="space-y-1 text-sm text-gray-600">
                <li>1. Escanea el código de barras con la pistola</li>
                <li>2. El producto se cargará automáticamente</li>
                <li>3. Ingresa la cantidad y motivo</li>
                <li>4. Confirma la entrada</li>
            </ul>
        </div>
    </div>
    
    <!-- Buscador por escáner -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8 mb-6 text-center">
        <div class="mb-6">
            <div class="w-20 h-20 bg-primary/10 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-barcode text-primary text-4xl"></i>
            </div>
            <h2 class="text-xl font-bold text-gray-800">Escanear Producto</h2>
        </div>
        
        <form method="GET" class="max-w-md mx-auto" autocomplete="off">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="flex-1 relative">
                    <i class="fas fa-camera absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" name="codigo" id="codigoInput" 
                           value="<?php echo htmlspecialchars($_GET['codigo'] ?? ''); ?>"
                           placeholder="Código de barras"
                           class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all text-center text-lg"
                           autofocus>
                </div>
                <button type="submit" 
                        class="px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md flex items-center justify-center gap-2">
                    <i class="fas fa-search"></i>
                    <span>Buscar</span>
                </button>
            </div>
            <p class="text-xs text-gray-500 mt-3">
                <i class="fas fa-info-circle mr-1"></i>
                Enfoca la pistola al código de barras y escanea
            </p>
        </form>
    </div>
    
    <!-- Mensajes de alerta -->
    <?php if ($error): ?>
        <div class="bg-red-50 border-l-4 border-danger rounded-lg p-4 mb-6 flex items-start gap-3">
            <i class="fas fa-exclamation-circle text-danger text-xl mt-0.5"></i>
            <p class="text-red-700"><?php echo $error; ?></p>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="bg-green-50 border-l-4 border-success rounded-lg p-4 mb-6 flex items-start gap-3">
            <i class="fas fa-check-circle text-success text-xl mt-0.5"></i>
            <p class="text-green-700"><?php echo $success; ?></p>
        </div>
    <?php endif; ?>
    
    <!-- Formulario de entrada si hay producto -->
    <?php if ($producto_encontrado): ?>
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 mb-6 animate-fadeIn">
            <div class="flex justify-between items-center mb-6 pb-4 border-b border-gray-100">
                <h3 class="text-xl font-bold text-gray-800">Producto Encontrado</h3>
                <span class="px-3 py-1 bg-green-100 text-green-600 rounded-full text-sm font-semibold">
                    ACTIVO
                </span>
            </div>
            
            <div class="flex flex-col md:flex-row gap-6 mb-6">
                <!-- Imagen del producto -->
                <div class="w-full md:w-48 h-48 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                    <img src="<?php echo $producto_encontrado['imagen_url'] ?: '/sistemasanjose/assets/images/no-image.png'; ?>" 
                         alt="<?php echo htmlspecialchars($producto_encontrado['nombre']); ?>"
                         class="w-full h-full object-contain">
                </div>
                
                <!-- Información del producto -->
                <div class="flex-1 space-y-4">
                    <div class="pb-2 border-b border-dashed border-gray-200">
                        <p class="text-xs text-gray-500 mb-1">Código de barras</p>
                        <p class="font-mono text-lg bg-gray-50 px-3 py-2 rounded-lg inline-block">
                            <?php echo $producto_encontrado['codigo_barras'] ?: 'Sin código'; ?>
                        </p>
                    </div>
                    
                    <div class="pb-2 border-b border-dashed border-gray-200">
                        <p class="text-xs text-gray-500 mb-1">Nombre del producto</p>
                        <p class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($producto_encontrado['nombre']); ?></p>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-xs text-gray-500 mb-1">Stock actual</p>
                            <p class="text-2xl font-bold text-primary"><?php echo $producto_encontrado['stock_actual']; ?></p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 mb-1">Stock mínimo</p>
                            <p class="text-2xl font-bold text-gray-600"><?php echo $producto_encontrado['stock_minimo']; ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <form method="POST" class="space-y-6">
                <input type="hidden" name="id_producto" value="<?php echo $producto_encontrado['id']; ?>">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Cantidad a agregar <span class="text-danger">*</span>
                        </label>
                        <input type="number" name="cantidad" min="1" value="1" required
                               class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all text-lg"
                               autofocus>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Motivo de entrada</label>
                        <select name="motivo" class="w-full px-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                            <option value="Compra a proveedor">🛒 Compra a proveedor</option>
                            <option value="Devolución">🔄 Devolución</option>
                            <option value="Ajuste de inventario">📊 Ajuste de inventario</option>
                            <option value="Transferencia">📦 Transferencia</option>
                            <option value="Otro">❓ Otro</option>
                        </select>
                    </div>
                </div>
                
                <div class="bg-green-50 rounded-lg p-4 text-right">
                    <p class="text-sm text-gray-600 mb-1">Stock después de la entrada:</p>
                    <p class="text-2xl font-bold">
                        <span class="text-gray-500"><?php echo $producto_encontrado['stock_actual']; ?></span>
                        <span class="text-gray-400 mx-2">→</span>
                        <span class="text-success"><?php echo $producto_encontrado['stock_actual'] + 1; ?> unidades</span>
                    </p>
                </div>
                
                <div class="flex flex-col sm:flex-row gap-3 pt-4">
                    <button type="submit" 
                            class="flex-1 px-6 py-3 bg-success text-white rounded-lg hover:bg-green-600 transition-all shadow-sm hover:shadow-md flex items-center justify-center gap-2">
                        <i class="fas fa-save"></i>
                        <span>Registrar Entrada</span>
                    </button>
                    <a href="entrada_rapida.php" 
                       class="flex-1 px-6 py-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                        <i class="fas fa-barcode"></i>
                        <span>Escanear otro</span>
                    </a>
                </div>
            </form>
        </div>
    <?php endif; ?>
    
    <!-- Accesos rápidos -->
    <div class="mt-8">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Accesos Rápidos</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <a href="/sistemasanjose/dashboard/productos/index.php" 
               class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
                <div class="p-3 bg-primary/10 rounded-lg group-hover:bg-primary transition-colors">
                    <i class="fas fa-list text-primary group-hover:text-white"></i>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-800">Lista de Productos</h4>
                    <p class="text-xs text-gray-500 mt-1">Ver inventario</p>
                </div>
            </a>
            
            <a href="/sistemasanjose/dashboard/productos/nuevo.php" 
               class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
                <div class="p-3 bg-green-100 rounded-lg group-hover:bg-green-500 transition-colors">
                    <i class="fas fa-plus text-green-600 group-hover:text-white"></i>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-800">Nuevo Producto</h4>
                    <p class="text-xs text-gray-500 mt-1">Agregar al catálogo</p>
                </div>
            </a>
            
            <a href="/sistemasanjose/dashboard/ventas/index.php" 
               class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
                <div class="p-3 bg-purple-100 rounded-lg group-hover:bg-purple-500 transition-colors">
                    <i class="fas fa-shopping-cart text-purple-600 group-hover:text-white"></i>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-800">Punto de Venta</h4>
                    <p class="text-xs text-gray-500 mt-1">Ir a ventas</p>
                </div>
            </a>
        </div>
    </div>
</div>

<style>
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-fadeIn {
    animation: fadeIn 0.3s ease-out;
}

/* Clases personalizadas para Tailwind */
.bg-primary { background-color: #2563eb; }
.bg-primary-dark { background-color: #1d4ed8; }
.text-primary { color: #2563eb; }
.border-primary { border-color: #2563eb; }
.bg-success { background-color: #10b981; }
.text-success { color: #10b981; }
.bg-danger { background-color: #ef4444; }
.text-danger { color: #ef4444; }
.border-danger { border-color: #ef4444; }
</style>

<script>
// Auto-enfocar el campo de escaneo
document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('codigoInput');
    if (input) {
        input.focus();
        
        // Si hay un producto, enfocar el campo de cantidad
        <?php if ($producto_encontrado): ?>
            document.querySelector('input[name="cantidad"]').focus();
        <?php endif; ?>
    }
});

// Sonido de confirmación (opcional)
function playBeep() {
    const audio = new Audio('/sistemasanjose/assets/sounds/beep.mp3');
    audio.play().catch(e => console.log('No se pudo reproducir sonido'));
}

// Efecto visual al escanear
document.getElementById('codigoInput')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        this.classList.add('animate-pulse');
        setTimeout(() => this.classList.remove('animate-pulse'), 300);
    }
});
</script>

<?php include '../footer.php'; ?>