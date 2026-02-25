<?php
// file: /dashboard/usuarios/ver.php - VERSIÓN TAILWIND
session_start();
require_once '../../config.php';
require_once '../../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Obtener usuario
$sql = "SELECT * FROM usuarios WHERE id = $id";
$result = $conn->query($sql);

if (!$result) {
    header('Location: index.php');
    exit;
}

$usuario = $result->fetch_assoc();

if (!$usuario || !is_array($usuario)) {
    header('Location: index.php');
    exit;
}

// Extraer variables de forma segura
$user_id = isset($usuario['id']) ? $usuario['id'] : 0;
$username = isset($usuario['username']) ? $usuario['username'] : '';
$nombre_completo = isset($usuario['nombre_completo']) ? $usuario['nombre_completo'] : '';
$email = isset($usuario['email']) ? $usuario['email'] : '';
$rol = isset($usuario['rol']) ? $usuario['rol'] : 'cajero';
$activo = isset($usuario['activo']) ? $usuario['activo'] : 0;
$ultimo_acceso = isset($usuario['ultimo_acceso']) ? $usuario['ultimo_acceso'] : '';
$fecha_creacion = isset($usuario['fecha_creacion']) ? $usuario['fecha_creacion'] : '';

// Estadísticas básicas
$ventas_count = 0;
$ventas_total = 0;
$ventas_result = $conn->query("SELECT COUNT(*) as count, COALESCE(SUM(total), 0) as total FROM ventas WHERE id_usuario = $id");
if ($ventas_result) {
    $ventas_data = $ventas_result->fetch_assoc();
    $ventas_count = isset($ventas_data['count']) ? $ventas_data['count'] : 0;
    $ventas_total = isset($ventas_data['total']) ? $ventas_data['total'] : 0;
}

$cortes_count = 0;
$cortes_result = $conn->query("SELECT COUNT(*) as count FROM cortes_caja WHERE id_usuario = $id");
if ($cortes_result) {
    $cortes_data = $cortes_result->fetch_assoc();
    $cortes_count = isset($cortes_data['count']) ? $cortes_data['count'] : 0;
}

$ultimas_ventas = $conn->query("SELECT * FROM ventas WHERE id_usuario = $id ORDER BY fecha_venta DESC LIMIT 5");

include '../header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-user-circle text-primary"></i>
            Detalle del Usuario
        </h1>
        <p class="text-gray-500 mt-1">Información completa y estadísticas del usuario</p>
    </div>
    <div class="flex gap-3">
        <?php if ($_SESSION['rol'] == 'super_admin' || $_SESSION['user_id'] == $id): ?>
            <a href="/sistemasanjose/dashboard/usuarios/editar.php?id=<?php echo $id; ?>" 
               class="inline-flex items-center gap-2 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all shadow-sm hover:shadow-md">
                <i class="fas fa-edit"></i>
                <span>Editar</span>
            </a>
        <?php endif; ?>
        <a href="/sistemasanjose/dashboard/usuarios/index.php" 
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
            <i class="fas fa-arrow-left"></i>
            <span>Volver</span>
        </a>
    </div>
</div>

