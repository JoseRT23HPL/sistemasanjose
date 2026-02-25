<?php
// file: /dashboard/configuracion/respaldos.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'super_admin') {
    header('Location: ../index.php');
    exit;
}

$message = '';
$error = '';

// Crear carpeta de backups si no existe
$backup_dir = __DIR__ . '/../../backups/';
if (!file_exists($backup_dir)) {
    mkdir($backup_dir, 0777, true);
}

// Generar respaldo manual
if (isset($_POST['crear_backup'])) {
    $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    $filepath = $backup_dir . $filename;
    
    // Usar mysqldump (ruta absoluta en XAMPP)
    $command = sprintf(
        '"C:\\xampp\\mysql\\bin\\mysqldump" --user=%s --password=%s --host=%s %s > "%s"',
        DB_USER,
        DB_PASS,
        DB_HOST,
        DB_NAME,
        $filepath
    );
    
    system($command, $output);
    
    if (file_exists($filepath) && filesize($filepath) > 0) {
        $message = "Respaldo creado exitosamente";
    } else {
        $error = "Error al crear el respaldo";
    }
}

// Restaurar respaldo
if (isset($_POST['restaurar']) && isset($_POST['archivo'])) {
    $archivo = basename($_POST['archivo']);
    $filepath = $backup_dir . $archivo;
    
    if (file_exists($filepath)) {
        $command = sprintf(
            '"C:\\xampp\\mysql\\bin\\mysql" --user=%s --password=%s --host=%s %s < "%s"',
            DB_USER,
            DB_PASS,
            DB_HOST,
            DB_NAME,
            $filepath
        );
        
        system($command, $output);
        
        if ($output === 0) {
            $message = "Base de datos restaurada desde: $archivo";
        } else {
            $error = "Error al restaurar el respaldo";
        }
    } else {
        $error = "Archivo no encontrado";
    }
}

// Eliminar respaldo
if (isset($_GET['eliminar'])) {
    $archivo = basename($_GET['eliminar']);
    $filepath = $backup_dir . $archivo;
    
    if (file_exists($filepath) && unlink($filepath)) {
        $message = "Respaldo eliminado correctamente";
    } else {
        $error = "Error al eliminar el respaldo";
    }
}

// Listar respaldos existentes
$backups = glob($backup_dir . '*.sql');
usort($backups, function($a, $b) {
    return filemtime($b) - filemtime($a);
});

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-database text-primary"></i>
            Respaldos del Sistema
        </h1>
        <p class="text-gray-500 mt-1">Protege tu información con copias de seguridad</p>
    </div>
    <a href="/sistemasanjose/dashboard/configuracion/index.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
        <i class="fas fa-arrow-left"></i>
        <span>Volver a Configuración</span>
    </a>
</div>

<!-- Mensajes de alerta -->
<?php if ($message): ?>
    <div class="bg-green-50 border-l-4 border-green-500 rounded-lg p-4 mb-6 flex items-start gap-3 animate-fadeIn">
        <i class="fas fa-check-circle text-green-500 text-xl mt-0.5"></i>
        <p class="text-green-700"><?php echo $message; ?></p>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="bg-red-50 border-l-4 border-red-500 rounded-lg p-4 mb-6 flex items-start gap-3 animate-fadeIn">
        <i class="fas fa-exclamation-circle text-red-500 text-xl mt-0.5"></i>
        <p class="text-red-700"><?php echo $error; ?></p>
    </div>
<?php endif; ?>

