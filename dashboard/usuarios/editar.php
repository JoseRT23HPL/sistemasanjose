<?php
// file: /dashboard/usuarios/editar.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);

// Obtener usuario
$usuario = $conn->query("SELECT * FROM usuarios WHERE id = $id")->fetch_assoc();
if (!$usuario) {
    header('Location: index.php');
    exit;
}

// Verificar permisos
if ($_SESSION['rol'] != 'super_admin') {
    if ($_SESSION['rol'] == 'admin' && $usuario['rol'] == 'super_admin') {
        header('Location: index.php');
        exit;
    }
    if ($_SESSION['id'] != $id && $usuario['rol'] == 'admin') {
        header('Location: index.php');
        exit;
    }
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_completo = trim($_POST['nombre_completo'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $rol = $_POST['rol'] ?? $usuario['rol'];
    $activo = isset($_POST['activo']) ? 1 : 0;
    
    // Validar email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email no válido';
    } else {
        // Verificar si el email ya existe (excepto este usuario)
        $check = $conn->query("SELECT id FROM usuarios WHERE email = '$email' AND id != $id");
        if ($check->num_rows > 0) {
            $error = 'El email ya está registrado por otro usuario';
        } else {
            // Actualizar
            $stmt = $conn->prepare("
                UPDATE usuarios SET 
                    nombre_completo = ?,
                    email = ?,
                    rol = ?,
                    activo = ?
                WHERE id = ?
            ");
            $stmt->bind_param("sssii", $nombre_completo, $email, $rol, $activo, $id);
            
            if ($stmt->execute()) {
                $success = 'Usuario actualizado correctamente';
                // Recargar datos
                $usuario = $conn->query("SELECT * FROM usuarios WHERE id = $id")->fetch_assoc();
            } else {
                $error = 'Error al actualizar';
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
            <i class="fas fa-user-edit text-primary"></i>
            Editar Usuario
        </h1>
        <p class="text-gray-500 mt-1">Modifica la información del usuario</p>
    </div>
    <div class="flex gap-3">
        <a href="/sistemasanjose/dashboard/usuarios/ver.php?id=<?php echo $id; ?>" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-purple-500 text-white rounded-lg hover:bg-purple-600 transition-all shadow-sm hover:shadow-md">
            <i class="fas fa-eye"></i>
            <span>Ver usuario</span>
        </a>
        <a href="/sistemasanjose/dashboard/usuarios/index.php" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
            <i class="fas fa-arrow-left"></i>
            <span>Volver</span>
        </a>
    </div>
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

<div class="max-w-2xl mx-auto">
    <!-- Tarjeta de resumen del usuario -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="bg-gradient-to-r from-primary to-secondary h-20"></div>
        <div class="px-6 pb-6">
            <div class="flex items-center gap-4 -mt-8">
                <div class="w-16 h-16 rounded-full border-4 border-white bg-gradient-to-r from-primary to-secondary 
                            text-white flex items-center justify-center text-2xl font-bold shadow-lg">
                    <?php 
                    $inicial = !empty($usuario['nombre_completo']) ? $usuario['nombre_completo'] : $usuario['username'];
                    echo strtoupper(substr($inicial, 0, 1));
                    ?>
                </div>
                <div class="flex-1">
                    <h2 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($usuario['nombre_completo'] ?: $usuario['username']); ?></h2>
                    <p class="text-sm text-gray-500">@<?php echo htmlspecialchars($usuario['username']); ?></p>
                </div>
                <div>
                    <?php if ($usuario['activo']): ?>
                        <span class="inline-flex items-center gap-1 px-3 py-1 bg-green-100 text-green-600 rounded-full text-xs font-semibold">
                            <span class="w-2 h-2 bg-green-600 rounded-full"></span>
                            Activo
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center gap-1 px-3 py-1 bg-red-100 text-red-600 rounded-full text-xs font-semibold">
                            <span class="w-2 h-2 bg-red-600 rounded-full"></span>
                            Inactivo
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Formulario de edición -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-edit text-primary"></i>
                Editar información
            </h3>
        </div>
        
        <div class="p-6">
            <form method="POST" class="space-y-6">
                <!-- Nombre de usuario (solo lectura) -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Nombre de usuario
                    </label>
                    <div class="relative">
                        <i class="fas fa-user absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="text" 
                               value="<?php echo htmlspecialchars($usuario['username']); ?>" 
                               disabled
                               class="w-full pl-10 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-lg text-gray-500 cursor-not-allowed">
                    </div>
                    <p class="text-xs text-gray-500 mt-1">El nombre de usuario no se puede cambiar</p>
                </div>
                
                <!-- Nombre completo -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Nombre completo
                    </label>
                    <div class="relative">
                        <i class="fas fa-id-card absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="text" name="nombre_completo" 
                               value="<?php echo htmlspecialchars($usuario['nombre_completo'] ?? ''); ?>"
                               placeholder="Ej: Juan Pérez"
                               class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    </div>
                </div>
                
                <!-- Email -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Email <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <i class="fas fa-envelope absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="email" name="email" required
                               value="<?php echo htmlspecialchars($usuario['email']); ?>"
                               placeholder="usuario@ejemplo.com"
                               class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    </div>
                </div>
                
                <?php if ($_SESSION['rol'] == 'super_admin'): ?>
                    <!-- Rol -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Rol
                        </label>
                        <div class="relative">
                            <i class="fas fa-tag absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <select name="rol" <?php echo $usuario['id'] == 1 ? 'disabled' : ''; ?>
                                    class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all appearance-none">
                                <option value="cajero" <?php echo $usuario['rol'] == 'cajero' ? 'selected' : ''; ?>>Cajero</option>
                                <option value="admin" <?php echo $usuario['rol'] == 'admin' ? 'selected' : ''; ?>>Administrador</option>
                                <?php if ($_SESSION['rol'] == 'super_admin'): ?>
                                    <option value="super_admin" <?php echo $usuario['rol'] == 'super_admin' ? 'selected' : ''; ?>>Super Administrador</option>
                                <?php endif; ?>
                            </select>
                            <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        </div>
                        <?php if ($usuario['id'] == 1): ?>
                            <p class="text-xs text-amber-600 mt-1">El Super Administrador principal no puede cambiar de rol</p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Estado (activo/inactivo) -->
                    <?php if ($usuario['id'] != 1): ?>
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-power-off text-blue-600"></i>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-800">Estado del usuario</p>
                                    <p class="text-xs text-gray-500">Si está inactivo, no podrá iniciar sesión</p>
                                </div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="activo" value="1" 
                                       class="sr-only peer"
                                       <?php echo $usuario['activo'] ? 'checked' : ''; ?>>
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary/20 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                            </label>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                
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
                    <a href="/sistemasanjose/dashboard/usuarios/index.php" 
                       class="flex-1 px-6 py-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                        <i class="fas fa-times"></i>
                        <span>Cancelar</span>
                    </a>
                </div>
            </form>
            
            <?php if ($_SESSION['user_id'] == $id): ?>
                <div class="mt-6 pt-6 border-t border-gray-100">
                    <a href="/sistemasanjose/dashboard/cambiar_password.php" 
                       class="flex items-center justify-center gap-2 text-yellow-600 hover:text-yellow-700 transition-colors">
                        <i class="fas fa-key"></i>
                        <span>Cambiar mi contraseña</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Información adicional -->
    <div class="mt-6 bg-blue-50 border-l-4 border-blue-500 rounded-lg p-4">
        <div class="flex gap-3">
            <i class="fas fa-info-circle text-blue-500 text-xl"></i>
            <div>
                <p class="font-medium text-blue-800 mb-1">Información importante</p>
                <ul class="text-sm text-blue-700 space-y-1">
                    <li>• El email debe ser único en el sistema</li>
                    <li>• Los cambios de rol afectan los permisos inmediatamente</li>
                    <li>• Un usuario inactivo no podrá iniciar sesión</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<style>
/* Clases personalizadas */
.bg-primary { background-color: #2563eb; }
.from-primary { --tw-gradient-from: #2563eb; }
.to-secondary { --tw-gradient-to: #7c3aed; }

/* Switch toggle */
.peer:checked ~ .peer-checked\:bg-primary {
    background-color: #2563eb;
}
.peer:checked ~ .peer-checked\:after\:translate-x-full::after {
    --tw-translate-x: 100%;
    transform: translate(var(--tw-translate-x), var(--tw-translate-y)) rotate(var(--tw-rotate)) skewX(var(--tw-skew-x)) skewY(var(--tw-skew-y)) scaleX(var(--tw-scale-x)) scaleY(var(--tw-scale-y));
}
</style>

<?php include '../footer.php'; ?>