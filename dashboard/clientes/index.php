<?php
// file: /dashboard/clientes/index.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

// Búsqueda
$buscar = $_GET['buscar'] ?? '';

$where = "1=1";
if (!empty($buscar)) {
    $buscar = $conn->real_escape_string($buscar);
    $where = "(nombre LIKE '%$buscar%' OR apellidos LIKE '%$buscar%' OR documento LIKE '%$buscar%' OR email LIKE '%$buscar%')";
}

$clientes = $conn->query("SELECT * FROM clientes WHERE $where AND activo = 1 ORDER BY nombre ASC");

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-users text-primary"></i>
            Clientes
        </h1>
        <p class="text-gray-500 mt-1">Gestiona la cartera de clientes de tu negocio</p>
    </div>
    <a href="/sistemasanjose/dashboard/clientes/nuevo.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md">
        <i class="fas fa-user-plus"></i>
        <span>Nuevo Cliente</span>
    </a>
</div>

<!-- Buscador -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-8">
    <form method="GET" class="space-y-4">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" name="buscar" 
                       value="<?php echo htmlspecialchars($buscar); ?>"
                       placeholder="Buscar por nombre, documento o email..." 
                       class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
            </div>
            <button type="submit" 
                    class="px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all flex items-center justify-center gap-2">
                <i class="fas fa-search"></i>
                <span>Buscar</span>
            </button>
            <?php if (!empty($buscar)): ?>
                <a href="/sistemasanjose/dashboard/clientes/index.php" 
                   class="px-6 py-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                    <i class="fas fa-times"></i>
                    <span>Limpiar</span>
                </a>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($buscar)): ?>
            <p class="text-sm text-gray-500">
                <i class="fas fa-info-circle mr-1"></i>
                Resultados para: <span class="font-semibold">"<?php echo htmlspecialchars($buscar); ?>"</span>
            </p>
        <?php endif; ?>
    </form>
</div>

<!-- Tabla de clientes -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Documento</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Nombre</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Email</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Teléfono</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if ($clientes->num_rows > 0): ?>
                    <?php while($c = $clientes->fetch_assoc()): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-1 bg-gray-100 rounded text-xs font-semibold text-gray-600">
                                    <?php echo $c['tipo_documento']; ?>
                                </span>
                                <span class="font-mono text-sm text-gray-800">
                                    <?php echo htmlspecialchars($c['documento']); ?>
                                </span>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <p class="font-medium text-gray-800">
                                <?php echo htmlspecialchars($c['nombre'] . ' ' . ($c['apellidos'] ?? '')); ?>
                            </p>
                        </td>
                        <td class="px-6 py-4">
                            <?php if ($c['email']): ?>
                                <a href="mailto:<?php echo htmlspecialchars($c['email']); ?>" 
                                   class="text-primary hover:text-primary-dark text-sm">
                                    <?php echo htmlspecialchars($c['email']); ?>
                                </a>
                            <?php else: ?>
                                <span class="text-gray-400 text-sm">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <?php if ($c['telefono']): ?>
                                <a href="tel:<?php echo htmlspecialchars($c['telefono']); ?>" 
                                   class="text-gray-600 hover:text-primary text-sm flex items-center gap-1">
                                    <i class="fas fa-phone-alt text-xs"></i>
                                    <?php echo htmlspecialchars($c['telefono']); ?>
                                </a>
                            <?php else: ?>
                                <span class="text-gray-400 text-sm">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center gap-2">
                                <a href="/sistemasanjose/dashboard/clientes/ver.php?id=<?php echo $c['id']; ?>" 
                                   class="p-2 text-gray-400 hover:text-primary transition-colors"
                                   title="Ver detalles">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="/sistemasanjose/dashboard/clientes/editar.php?id=<?php echo $c['id']; ?>" 
                                   class="p-2 text-gray-400 hover:text-primary transition-colors"
                                   title="Editar cliente">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="/sistemasanjose/dashboard/clientes/historial.php?id=<?php echo $c['id']; ?>" 
                                   class="p-2 text-gray-400 hover:text-primary transition-colors"
                                   title="Historial de compras">
                                    <i class="fas fa-history"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center">
                            <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-users text-gray-400 text-3xl"></i>
                            </div>
                            <p class="text-gray-500 text-lg mb-2">No hay clientes registrados</p>
                            <?php if (!empty($buscar)): ?>
                                <p class="text-sm text-gray-400 mb-4">No se encontraron resultados para "<?php echo htmlspecialchars($buscar); ?>"</p>
                                <a href="/sistemasanjose/dashboard/clientes/index.php" 
                                   class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
                                    <i class="fas fa-times"></i>
                                    <span>Limpiar búsqueda</span>
                                </a>
                            <?php else: ?>
                                <p class="text-sm text-gray-400 mb-4">Comienza registrando tu primer cliente</p>
                                <a href="/sistemasanjose/dashboard/clientes/nuevo.php" 
                                   class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all">
                                    <i class="fas fa-user-plus"></i>
                                    <span>Nuevo Cliente</span>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Resumen (si hay clientes) -->
    <?php if ($clientes->num_rows > 0): ?>
        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50">
            <div class="flex flex-col sm:flex-row justify-between items-center gap-4">
                <p class="text-sm text-gray-600">
                    <span class="font-semibold">Total de clientes:</span> <?php echo $clientes->num_rows; ?>
                </p>
                <div class="flex gap-4">
                    <span class="text-xs text-gray-500">
                        <i class="far fa-envelope mr-1"></i>
                        <?php
                        // Contar clientes con email
                        $clientes->data_seek(0);
                        $con_email = 0;
                        while($c = $clientes->fetch_assoc()) {
                            if ($c['email']) $con_email++;
                        }
                        echo $con_email . ' con email';
                        ?>
                    </span>
                    <span class="text-xs text-gray-500">
                        <i class="fas fa-phone-alt mr-1"></i>
                        <?php
                        // Contar clientes con teléfono
                        $clientes->data_seek(0);
                        $con_telefono = 0;
                        while($c = $clientes->fetch_assoc()) {
                            if ($c['telefono']) $con_telefono++;
                        }
                        echo $con_telefono . ' con teléfono';
                        ?>
                    </span>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
/* Clases personalizadas */
.bg-primary { background-color: #2563eb; }
.bg-primary-dark { background-color: #1d4ed8; }
.text-primary { color: #2563eb; }
.hover\:text-primary-dark:hover { color: #1d4ed8; }

/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

tbody tr {
    animation: fadeIn 0.3s ease-out;
}

/* Hover effects */
a[href^="mailto:"]:hover,
a[href^="tel:"]:hover {
    text-decoration: underline;
}
</style>

<?php include '../footer.php'; ?>