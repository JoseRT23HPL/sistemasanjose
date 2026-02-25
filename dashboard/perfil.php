<?php
// file: /dashboard/perfil.php - VERSIÓN TAILWIND
session_start();
require_once '../config.php';
require_once '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Obtener datos del usuario
$result = $conn->query("SELECT * FROM usuarios WHERE id = $user_id");
if (!$result) {
    die("Error al obtener usuario");
}

$usuario = $result->fetch_assoc();
if (!$usuario) {
    die("Usuario no encontrado");
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_completo = trim($_POST['nombre_completo'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email no válido';
    } else {
        // Verificar si el email ya existe (excepto este usuario)
        $check = $conn->query("SELECT id FROM usuarios WHERE email = '$email' AND id != $user_id");
        if ($check && $check->num_rows > 0) {
            $error = 'El email ya está registrado por otro usuario';
        } else {
            $stmt = $conn->prepare("UPDATE usuarios SET nombre_completo = ?, email = ? WHERE id = ?");
            $stmt->bind_param("ssi", $nombre_completo, $email, $user_id);
            
            if ($stmt->execute()) {
                $success = 'Perfil actualizado correctamente';
                // Actualizar sesión
                $_SESSION['nombre'] = $nombre_completo ?: $_SESSION['username'];
                // Recargar datos
                $result = $conn->query("SELECT * FROM usuarios WHERE id = $user_id");
                $usuario = $result->fetch_assoc();
            } else {
                $error = 'Error al actualizar';
            }
        }
    }
}

// Obtener estadísticas del usuario
$ventas = ['total_ventas' => 0, 'total_ingresos' => 0];
$ventas_result = $conn->query("
    SELECT 
        COUNT(*) as total_ventas,
        COALESCE(SUM(total), 0) as total_ingresos
    FROM ventas 
    WHERE id_usuario = $user_id
");
if ($ventas_result) {
    $ventas_data = $ventas_result->fetch_assoc();
    if ($ventas_data) {
        $ventas = $ventas_data;
    }
}

$primer_venta = ['primera' => null];
$primer_venta_result = $conn->query("
    SELECT MIN(fecha_venta) as primera 
    FROM ventas 
    WHERE id_usuario = $user_id
");
if ($primer_venta_result) {
    $primer_venta_data = $primer_venta_result->fetch_assoc();
    if ($primer_venta_data) {
        $primer_venta = $primer_venta_data;
    }
}

$ultimo_acceso = isset($usuario['ultimo_acceso']) ? $usuario['ultimo_acceso'] : null;
$fecha_creacion = isset($usuario['fecha_creacion']) ? $usuario['fecha_creacion'] : null;

include 'header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-user-circle text-primary"></i>
            Mi Perfil
        </h1>
        <p class="text-gray-500 mt-1">Gestiona tu información personal</p>
    </div>
    <a href="/sistemasanjose/dashboard/index.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
        <i class="fas fa-arrow-left"></i>
        <span>Volver al Dashboard</span>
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
    <!-- Tarjeta de perfil -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-8">
        <!-- Cabecera con gradiente -->
        <div class="bg-gradient-to-r from-primary to-secondary h-32"></div>
        
        <div class="px-6 pb-6">
            <div class="flex flex-col sm:flex-row items-center gap-6 -mt-12">
                <!-- Avatar grande -->
                <div class="w-24 h-24 rounded-full border-4 border-white bg-gradient-to-r from-primary to-secondary 
                            text-white flex items-center justify-center text-4xl font-bold shadow-lg">
                    <?php 
                    $nombre_avatar = isset($usuario['nombre_completo']) && !empty($usuario['nombre_completo']) 
                        ? $usuario['nombre_completo'] 
                        : (isset($usuario['username']) ? $usuario['username'] : 'U');
                    echo strtoupper(substr($nombre_avatar, 0, 1));
                    ?>
                </div>
                
                <!-- Información principal -->
                <div class="flex-1 text-center sm:text-left">
                    <h2 class="text-2xl font-bold text-gray-800">
                        <?php echo isset($usuario['nombre_completo']) && !empty($usuario['nombre_completo']) 
                            ? htmlspecialchars($usuario['nombre_completo']) 
                            : htmlspecialchars($usuario['username']); ?>
                    </h2>
                    <p class="text-gray-500">@<?php echo htmlspecialchars($usuario['username']); ?></p>
                    
                    <div class="mt-3">
                        <?php 
                        $roles = [
                            'super_admin' => ['text' => 'Super Administrador', 'class' => 'bg-purple-100 text-purple-600'],
                            'admin' => ['text' => 'Administrador', 'class' => 'bg-blue-100 text-blue-600'],
                            'cajero' => ['text' => 'Cajero', 'class' => 'bg-green-100 text-green-600']
                        ];
                        $rol = $usuario['rol'] ?? 'cajero';
                        $rol_info = $roles[$rol] ?? ['text' => 'Cajero', 'class' => 'bg-green-100 text-green-600'];
                        ?>
                        <span class="px-4 py-1.5 rounded-full text-sm font-semibold <?php echo $rol_info['class']; ?>">
                            <?php echo $rol_info['text']; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Formulario de edición -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-edit text-primary"></i>
                Editar Información
            </h3>
        </div>
        
        <div class="p-6">
            <form method="POST" class="space-y-5">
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
                               placeholder="Tu nombre completo"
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
                               placeholder="tu@email.com"
                               class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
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
                    
                    <a href="/sistemasanjose/dashboard/cambiar_password.php" 
                       class="flex-1 px-6 py-3 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition-all shadow-sm hover:shadow-md flex items-center justify-center gap-2">
                        <i class="fas fa-key"></i>
                        <span>Cambiar Contraseña</span>
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Estadísticas personales -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-chart-line text-primary"></i>
                Mis Estadísticas
            </h3>
        </div>
        
        <div class="p-6">
            <div class="grid grid-cols-2 gap-4 mb-6">
                <!-- Ventas realizadas -->
                <div class="bg-blue-50 rounded-lg p-4 text-center">
                    <p class="text-3xl font-bold text-blue-600"><?php echo $ventas['total_ventas']; ?></p>
                    <p class="text-xs text-gray-600 mt-1">Ventas realizadas</p>
                </div>
                
                <!-- Ingresos generados -->
                <div class="bg-green-50 rounded-lg p-4 text-center">
                    <p class="text-3xl font-bold text-green-600">$<?php echo number_format($ventas['total_ingresos'], 0); ?></p>
                    <p class="text-xs text-gray-600 mt-1">Ingresos generados</p>
                </div>
                
                <!-- Primera venta -->
                <div class="bg-purple-50 rounded-lg p-4 text-center">
                    <p class="text-sm font-medium text-purple-600 mb-1">Primera venta</p>
                    <p class="text-lg font-bold text-purple-600">
                        <?php 
                        if (isset($primer_venta['primera']) && $primer_venta['primera']) {
                            echo date('d/m/Y', strtotime($primer_venta['primera']));
                        } else {
                            echo '-';
                        }
                        ?>
                    </p>
                </div>
                
                <!-- Miembro desde -->
                <div class="bg-yellow-50 rounded-lg p-4 text-center">
                    <p class="text-sm font-medium text-yellow-600 mb-1">Miembro desde</p>
                    <p class="text-lg font-bold text-yellow-600">
                        <?php 
                        if ($fecha_creacion) {
                            echo date('d/m/Y', strtotime($fecha_creacion));
                        } else {
                            echo '-';
                        }
                        ?>
                    </p>
                </div>
            </div>
            
            <!-- Último acceso -->
            <div class="flex items-center gap-3 p-4 bg-gray-50 rounded-lg">
                <div class="p-2 bg-blue-100 rounded-lg">
                    <i class="fas fa-clock text-blue-600"></i>
                </div>
                <div class="flex-1">
                    <p class="text-xs text-gray-500 mb-1">Último acceso</p>
                    <p class="font-medium text-gray-800">
                        <?php 
                        if ($ultimo_acceso && $ultimo_acceso != '0000-00-00 00:00:00') {
                            echo date('d/m/Y', strtotime($ultimo_acceso)) . ' a las ' . date('H:i', strtotime($ultimo_acceso));
                        } else {
                            echo 'Nunca';
                        }
                        ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Clases personalizadas */
.bg-primary { background-color: #2563eb; }
.from-primary { --tw-gradient-from: #2563eb; }
.to-secondary { --tw-gradient-to: #7c3aed; }

/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.grid-cols-2 > div {
    animation: fadeIn 0.3s ease-out;
}
</style>

<?php include 'footer.php'; ?>