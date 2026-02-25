<?php
// file: /dashboard/productos/ajustar_stock.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);

// Obtener producto
$producto = $conn->query("SELECT * FROM productos WHERE id = $id")->fetch_assoc();
if (!$producto) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = $_POST['tipo'] ?? '';
    $cantidad = (int)($_POST['cantidad'] ?? 0);
    $motivo = trim($_POST['motivo'] ?? '');
    
    // Validaciones
    if ($cantidad <= 0) {
        $error = 'La cantidad debe ser mayor a cero';
    } elseif (empty($motivo)) {
        $error = 'Debes especificar un motivo';
    } else {
        $stock_anterior = $producto['stock_actual'];
        $stock_nuevo = $stock_anterior;
        
        // Calcular nuevo stock según el tipo
        switch ($tipo) {
            case 'entrada':
                $stock_nuevo = $stock_anterior + $cantidad;
                break;
            case 'salida':
                if ($cantidad > $stock_anterior) {
                    $error = 'No hay suficiente stock para realizar la salida';
                } else {
                    $stock_nuevo = $stock_anterior - $cantidad;
                }
                break;
            case 'ajuste':
                $stock_nuevo = $cantidad; // Ajuste directo a la cantidad especificada
                $cantidad_ajuste = $stock_nuevo - $stock_anterior;
                break;
            default:
                $error = 'Tipo de movimiento no válido';
        }
        
        if (empty($error)) {
            // Iniciar transacción
            $conn->begin_transaction();
            
            try {
                // Actualizar stock del producto
                $update = $conn->prepare("UPDATE productos SET stock_actual = ? WHERE id = ?");
                $update->bind_param("ii", $stock_nuevo, $id);
                $update->execute();
                
                // Registrar movimiento
                $movimiento = $conn->prepare("
                    INSERT INTO movimientos_inventario 
                    (id_producto, tipo, cantidad, stock_anterior, stock_nuevo, motivo, id_usuario) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                
                if ($tipo === 'ajuste') {
                    $cantidad_registro = abs($cantidad_ajuste);
                    $tipo_registro = $cantidad_ajuste > 0 ? 'entrada' : 'salida';
                } else {
                    $cantidad_registro = $cantidad;
                    $tipo_registro = $tipo;
                }
                
                $movimiento->bind_param(
                    "isiiiis",
                    $id,
                    $tipo_registro,
                    $cantidad_registro,
                    $stock_anterior,
                    $stock_nuevo,
                    $motivo,
                    $_SESSION['user_id']
                );
                $movimiento->execute();
                
                $conn->commit();
                $success = 'Stock actualizado correctamente';
                
                // Recargar producto
                $producto = $conn->query("SELECT * FROM productos WHERE id = $id")->fetch_assoc();
                
            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Error al actualizar stock: ' . $e->getMessage();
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
            <i class="fas fa-cubes text-primary"></i>
            Ajustar Stock
        </h1>
        <p class="text-gray-500 mt-1">Registra entradas, salidas o ajustes de inventario</p>
    </div>
    <div class="flex gap-3">
        <a href="/sistemasanjose/dashboard/productos/ver.php?id=<?php echo $id; ?>" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-purple-500 text-white rounded-lg hover:bg-purple-600 transition-all shadow-sm hover:shadow-md">
            <i class="fas fa-eye"></i>
            <span>Ver producto</span>
        </a>
        <a href="/sistemasanjose/dashboard/productos/index.php" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
            <i class="fas fa-arrow-left"></i>
            <span>Volver</span>
        </a>
    </div>
</div>

<div class="max-w-3xl mx-auto">
    <!-- Tarjeta del producto -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
        <div class="flex flex-col sm:flex-row gap-6 items-center sm:items-start">
            <div class="w-24 h-24 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                <img src="<?php echo $producto['imagen_url'] ?: '/sistemasanjose/assets/images/images.png'; ?>" 
                     alt="<?php echo htmlspecialchars($producto['nombre']); ?>"
                     class="w-full h-full object-cover">
            </div>
            
            <div class="flex-1 text-center sm:text-left">
                <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($producto['nombre']); ?></h3>
                <p class="text-sm text-gray-500 mt-1">
                    Código: <?php echo $producto['codigo_barras'] ?: 'Sin código'; ?>
                </p>
                <div class="mt-3 flex items-center justify-center sm:justify-start gap-2">
                    <span class="text-sm text-gray-600">Stock actual:</span>
                    <span class="text-2xl font-bold <?php 
                        echo $producto['stock_actual'] <= 0 ? 'text-red-600' : 
                            ($producto['stock_actual'] <= $producto['stock_minimo'] ? 'text-yellow-600' : 'text-green-600'); 
                    ?>">
                        <?php echo $producto['stock_actual']; ?>
                    </span>
                    <span class="text-sm text-gray-500">unidades</span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Mensajes de alerta -->
    <?php if ($error): ?>
        <div class="bg-red-50 border-l-4 border-danger rounded-lg p-4 mb-6 flex items-start gap-3">
            <i class="fas fa-exclamation-circle text-danger text-xl mt-0.5"></i>
            <p class="text-red-700"><?php echo $error; ?></p>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="bg-green-50 border-l-4 border-success rounded-lg p-6 mb-6">
            <div class="flex items-start gap-3">
                <i class="fas fa-check-circle text-success text-xl mt-0.5"></i>
                <div class="flex-1">
                    <p class="text-green-700 font-medium mb-3"><?php echo $success; ?></p>
                    <a href="/sistemasanjose/dashboard/productos/ajustar_stock.php?id=<?php echo $id; ?>" 
                       class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all">
                        <i class="fas fa-plus"></i>
                        <span>Hacer otro ajuste</span>
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if (!$success): ?>
        <!-- Formulario de ajuste -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
            <div class="p-6 border-b border-gray-100">
                <h3 class="text-lg font-semibold text-gray-800">Registrar movimiento de inventario</h3>
            </div>
            
            <div class="p-6">
                <form method="POST" id="stockForm">
                    <!-- Tipo de movimiento -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                        <!-- Entrada -->
                        <label class="relative border-2 rounded-xl p-4 cursor-pointer transition-all hover:border-primary hover:bg-gray-50
                                      <?php echo (isset($_POST['tipo']) && $_POST['tipo'] == 'entrada') ? 'border-primary bg-blue-50' : 'border-gray-200'; ?>">
                            <input type="radio" name="tipo" value="entrada" required 
                                   class="absolute opacity-0" onchange="updateFormByType('entrada', this)">
                            <div class="text-center">
                                <div class="w-12 h-12 mx-auto mb-2 rounded-full bg-green-100 flex items-center justify-center">
                                    <i class="fas fa-arrow-down text-green-600 text-xl"></i>
                                </div>
                                <h4 class="font-semibold text-gray-800">Entrada</h4>
                                <p class="text-xs text-gray-500 mt-1">Compras, devoluciones</p>
                            </div>
                        </label>
                        
                        <!-- Salida -->
                        <label class="relative border-2 rounded-xl p-4 cursor-pointer transition-all hover:border-primary hover:bg-gray-50
                                      <?php echo (isset($_POST['tipo']) && $_POST['tipo'] == 'salida') ? 'border-primary bg-blue-50' : 'border-gray-200'; ?>">
                            <input type="radio" name="tipo" value="salida" required 
                                   class="absolute opacity-0" onchange="updateFormByType('salida', this)">
                            <div class="text-center">
                                <div class="w-12 h-12 mx-auto mb-2 rounded-full bg-red-100 flex items-center justify-center">
                                    <i class="fas fa-arrow-up text-red-600 text-xl"></i>
                                </div>
                                <h4 class="font-semibold text-gray-800">Salida</h4>
                                <p class="text-xs text-gray-500 mt-1">Ventas, mermas</p>
                            </div>
                        </label>
                        
                        <!-- Ajuste -->
                        <label class="relative border-2 rounded-xl p-4 cursor-pointer transition-all hover:border-primary hover:bg-gray-50
                                      <?php echo (isset($_POST['tipo']) && $_POST['tipo'] == 'ajuste') ? 'border-primary bg-blue-50' : 'border-gray-200'; ?>">
                            <input type="radio" name="tipo" value="ajuste" required 
                                   class="absolute opacity-0" onchange="updateFormByType('ajuste', this)">
                            <div class="text-center">
                                <div class="w-12 h-12 mx-auto mb-2 rounded-full bg-yellow-100 flex items-center justify-center">
                                    <i class="fas fa-balance-scale text-yellow-600 text-xl"></i>
                                </div>
                                <h4 class="font-semibold text-gray-800">Ajuste manual</h4>
                                <p class="text-xs text-gray-500 mt-1">Conteo físico</p>
                            </div>
                        </label>
                    </div>
                    
                    <!-- Campos dinámicos según el tipo -->
                    <div id="entradaFields" class="space-y-4 mb-4 hidden">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Cantidad a agregar <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="cantidad_entrada" min="1" 
                                   placeholder="Ej: 10"
                                   class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                            <p class="text-xs text-gray-500 mt-1">Cantidad que aumentará al stock actual</p>
                        </div>
                    </div>
                    
                    <div id="salidaFields" class="space-y-4 mb-4 hidden">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Cantidad a retirar <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="cantidad_salida" min="1" 
                                   max="<?php echo $producto['stock_actual']; ?>" 
                                   placeholder="Ej: 5"
                                   class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                            <p class="text-xs text-gray-500 mt-1">
                                Stock disponible: <span class="font-semibold"><?php echo $producto['stock_actual']; ?> unidades</span>
                            </p>
                        </div>
                    </div>
                    
                    <div id="ajusteFields" class="space-y-4 mb-4 hidden">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Nuevo stock exacto <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="cantidad_ajuste" min="0" 
                                   value="<?php echo $producto['stock_actual']; ?>"
                                   class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                            <p class="text-xs text-gray-500 mt-1">
                                Stock actual: <span class="font-semibold"><?php echo $producto['stock_actual']; ?> unidades</span>
                            </p>
                        </div>
                    </div>
                    
                    <!-- Campo de motivo -->
                    <div id="motivoField" class="space-y-4 mb-6 hidden">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Motivo del movimiento <span class="text-red-500">*</span>
                            </label>
                            <textarea name="motivo" rows="3" 
                                      placeholder="Ej: Compra a proveedor, venta, ajuste por inventario..."
                                      class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"></textarea>
                        </div>
                    </div>
                    
                    <!-- Botones -->
                    <div id="submitBtn" class="flex gap-4 hidden">
                        <button type="submit" 
                                class="flex-1 sm:flex-none px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md flex items-center justify-center gap-2">
                            <i class="fas fa-save"></i>
                            <span>Registrar Movimiento</span>
                        </button>
                        <a href="/sistemasanjose/dashboard/productos/ver.php?id=<?php echo $id; ?>" 
                           class="flex-1 sm:flex-none px-6 py-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                            <i class="fas fa-times"></i>
                            <span>Cancelar</span>
                        </a>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Últimos movimientos -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6 border-b border-gray-100">
            <h3 class="text-lg font-semibold text-gray-800">Últimos movimientos de este producto</h3>
        </div>
        <div class="p-6">
            <?php
            $movimientos = $conn->query("
                SELECT m.*, u.username 
                FROM movimientos_inventario m
                LEFT JOIN usuarios u ON m.id_usuario = u.id
                WHERE m.id_producto = $id
                ORDER BY m.fecha_movimiento DESC
                LIMIT 5
            ");
            ?>
            
            <?php if ($movimientos && $movimientos->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipo</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Cantidad</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Stock Ant.</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Stock Nuevo</th>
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
                                <td class="px-4 py-3 text-right text-sm"><?php echo $mov['stock_anterior']; ?></td>
                                <td class="px-4 py-3 text-right text-sm font-semibold"><?php echo $mov['stock_nuevo']; ?></td>
                                <td class="px-4 py-3 text-sm text-gray-600"><?php echo $mov['motivo'] ?: '-'; ?></td>
                                <td class="px-4 py-3 text-sm text-gray-600"><?php echo $mov['username'] ?: 'Sistema'; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-history text-gray-400 text-3xl"></i>
                    </div>
                    <p class="text-gray-500">No hay movimientos registrados para este producto</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
/* Clases personalizadas */
.bg-primary { background-color: #2563eb; }
.bg-primary-dark { background-color: #1d4ed8; }
.text-primary { color: #2563eb; }
.border-primary { border-color: #2563eb; }
.bg-danger { background-color: #ef4444; }
.text-danger { color: #ef4444; }
.border-danger { border-color: #ef4444; }
.bg-success { background-color: #10b981; }
.text-success { color: #10b981; }

/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}

.movement-fields {
    animation: slideDown 0.3s ease-out;
}
</style>

<script>
let currentType = '';

function updateFormByType(type, element) {
    currentType = type;
    
    // Actualizar estilos de las tarjetas
    document.querySelectorAll('label.border-2').forEach(card => {
        card.classList.remove('border-primary', 'bg-blue-50');
        card.classList.add('border-gray-200');
    });
    element.closest('label').classList.remove('border-gray-200');
    element.closest('label').classList.add('border-primary', 'bg-blue-50');
    
    // Ocultar todos los campos específicos
    document.getElementById('entradaFields').classList.add('hidden');
    document.getElementById('salidaFields').classList.add('hidden');
    document.getElementById('ajusteFields').classList.add('hidden');
    
    // Mostrar el campo correspondiente
    document.getElementById(type + 'Fields').classList.remove('hidden');
    
    // Mostrar campo de motivo y botón
    document.getElementById('motivoField').classList.remove('hidden');
    document.getElementById('submitBtn').classList.remove('hidden');
    
    // Remover required de todos los campos
    document.querySelectorAll('input[name^="cantidad"]').forEach(input => {
        input.required = false;
    });
    
    // Agregar required al campo activo
    if (type === 'entrada') {
        document.querySelector('input[name="cantidad_entrada"]').required = true;
    } else if (type === 'salida') {
        document.querySelector('input[name="cantidad_salida"]').required = true;
    } else if (type === 'ajuste') {
        document.querySelector('input[name="cantidad_ajuste"]').required = true;
    }
}

// Manejar el envío del formulario
document.getElementById('stockForm')?.addEventListener('submit', function(e) {
    if (!currentType) {
        e.preventDefault();
        alert('Selecciona un tipo de movimiento');
        return;
    }
    
    let cantidad;
    
    if (currentType === 'entrada') {
        cantidad = document.querySelector('input[name="cantidad_entrada"]').value;
        if (!cantidad) {
            e.preventDefault();
            alert('Ingresa una cantidad');
            return;
        }
        document.querySelector('input[name="cantidad"]')?.remove();
        let input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'cantidad';
        input.value = cantidad;
        this.appendChild(input);
    } else if (currentType === 'salida') {
        cantidad = document.querySelector('input[name="cantidad_salida"]').value;
        if (!cantidad) {
            e.preventDefault();
            alert('Ingresa una cantidad');
            return;
        }
        document.querySelector('input[name="cantidad"]')?.remove();
        let input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'cantidad';
        input.value = cantidad;
        this.appendChild(input);
    } else if (currentType === 'ajuste') {
        cantidad = document.querySelector('input[name="cantidad_ajuste"]').value;
        if (cantidad === '') {
            e.preventDefault();
            alert('Ingresa el nuevo stock');
            return;
        }
        document.querySelector('input[name="cantidad"]')?.remove();
        let input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'cantidad';
        input.value = cantidad;
        this.appendChild(input);
    }
});

// Si hay un tipo preseleccionado (por ejemplo, después de un error)
<?php if (isset($_POST['tipo'])): ?>
    window.onload = function() {
        const tipo = '<?php echo $_POST['tipo']; ?>';
        const radio = document.querySelector(`input[name="tipo"][value="${tipo}"]`);
        if (radio) {
            updateFormByType(tipo, radio);
        }
    }
<?php endif; ?>
</script>

<?php include '../footer.php'; ?>