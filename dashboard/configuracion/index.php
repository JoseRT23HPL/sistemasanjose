<?php
// file: /dashboard/configuracion/index.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

// Solo super_admin puede ver configuración
if ($_SESSION['rol'] != 'super_admin') {
    header('Location: ../index.php');
    exit;
}

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-cog text-primary"></i>
            Panel de Configuración
        </h1>
        <p class="text-gray-500 mt-1">Administra la configuración del sistema y la empresa</p>
    </div>
    <a href="/sistemasanjose/dashboard/index.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
        <i class="fas fa-arrow-left"></i>
        <span>Volver al Dashboard</span>
    </a>
</div>

<!-- Grid de tarjetas de configuración -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
    <!-- Tarjeta: Datos de la Empresa -->
    <a href="/sistemasanjose/dashboard/configuracion/empresa.php" 
       class="group bg-white rounded-xl shadow-sm border border-gray-100 p-6 hover:shadow-lg hover:border-primary transition-all">
        <div class="flex items-start gap-4">
            <div class="p-3 bg-blue-100 rounded-xl group-hover:bg-blue-500 transition-colors">
                <i class="fas fa-building text-blue-600 group-hover:text-white text-2xl"></i>
            </div>
            <div class="flex-1">
                <h3 class="font-semibold text-gray-800 group-hover:text-primary transition-colors">Datos de la Empresa</h3>
                <p class="text-sm text-gray-500 mt-1">Configura el nombre, dirección, RFC, logo y más</p>
            </div>
            <i class="fas fa-chevron-right text-gray-300 group-hover:text-primary transition-all group-hover:translate-x-1"></i>
        </div>
    </a>
    
    <!-- Tarjeta: Configuración del Sistema -->
    <a href="/sistemasanjose/dashboard/configuracion/sistema.php" 
       class="group bg-white rounded-xl shadow-sm border border-gray-100 p-6 hover:shadow-lg hover:border-primary transition-all">
        <div class="flex items-start gap-4">
            <div class="p-3 bg-purple-100 rounded-xl group-hover:bg-purple-500 transition-colors">
                <i class="fas fa-server text-purple-600 group-hover:text-white text-2xl"></i>
            </div>
            <div class="flex-1">
                <h3 class="font-semibold text-gray-800 group-hover:text-primary transition-colors">Configuración del Sistema</h3>
                <p class="text-sm text-gray-500 mt-1">Impuestos, formato de tickets, moneda, etc.</p>
            </div>
            <i class="fas fa-chevron-right text-gray-300 group-hover:text-primary transition-all group-hover:translate-x-1"></i>
        </div>
    </a>
    
    <!-- Tarjeta: Respaldos -->
    <a href="/sistemasanjose/dashboard/configuracion/respaldos.php" 
       class="group bg-white rounded-xl shadow-sm border border-gray-100 p-6 hover:shadow-lg hover:border-primary transition-all">
        <div class="flex items-start gap-4">
            <div class="p-3 bg-green-100 rounded-xl group-hover:bg-green-500 transition-colors">
                <i class="fas fa-database text-green-600 group-hover:text-white text-2xl"></i>
            </div>
            <div class="flex-1">
                <h3 class="font-semibold text-gray-800 group-hover:text-primary transition-colors">Respaldos</h3>
                <p class="text-sm text-gray-500 mt-1">Genera y descarga copias de seguridad</p>
            </div>
            <i class="fas fa-chevron-right text-gray-300 group-hover:text-primary transition-all group-hover:translate-x-1"></i>
        </div>
    </a>
    
    <!-- Tarjeta: Permisos y Roles -->
    <a href="/sistemasanjose/dashboard/configuracion/permisos.php" 
       class="group bg-white rounded-xl shadow-sm border border-gray-100 p-6 hover:shadow-lg hover:border-primary transition-all">
        <div class="flex items-start gap-4">
            <div class="p-3 bg-yellow-100 rounded-xl group-hover:bg-yellow-500 transition-colors">
                <i class="fas fa-lock text-yellow-600 group-hover:text-white text-2xl"></i>
            </div>
            <div class="flex-1">
                <h3 class="font-semibold text-gray-800 group-hover:text-primary transition-colors">Permisos y Roles</h3>
                <p class="text-sm text-gray-500 mt-1">Administra lo que puede hacer cada usuario</p>
            </div>
            <i class="fas fa-chevron-right text-gray-300 group-hover:text-primary transition-all group-hover:translate-x-1"></i>
        </div>
    </a>
    
    <!-- Tarjeta: Generar Respaldo Ahora (Destacada) -->
    <a href="/sistemasanjose/dashboard/configuracion/respaldos.php?action=backup" 
       class="group bg-gradient-to-r from-yellow-50 to-white border-l-4 border-yellow-500 rounded-xl shadow-sm p-6 hover:shadow-lg transition-all col-span-1 md:col-span-2 lg:col-span-1">
        <div class="flex items-start gap-4">
            <div class="p-3 bg-yellow-100 rounded-xl group-hover:bg-yellow-500 transition-colors">
                <i class="fas fa-save text-yellow-600 group-hover:text-white text-2xl"></i>
            </div>
            <div class="flex-1">
                <h3 class="font-semibold text-gray-800 group-hover:text-yellow-600 transition-colors">⚠️ Generar Respaldo Ahora</h3>
                <p class="text-sm text-gray-500 mt-1">Crea una copia de seguridad inmediata</p>
            </div>
            <i class="fas fa-chevron-right text-gray-300 group-hover:text-yellow-500 transition-all group-hover:translate-x-1"></i>
        </div>
    </a>
</div>

<!-- Información del Sistema -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
        <h3 class="font-semibold text-gray-800 flex items-center gap-2">
            <i class="fas fa-info-circle text-primary"></i>
            Información del Sistema
        </h3>
    </div>
    
    <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Versión -->
            <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-code-branch text-blue-600"></i>
                </div>
                <div class="flex-1">
                    <p class="text-xs text-gray-500 mb-1">Versión del sistema</p>
                    <p class="font-semibold text-gray-800"><?php echo APP_VERSION; ?></p>
                </div>
            </div>
            
            <!-- PHP Version -->
            <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                    <i class="fab fa-php text-purple-600"></i>
                </div>
                <div class="flex-1">
                    <p class="text-xs text-gray-500 mb-1">Versión de PHP</p>
                    <p class="font-semibold text-gray-800"><?php echo phpversion(); ?></p>
                </div>
            </div>
            
            <!-- Base de datos -->
            <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-database text-green-600"></i>
                </div>
                <div class="flex-1">
                    <p class="text-xs text-gray-500 mb-1">Base de datos</p>
                    <p class="font-semibold text-gray-800">MySQL / MariaDB</p>
                </div>
            </div>
            
            <!-- Último respaldo -->
            <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-history text-yellow-600"></i>
                </div>
                <div class="flex-1">
                    <p class="text-xs text-gray-500 mb-1">Último respaldo</p>
                    <p class="font-semibold text-gray-800">
                        <?php
                        $backup_dir = '../../backups/';
                        if (file_exists($backup_dir)) {
                            $backups = glob($backup_dir . '*.sql');
                            if (!empty($backups)) {
                                $latest = max($backups);
                                echo date('d/m/Y H:i', filemtime($latest));
                            } else {
                                echo 'No hay respaldos';
                            }
                        } else {
                            echo 'No disponible';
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
.text-primary { color: #2563eb; }

/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.grid-cols-1 > a {
    animation: fadeIn 0.3s ease-out;
}
</style>

<?php include '../footer.php'; ?>