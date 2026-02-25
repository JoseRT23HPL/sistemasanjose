<?php
// file: /index.php - VERSIÓN TAILWIND
session_start();

// Detectar la ruta base automáticamente
$script_name = $_SERVER['SCRIPT_NAME'];
$base_path = rtrim(dirname($script_name), '/\\');

// Verificar si ya está instalado
if (!file_exists(__DIR__ . '/config.php')) {
    $install_url = $base_path . '/install/';
    header('Location: ' . $install_url);
    exit;
}

// Si ya está logueado, redirigir al dashboard
if (isset($_SESSION['user_id'])) {
    $dashboard_url = $base_path . '/dashboard/';
    header('Location: ' . $dashboard_url);
    exit;
}

// Cargar configuración y conexión
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$error = '';

// Procesar el formulario de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Por favor ingresa usuario y contraseña';
    } else {
        $stmt = $conn->prepare("
            SELECT id, username, nombre_completo, password, rol, activo 
            FROM usuarios 
            WHERE (username = ? OR email = ?) AND activo = 1
        ");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nombre'] = $user['nombre_completo'] ?: $user['username'];
                $_SESSION['rol'] = $user['rol'];
                
                $conn->query("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = {$user['id']}");
                
                $dashboard_url = $base_path . '/dashboard/';
                header('Location: ' . $dashboard_url);
                exit;
            } else {
                $error = 'Contraseña incorrecta';
            }
        } else {
            $error = 'Usuario no encontrado o inactivo';
        }
    }
}