<!-- Tarjeta: Generar respaldo -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-primary to-secondary">
        <h3 class="font-semibold text-white flex items-center gap-2">
            <i class="fas fa-save"></i>
            Generar Nuevo Respaldo
        </h3>
    </div>
    
    <div class="p-6">
        <div class="flex flex-col sm:flex-row items-center gap-6">
            <div class="flex-shrink-0">
                <div class="w-20 h-20 bg-blue-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-database text-primary text-3xl"></i>
                </div>
            </div>
            
            <div class="flex-1 text-center sm:text-left">
                <p class="text-gray-600 mb-4">Crea una copia de seguridad completa de la base de datos. Este proceso puede tomar unos segundos.</p>
                
                <form method="POST">
                    <button type="submit" name="crear_backup" 
                            class="inline-flex items-center gap-2 px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md">
                        <i class="fas fa-database"></i>
                        <span class="font-semibold">GENERAR RESPALDO AHORA</span>
                    </button>
                </form>
                
                <p class="text-xs text-gray-500 mt-3">
                    <i class="fas fa-info-circle mr-1"></i>
                    Los respaldos se guardan en la carpeta <code class="bg-gray-100 px-1 py-0.5 rounded">/backups/</code>
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Tarjeta: Respaldos disponibles -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
        <h3 class="font-semibold text-gray-800 flex items-center gap-2">
            <i class="fas fa-history text-primary"></i>
            Respaldos Disponibles
        </h3>
    </div>
    
    <div class="p-6">
        <?php if (count($backups) > 0): ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-100">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Archivo</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Fecha</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Tamaño</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($backups as $backup): 
                            $filename = basename($backup);
                            $filesize = filesize($backup);
                            $filedate = date('d/m/Y H:i:s', filemtime($backup));
                        ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <i class="fas fa-file-code text-gray-400"></i>
                                    <span class="font-mono text-sm text-gray-700"><?php echo $filename; ?></span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600"><?php echo $filedate; ?></td>
                            <td class="px-4 py-3 text-right text-sm text-gray-600"><?php echo round($filesize / 1024, 2); ?> KB</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="../../backups/<?php echo $filename; ?>" download 
                                       class="p-2 text-gray-400 hover:text-primary transition-colors"
                                       title="Descargar">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    
                                    <form method="POST" class="inline" 
                                          onsubmit="return confirm('¿Restaurar este respaldo? Se perderán los datos actuales.')">
                                        <input type="hidden" name="archivo" value="<?php echo $filename; ?>">
                                        <button type="submit" name="restaurar" 
                                                class="p-2 text-gray-400 hover:text-green-600 transition-colors"
                                                title="Restaurar">
                                            <i class="fas fa-undo-alt"></i>
                                        </button>
                                    </form>
                                    
                                    <a href="?eliminar=<?php echo urlencode($filename); ?>" 
                                       onclick="return confirm('¿Eliminar este respaldo?')"
                                       class="p-2 text-gray-400 hover:text-red-600 transition-colors"
                                       title="Eliminar">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Consejo de seguridad -->
            <div class="mt-6 p-4 bg-yellow-50 rounded-lg flex items-start gap-3">
                <div class="p-2 bg-yellow-100 rounded-lg">
                    <i class="fas fa-shield-alt text-yellow-600"></i>
                </div>
                <div>
                    <p class="font-medium text-yellow-800 mb-1">Consejo de seguridad</p>
                    <p class="text-sm text-yellow-700">Descarga los respaldos más importantes y guárdalos en una memoria USB o disco externo para mayor seguridad.</p>
                </div>
            </div>
            
        <?php else: ?>
            <div class="text-center py-12">
                <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-folder-open text-gray-400 text-3xl"></i>
                </div>
                <p class="text-gray-500 text-lg mb-2">No hay respaldos disponibles</p>
                <p class="text-sm text-gray-400 mb-4">Genera tu primer respaldo para proteger tu información</p>
                <form method="POST">
                    <button type="submit" name="crear_backup" 
                            class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all">
                        <i class="fas fa-database"></i>
                        <span>Crear primer respaldo</span>
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Tarjeta: Respaldos automáticos -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
        <h3 class="font-semibold text-gray-800 flex items-center gap-2">
            <i class="fas fa-clock text-primary"></i>
            Respaldos Automáticos
        </h3>
    </div>
    
    <div class="p-6">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Formulario de configuración -->
            <div>
                <p class="text-gray-600 mb-4">Configura respaldos automáticos para mayor seguridad:</p>
                
                <form method="POST" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Frecuencia</label>
                            <select name="frecuencia" 
                                    class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                                <option value="diario">📅 Diario</option>
                                <option value="semanal">📆 Semanal</option>
                                <option value="mensual">🗓️ Mensual</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Hora</label>
                            <input type="time" name="hora" value="23:00"
                                   class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                        </div>
                    </div>
                    
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="activo" checked class="rounded border-gray-300 text-primary focus:ring-primary">
                        <span class="text-sm text-gray-700">Activar respaldos automáticos</span>
                    </label>
                    
                    <button type="submit" 
                            class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all flex items-center gap-2">
                        <i class="fas fa-save"></i>
                        Guardar Configuración
                    </button>
                </form>
            </div>
            
            <!-- Información adicional -->
            <div class="bg-blue-50 rounded-lg p-4">
                <div class="flex gap-3">
                    <div class="p-2 bg-blue-100 rounded-lg">
                        <i class="fas fa-info-circle text-blue-600"></i>
                    </div>
                    <div>
                        <p class="font-medium text-blue-800 mb-2">Acerca de los respaldos automáticos</p>
                        <ul class="text-sm text-blue-700 space-y-2">
                            <li class="flex items-start gap-2">
                                <i class="fas fa-check-circle text-blue-500 mt-0.5"></i>
                                <span>Los respaldos se guardan en la misma carpeta que los manuales</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <i class="fas fa-check-circle text-blue-500 mt-0.5"></i>
                                <span>Se recomienda mantener al menos los últimos 10 respaldos</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <i class="fas fa-exclamation-triangle text-blue-500 mt-0.5"></i>
                                <span>Los respaldos automáticos requieren que el servidor esté encendido</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes slideIn {
    from { opacity: 0; transform: translateX(-20px); }
    to { opacity: 1; transform: translateX(0); }
}

.animate-fadeIn {
    animation: fadeIn 0.3s ease-out;
}

tbody tr {
    animation: slideIn 0.3s ease-out;
}
</style>

<?php include '../footer.php'; ?>