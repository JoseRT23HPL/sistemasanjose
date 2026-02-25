<?php
// file: /dashboard/configuracion/empresa.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

// Solo super_admin puede editar configuración de empresa
if ($_SESSION['rol'] != 'super_admin') {
    header('Location: ../index.php');
    exit;
}

// Obtener datos actuales de la empresa
$empresa = $conn->query("SELECT * FROM empresa WHERE id = 1")->fetch_assoc();

// Si no hay registro de empresa, crear uno por defecto
if (!$empresa) {
    $conn->query("INSERT INTO empresa (id, nombre) VALUES (1, 'Mi Empresa')");
    $empresa = $conn->query("SELECT * FROM empresa WHERE id = 1")->fetch_assoc();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $rfc = trim($_POST['rfc'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if (empty($nombre)) {
        $error = 'El nombre de la empresa es obligatorio';
    } else {
        // Manejar subida de logo
        $logo_url = $empresa['logo_url'];
        
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../../assets/images/empresa/';
            
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
            $file_name = 'logo_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array(strtolower($file_extension), $allowed_types)) {
                if (move_uploaded_file($_FILES['logo']['tmp_name'], $file_path)) {
                    // Eliminar logo anterior si existe
                    if ($empresa['logo_url'] && file_exists(str_replace('/sistemasanjose/', '../../', $empresa['logo_url']))) {
                        unlink(str_replace('/sistemasanjose/', '../../', $empresa['logo_url']));
                    }
                    $logo_url = '/sistemasanjose/assets/images/empresa/' . $file_name;
                }
            } else {
                $error = 'Tipo de archivo no permitido. Use JPG, PNG o GIF';
            }
        }
        
        // Si se solicita eliminar logo
        if (isset($_POST['eliminar_logo']) && $_POST['eliminar_logo'] == '1') {
            if ($empresa['logo_url'] && file_exists(str_replace('/sistemasanjose/', '../../', $empresa['logo_url']))) {
                unlink(str_replace('/sistemasanjose/', '../../', $empresa['logo_url']));
            }
            $logo_url = '/sistemasanjose/assets/images/logo-default.png';
        }
        
        if (empty($error)) {
            $stmt = $conn->prepare("
                UPDATE empresa SET 
                    nombre = ?,
                    direccion = ?,
                    rfc = ?,
                    telefono = ?,
                    email = ?,
                    logo_url = ?
                WHERE id = 1
            ");
            
            $stmt->bind_param("ssssss", $nombre, $direccion, $rfc, $telefono, $email, $logo_url);
            
            if ($stmt->execute()) {
                $success = 'Configuración actualizada correctamente';
                // Recargar datos
                $empresa = $conn->query("SELECT * FROM empresa WHERE id = 1")->fetch_assoc();
            } else {
                $error = 'Error al actualizar: ' . $conn->error;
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
            <i class="fas fa-building text-primary"></i>
            Configuración de la Empresa
        </h1>
        <p class="text-gray-500 mt-1">Administra los datos de tu negocio</p>
    </div>
    <a href="/sistemasanjose/dashboard/configuracion/index.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
        <i class="fas fa-arrow-left"></i>
        <span>Volver a Configuración</span>
    </a>
</div>

<!-- Mensajes de alerta -->
<?php if ($error): ?>
    <div class="bg-red-50 border-l-4 border-red-500 rounded-lg p-4 mb-6 flex items-start gap-3">
        <i class="fas fa-exclamation-circle text-red-500 text-xl mt-0.5"></i>
        <p class="text-red-700"><?php echo $error; ?></p>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="bg-green-50 border-l-4 border-green-500 rounded-lg p-4 mb-6 flex items-start gap-3">
        <i class="fas fa-check-circle text-green-500 text-xl mt-0.5"></i>
        <p class="text-green-700"><?php echo $success; ?></p>
    </div>
<?php endif; ?>

<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <!-- Header del formulario -->
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-info-circle text-primary"></i>
                Información de la Empresa
            </h3>
        </div>
        
        <!-- Formulario -->
        <div class="p-6">
            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                <!-- Nombre de la empresa -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Nombre de la empresa <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <i class="fas fa-store absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="text" name="nombre" required 
                               value="<?php echo htmlspecialchars($empresa['nombre'] ?? ''); ?>"
                               class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    </div>
                </div>
                
                <!-- Dirección -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Dirección
                    </label>
                    <div class="relative">
                        <i class="fas fa-map-marker-alt absolute left-3 top-3 text-gray-400"></i>
                        <textarea name="direccion" rows="3" 
                                  class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"><?php echo htmlspecialchars($empresa['direccion'] ?? ''); ?></textarea>
                    </div>
                </div>
                
                <!-- RFC y Teléfono -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            RFC
                        </label>
                        <div class="relative">
                            <i class="fas fa-id-card absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="text" name="rfc" 
                                   value="<?php echo htmlspecialchars($empresa['rfc'] ?? ''); ?>"
                                   class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Teléfono
                        </label>
                        <div class="relative">
                            <i class="fas fa-phone absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="text" name="telefono" 
                                   value="<?php echo htmlspecialchars($empresa['telefono'] ?? ''); ?>"
                                   class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                        </div>
                    </div>
                </div>
                
                <!-- Email -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Email
                    </label>
                    <div class="relative">
                        <i class="fas fa-envelope absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="email" name="email" 
                               value="<?php echo htmlspecialchars($empresa['email'] ?? ''); ?>"
                               class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    </div>
                </div>
                
                <!-- Logo de la empresa -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Logo de la empresa
                    </label>
                    
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-6 p-4 bg-gray-50 rounded-lg">
                        <!-- Vista previa del logo -->
                        <div class="flex-shrink-0">
                            <?php if ($empresa['logo_url'] && $empresa['logo_url'] != '/sistemasanjose/assets/images/logo-default.png'): ?>
                                <div class="w-32 h-32 bg-white rounded-lg border border-gray-200 p-2 flex items-center justify-center">
                                    <img src="<?php echo $empresa['logo_url']; ?>" alt="Logo" class="max-w-full max-h-full object-contain">
                                </div>
                            <?php else: ?>
                                <div class="w-32 h-32 bg-white rounded-lg border-2 border-dashed border-gray-300 flex flex-col items-center justify-center text-gray-400">
                                    <i class="fas fa-store text-4xl mb-2"></i>
                                    <span class="text-xs">Sin logo</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Controles de subida -->
                        <div class="flex-1 space-y-3">
                            <div class="flex items-center gap-3">
                                <label for="logoInput" class="cursor-pointer inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all">
                                    <i class="fas fa-upload"></i>
                                    <span>Seleccionar imagen</span>
                                </label>
                                <input type="file" name="logo" id="logoInput" accept="image/*" class="hidden">
                                <span class="text-sm text-gray-500" id="fileName">Ningún archivo seleccionado</span>
                            </div>
                            
                            <p class="text-xs text-gray-500">
                                <i class="fas fa-info-circle mr-1"></i>
                                Formatos: JPG, PNG, GIF. Tamaño máximo: 2MB
                            </p>
                            
                            <?php if ($empresa['logo_url'] && $empresa['logo_url'] != '/sistemasanjose/assets/images/logo-default.png'): ?>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="eliminar_logo" value="1" class="rounded border-gray-300 text-primary focus:ring-primary">
                                    <span class="text-sm text-red-600">Eliminar logo actual</span>
                                </label>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Campos obligatorios -->
                <p class="text-xs text-gray-500">
                    <span class="text-red-500">*</span> Campos obligatorios
                </p>
                
                <!-- Botones de acción -->
                <div class="flex gap-4 pt-4 border-t border-gray-100">
                    <button type="submit" 
                            class="flex-1 px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md flex items-center justify-center gap-2">
                        <i class="fas fa-save"></i>
                        <span>Guardar Cambios</span>
                    </button>
                    <a href="/sistemasanjose/dashboard/configuracion/index.php" 
                       class="flex-1 px-6 py-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                        <i class="fas fa-times"></i>
                        <span>Cancelar</span>
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Información adicional -->
    <div class="mt-6 bg-blue-50 border-l-4 border-blue-500 rounded-lg p-4">
        <div class="flex gap-3">
            <i class="fas fa-info-circle text-blue-500 text-xl"></i>
            <div>
                <p class="font-medium text-blue-800 mb-1">Información importante</p>
                <ul class="text-sm text-blue-700 space-y-1">
                    <li>• Estos datos aparecerán en los tickets y facturas</li>
                    <li>• El logo debe ser cuadrado para mejor visualización</li>
                    <li>• El RFC es necesario para facturación electrónica</li>
                </ul>
            </div>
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

form {
    animation: fadeIn 0.3s ease-out;
}
</style>

<script>
document.getElementById('logoInput')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    const fileName = document.getElementById('fileName');
    
    if (file) {
        fileName.textContent = file.name;
        
        // Validar tamaño (2MB)
        if (file.size > 2 * 1024 * 1024) {
            alert('La imagen no puede ser mayor a 2MB');
            this.value = '';
            fileName.textContent = 'Ningún archivo seleccionado';
        }
    } else {
        fileName.textContent = 'Ningún archivo seleccionado';
    }
});

// Previsualización de imagen (opcional, si quieres mostrar preview al seleccionar)
document.getElementById('logoInput')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file && file.size <= 2 * 1024 * 1024) {
        const reader = new FileReader();
        reader.onload = function(e) {
            // Aquí podrías mostrar una previsualización temporal
            console.log('Imagen cargada:', e.target.result);
        };
        reader.readAsDataURL(file);
    }
});
</script>

<?php include '../footer.php'; ?>