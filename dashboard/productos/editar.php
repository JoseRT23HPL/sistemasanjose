<?php
// file: /dashboard/productos/editar.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$error = '';
$success = '';

// Obtener producto actual
$producto = $conn->query("SELECT * FROM productos WHERE id = $id")->fetch_assoc();
if (!$producto) {
    header('Location: index.php');
    exit;
}

// Obtener categorías y marcas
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
    $stock_minimo = (int)($_POST['stock_minimo'] ?? 5);
    $activo = isset($_POST['activo']) ? 1 : 0;
    
    // Validaciones
    if (empty($nombre)) {
        $error = 'El nombre del producto es obligatorio';
    } elseif ($precio_venta <= 0) {
        $error = 'El precio de venta debe ser mayor a cero';
    } else {
        // Verificar si el código de barras ya existe (excepto este producto)
        if (!empty($codigo_barras)) {
            $check = $conn->query("SELECT id FROM productos WHERE codigo_barras = '$codigo_barras' AND id != $id");
            if ($check->num_rows > 0) {
                $error = 'Ya existe otro producto con ese código de barras';
            }
        }
        
        if (empty($error)) {
            // Manejar subida de imagen
            $imagen_url = $producto['imagen_url']; // Mantener la actual por defecto
            
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../../assets/images/productos/';
                
                // Crear directorio si no existe
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
                $file_name = 'producto_' . $id . '_' . time() . '.' . $file_extension;
                $file_path = $upload_dir . $file_name;
                
                // Validar tipo de archivo
                $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                if (in_array(strtolower($file_extension), $allowed_types)) {
                    if (move_uploaded_file($_FILES['imagen']['tmp_name'], $file_path)) {
                        // Eliminar imagen anterior si existe y no es la default
                        if ($producto['imagen_url'] && $producto['imagen_url'] !== '/sistemasanjose/assets/images/no-image.png') {
                            $old_file = str_replace('/sistemasanjose/', '../../', $producto['imagen_url']);
                            if (file_exists($old_file)) {
                                unlink($old_file);
                            }
                        }
                        $imagen_url = '/sistemasanjose/assets/images/productos/' . $file_name;
                    }
                } else {
                    $error = 'Tipo de archivo no permitido. Use JPG, PNG o GIF';
                }
            }
            
            // Si se solicita eliminar la imagen
            if (isset($_POST['eliminar_imagen']) && $_POST['eliminar_imagen'] == '1') {
                if ($producto['imagen_url'] && $producto['imagen_url'] !== '/sistemasanjose/assets/images/no-image.png') {
                    $old_file = str_replace('/sistemasanjose/', '../../', $producto['imagen_url']);
                    if (file_exists($old_file)) {
                        unlink($old_file);
                    }
                }
                $imagen_url = '/sistemasanjose/assets/images/no-image.png';
            }
            
            if (empty($error)) {
                // Actualizar producto
                $sql = "UPDATE productos SET 
                    codigo_barras = ?,
                    nombre = ?,
                    descripcion = ?,
                    id_categoria = ?,
                    id_marca = ?,
                    precio_compra = ?,
                    precio_venta = ?,
                    stock_minimo = ?,
                    imagen_url = ?,
                    activo = ?
                    WHERE id = ?";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param(
                    "sssiiddsisi",
                    $codigo_barras,
                    $nombre,
                    $descripcion,
                    $id_categoria,
                    $id_marca,
                    $precio_compra,
                    $precio_venta,
                    $stock_minimo,
                    $imagen_url,
                    $activo,
                    $id
                );
                
                if ($stmt->execute()) {
                    $success = 'Producto actualizado correctamente';
                    // Recargar datos
                    $producto = $conn->query("SELECT * FROM productos WHERE id = $id")->fetch_assoc();
                } else {
                    $error = 'Error al actualizar: ' . $conn->error;
                }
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
            <i class="fas fa-edit text-primary"></i>
            Editar Producto
        </h1>
        <p class="text-gray-500 mt-1">Modifica la información del producto</p>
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

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <form method="POST" enctype="multipart/form-data" id="formProducto" class="p-6">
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
                               value="<?php echo htmlspecialchars($producto['codigo_barras']); ?>"
                               placeholder="Ej: 7501234567890"
                               class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    </div>
                    
                    <!-- Nombre -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Nombre del producto <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="nombre" required 
                               value="<?php echo htmlspecialchars($producto['nombre']); ?>"
                               class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    </div>
                    
                    <!-- Descripción -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Descripción
                        </label>
                        <textarea name="descripcion" rows="4" 
                                  class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"><?php echo htmlspecialchars($producto['descripcion']); ?></textarea>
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
                                        <?php echo $producto['id_categoria'] == $cat['id'] ? 'selected' : ''; ?>>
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
                                        <?php echo $producto['id_marca'] == $marca['id'] ? 'selected' : ''; ?>>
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
                                       value="<?php echo $producto['precio_compra']; ?>"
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
                                       value="<?php echo $producto['precio_venta']; ?>"
                                       class="w-full pl-8 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Stock actual (solo lectura) -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Stock actual
                            </label>
                            <div class="flex items-center gap-2 p-3 bg-gray-50 rounded-lg">
                                <span class="text-xl font-bold text-primary"><?php echo $producto['stock_actual']; ?></span>
                                <span class="text-sm text-gray-500">unidades</span>
                                <a href="/sistemasanjose/dashboard/productos/ajustar_stock.php?id=<?php echo $id; ?>" 
                                   class="ml-auto px-3 py-1 bg-primary text-white text-xs rounded-lg hover:bg-primary-dark transition-all">
                                    Ajustar
                                </a>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Usa el botón "Ajustar" para modificar el stock</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Stock mínimo
                            </label>
                            <input type="number" name="stock_minimo" min="0" 
                                   value="<?php echo $producto['stock_minimo']; ?>"
                                   class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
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
                                <?php if ($producto['imagen_url'] && $producto['imagen_url'] !== '/sistemasanjose/assets/images/no-image.png'): ?>
                                    <img src="<?php echo $producto['imagen_url']; ?>" 
                                         class="max-h-48 mx-auto rounded-lg shadow-sm mb-2">
                                    <p class="text-xs text-gray-500">Haz clic para cambiar la imagen</p>
                                <?php else: ?>
                                    <i class="fas fa-cloud-upload-alt text-4xl text-gray-300"></i>
                                    <p class="text-sm text-gray-500">Haz clic para subir una imagen</p>
                                <?php endif; ?>
                            </div>
                            <input type="file" name="imagen" id="imagenInput" accept="image/*" class="hidden">
                        </div>
                        
                        <?php if ($producto['imagen_url'] && $producto['imagen_url'] !== '/sistemasanjose/assets/images/images.png'): ?>
                            <div class="mt-2 flex items-center gap-2">
                                <input type="checkbox" name="eliminar_imagen" id="eliminar_imagen" value="1" 
                                       class="rounded border-gray-300 text-primary focus:ring-primary">
                                <label for="eliminar_imagen" class="text-sm text-gray-600">Eliminar imagen actual</label>
                            </div>
                        <?php endif; ?>
                        
                        <p class="text-xs text-gray-500 mt-1">Formatos: JPG, PNG, GIF (Max. 2MB)</p>
                    </div>
                    
                    <!-- Estado activo -->
                    <div class="flex items-center gap-2 p-4 bg-gray-50 rounded-lg">
                        <input type="checkbox" name="activo" id="activo" 
                               <?php echo $producto['activo'] ? 'checked' : ''; ?>
                               class="w-4 h-4 rounded border-gray-300 text-primary focus:ring-primary">
                        <label for="activo" class="text-sm font-medium text-gray-700">
                            Producto activo
                        </label>
                        <p class="text-xs text-gray-500 ml-auto">Si está inactivo, no aparecerá en el punto de venta</p>
                    </div>
                    
                    <!-- Información adicional -->
                    <div class="bg-blue-50 rounded-lg p-4 mt-4">
                        <div class="flex gap-3">
                            <i class="fas fa-info-circle text-primary text-xl"></i>
                            <div>
                                <h4 class="font-medium text-gray-700 mb-1">Información importante</h4>
                                <p class="text-sm text-gray-600">
                                    El stock se gestiona desde el botón "Ajustar". La imagen no debe exceder 2MB.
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
                <span>Guardar Cambios</span>
            </button>
            <a href="/sistemasanjose/dashboard/productos/index.php" 
               class="flex-1 sm:flex-none px-6 py-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                <i class="fas fa-times"></i>
                <span>Cancelar</span>
            </a>
        </div>
    </form>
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
                <img src="${e.target.result}" class="max-h-48 mx-auto rounded-lg shadow-sm mb-2">
                <p class="text-xs text-gray-500">Haz clic para cambiar</p>
            `;
            
            // Desmarcar checkbox de eliminar si estaba marcado
            const eliminarCheckbox = document.getElementById('eliminar_imagen');
            if (eliminarCheckbox) {
                eliminarCheckbox.checked = false;
            }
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

// Confirmar antes de salir si hay cambios sin guardar
let formChanged = false;
document.querySelectorAll('#formProducto input, #formProducto select, #formProducto textarea').forEach(input => {
    input.addEventListener('change', () => formChanged = true);
    input.addEventListener('input', () => formChanged = true);
});

window.addEventListener('beforeunload', function(e) {
    if (formChanged) {
        e.preventDefault();
        e.returnValue = 'Hay cambios sin guardar. ¿Estás seguro de salir?';
    }
});

// Desmarcar eliminar imagen si se sube una nueva
document.getElementById('eliminar_imagen')?.addEventListener('change', function() {
    if (this.checked) {
        // Si se va a eliminar, limpiar la previsualización actual
        imagePreview.innerHTML = `
            <i class="fas fa-cloud-upload-alt text-4xl text-gray-300"></i>
            <p class="text-sm text-gray-500">Haz clic para subir una imagen</p>
        `;
    }
});
</script>

<?php include '../footer.php'; ?>