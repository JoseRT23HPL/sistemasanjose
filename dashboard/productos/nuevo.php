<?php
// file: /dashboard/productos/nuevo.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

$error = '';
$success = '';
$producto_id = null;

// Obtener categorías y marcas para los selects
$categorias = $conn->query("SELECT * FROM categorias WHERE activo = 1 ORDER BY nombre");
$marcas = $conn->query("SELECT * FROM marcas WHERE activo = 1 ORDER BY nombre");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recoger datos del formulario
    $codigo_barras = trim($_POST['codigo_barras'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $id_categoria = !empty($_POST['id_categoria']) ? (int)$_POST['id_categoria'] : null;
    $id_marca = !empty($_POST['id_marca']) ? (int)$_POST['id_marca'] : null;
    $precio_compra = floatval($_POST['precio_compra'] ?? 0);
    $precio_venta = floatval($_POST['precio_venta'] ?? 0);
    $stock_inicial = (int)($_POST['stock_inicial'] ?? 0);
    $stock_minimo = (int)($_POST['stock_minimo'] ?? 5);
    
    // Validaciones
    if (empty($nombre)) {
        $error = 'El nombre del producto es obligatorio';
    } elseif ($precio_venta <= 0) {
        $error = 'El precio de venta debe ser mayor a cero';
    } elseif ($stock_inicial < 0) {
        $error = 'El stock inicial no puede ser negativo';
    } else {
        // Verificar si el código de barras ya existe (si se proporcionó)
        if (!empty($codigo_barras)) {
            $check = $conn->query("SELECT id FROM productos WHERE codigo_barras = '$codigo_barras'");
            if ($check->num_rows > 0) {
                $error = 'Ya existe un producto con ese código de barras';
            }
        }
        
        // Manejar subida de imagen
        $imagen_url = null;
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../assets/images/productos/';
            
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
            $file_name = 'producto_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array(strtolower($file_extension), $allowed_types)) {
                if (move_uploaded_file($_FILES['imagen']['tmp_name'], $file_path)) {
                    $imagen_url = '/sistemasanjose/assets/images/productos/' . $file_name;
                }
            } else {
                $error = 'Tipo de archivo no permitido. Use JPG, PNG o GIF';
            }
        }
        
        if (empty($error)) {
            // Insertar producto
            $sql = "INSERT INTO productos (
                codigo_barras, nombre, descripcion, id_categoria, id_marca, 
                precio_compra, precio_venta, stock_actual, stock_minimo, imagen_url
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "sssiiddiis",
                $codigo_barras,
                $nombre,
                $descripcion,
                $id_categoria,
                $id_marca,
                $precio_compra,
                $precio_venta,
                $stock_inicial,
                $stock_minimo,
                $imagen_url
            );
            
            if ($stmt->execute()) {
                $producto_id = $conn->insert_id;
                
                // Registrar movimiento de inventario inicial
                if ($stock_inicial > 0) {
                    $movimiento = $conn->prepare("
                        INSERT INTO movimientos_inventario 
                        (id_producto, tipo, cantidad, stock_anterior, stock_nuevo, motivo, id_usuario) 
                        VALUES (?, 'entrada', ?, 0, ?, 'Stock inicial', ?)
                    ");
                    $movimiento->bind_param("iiii", $producto_id, $stock_inicial, $stock_inicial, $_SESSION['user_id']);
                    $movimiento->execute();
                }
                
                $success = 'Producto creado correctamente';
            } else {
                $error = 'Error al crear el producto: ' . $conn->error;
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
            <i class="fas fa-plus-circle text-primary"></i>
            Nuevo Producto
        </h1>
        <p class="text-gray-500 mt-1">Agrega un nuevo producto al inventario</p>
    </div>
    <a href="/sistemasanjose/dashboard/productos/index.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
        <i class="fas fa-arrow-left"></i>
        <span>Volver a la lista</span>
    </a>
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
                <div class="flex gap-3">
                    <a href="/sistemasanjose/dashboard/productos/nuevo.php" 
                       class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all">
                        <i class="fas fa-plus mr-2"></i>Agregar otro producto
                    </a>
                    <a href="/sistemasanjose/dashboard/productos/index.php" 
                       class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
                        <i class="fas fa-list mr-2"></i>Ver listado
                    </a>
                    <?php if ($producto_id): ?>
                        <a href="/sistemasanjose/dashboard/productos/ver.php?id=<?php echo $producto_id; ?>" 
                           class="px-4 py-2 bg-purple-100 text-purple-700 rounded-lg hover:bg-purple-200 transition-all">
                            <i class="fas fa-eye mr-2"></i>Ver producto
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if (!$success): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <form method="POST" enctype="multipart/form-data" class="p-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Columna izquierda - Información básica -->
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b border-primary">
                        Información básica
                    </h3>
                    
                    <div class="space-y-4">
                        <!-- Código de barras -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Código de barras
                            </label>
                            <input type="text" name="codigo_barras" 
                                   value="<?php echo htmlspecialchars($_POST['codigo_barras'] ?? ''); ?>"
                                   placeholder="Ej: 7501234567890"
                                   class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                            <p class="text-xs text-gray-500 mt-1">Opcional - Código único del producto</p>
                        </div>
                        
                        <!-- Nombre -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Nombre del producto <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="nombre" required
                                   value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>"
                                   class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                                   autofocus>
                        </div>
                        
                        <!-- Descripción -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Descripción
                            </label>
                            <textarea name="descripcion" rows="4" 
                                      placeholder="Descripción detallada del producto"
                                      class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"><?php echo htmlspecialchars($_POST['descripcion'] ?? ''); ?></textarea>
                        </div>
                        
                        <!-- Categoría y Marca -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Categoría
                                </label>
                                <select name="id_categoria" 
                                        class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                                    <option value="">Seleccionar categoría</option>
                                    <?php 
                                    $categorias->data_seek(0);
                                    while($cat = $categorias->fetch_assoc()): 
                                    ?>
                                        <option value="<?php echo $cat['id']; ?>" 
                                            <?php echo (isset($_POST['id_categoria']) && $_POST['id_categoria'] == $cat['id']) ? 'selected' : ''; ?>>
                                            <?php echo $cat['nombre']; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Marca
                                </label>
                                <select name="id_marca" 
                                        class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                                    <option value="">Seleccionar marca</option>
                                    <?php 
                                    $marcas->data_seek(0);
                                    while($marca = $marcas->fetch_assoc()): 
                                    ?>
                                        <option value="<?php echo $marca['id']; ?>"
                                            <?php echo (isset($_POST['id_marca']) && $_POST['id_marca'] == $marca['id']) ? 'selected' : ''; ?>>
                                            <?php echo $marca['nombre']; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Columna derecha - Precios y stock -->
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b border-primary">
                        Precios y stock
                    </h3>
                    
                    <div class="space-y-4">
                        <!-- Precios -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Precio de compra
                                </label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">$</span>
                                    <input type="number" name="precio_compra" step="0.01" min="0" 
                                           value="<?php echo $_POST['precio_compra'] ?? '0.00'; ?>"
                                           class="w-full pl-8 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Precio de venta <span class="text-danger">*</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">$</span>
                                    <input type="number" name="precio_venta" step="0.01" min="0.01" required
                                           value="<?php echo $_POST['precio_venta'] ?? ''; ?>"
                                           class="w-full pl-8 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Stocks -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Stock inicial
                                </label>
                                <input type="number" name="stock_inicial" min="0" 
                                       value="<?php echo $_POST['stock_inicial'] ?? '0'; ?>"
                                       class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                                <p class="text-xs text-gray-500 mt-1">Cantidad que entra al inventario</p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    Stock mínimo
                                </label>
                                <input type="number" name="stock_minimo" min="0" 
                                       value="<?php echo $_POST['stock_minimo'] ?? '5'; ?>"
                                       class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                                <p class="text-xs text-gray-500 mt-1">Alerta cuando el stock baje de aquí</p>
                            </div>
                        </div>
                        
                        <!-- Imagen -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Imagen del producto
                            </label>
                            <div class="border-2 border-dashed border-gray-200 rounded-lg p-6 text-center hover:border-primary transition-all cursor-pointer"
                                 id="imageUploadArea">
                                <div id="imagePreview" class="space-y-2">
                                    <i class="fas fa-cloud-upload-alt text-4xl text-gray-300"></i>
                                    <p class="text-sm text-gray-500">Haz clic o arrastra una imagen</p>
                                </div>
                                <input type="file" name="imagen" id="imagenInput" accept="image/*" class="hidden">
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Formatos: JPG, PNG, GIF (Max. 2MB)</p>
                        </div>
                        
                        <!-- Información adicional -->
                        <div class="bg-blue-50 rounded-lg p-4 mt-4">
                            <div class="flex gap-3">
                                <i class="fas fa-info-circle text-primary text-xl"></i>
                                <div>
                                    <h4 class="font-medium text-gray-700 mb-1">Información importante</h4>
                                    <p class="text-sm text-gray-600">
                                        El stock inicial se registrará automáticamente como un movimiento de entrada.
                                        El código de barras debe ser único en el sistema.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Botones de acción -->
            <div class="flex gap-4 mt-8 pt-6 border-t border-gray-100">
                <button type="submit" 
                        class="flex-1 sm:flex-none px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md flex items-center justify-center gap-2">
                    <i class="fas fa-save"></i>
                    <span>Guardar Producto</span>
                </button>
                <a href="/sistemasanjose/dashboard/productos/index.php" 
                   class="flex-1 sm:flex-none px-6 py-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-times"></i>
                    <span>Cancelar</span>
                </a>
            </div>
        </form>
    </div>
<?php endif; ?>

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

form {
    animation: fadeIn 0.3s ease-out;
}

/* Hover effects */
#imageUploadArea:hover {
    background-color: #f9fafb;
}
</style>

<script>
// Previsualización de imagen
const uploadArea = document.getElementById('imageUploadArea');
const imagenInput = document.getElementById('imagenInput');
const imagePreview = document.getElementById('imagePreview');

uploadArea.addEventListener('click', function() {
    imagenInput.click();
});

imagenInput.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        // Validar tamaño (2MB)
        if (file.size > 2 * 1024 * 1024) {
            alert('La imagen no puede ser mayor a 2MB');
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            imagePreview.innerHTML = `
                <img src="${e.target.result}" class="max-h-48 mx-auto rounded-lg shadow-sm">
                <p class="text-xs text-gray-500 mt-2">Haz clic para cambiar</p>
            `;
        };
        reader.readAsDataURL(file);
    }
});

// Validar que precio venta >= precio compra
document.querySelector('input[name="precio_venta"]').addEventListener('change', function() {
    const compra = parseFloat(document.querySelector('input[name="precio_compra"]').value) || 0;
    const venta = parseFloat(this.value) || 0;
    
    if (venta < compra) {
        if (!confirm('⚠️ El precio de venta es menor que el precio de compra. ¿Estás seguro?')) {
            this.value = compra + 1;
        }
    }
});

// Sugerir código de barras basado en el nombre
document.querySelector('input[name="nombre"]').addEventListener('blur', function() {
    const codigo = document.querySelector('input[name="codigo_barras"]');
    if (!codigo.value) {
        const sugerencia = 'PROD' + Date.now().toString().slice(-8);
        codigo.placeholder = `Ej: ${sugerencia}`;
    }
});

// Prevenir envío si hay errores
document.querySelector('form').addEventListener('submit', function(e) {
    const precioVenta = parseFloat(document.querySelector('input[name="precio_venta"]').value) || 0;
    if (precioVenta <= 0) {
        e.preventDefault();
        alert('El precio de venta debe ser mayor a cero');
    }
});
</script>

<?php include '../footer.php'; ?>