<?php
// file: /dashboard/clientes/nuevo.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

$error = '';
$success = '';
$cliente_id = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo_documento = $_POST['tipo_documento'] ?? 'DNI';
    $documento = trim($_POST['documento'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $apellidos = trim($_POST['apellidos'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? null;
    $notas = trim($_POST['notas'] ?? '');
    
    if (empty($nombre)) {
        $error = 'El nombre es obligatorio';
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email no válido';
    } else {
        $stmt = $conn->prepare("
            INSERT INTO clientes (tipo_documento, documento, nombre, apellidos, email, telefono, direccion, fecha_nacimiento, notas) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("sssssssss", $tipo_documento, $documento, $nombre, $apellidos, $email, $telefono, $direccion, $fecha_nacimiento, $notas);
        
        if ($stmt->execute()) {
            $cliente_id = $conn->insert_id;
            $success = 'Cliente registrado correctamente';
        } else {
            $error = 'Error al registrar: ' . $conn->error;
        }
    }
}

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-user-plus text-primary"></i>
            Nuevo Cliente
        </h1>
        <p class="text-gray-500 mt-1">Registra un nuevo cliente en tu cartera</p>
    </div>
    <a href="/sistemasanjose/dashboard/clientes/index.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
        <i class="fas fa-arrow-left"></i>
        <span>Volver a Clientes</span>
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
                <p class="text-green-700 font-medium mb-4"><?php echo $success; ?></p>
                <div class="flex gap-3">
                    <a href="/sistemasanjose/dashboard/clientes/nuevo.php" 
                       class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all">
                        <i class="fas fa-plus"></i>
                        <span>Otro Cliente</span>
                    </a>
                    <a href="/sistemasanjose/dashboard/clientes/index.php" 
                       class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
                        <i class="fas fa-list"></i>
                        <span>Ver Listado</span>
                    </a>
                    <?php if ($cliente_id): ?>
                        <a href="/sistemasanjose/dashboard/clientes/ver.php?id=<?php echo $cliente_id; ?>" 
                           class="inline-flex items-center gap-2 px-4 py-2 bg-purple-500 text-white rounded-lg hover:bg-purple-600 transition-all">
                            <i class="fas fa-eye"></i>
                            <span>Ver Cliente</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if (!$success): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden max-w-2xl mx-auto">
        <div class="p-6">
            <form method="POST" class="space-y-6">
                <!-- Tipo y número de documento -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Tipo de documento
                        </label>
                        <select name="tipo_documento" 
                                class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                            <option value="DNI">📇 DNI</option>
                            <option value="RUC">🏢 RUC</option>
                            <option value="PASAPORTE">🌎 Pasaporte</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Número de documento
                        </label>
                        <input type="text" name="documento" 
                               value="<?php echo htmlspecialchars($_POST['documento'] ?? ''); ?>"
                               placeholder="Ej: 12345678"
                               class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    </div>
                </div>
                
                <!-- Nombre y apellidos -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Nombre <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nombre" required
                               value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>"
                               placeholder="Ej: Juan"
                               class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Apellidos
                        </label>
                        <input type="text" name="apellidos" 
                               value="<?php echo htmlspecialchars($_POST['apellidos'] ?? ''); ?>"
                               placeholder="Ej: Pérez García"
                               class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    </div>
                </div>
                
                <!-- Email y teléfono -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Email
                        </label>
                        <input type="email" name="email" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                               placeholder="cliente@ejemplo.com"
                               class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Teléfono
                        </label>
                        <input type="tel" name="telefono" 
                               value="<?php echo htmlspecialchars($_POST['telefono'] ?? ''); ?>"
                               placeholder="Ej: 555-123-4567"
                               class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    </div>
                </div>
                
                <!-- Dirección -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Dirección
                    </label>
                    <textarea name="direccion" rows="2" 
                              placeholder="Calle, número, colonia, ciudad..."
                              class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"><?php echo htmlspecialchars($_POST['direccion'] ?? ''); ?></textarea>
                </div>
                
                <!-- Fecha de nacimiento -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Fecha de nacimiento
                        </label>
                        <input type="date" name="fecha_nacimiento" 
                               value="<?php echo htmlspecialchars($_POST['fecha_nacimiento'] ?? ''); ?>"
                               class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                    </div>
                </div>
                
                <!-- Notas -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Notas adicionales
                    </label>
                    <textarea name="notas" rows="3" 
                              placeholder="Información relevante sobre el cliente..."
                              class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"><?php echo htmlspecialchars($_POST['notas'] ?? ''); ?></textarea>
                </div>
                
                <!-- Campos obligatorios -->
                <p class="text-xs text-gray-500">
                    <span class="text-red-500">*</span> Campos obligatorios
                </p>
                
                <!-- Botones -->
                <div class="flex gap-4 pt-4 border-t border-gray-100">
                    <button type="submit" 
                            class="flex-1 sm:flex-none px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md flex items-center justify-center gap-2">
                        <i class="fas fa-save"></i>
                        <span>Guardar Cliente</span>
                    </button>
                    <a href="/sistemasanjose/dashboard/clientes/index.php" 
                       class="flex-1 sm:flex-none px-6 py-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                        <i class="fas fa-times"></i>
                        <span>Cancelar</span>
                    </a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<style>
/* Clases personalizadas */
.bg-primary { background-color: #2563eb; }
.bg-primary-dark { background-color: #1d4ed8; }
.text-primary { color: #2563eb; }
.border-primary { border-color: #2563eb; }
.bg-success { background-color: #10b981; }
.text-success { color: #10b981; }
.border-success { border-color: #10b981; }
.bg-danger { background-color: #ef4444; }
.text-danger { color: #ef4444; }
.border-danger { border-color: #ef4444; }

/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

form {
    animation: fadeIn 0.3s ease-out;
}

/* Focus styles */
input:focus, select:focus, textarea:focus {
    outline: none;
    ring: 2px;
    ring-color: rgba(37, 99, 235, 0.2);
}
</style>

<?php include '../footer.php'; ?>