<?php
// file: /dashboard/facturacion/index.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

// Estadísticas de facturación
$stats = $conn->query("
    SELECT 
        COUNT(*) as total_facturas,
        COALESCE(SUM(CASE WHEN estado = 'emitida' THEN 1 ELSE 0 END), 0) as pendientes,
        COALESCE(SUM(CASE WHEN estado = 'pagada' THEN 1 ELSE 0 END), 0) as pagadas,
        COALESCE(SUM(CASE WHEN estado = 'anulada' THEN 1 ELSE 0 END), 0) as anuladas,
        COALESCE(SUM(total), 0) as total_ingresos
    FROM facturas
")->fetch_assoc();

// Últimas facturas
$facturas = $conn->query("
    SELECT f.*, c.nombre as cliente_nombre, u.username as vendedor
    FROM facturas f
    LEFT JOIN clientes c ON f.id_cliente = c.id
    LEFT JOIN usuarios u ON f.id_usuario = u.id
    ORDER BY f.fecha_emision DESC
    LIMIT 20
");

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-file-invoice text-primary"></i>
            Facturación
        </h1>
        <p class="text-gray-500 mt-1">Gestiona las facturas electrónicas de tu negocio</p>
    </div>
    <div class="flex gap-3">
        <a href="/sistemasanjose/dashboard/facturacion/nueva.php" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md">
            <i class="fas fa-plus-circle"></i>
            <span>Nueva Factura</span>
        </a>
        <a href="/sistemasanjose/dashboard/facturacion/historial.php" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-purple-500 text-white rounded-lg hover:bg-purple-600 transition-all shadow-sm hover:shadow-md">
            <i class="fas fa-history"></i>
            <span>Historial</span>
        </a>
    </div>
</div>

<!-- Tarjetas de resumen -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Total Facturas -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-blue-100 rounded-lg">
                <i class="fas fa-file-invoice text-blue-600 text-xl"></i>
            </div>
            <span class="text-xs font-medium px-2 py-1 bg-blue-50 text-blue-600 rounded-full">Total</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-800"><?php echo $stats['total_facturas']; ?></h3>
        <p class="text-sm text-gray-500 mt-1">Facturas emitidas</p>
        <div class="mt-4 pt-4 border-t border-gray-100">
            <span class="text-xs text-gray-500">Últimas 20 mostradas</span>
        </div>
    </div>
    
    <!-- Pendientes -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-yellow-100 rounded-lg">
                <i class="fas fa-clock text-yellow-600 text-xl"></i>
            </div>
            <span class="text-xs font-medium px-2 py-1 bg-yellow-50 text-yellow-600 rounded-full">Pendiente</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-800"><?php echo $stats['pendientes']; ?></h3>
        <p class="text-sm text-gray-500 mt-1">Por cobrar</p>
        <?php if ($stats['pendientes'] > 0): ?>
            <a href="/sistemasanjose/dashboard/facturacion/historial.php?estado=emitida" 
               class="mt-4 inline-flex items-center text-sm text-yellow-600 hover:text-yellow-700 font-medium">
                Ver pendientes <i class="fas fa-arrow-right ml-1 text-xs"></i>
            </a>
        <?php endif; ?>
    </div>
    
    <!-- Pagadas -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-green-100 rounded-lg">
                <i class="fas fa-check-circle text-green-600 text-xl"></i>
            </div>
            <span class="text-xs font-medium px-2 py-1 bg-green-50 text-green-600 rounded-full">Pagada</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-800"><?php echo $stats['pagadas']; ?></h3>
        <p class="text-sm text-gray-500 mt-1">Facturas pagadas</p>
    </div>
    
    <!-- Total Facturado -->
    <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition-all p-6 border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-purple-100 rounded-lg">
                <i class="fas fa-dollar-sign text-purple-600 text-xl"></i>
            </div>
            <span class="text-xs font-medium px-2 py-1 bg-purple-50 text-purple-600 rounded-full">Ingresos</span>
        </div>
        <h3 class="text-3xl font-bold text-gray-800">$<?php echo number_format($stats['total_ingresos'], 2); ?></h3>
        <p class="text-sm text-gray-500 mt-1">Total facturado</p>
    </div>
</div>

<!-- Facturas recientes -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
        <h3 class="font-semibold text-gray-800 flex items-center gap-2">
            <i class="fas fa-list text-primary"></i>
            Facturas Recientes
        </h3>
        <a href="/sistemasanjose/dashboard/facturacion/historial.php" 
           class="text-sm text-primary hover:text-primary-dark flex items-center gap-1">
            Ver todas <i class="fas fa-arrow-right text-xs"></i>
        </a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Folio</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Fecha</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Cliente</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Vendedor</th>
                    <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Total</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Estado</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if ($facturas->num_rows > 0): ?>
                    <?php while($f = $facturas->fetch_assoc()): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <span class="font-mono font-medium text-primary">#<?php echo $f['folio']; ?></span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <?php echo date('d/m/Y', strtotime($f['fecha_emision'])); ?>
                        </td>
                        <td class="px-6 py-4">
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($f['cliente_nombre'] ?: 'Consumidor Final'); ?></p>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?php echo htmlspecialchars($f['vendedor']); ?></td>
                        <td class="px-6 py-4 text-right font-semibold text-green-600">
                            $<?php echo number_format($f['total'], 2); ?>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex justify-center">
                                <?php
                                $estado_class = '';
                                $estado_texto = '';
                                switch($f['estado']) {
                                    case 'emitida':
                                        $estado_class = 'bg-yellow-100 text-yellow-600';
                                        $estado_texto = 'Emitida';
                                        break;
                                    case 'pagada':
                                        $estado_class = 'bg-green-100 text-green-600';
                                        $estado_texto = 'Pagada';
                                        break;
                                    case 'anulada':
                                        $estado_class = 'bg-red-100 text-red-600';
                                        $estado_texto = 'Anulada';
                                        break;
                                }
                                ?>
                                <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo $estado_class; ?>">
                                    <?php echo $estado_texto; ?>
                                </span>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center gap-2">
                                <a href="/sistemasanjose/dashboard/facturacion/ver.php?id=<?php echo $f['id']; ?>" 
                                   class="p-2 text-gray-400 hover:text-primary transition-colors"
                                   title="Ver factura">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="/sistemasanjose/dashboard/facturacion/imprimir.php?id=<?php echo $f['id']; ?>" 
                                   class="p-2 text-gray-400 hover:text-primary transition-colors"
                                   title="Imprimir"
                                   target="_blank">
                                    <i class="fas fa-print"></i>
                                </a>
                                <?php if ($f['estado'] == 'emitida'): ?>
                                    <a href="/sistemasanjose/dashboard/facturacion/pagar.php?id=<?php echo $f['id']; ?>" 
                                       class="p-2 text-gray-400 hover:text-green-600 transition-colors"
                                       title="Registrar pago">
                                        <i class="fas fa-dollar-sign"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-file-invoice text-gray-400 text-3xl"></i>
                            </div>
                            <p class="text-gray-500 text-lg mb-2">No hay facturas registradas</p>
                            <p class="text-sm text-gray-400 mb-4">Comienza creando tu primera factura</p>
                            <a href="/sistemasanjose/dashboard/facturacion/nueva.php" 
                               class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all">
                                <i class="fas fa-plus-circle"></i>
                                <span>Nueva Factura</span>
                            </a>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Acciones rápidas -->
<div class="mt-8">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">Acciones Rápidas</h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="/sistemasanjose/dashboard/facturacion/nueva.php?desde_venta=1" 
           class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
            <div class="p-3 bg-green-100 rounded-lg group-hover:bg-green-500 transition-colors">
                <i class="fas fa-shopping-cart text-green-600 group-hover:text-white"></i>
            </div>
            <div>
                <h4 class="font-semibold text-gray-800">Facturar desde Venta</h4>
                <p class="text-xs text-gray-500 mt-1">Convierte una venta en factura</p>
            </div>
        </a>
        
        <a href="/sistemasanjose/dashboard/facturacion/nueva.php?tipo=boleta" 
           class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
            <div class="p-3 bg-yellow-100 rounded-lg group-hover:bg-yellow-500 transition-colors">
                <i class="fas fa-receipt text-yellow-600 group-hover:text-white"></i>
            </div>
            <div>
                <h4 class="font-semibold text-gray-800">Boleta Simple</h4>
                <p class="text-xs text-gray-500 mt-1">Para consumidor final</p>
            </div>
        </a>
        
        <a href="/sistemasanjose/dashboard/facturacion/nueva.php?tipo=factura" 
           class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
            <div class="p-3 bg-blue-100 rounded-lg group-hover:bg-blue-500 transition-colors">
                <i class="fas fa-file-invoice text-blue-600 group-hover:text-white"></i>
            </div>
            <div>
                <h4 class="font-semibold text-gray-800">Factura Completa</h4>
                <p class="text-xs text-gray-500 mt-1">Con todos los datos</p>
            </div>
        </a>
        
        <a href="/sistemasanjose/dashboard/clientes/nuevo.php" 
           class="flex items-center gap-4 p-4 bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all group">
            <div class="p-3 bg-purple-100 rounded-lg group-hover:bg-purple-500 transition-colors">
                <i class="fas fa-user-plus text-purple-600 group-hover:text-white"></i>
            </div>
            <div>
                <h4 class="font-semibold text-gray-800">Nuevo Cliente</h4>
                <p class="text-xs text-gray-500 mt-1">Registrar para facturar</p>
            </div>
        </a>
    </div>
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

.grid-cols-1 > div, tbody tr {
    animation: fadeIn 0.3s ease-out;
}

/* Hover effects */
.group:hover .group-hover\:bg-green-500 {
    background-color: #10b981;
}
.group:hover .group-hover\:bg-yellow-500 {
    background-color: #f59e0b;
}
.group:hover .group-hover\:bg-blue-500 {
    background-color: #2563eb;
}
.group:hover .group-hover\:bg-purple-500 {
    background-color: #8b5cf6;
}
</style>

<?php include '../footer.php'; ?>