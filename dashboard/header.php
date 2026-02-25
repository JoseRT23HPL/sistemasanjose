<?php
// file: /dashboard/header.php - VERSIÓN TAILWIND
// Verificar sesión
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

// Obtener datos del usuario y empresa
$usuario = $_SESSION['nombre'] ?? 'Usuario';
$rol = $_SESSION['rol'] ?? 'cajero';

// Traducir rol a español
$rol_texto = [
    'super_admin' => 'Super Administrador',
    'admin' => 'Administrador',
    'cajero' => 'Cajero'
][$rol] ?? $rol;

// Contar notificaciones no leídas (ejemplo)
$notificaciones_no_leidas = 5;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Configuración personalizada de Tailwind -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#2563eb',
                        secondary: '#7c3aed',
                        success: '#10b981',
                        danger: '#ef4444',
                        warning: '#f59e0b',
                    }
                }
            }
        }
    </script>
    
    <style>
        /* Animaciones personalizadas */
        .fade-in {
            animation: fadeIn 0.2s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Scrollbar personalizado */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e0;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header fijo -->
    <header class="fixed top-0 left-0 right-0 bg-white shadow-sm z-50">
        <div class="px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                
                <!-- Lado izquierdo: Menú y Logo -->
                <div class="flex items-center gap-4">
                    <!-- Botón menú -->
                    <button id="menuToggle" class="p-2 rounded-lg hover:bg-gray-100 transition-colors" data-tooltip="Menú">
                        <i class="fas fa-bars text-gray-600 text-xl"></i>
                    </button>
                    
                    <!-- Logo -->
                    <div class="flex items-center">
                        <h1 class="text-2xl font-bold bg-gradient-to-r from-primary to-secondary bg-clip-text text-transparent">
                            <?php echo APP_NAME; ?>
                        </h1>
                    </div>
                </div>
                
                <!-- Centro: Buscador (oculto en móvil) -->
                <div class="hidden md:block flex-1 max-w-md mx-8">
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="text" 
                               placeholder="Buscar productos, ventas, clientes..." 
                               id="globalSearch"
                               class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg 
                                      focus:outline-none focus:ring-2 focus:ring-primary/20 
                                      focus:border-primary transition-all bg-gray-50">
                    </div>
                </div>
                
                <!-- Lado derecho: Acciones -->
                <div class="flex items-center gap-2">
                    <!-- Pantalla completa -->
                    <button id="fullscreenBtn" class="p-2 rounded-lg hover:bg-gray-100 transition-colors" data-tooltip="Pantalla completa">
                        <i class="fas fa-expand text-gray-600" id="fullscreenIcon"></i>
                    </button>
                    
                    <!-- Notificaciones -->
                    <div class="relative" id="notificationContainer">
                        <button id="notificationBtn" class="p-2 rounded-lg hover:bg-gray-100 transition-colors relative">
                            <i class="fas fa-bell text-gray-600"></i>
                            <?php if ($notificaciones_no_leidas > 0): ?>
                                <span class="absolute top-1 right-1 w-2 h-2 bg-danger rounded-full"></span>
                            <?php endif; ?>
                        </button>
                        
                        <!-- Dropdown notificaciones -->
                        <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-xl border border-gray-100 overflow-hidden fade-in">
                            <div class="p-3 border-b border-gray-100 bg-gray-50">
                                <div class="flex justify-between items-center">
                                    <h4 class="font-semibold text-gray-700">Notificaciones</h4>
                                    <span class="text-xs text-primary cursor-pointer hover:text-primary-dark transition-colors">
                                        Marcar todas
                                    </span>
                                </div>
                            </div>
                            
                            <div class="max-h-96 overflow-y-auto">
                                <!-- Notificación stock bajo -->
                                <div class="p-3 hover:bg-gray-50 transition-colors cursor-pointer border-b border-gray-100 bg-blue-50">
                                    <div class="flex gap-3">
                                        <div class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-box text-yellow-600"></i>
                                        </div>
                                        <div class="flex-1">
                                            <p class="text-sm font-medium text-gray-800">
                                                <span class="font-semibold">Stock bajo:</span> Martillo (5 unidades)
                                            </p>
                                            <p class="text-xs text-gray-500 mt-1">
                                                <i class="far fa-clock mr-1"></i> Hace 5 minutos
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Notificación venta -->
                                <div class="p-3 hover:bg-gray-50 transition-colors cursor-pointer border-b border-gray-100">
                                    <div class="flex gap-3">
                                        <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-shopping-cart text-green-600"></i>
                                        </div>
                                        <div class="flex-1">
                                            <p class="text-sm text-gray-800">
                                                <span class="font-semibold">Nueva venta:</span> #V001234 - $1,250.00
                                            </p>
                                            <p class="text-xs text-gray-500 mt-1">
                                                <i class="far fa-clock mr-1"></i> Hace 30 minutos
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Notificación usuario -->
                                <div class="p-3 hover:bg-gray-50 transition-colors cursor-pointer border-b border-gray-100">
                                    <div class="flex gap-3">
                                        <div class="w-8 h-8 bg-purple-100 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-user-plus text-purple-600"></i>
                                        </div>
                                        <div class="flex-1">
                                            <p class="text-sm text-gray-800">
                                                <span class="font-semibold">Nuevo usuario:</span> María García
                                            </p>
                                            <p class="text-xs text-gray-500 mt-1">
                                                <i class="far fa-clock mr-1"></i> Hace 2 horas
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Notificación sistema -->
                                <div class="p-3 hover:bg-gray-50 transition-colors cursor-pointer border-b border-gray-100 bg-blue-50">
                                    <div class="flex gap-3">
                                        <div class="w-8 h-8 bg-red-100 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-shield-alt text-red-600"></i>
                                        </div>
                                        <div class="flex-1">
                                            <p class="text-sm text-gray-800">
                                                <span class="font-semibold">Copia de seguridad:</span> Completada
                                            </p>
                                            <p class="text-xs text-gray-500 mt-1">
                                                <i class="far fa-clock mr-1"></i> Hace 3 horas
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="p-3 border-t border-gray-100 text-center">
                                <a href="notificaciones.php" class="text-sm text-primary hover:text-primary-dark transition-colors">
                                    Ver todas las notificaciones
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Perfil de usuario -->
                    <div class="relative" id="userContainer">
                        <button id="userMenuBtn" class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-100 transition-colors">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-r from-primary to-secondary 
                                        text-white flex items-center justify-center font-semibold">
                                <?php echo strtoupper(substr($usuario, 0, 1)); ?>
                            </div>
                            <div class="hidden md:block text-left">
                                <p class="text-sm font-semibold text-gray-700"><?php echo $usuario; ?></p>
                                <p class="text-xs text-gray-500"><?php echo $rol_texto; ?></p>
                            </div>
                            <i class="fas fa-chevron-down text-gray-400 text-xs"></i>
                        </button>
                        
                        <!-- Dropdown usuario -->
                        <div id="userDropdown" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-xl border border-gray-100 overflow-hidden fade-in">
                            <div class="p-3 bg-gradient-to-r from-primary/5 to-secondary/5 border-b border-gray-100">
                                <p class="font-medium text-gray-800"><?php echo $usuario; ?></p>
                                <p class="text-xs text-gray-500 mt-1"><?php echo $rol_texto; ?></p>
                            </div>
                            
                            <a href="/sistemasanjose/dashboard/perfil.php" 
                               class="flex items-center gap-3 px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                                <i class="fas fa-user w-5 text-gray-400"></i>
                                Mi Perfil
                            </a>
                            
                            <a href="/sistemasanjose/dashboard/configuracion/index.php" 
                               class="flex items-center gap-3 px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                                <i class="fas fa-cog w-5 text-gray-400"></i>
                                Configuración
                            </a>
                            
                            <?php if ($rol == 'super_admin'): ?>
                                <a href="/sistemasanjose/dashboard/configuracion/empresa.php" 
                                   class="flex items-center gap-3 px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                                    <i class="fas fa-building w-5 text-gray-400"></i>
                                    Datos de la Empresa
                                </a>
                            <?php endif; ?>
                            
                            <hr class="border-gray-100">
                            
                            <a href="/sistemasanjose/dashboard/ayuda.php" 
                               class="flex items-center gap-3 px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 transition-colors">
                                <i class="fas fa-question-circle w-5 text-gray-400"></i>
                                Ayuda
                            </a>
                            
                            <a href="logout.php" 
                               class="flex items-center gap-3 px-4 py-3 text-sm text-red-600 hover:bg-red-50 transition-colors">
                                <i class="fas fa-sign-out-alt w-5"></i>
                                Cerrar Sesión
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Contenedor principal con sidebar -->
    <div class="flex pt-16">
        <!-- Sidebar (se mantiene igual por ahora) -->
        <?php include 'sidebar.php'; ?>
        
        <!-- Contenido principal -->
        <main class="flex-1 ml-64 p-6 transition-all duration-300" id="mainContent">