// Obtener datos de la empresa
$empresa = $conn->query("SELECT * FROM empresa WHERE id = 1")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo $empresa['nombre'] ?? 'Sistema Punto de Venta'; ?></title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        .animate-fadeIn {
            animation: fadeIn 0.5s ease-out;
        }
        
        .animate-shake {
            animation: shake 0.3s ease-in-out;
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-600 to-purple-700 flex items-center justify-center p-4">
    
    <div class="max-w-5xl w-full bg-white rounded-2xl shadow-2xl overflow-hidden animate-fadeIn flex flex-col md:flex-row">
        
        <!-- Panel izquierdo - Información de la empresa -->
        <div class="md:w-1/2 bg-gradient-to-br from-blue-600 to-purple-700 p-8 md:p-12 text-white relative overflow-hidden">
            <!-- Círculos decorativos -->
            <div class="absolute -top-20 -right-20 w-64 h-64 bg-white/10 rounded-full"></div>
            <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/10 rounded-full"></div>
            
            <div class="relative z-10">
                <h1 class="text-3xl md:text-4xl font-bold mb-6">
                    <?php echo $empresa['nombre'] ?? 'Ferretería San José'; ?>
                </h1>
                
                <div class="space-y-3 mb-8">
                    <?php if (!empty($empresa['direccion'])): ?>
                        <p class="flex items-center gap-3 opacity-90">
                            <i class="fas fa-map-marker-alt w-5"></i>
                            <span><?php echo $empresa['direccion']; ?></span>
                        </p>
                    <?php endif; ?>
                    
                    <?php if (!empty($empresa['telefono'])): ?>
                        <p class="flex items-center gap-3 opacity-90">
                            <i class="fas fa-phone w-5"></i>
                            <span><?php echo $empresa['telefono']; ?></span>
                        </p>
                    <?php endif; ?>
                    
                    <?php if (!empty($empresa['email'])): ?>
                        <p class="flex items-center gap-3 opacity-90">
                            <i class="fas fa-envelope w-5"></i>
                            <span><?php echo $empresa['email']; ?></span>
                        </p>
                    <?php endif; ?>
                    
                    <?php if (!empty($empresa['rfc'])): ?>
                        <p class="flex items-center gap-3 opacity-90">
                            <i class="fas fa-id-card w-5"></i>
                            <span>RFC: <?php echo $empresa['rfc']; ?></span>
                        </p>
                    <?php endif; ?>
                </div>
                
                <div class="space-y-4">
                    <div class="flex items-center gap-4 p-3 bg-white/10 rounded-lg backdrop-blur-sm">
                        <i class="fas fa-box text-2xl"></i>
                        <div>
                            <strong class="block">Inventario completo</strong>
                            <span class="text-sm opacity-80">Más de 10,000 productos</span>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-4 p-3 bg-white/10 rounded-lg backdrop-blur-sm">
                        <i class="fas fa-cash-register text-2xl"></i>
                        <div>
                            <strong class="block">Punto de venta</strong>
                            <span class="text-sm opacity-80">Ventas rápidas y facturación</span>
                        </div>
                    </div>
                    
                    <div class="flex items-center gap-4 p-3 bg-white/10 rounded-lg backdrop-blur-sm">
                        <i class="fas fa-chart-line text-2xl"></i>
                        <div>
                            <strong class="block">Reportes</strong>
                            <span class="text-sm opacity-80">Cortes de caja y estadísticas</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Panel derecho - Login -->
        <div class="md:w-1/2 p-8 md:p-12">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-bold text-gray-800 mb-2">
                    <i class="fas fa-lock text-blue-600 mr-2"></i>
                    Iniciar Sesión
                </h2>
                <p class="text-gray-500">Ingresa tus credenciales para acceder al sistema</p>
            </div>
            
            <?php if ($error): ?>
                <div class="bg-red-50 border-l-4 border-red-500 rounded-lg p-4 mb-6 flex items-start gap-3 animate-shake">
                    <i class="fas fa-exclamation-circle text-red-500 text-xl mt-0.5"></i>
                    <p class="text-red-700"><?php echo $error; ?></p>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="loginForm" class="space-y-6">
                <!-- Campo usuario -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Usuario o Email</label>
                    <div class="relative">
                        <i class="fas fa-user absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="text" name="username" required autofocus
                               class="w-full pl-11 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all"
                               placeholder="usuario@ejemplo.com">
                    </div>
                </div>
                
                <!-- Campo contraseña -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Contraseña</label>
                    <div class="relative">
                        <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="password" name="password" id="password" required
                               class="w-full pl-11 pr-12 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all"
                               placeholder="••••••••">
                        <button type="button" onclick="togglePassword()" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-blue-600 transition-colors">
                            <i class="fas fa-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Opciones -->
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="recordar" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                        <span class="text-sm text-gray-600">Recordarme</span>
                    </label>
                    
                    <a href="#" onclick="alert('Contacta al administrador para restablecer tu contraseña')" 
                       class="text-sm text-blue-600 hover:text-blue-700 hover:underline">
                        ¿Olvidaste tu contraseña?
                    </a>
                </div>
                
                <!-- Botón login -->
                <button type="submit" id="loginBtn"
                        class="w-full bg-gradient-to-r from-blue-600 to-purple-600 text-white py-3 rounded-lg font-semibold hover:from-blue-700 hover:to-purple-700 transition-all transform hover:scale-[1.02] active:scale-[0.98] shadow-lg hover:shadow-xl flex items-center justify-center gap-2">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Ingresar al Sistema</span>
                </button>
            </form>
            
            <!-- Footer -->
            <div class="mt-8 text-center">
                <p class="text-sm text-gray-500">© <?php echo date('Y'); ?> - Todos los derechos reservados</p>
                <span class="inline-block mt-2 px-3 py-1 bg-gray-100 text-gray-600 rounded-full text-xs">
                    Versión 1.0.0
                </span>
            </div>
        </div>
    </div>
    
    <script>
        // Mostrar/ocultar contraseña
        function togglePassword() {
            const password = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (password.type === 'password') {
                password.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                password.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
        
        // Prevenir doble envío
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('loginBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verificando...';
        });
        
        // Efecto de escala en inputs
        const inputs = document.querySelectorAll('input[type="text"], input[type="password"]');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html>