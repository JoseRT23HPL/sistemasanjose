<?php
// file: /dashboard/categorias/index.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

$success = '';
$error = '';

// Procesar eliminación (si viene por GET)
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Verificar si tiene productos asociados
    $check = $conn->query("SELECT COUNT(*) as total FROM productos WHERE id_categoria = $id")->fetch_assoc();
    if ($check['total'] == 0) {
        $conn->query("DELETE FROM categorias WHERE id = $id");
        $success = "Categoría eliminada correctamente";
    } else {
        $error = "No se puede eliminar la categoría porque tiene productos asociados";
    }
}

// Obtener todas las categorías
$categorias = $conn->query("SELECT * FROM categorias ORDER BY nombre");

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-tags text-primary"></i>
            Categorías
        </h1>
        <p class="text-gray-500 mt-1">Gestiona las categorías de tus productos</p>
    </div>
    <a href="/sistemasanjose/dashboard/categorias/nuevo.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md">
        <i class="fas fa-plus"></i>
        <span>Nueva Categoría</span>
    </a>
</div>

<!-- Mensajes de alerta -->
<?php if ($success): ?>
    <div class="bg-green-50 border-l-4 border-success rounded-lg p-4 mb-6 flex items-start gap-3">
        <i class="fas fa-check-circle text-success text-xl mt-0.5"></i>
        <p class="text-green-700"><?php echo $success; ?></p>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="bg-red-50 border-l-4 border-danger rounded-lg p-4 mb-6 flex items-start gap-3">
        <i class="fas fa-exclamation-circle text-danger text-xl mt-0.5"></i>
        <p class="text-red-700"><?php echo $error; ?></p>
    </div>
<?php endif; ?>

<!-- Tabla de categorías -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">ID</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Nombre</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Descripción</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Productos</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Estado</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if ($categorias->num_rows > 0): ?>
                    <?php while($cat = $categorias->fetch_assoc()): 
                        $total_productos = $conn->query("SELECT COUNT(*) as total FROM productos WHERE id_categoria = {$cat['id']}")->fetch_assoc()['total'];
                    ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4 text-sm text-gray-600">#<?php echo $cat['id']; ?></td>
                        <td class="px-6 py-4">
                            <span class="font-medium text-gray-800"><?php echo htmlspecialchars($cat['nombre']); ?></span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <?php echo $cat['descripcion'] ?: '<span class="text-gray-400 italic">Sin descripción</span>'; ?>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-flex items-center px-3 py-1 bg-gray-100 rounded-full text-sm font-medium text-gray-700">
                                <?php echo $total_productos; ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <?php if ($cat['activo']): ?>
                                <span class="inline-flex items-center px-3 py-1 bg-green-100 text-green-600 rounded-full text-xs font-semibold">
                                    Activo
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center px-3 py-1 bg-red-100 text-red-600 rounded-full text-xs font-semibold">
                                    Inactivo
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center gap-2">
                                <a href="/sistemasanjose/dashboard/categorias/editar.php?id=<?php echo $cat['id']; ?>" 
                                   class="p-2 text-gray-400 hover:text-primary transition-colors"
                                   title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                
                                <?php if ($total_productos == 0): ?>
                                    <a href="?delete=<?php echo $cat['id']; ?>" 
                                       class="p-2 text-gray-400 hover:text-red-600 transition-colors"
                                       title="Eliminar"
                                       onclick="return confirm('¿Estás seguro de eliminar esta categoría?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="p-2 text-gray-300 cursor-not-allowed" 
                                          title="No se puede eliminar (tiene <?php echo $total_productos; ?> productos)">
                                        <i class="fas fa-trash"></i>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-tags text-gray-400 text-3xl"></i>
                            </div>
                            <p class="text-gray-500 text-lg mb-2">No hay categorías creadas</p>
                            <p class="text-sm text-gray-400 mb-4">Comienza creando tu primera categoría</p>
                            <a href="/sistemasanjose/dashboard/categorias/nuevo.php" 
                               class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all">
                                <i class="fas fa-plus"></i>
                                <span>Nueva Categoría</span>
                            </a>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Resumen (si hay categorías) -->
    <?php if ($categorias->num_rows > 0): ?>
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50">
            <p class="text-sm text-gray-600">
                <span class="font-semibold">Total:</span> <?php echo $categorias->num_rows; ?> categorías
            </p>
        </div>
    <?php endif; ?>
</div>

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

tbody tr {
    animation: fadeIn 0.3s ease-out;
}
</style>

<?php include '../footer.php'; ?>