<?php
// file: /dashboard/cambiar_password.php - VERSIÓN TAILWIND
session_start();
require_once '../config.php';
require_once '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password_actual = $_POST['password_actual'] ?? '';
    $password_nueva = $_POST['password_nueva'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    // Validaciones
    if (empty($password_actual) || empty($password_nueva) || empty($password_confirm)) {
        $error = 'Todos los campos son obligatorios';
    } elseif ($password_nueva !== $password_confirm) {
        $error = 'Las contraseñas nuevas no coinciden';
    } elseif (strlen($password_nueva) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } else {
        // Verificar contraseña actual
        $result = $conn->query("SELECT password FROM usuarios WHERE id = $user_id");
        $usuario = $result->fetch_assoc();
        
        if (password_verify($password_actual, $usuario['password'])) {
            // Actualizar contraseña
            $password_hash = password_hash($password_nueva, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $password_hash, $user_id);
            
            if ($stmt->execute()) {
                $success = 'Contraseña actualizada correctamente';
            } else {
                $error = 'Error al actualizar la contraseña';
            }
        } else {
            $error = 'La contraseña actual es incorrecta';
        }
    }
}

include 'header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-key text-primary"></i>
            Cambiar Contraseña
        </h1>
        <p class="text-gray-500 mt-1">Actualiza tu contraseña de acceso al sistema</p>
    </div>
    <div class="flex gap-3">
        <a href="/sistemasanjose/dashboard/perfil.php" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-purple-500 text-white rounded-lg hover:bg-purple-600 transition-all shadow-sm hover:shadow-md">
            <i class="fas fa-user"></i>
            <span>Mi Perfil</span>
        </a>
        <a href="/sistemasanjose/dashboard/index.php" 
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

<div class="max-w-lg mx-auto">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <!-- Header del formulario -->
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-lock text-primary"></i>
                Actualizar Contraseña
            </h3>
        </div>
        
        <!-- Formulario -->
        <div class="p-6">
            <form method="POST" id="passwordForm" class="space-y-6">
                <!-- Contraseña actual -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Contraseña actual <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <i class="fas fa-lock absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="password" name="password_actual" id="password_actual" required
                               class="w-full pl-10 pr-10 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                               placeholder="••••••••">
                        <button type="button" onclick="togglePassword('password_actual')" 
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-primary transition-colors">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Nueva contraseña -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Nueva contraseña <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <i class="fas fa-key absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="password" name="password_nueva" id="password_nueva" required minlength="6"
                               class="w-full pl-10 pr-10 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                               placeholder="••••••••">
                        <button type="button" onclick="togglePassword('password_nueva')" 
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-primary transition-colors">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    
                    <!-- Barra de fortaleza -->
                    <div class="mt-2">
                        <div class="h-1.5 bg-gray-200 rounded-full overflow-hidden">
                            <div id="strengthBarFill" class="h-full w-0 transition-all duration-300"></div>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Mínimo 6 caracteres</p>
                    </div>
                </div>
                
                <!-- Confirmar contraseña -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Confirmar nueva contraseña <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <i class="fas fa-check-circle absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="password" name="password_confirm" id="password_confirm" required
                               class="w-full pl-10 pr-10 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"
                               placeholder="••••••••">
                        <button type="button" onclick="togglePassword('password_confirm')" 
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-primary transition-colors">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div id="matchMessage" class="text-xs mt-1"></div>
                </div>
                
                <!-- Requisitos de contraseña -->
                <div class="bg-gray-50 rounded-lg p-4 space-y-2">
                    <p class="text-sm font-medium text-gray-700 mb-2">La contraseña debe tener:</p>
                    <div class="flex items-center gap-2" id="req-length">
                        <i class="fas fa-circle text-gray-300 text-xs"></i>
                        <span class="text-sm text-gray-600">Mínimo 6 caracteres</span>
                    </div>
                    <div class="flex items-center gap-2" id="req-match">
                        <i class="fas fa-circle text-gray-300 text-xs"></i>
                        <span class="text-sm text-gray-600">Las contraseñas coinciden</span>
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
                        <span>Actualizar Contraseña</span>
                    </button>
                    <a href="/sistemasanjose/dashboard/perfil.php" 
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
                <p class="font-medium text-blue-800 mb-1">Recomendaciones de seguridad</p>
                <ul class="text-sm text-blue-700 space-y-1">
                    <li>• Usa una combinación de letras, números y símbolos</li>
                    <li>• No uses contraseñas que hayas usado antes</li>
                    <li>• Cambia tu contraseña periódicamente</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<style>
