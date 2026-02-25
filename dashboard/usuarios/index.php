<?php
// file: /dashboard/usuarios/index.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

// Solo super_admin y admin pueden ver esta página
if ($_SESSION['rol'] != 'super_admin' && $_SESSION['rol'] != 'admin') {
    header('Location: ../index.php');
    exit;
}

$error = '';
$success = '';

// Cambiar estado (activar/desactivar)
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    
    // No permitir desactivar al super_admin (ID 1)
    if ($id == 1) {
        $error = 'No se puede desactivar al Super Administrador';
    } else {
        $usuario = $conn->query("SELECT activo FROM usuarios WHERE id = $id")->fetch_assoc();
        $nuevo_estado = $usuario['activo'] ? 0 : 1;
        $conn->query("UPDATE usuarios SET activo = $nuevo_estado WHERE id = $id");
        $success = 'Estado del usuario actualizado';
    }
}

// Obtener lista de usuarios
$usuarios = $conn->query("
    SELECT * FROM usuarios 
    ORDER BY 
        CASE 
            WHEN rol = 'super_admin' THEN 1
            WHEN rol = 'admin' THEN 2
            ELSE 3
        END,
        username
");

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-users text-primary"></i>
            Usuarios del Sistema
        </h1>
        <p class="text-gray-500 mt-1">Gestiona los usuarios y sus permisos</p>
    </div>
    <?php if ($_SESSION['rol'] == 'super_admin'): ?>
        <a href="/sistemasanjose/dashboard/usuarios/nuevo.php" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md">
            <i class="fas fa-user-plus"></i>
            <span>Nuevo Usuario</span>
        </a>
    <?php endif; ?>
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

<!-- Tabla de usuarios -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">ID</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Usuario</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Nombre</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Email</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Rol</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Estado</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Último acceso</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php while($user = $usuarios->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 text-sm text-gray-600">#<?php echo $user['id']; ?></td>
                    <td class="px-6 py-4">
                        <span class="font-medium text-gray-800"><?php echo htmlspecialchars($user['username']); ?></span>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-600">
                        <?php echo htmlspecialchars($user['nombre_completo'] ?: '-'); ?>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-600">
                        <?php echo htmlspecialchars($user['email']); ?>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <?php 
                        $rol_class = '';
                        $rol_texto = '';
                        switch($user['rol']) {
                            case 'super_admin':
                                $rol_class = 'bg-purple-100 text-purple-600';
                                $rol_texto = 'Super Admin';
                                break;
                            case 'admin':
                                $rol_class = 'bg-blue-100 text-blue-600';
                                $rol_texto = 'Administrador';
                                break;
                            case 'cajero':
                                $rol_class = 'bg-green-100 text-green-600';
                                $rol_texto = 'Cajero';
                                break;
                        }
                        ?>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo $rol_class; ?>">
                            <?php echo $rol_texto; ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <?php if ($user['activo']): ?>
                            <span class="inline-flex items-center px-3 py-1 bg-green-100 text-green-600 rounded-full text-xs font-semibold">
                                <span class="w-2 h-2 bg-green-600 rounded-full mr-1.5"></span>
                                Activo
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center px-3 py-1 bg-red-100 text-red-600 rounded-full text-xs font-semibold">
                                <span class="w-2 h-2 bg-red-600 rounded-full mr-1.5"></span>
                                Inactivo
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-600">
                        <?php echo $user['ultimo_acceso'] ? date('d/m/Y', strtotime($user['ultimo_acceso'])) . ' ' . date('H:i', strtotime($user['ultimo_acceso'])) : 'Nunca'; ?>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center justify-center gap-2">
                            <a href="/sistemasanjose/dashboard/usuarios/ver.php?id=<?php echo $user['id']; ?>" 
                               class="p-2 text-gray-400 hover:text-primary transition-colors"
                               title="Ver detalles">
                                <i class="fas fa-eye"></i>
                            </a>
                            
                            <?php if ($_SESSION['rol'] == 'super_admin' || ($_SESSION['rol'] == 'admin' && $user['rol'] != 'super_admin')): ?>
                                <a href="/sistemasanjose/dashboard/usuarios/editar.php?id=<?php echo $user['id']; ?>" 
                                   class="p-2 text-gray-400 hover:text-primary transition-colors"
                                   title="Editar usuario">
                                    <i class="fas fa-edit"></i>
                                </a>
                                
                                <?php if ($user['id'] != 1): ?>
                                    <?php if ($user['activo']): ?>
                                        <a href="?toggle=<?php echo $user['id']; ?>" 
                                           class="p-2 text-gray-400 hover:text-yellow-600 transition-colors"
                                           title="Desactivar usuario"
                                           onclick="return confirm('¿Desactivar este usuario?')">
                                            <i class="fas fa-ban"></i>
                                        </a>
                                    <?php else: ?>
                                        <a href="?toggle=<?php echo $user['id']; ?>" 
                                           class="p-2 text-gray-400 hover:text-green-600 transition-colors"
                                           title="Activar usuario"
                                           onclick="return confirm('¿Activar este usuario?')">
                                            <i class="fas fa-check-circle"></i>
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Resumen -->
    <div class="px-6 py-4 border-t border-gray-100 bg-gray-50">
        <p class="text-sm text-gray-600">
            <span class="font-semibold">Total de usuarios:</span> <?php echo $usuarios->num_rows; ?>
        </p>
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

tbody tr {
    animation: fadeIn 0.3s ease-out;
}

/* Punto de estado */
.w-2.h-2 {
    width: 0.5rem;
    height: 0.5rem;
}
</style>

<?php include '../footer.php'; ?>