<div class="max-w-5xl mx-auto">
    <!-- Tarjeta de perfil -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-8">
        <div class="bg-gradient-to-r from-primary to-secondary h-32"></div>
        <div class="px-6 pb-6">
            <div class="flex flex-col sm:flex-row items-center gap-6 -mt-12">
                <!-- Avatar -->
                <div class="w-24 h-24 rounded-full border-4 border-white bg-gradient-to-r from-primary to-secondary 
                            text-white flex items-center justify-center text-4xl font-bold shadow-lg">
                    <?php 
                    $nombre_para_avatar = !empty($nombre_completo) ? $nombre_completo : $username;
                    $inicial = !empty($nombre_para_avatar) ? strtoupper(substr($nombre_para_avatar, 0, 1)) : 'U';
                    echo $inicial;
                    ?>
                </div>
                
                <!-- Información principal -->
                <div class="flex-1 text-center sm:text-left">
                    <h2 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars(!empty($nombre_completo) ? $nombre_completo : $username); ?></h2>
                    <p class="text-gray-500">@<?php echo htmlspecialchars($username); ?></p>
                    
                    <div class="flex flex-wrap gap-2 mt-3 justify-center sm:justify-start">
                        <?php
                        // Badge de rol
                        $rol_color = '';
                        $rol_texto = '';
                        if ($rol == 'super_admin') {
                            $rol_color = 'bg-purple-100 text-purple-600';
                            $rol_texto = 'Super Administrador';
                        } elseif ($rol == 'admin') {
                            $rol_color = 'bg-blue-100 text-blue-600';
                            $rol_texto = 'Administrador';
                        } else {
                            $rol_color = 'bg-green-100 text-green-600';
                            $rol_texto = 'Cajero';
                        }
                        ?>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo $rol_color; ?>">
                            <?php echo $rol_texto; ?>
                        </span>
                        
                        <?php
                        // Badge de estado
                        if ($activo): ?>
                            <span class="inline-flex items-center gap-1 px-3 py-1 bg-green-100 text-green-600 rounded-full text-xs font-semibold">
                                <span class="w-2 h-2 bg-green-600 rounded-full"></span>
                                Activo
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1 px-3 py-1 bg-red-100 text-red-600 rounded-full text-xs font-semibold">
                                <span class="w-2 h-2 bg-red-600 rounded-full"></span>
                                Inactivo
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Grid de información -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Información de contacto -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
                <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-address-card text-primary"></i>
                    Información de Contacto
                </h3>
            </div>
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-4 p-3 bg-gray-50 rounded-lg">
                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-envelope text-blue-600"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-xs text-gray-500 mb-1">Email</p>
                        <p class="font-medium text-gray-800"><?php echo !empty($email) ? htmlspecialchars($email) : 'No especificado'; ?></p>
                    </div>
                </div>
                
                <div class="flex items-center gap-4 p-3 bg-gray-50 rounded-lg">
                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-calendar-alt text-green-600"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-xs text-gray-500 mb-1">Miembro desde</p>
                        <p class="font-medium text-gray-800">
                            <?php 
                            if (!empty($fecha_creacion)) {
                                echo date('d/m/Y', strtotime($fecha_creacion));
                            } else {
                                echo 'No disponible';
                            }
                            ?>
                        </p>
                    </div>
                </div>
                
                <div class="flex items-center gap-4 p-3 bg-gray-50 rounded-lg">
                    <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-clock text-purple-600"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-xs text-gray-500 mb-1">Último acceso</p>
                        <p class="font-medium text-gray-800">
                            <?php 
                            if (!empty($ultimo_acceso)) {
                                echo date('d/m/Y', strtotime($ultimo_acceso)) . ' a las ' . date('H:i', strtotime($ultimo_acceso));
                            } else {
                                echo 'Nunca';
                            }
                            ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Estadísticas -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
                <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-chart-bar text-primary"></i>
                    Estadísticas
                </h3>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-3 gap-4">
                    <div class="text-center p-4 bg-blue-50 rounded-lg">
                        <p class="text-2xl font-bold text-blue-600"><?php echo $ventas_count; ?></p>
                        <p class="text-xs text-gray-600 mt-1">Ventas</p>
                    </div>
                    <div class="text-center p-4 bg-green-50 rounded-lg">
                        <p class="text-2xl font-bold text-green-600">$<?php echo number_format($ventas_total, 0); ?></p>
                        <p class="text-xs text-gray-600 mt-1">Ingresos</p>
                    </div>
                    <div class="text-center p-4 bg-purple-50 rounded-lg">
                        <p class="text-2xl font-bold text-purple-600"><?php echo $cortes_count; ?></p>
                        <p class="text-xs text-gray-600 mt-1">Cortes</p>
                    </div>
                </div>
                
                <?php if ($ventas_count > 0): ?>
                <div class="mt-4 p-3 bg-yellow-50 rounded-lg">
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-gray-600">Ticket promedio:</span>
                        <span class="font-bold text-yellow-600">$<?php echo number_format($ventas_total / $ventas_count, 2); ?></span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Últimas ventas -->
    <?php if ($ultimas_ventas && $ultimas_ventas->num_rows > 0): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-history text-primary"></i>
                Últimas Ventas
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Folio</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Fecha</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Total</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Método</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php while($v = $ultimas_ventas->fetch_assoc()): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4 font-mono text-sm text-primary">#<?php echo isset($v['folio']) ? htmlspecialchars($v['folio']) : ''; ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <?php echo isset($v['fecha_venta']) ? date('d/m/Y', strtotime($v['fecha_venta'])) : ''; ?>
                            <span class="text-xs text-gray-400 block"><?php echo isset($v['fecha_venta']) ? date('H:i', strtotime($v['fecha_venta'])) : ''; ?></span>
                        </td>
                        <td class="px-6 py-4 text-right font-semibold text-green-600">
                            $<?php echo isset($v['total']) ? number_format($v['total'], 2) : '0.00'; ?>
                        </td>
                        <td class="px-6 py-4">
                            <?php
                            $metodo = isset($v['metodo_pago']) ? $v['metodo_pago'] : '';
                            $metodo_class = '';
                            $metodo_text = '';
                            switch($metodo) {
                                case 'efectivo':
                                    $metodo_class = 'bg-green-100 text-green-600';
                                    $metodo_text = 'Efectivo';
                                    break;
                                case 'tarjeta':
                                    $metodo_class = 'bg-blue-100 text-blue-600';
                                    $metodo_text = 'Tarjeta';
                                    break;
                                case 'transferencia':
                                    $metodo_class = 'bg-purple-100 text-purple-600';
                                    $metodo_text = 'Transferencia';
                                    break;
                                default:
                                    $metodo_class = 'bg-gray-100 text-gray-600';
                                    $metodo_text = $metodo;
                            }
                            ?>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold <?php echo $metodo_class; ?>">
                                <?php echo $metodo_text; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php else: ?>
    <div class="bg-blue-50 border-l-4 border-blue-500 rounded-lg p-4 flex items-start gap-3">
        <i class="fas fa-info-circle text-blue-500 text-xl mt-0.5"></i>
        <div>
            <p class="text-blue-700 font-medium">Este usuario aún no ha realizado ventas.</p>
            <p class="text-sm text-blue-600 mt-1">Las ventas aparecerán aquí cuando realice su primera venta.</p>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
/* Clases personalizadas */
.bg-primary { background-color: #2563eb; }
.from-primary { --tw-gradient-from: #2563eb; }
.to-secondary { --tw-gradient-to: #7c3aed; }

/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.grid-cols-1 > div {
    animation: fadeIn 0.3s ease-out;
}
</style>

<?php include '../footer.php'; ?>