/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

form {
    animation: fadeIn 0.3s ease-out;
}

/* Estilos para requisitos */
.text-green-600 i, .text-red-600 i {
    font-size: 0.75rem;
}
</style>

<script>
// Función para mostrar/ocultar contraseña
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const icon = event.currentTarget.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Medidor de fortaleza de contraseña
document.getElementById('password_nueva').addEventListener('input', function() {
    const password = this.value;
    const strengthBar = document.getElementById('strengthBarFill');
    const reqLength = document.getElementById('req-length');
    const iconLength = reqLength.querySelector('i');
    const textLength = reqLength.querySelector('span');
    
    // Longitud
    if (password.length >= 6) {
        reqLength.classList.remove('text-gray-600');
        reqLength.classList.add('text-green-600');
        iconLength.classList.remove('fa-circle', 'text-gray-300');
        iconLength.classList.add('fa-check-circle', 'text-green-500');
        textLength.classList.add('text-green-600');
    } else {
        reqLength.classList.remove('text-green-600');
        reqLength.classList.add('text-gray-600');
        iconLength.classList.remove('fa-check-circle', 'text-green-500');
        iconLength.classList.add('fa-circle', 'text-gray-300');
        textLength.classList.remove('text-green-600');
        textLength.classList.add('text-gray-600');
    }
    
    // Calcular fortaleza
    let strength = 0;
    if (password.length >= 6) strength += 40;
    if (password.match(/[A-Z]/)) strength += 20;
    if (password.match(/[0-9]/)) strength += 20;
    if (password.match(/[^A-Za-z0-9]/)) strength += 20;
    
    strengthBar.style.width = Math.min(strength, 100) + '%';
    
    // Color según fortaleza
    if (strength < 40) {
        strengthBar.style.backgroundColor = '#ef4444'; // red-500
    } else if (strength < 60) {
        strengthBar.style.backgroundColor = '#f59e0b'; // yellow-500
    } else if (strength < 80) {
        strengthBar.style.backgroundColor = '#3b82f6'; // blue-500
    } else {
        strengthBar.style.backgroundColor = '#10b981'; // green-500
    }
});

// Verificar que las contraseñas coincidan
document.getElementById('password_confirm').addEventListener('input', function() {
    const password = document.getElementById('password_nueva').value;
    const confirm = this.value;
    const matchMessage = document.getElementById('matchMessage');
    const reqMatch = document.getElementById('req-match');
    const iconMatch = reqMatch.querySelector('i');
    const textMatch = reqMatch.querySelector('span');
    
    if (password === confirm && password !== '') {
        matchMessage.innerHTML = '✅ Las contraseñas coinciden';
        matchMessage.classList.remove('text-red-600');
        matchMessage.classList.add('text-green-600');
        
        reqMatch.classList.remove('text-gray-600');
        reqMatch.classList.add('text-green-600');
        iconMatch.classList.remove('fa-circle', 'text-gray-300');
        iconMatch.classList.add('fa-check-circle', 'text-green-500');
        textMatch.classList.add('text-green-600');
    } else {
        matchMessage.innerHTML = '❌ Las contraseñas no coinciden';
        matchMessage.classList.remove('text-green-600');
        matchMessage.classList.add('text-red-600');
        
        reqMatch.classList.remove('text-green-600');
        reqMatch.classList.add('text-gray-600');
        iconMatch.classList.remove('fa-check-circle', 'text-green-500');
        iconMatch.classList.add('fa-circle', 'text-gray-300');
        textMatch.classList.remove('text-green-600');
        textMatch.classList.add('text-gray-600');
    }
});

// Validar formulario antes de enviar
document.getElementById('passwordForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password_nueva').value;
    const confirm = document.getElementById('password_confirm').value;
    
    if (password !== confirm) {
        e.preventDefault();
        alert('Las contraseñas nuevas no coinciden');
    }
});
</script>

<?php include 'footer.php'; ?>