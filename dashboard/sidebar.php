<?php
// file: /dashboard/sidebar.php - VERSIÓN CON BOTÓN DE SALIDA FIJO
$rol = $_SESSION['rol'] ?? '';
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Sidebar -->
<aside id="sidebar" class="fixed left-0 top-16 h-[calc(100vh-4rem)] w-64 bg-white shadow-lg z-40 flex flex-col">
    
    <!-- Header del Sidebar (Perfil) - Parte superior fija -->
    <div class="flex-none p-4 border-b border-gray-100">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-gradient-to-r from-primary to-secondary 
                        text-white flex items-center justify-center font-semibold">
                <i class="fas fa-store"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-gray-800 truncate">
                    <?php echo $_SESSION['nombre'] ?? 'Usuario'; ?>
                </p>
                <p class="text-xs text-gray-500 truncate">
                    <?php echo $rol_texto ?? $rol; ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Contenido del menú (SCROLLABLE) -->
    <div class="flex-1 overflow-y-auto p-4" style="scrollbar-width: thin;">
        <nav>
            <ul class="space-y-1">
                <!-- Dashboard -->
                <li>
                    <a href="/sistemasanjose/dashboard/index.php" 
                       class="flex items-center gap-3 px-4 py-3 text-sm rounded-lg transition-all
                              <?php echo $current_page == 'index.php' 
                                  ? 'bg-gradient-to-r from-primary/10 to-secondary/10 text-primary font-medium' 
                                  : 'text-gray-700 hover:bg-gray-100'; ?>">
                        <i class="fas fa-home w-5 text-center <?php echo $current_page == 'index.php' ? 'text-primary' : 'text-gray-400'; ?>"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <!-- VENTAS - NUEVA SECCIÓN -->
                <li class="pt-4 mt-2 border-t border-gray-100">
                    <h4 class="px-4 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">
                        Ventas
                    </h4>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/ventas/index.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-cash-register w-5 text-center text-gray-400"></i>
                        <span>Punto de Venta</span>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/ventas/historial.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-history w-5 text-center text-gray-400"></i>
                        <span>Historial de Ventas</span>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/ventas/ticket.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-receipt w-5 text-center text-gray-400"></i>
                        <span>Tickets</span>
                    </a>
                </li>
                
                <!-- INVENTARIO -->
                <li class="pt-4 mt-2 border-t border-gray-100">
                    <h4 class="px-4 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">
                        Inventario
                    </h4>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/inventario/index.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-warehouse w-5 text-center text-gray-400"></i>
                        <span>Panel de Inventario</span>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/productos/index.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-box w-5 text-center text-gray-400"></i>
                        <span>Productos</span>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/categorias/index.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-tags w-5 text-center text-gray-400"></i>
                        <span>Categorías</span>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/marcas/index.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-trademark w-5 text-center text-gray-400"></i>
                        <span>Marcas</span>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/inventario/stock_bajo.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-exclamation-triangle w-5 text-center text-yellow-500"></i>
                        <span>Stock Bajo</span>
                        <?php
                        // Ejemplo de contador (después lo harás con BD)
                        $stock_bajo_count = 5; 
                        if ($stock_bajo_count > 0): ?>
                            <span class="ml-auto bg-yellow-100 text-yellow-600 text-xs font-medium px-2 py-0.5 rounded-full">
                                <?php echo $stock_bajo_count; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/inventario/movimientos.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-history w-5 text-center text-gray-400"></i>
                        <span>Movimientos</span>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/productos/entrada_rapida.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-barcode w-5 text-center text-gray-400"></i>
                        <span>Entrada por Escáner</span>
                    </a>
                </li>
                
                <!-- CLIENTES -->
                <li class="pt-4 mt-2 border-t border-gray-100">
                    <h4 class="px-4 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">
                        Clientes
                    </h4>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/clientes/index.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-users w-5 text-center text-gray-400"></i>
                        <span>Clientes</span>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/clientes/nuevo.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-user-plus w-5 text-center text-gray-400"></i>
                        <span>Nuevo Cliente</span>
                    </a>
                </li>
                
                <!-- FACTURACIÓN -->
                <li class="pt-4 mt-2 border-t border-gray-100">
                    <h4 class="px-4 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">
                        Facturación
                    </h4>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/facturacion/index.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-file-invoice w-5 text-center text-gray-400"></i>
                        <span>Facturación</span>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/facturacion/nueva.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-plus-circle w-5 text-center text-gray-400"></i>
                        <span>Nueva Factura</span>
                    </a>
                </li>
                
                <!-- REPORTES -->
                <li class="pt-4 mt-2 border-t border-gray-100">
                    <h4 class="px-4 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">
                        Reportes
                    </h4>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/reportes/index.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-chart-line w-5 text-center text-gray-400"></i>
                        <span>Panel de Reportes</span>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/reportes/ventas.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-shopping-cart w-5 text-center text-gray-400"></i>
                        <span>Reporte de Ventas</span>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/reportes/productos_mas_vendidos.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-chart-bar w-5 text-center text-gray-400"></i>
                        <span>Productos más vendidos</span>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/reportes/corte_caja.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-cash-register w-5 text-center text-gray-400"></i>
                        <span>Corte de Caja</span>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/reportes/historial_cortes.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-history w-5 text-center text-gray-400"></i>
                        <span>Historial de Cortes</span>
                    </a>
                </li>
                
                <?php if ($rol == 'super_admin' || $rol == 'admin'): ?>
                    <!-- ADMINISTRACIÓN -->
                    <li class="pt-4 mt-2 border-t border-gray-100">
                        <h4 class="px-4 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">
                            Administración
                        </h4>
                    </li>
                    <li>
                        <a href="/sistemasanjose/dashboard/usuarios/index.php" 
                           class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-users w-5 text-center text-gray-400"></i>
                            <span>Usuarios</span>
                        </a>
                    </li>
                    <li>
                        <a href="/sistemasanjose/dashboard/usuarios/nuevo.php" 
                           class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-user-plus w-5 text-center text-gray-400"></i>
                            <span>Nuevo Usuario</span>
                        </a>
                    </li>
                    <li>
                        <a href="/sistemasanjose/dashboard/configuracion/empresa.php" 
                           class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-building w-5 text-center text-gray-400"></i>
                            <span>Configuración Empresa</span>
                        </a>
                    </li>
                    <li>
                        <a href="/sistemasanjose/dashboard/configuracion/respaldos.php" 
                           class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-database w-5 text-center text-gray-400"></i>
                            <span>Respaldos</span>
                        </a>
                    </li>
                <?php endif; ?>
                
                <!-- MI CUENTA -->
                <li class="pt-4 mt-2 border-t border-gray-100">
                    <h4 class="px-4 mb-2 text-xs font-semibold text-gray-400 uppercase tracking-wider">
                        Mi Cuenta
                    </h4>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/perfil.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-user w-5 text-center text-gray-400"></i>
                        <span>Mi Perfil</span>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/cambiar_password.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-key w-5 text-center text-gray-400"></i>
                        <span>Cambiar Contraseña</span>
                    </a>
                </li>
                <li>
                    <a href="/sistemasanjose/dashboard/ayuda.php" 
                       class="flex items-center gap-3 px-4 py-2.5 text-sm rounded-lg transition-all text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-question-circle w-5 text-center text-gray-400"></i>
                        <span>Ayuda</span>
                    </a>
                </li>
            </ul>
        </nav>
    </div>

    <!-- Footer del sidebar (CERRAR SESIÓN) - PARTE FIJA -->
    <div class="flex-none p-4 border-t border-gray-100 bg-white">
        <a href="/sistemasanjose/dashboard/logout.php" 
           class="flex items-center gap-3 px-4 py-3 text-sm text-red-600 rounded-lg hover:bg-red-50 transition-all">
            <i class="fas fa-sign-out-alt w-5 text-center"></i>
            <span>Cerrar Sesión</span>
        </a>
    </div>
</aside>