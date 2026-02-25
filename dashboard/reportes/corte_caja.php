<?php
// file: /dashboard/reportes/corte_caja.php - VERSIÓN TAILWIND CORREGIDA
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

$action = $_GET['action'] ?? '';
$error = '';
$success = '';

// Verificar si hay corte abierto
$corte_abierto = $conn->query("
    SELECT * FROM cortes_caja 
    WHERE id_usuario = {$_SESSION['user_id']} 
    AND fecha_cierre IS NULL
")->fetch_assoc();

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'abrir') {
        $monto_inicial = floatval($_POST['monto_inicial'] ?? 0);
        
        if ($monto_inicial < 0) {
            $error = 'El monto inicial no puede ser negativo';
        } else {
            $stmt = $conn->prepare("
                INSERT INTO cortes_caja (id_usuario, monto_inicial) 
                VALUES (?, ?)
            ");
            $stmt->bind_param("id", $_SESSION['user_id'], $monto_inicial);
            
            if ($stmt->execute()) {
                $success = 'Corte de caja abierto correctamente';
                $corte_abierto = $conn->query("
                    SELECT * FROM cortes_caja 
                    WHERE id_usuario = {$_SESSION['user_id']} 
                    AND fecha_cierre IS NULL
                ")->fetch_assoc();
            } else {
                $error = 'Error al abrir corte';
            }
        }
    } elseif ($action === 'cerrar' && $corte_abierto) {
        // Obtener ventas del turno actual
        $ventas_turno = $conn->query("
            SELECT 
                COUNT(*) as total_ventas,
                COALESCE(SUM(total), 0) as total_ingresos,
                COALESCE(SUM(CASE WHEN metodo_pago = 'efectivo' THEN total ELSE 0 END), 0) as efectivo,
                COALESCE(SUM(CASE WHEN metodo_pago = 'tarjeta' THEN total ELSE 0 END), 0) as tarjeta,
                COALESCE(SUM(CASE WHEN metodo_pago = 'transferencia' THEN total ELSE 0 END), 0) as transferencia
            FROM ventas 
            WHERE fecha_venta >= '{$corte_abierto['fecha_apertura']}'
        ")->fetch_assoc();
        
        $monto_final = floatval($_POST['monto_final'] ?? 0);
        $observaciones = trim($_POST['observaciones'] ?? '');
        
        // Validar que el monto final coincida con lo esperado
        $esperado = $corte_abierto['monto_inicial'] + $ventas_turno['efectivo'];
        $diferencia = $monto_final - $esperado;
        
        // Preparar statement
        $stmt = $conn->prepare("
            UPDATE cortes_caja SET 
                fecha_cierre = NOW(),
                monto_final = ?,
                ventas_totales = ?,
                total_efectivo = ?,
                total_tarjeta = ?,
                total_transferencia = ?,
                observaciones = ?
            WHERE id = ?
        ");

        // Verificar que el statement se preparó correctamente
        if (!$stmt) {
            $error = 'Error al preparar la consulta: ' . $conn->error;
        } else {
            // Convertir a los tipos correctos
            $monto_final_float = floatval($monto_final);
            $ventas_totales_float = floatval($ventas_turno['total_ingresos'] ?? 0);
            $efectivo_float = floatval($ventas_turno['efectivo'] ?? 0);
            $tarjeta_float = floatval($ventas_turno['tarjeta'] ?? 0);
            $transferencia_float = floatval($ventas_turno['transferencia'] ?? 0);
            $observaciones_str = trim($_POST['observaciones'] ?? '');
            $corte_id_int = intval($corte_abierto['id']);

            // AHORA SÍ: 5 doubles + 1 string + 1 integer = 7 parámetros
            $stmt->bind_param(
                "dddddsi",  // 5d + 1s + 1i = 7 caracteres
                $monto_final_float,
                $ventas_totales_float,
                $efectivo_float,
                $tarjeta_float,
                $transferencia_float,
                $observaciones_str,
                $corte_id_int
            );

            if ($stmt->execute()) {
                $success = 'Corte de caja cerrado correctamente';
                if (abs($diferencia) > 0.01) {
                    $success .= " ¡Atención! Hay una diferencia de $" . number_format($diferencia, 2);
                }
                $corte_abierto = null;
            } else {
                $error = 'Error al cerrar corte: ' . $stmt->error;
            }
        }
    }
}

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-cash-register text-primary"></i>
            Corte de Caja
        </h1>
        <p class="text-gray-500 mt-1">Abre y cierra turnos, controla el efectivo</p>
    </div>
    <a href="/sistemasanjose/dashboard/reportes/index.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
        <i class="fas fa-arrow-left"></i>
        <span>Volver a Reportes</span>
    </a>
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

<?php if ($corte_abierto): ?>
    <!-- CORTE ABIERTO - Vista detallada -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-8">
        <!-- Header del corte -->
        <div class="px-6 py-4 bg-gradient-to-r from-blue-600 to-purple-600 text-white flex justify-between items-center">
            <div class="flex items-center gap-3">
                <i class="fas fa-cash-register text-2xl"></i>
                <h2 class="text-xl font-bold">Corte Abierto</h2>
            </div>
            <span class="px-3 py-1 bg-green-500 text-white rounded-full text-xs font-semibold animate-pulse">
                ACTIVO
            </span>
        </div>
        
        <div class="p-6">
            <!-- Información básica -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6 bg-gray-50 rounded-lg p-4">
                <div>
                    <p class="text-xs text-gray-500 mb-1">Fecha de apertura</p>
                    <p class="font-semibold text-gray-800"><?php echo date('d/m/Y', strtotime($corte_abierto['fecha_apertura'])); ?></p>
                    <p class="text-sm text-gray-600"><?php echo date('H:i:s', strtotime($corte_abierto['fecha_apertura'])); ?> hrs</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 mb-1">Monto inicial</p>
                    <p class="text-2xl font-bold text-blue-600">$<?php echo number_format($corte_abierto['monto_inicial'], 2); ?></p>
                </div>
            </div>
            
            <?php
            // Obtener ventas del turno actual
            $ventas_turno = $conn->query("
                SELECT 
                    COUNT(*) as total_ventas,
                    COALESCE(SUM(total), 0) as total_ingresos,
                    COALESCE(SUM(CASE WHEN metodo_pago = 'efectivo' THEN total ELSE 0 END), 0) as efectivo,
                    COALESCE(SUM(CASE WHEN metodo_pago = 'tarjeta' THEN total ELSE 0 END), 0) as tarjeta,
                    COALESCE(SUM(CASE WHEN metodo_pago = 'transferencia' THEN total ELSE 0 END), 0) as transferencia
                FROM ventas 
                WHERE fecha_venta >= '{$corte_abierto['fecha_apertura']}'
            ")->fetch_assoc();
            
            $total_esperado = $corte_abierto['monto_inicial'] + $ventas_turno['efectivo'];
            ?>
            
            <!-- Ventas del turno -->
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Ventas del Turno</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div class="bg-blue-50 rounded-lg p-4 text-center">
                    <p class="text-sm text-gray-600 mb-1">Total ventas</p>
                    <p class="text-3xl font-bold text-blue-600"><?php echo $ventas_turno['total_ventas']; ?></p>
                </div>
                <div class="bg-green-50 rounded-lg p-4 text-center">
                    <p class="text-sm text-gray-600 mb-1">Ingresos totales</p>
                    <p class="text-3xl font-bold text-green-600">$<?php echo number_format($ventas_turno['total_ingresos'], 2); ?></p>
                </div>
            </div>
            
            <!-- Desglose por método de pago -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-gray-50 rounded-lg p-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-green-100 rounded-lg">
                            <i class="fas fa-money-bill-wave text-green-600"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-700">Efectivo</span>
                    </div>
                    <span class="font-bold text-gray-800">$<?php echo number_format($ventas_turno['efectivo'], 2); ?></span>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <i class="fas fa-credit-card text-blue-600"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-700">Tarjeta</span>
                    </div>
                    <span class="font-bold text-gray-800">$<?php echo number_format($ventas_turno['tarjeta'], 2); ?></span>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-purple-100 rounded-lg">
                            <i class="fas fa-mobile-alt text-purple-600"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-700">Transferencia</span>
                    </div>
                    <span class="font-bold text-gray-800">$<?php echo number_format($ventas_turno['transferencia'], 2); ?></span>
                </div>
            </div>
            
            <!-- Total esperado -->
            <div class="bg-blue-50 border-l-4 border-blue-600 rounded-lg p-4 mb-6">
                <div class="flex justify-between items-center">
                    <span class="text-sm font-medium text-gray-700">Total esperado en caja (inicial + efectivo):</span>
                    <span class="text-2xl font-bold text-blue-600">$<?php echo number_format($total_esperado, 2); ?></span>
                </div>
            </div>
            
            <!-- Formulario para cerrar corte -->
            <div class="border-t border-gray-200 pt-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Cerrar Corte</h3>
                
                <form method="POST" action="?action=cerrar" class="space-y-4 max-w-2xl">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Monto final en caja <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">$</span>
                            <input type="number" name="monto_final" step="0.01" min="0" 
                                   value="<?php echo $total_esperado; ?>" required
                                   class="w-full pl-8 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Cantidad real de dinero en efectivo al cerrar</p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Observaciones
                        </label>
                        <textarea name="observaciones" rows="3" 
                                  placeholder="Notas adicionales sobre el corte..."
                                  class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"></textarea>
                    </div>
                    
                    <div class="flex gap-4 pt-4">
                        <button type="submit" 
                                class="px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md flex items-center gap-2">
                            <i class="fas fa-check"></i>
                            <span>Cerrar Corte</span>
                        </button>
                        <a href="/sistemasanjose/dashboard/reportes/index.php" 
                           class="px-6 py-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center gap-2">
                            <i class="fas fa-times"></i>
                            <span>Cancelar</span>
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
<?php else: ?>
    <!-- NO HAY CORTE ABIERTO - Opción para abrir -->
    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
            <div class="px-6 py-4 bg-gradient-to-r from-blue-600 to-purple-600 text-white">
                <h2 class="text-xl font-bold flex items-center gap-2">
                    <i class="fas fa-play"></i>
                    Abrir Nuevo Corte de Caja
                </h2>
            </div>
            <div class="p-6">
                <form method="POST" action="?action=abrir" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Monto inicial en caja <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500">$</span>
                            <input type="number" name="monto_inicial" step="0.01" min="0" value="0" required
                                   class="w-full pl-8 pr-4 py-3 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Dinero con el que se inicia el turno</p>
                    </div>
                    
                    <div class="flex gap-4 pt-4">
                        <button type="submit" 
                                class="flex-1 px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md flex items-center justify-center gap-2">
                            <i class="fas fa-play"></i>
                            <span>Abrir Corte</span>
                        </button>
                        <a href="/sistemasanjose/dashboard/reportes/index.php" 
                           class="flex-1 px-6 py-3 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all flex items-center justify-center gap-2">
                            <i class="fas fa-times"></i>
                            <span>Cancelar</span>
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Últimos cortes realizados -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-history text-primary"></i>
                    Últimos Cortes Realizados
                </h3>
                <a href="/sistemasanjose/dashboard/reportes/historial_cortes.php" 
                   class="text-sm text-primary hover:text-primary-dark flex items-center gap-1">
                    Ver todos <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>
            <div class="p-6">
                <?php
                $ultimos = $conn->query("
                    SELECT c.*, u.username 
                    FROM cortes_caja c
                    JOIN usuarios u ON c.id_usuario = u.id
                    WHERE c.fecha_cierre IS NOT NULL
                    ORDER BY c.fecha_cierre DESC
                    LIMIT 5
                ");
                ?>
                
                <?php if ($ultimos->num_rows > 0): ?>
                    <div class="space-y-3">
                        <?php while($c = $ultimos->fetch_assoc()): ?>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                            <div>
                                <p class="font-medium text-gray-800"><?php echo date('d/m/Y', strtotime($c['fecha_cierre'])); ?></p>
                                <p class="text-xs text-gray-500"><?php echo $c['username']; ?></p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-green-600">$<?php echo number_format($c['ventas_totales'], 2); ?></p>
                                <p class="text-xs text-gray-500">
                                    Inicial: $<?php echo number_format($c['monto_inicial'], 0); ?>
                                </p>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8">
                        <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-cash-register text-gray-400 text-3xl"></i>
                        </div>
                        <p class="text-gray-500">No hay cortes registrados</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<style>
/* Clases personalizadas */
.bg-primary { background-color: #2563eb; }
.bg-primary-dark { background-color: #1d4ed8; }
.text-primary { color: #2563eb; }

/* Animación para el badge ACTIVO */
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}
.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

/* Transiciones suaves */
.hover\:shadow-lg:hover {
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
}
</style>

<?php include '../footer.php'; ?>