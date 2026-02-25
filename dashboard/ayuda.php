<?php
// file: /dashboard/ayuda.php - VERSIÓN TAILWIND
session_start();
require_once '../config.php';
require_once '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$rol = $_SESSION['rol'];

include 'header.php';
?>

<!-- Dashboard Header -->
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 flex items-center gap-3">
            <i class="fas fa-question-circle text-primary"></i>
            Centro de Ayuda
        </h1>
        <p class="text-gray-500 mt-1">Encuentra respuestas y aprende a usar el sistema</p>
    </div>
    <a href="/sistemasanjose/dashboard/index.php" 
       class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-all">
        <i class="fas fa-arrow-left"></i>
        <span>Volver al Dashboard</span>
    </a>
</div>

<!-- Pestañas de ayuda -->
<div class="border-b border-gray-200 mb-6">
    <nav class="flex flex-wrap gap-1">
        <button onclick="showTab('manual')" 
                class="tab-btn active px-6 py-3 text-sm font-medium border-b-2 border-primary text-primary hover:text-primary-dark transition-colors">
            <i class="fas fa-book mr-2"></i>
            Manual de Usuario
        </button>
        <button onclick="showTab('faq')" 
                class="tab-btn px-6 py-3 text-sm font-medium text-gray-500 hover:text-gray-700 border-b-2 border-transparent hover:border-gray-300 transition-colors">
            <i class="fas fa-question mr-2"></i>
            Preguntas Frecuentes
        </button>
        <button onclick="showTab('soporte')" 
                class="tab-btn px-6 py-3 text-sm font-medium text-gray-500 hover:text-gray-700 border-b-2 border-transparent hover:border-gray-300 transition-colors">
            <i class="fas fa-headset mr-2"></i>
            Soporte Técnico
        </button>
        <button onclick="showTab('acerca')" 
                class="tab-btn px-6 py-3 text-sm font-medium text-gray-500 hover:text-gray-700 border-b-2 border-transparent hover:border-gray-300 transition-colors">
            <i class="fas fa-info-circle mr-2"></i>
            Acerca del Sistema
        </button>
    </nav>
</div>

<!-- Contenido: Manual de Usuario -->
<div id="tab-manual" class="tab-content block">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-book-open text-primary"></i>
                Manual de Usuario - Ferretería San José
            </h3>
        </div>
        
        <div class="p-6 space-y-8">
            <!-- Dashboard -->
            <div class="space-y-3">
                <h4 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                    <span class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center text-blue-600">📊</span>
                    Dashboard
                </h4>
                <p class="text-gray-600 ml-10">El panel principal muestra un resumen de tu negocio:</p>
                <ul class="ml-14 space-y-2 text-gray-600 list-disc">
                    <li><strong class="text-gray-800">Tarjetas de estadísticas:</strong> Total de productos, stock bajo, ventas del día, ingresos</li>
                    <li><strong class="text-gray-800">Gráficos:</strong> Ventas de los últimos 7 días</li>
                    <li><strong class="text-gray-800">Accesos rápidos:</strong> Botones para las funciones más usadas</li>
                </ul>
            </div>
            
            <!-- Inventario -->
            <div class="space-y-3">
                <h4 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                    <span class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center text-green-600">📦</span>
                    Inventario
                </h4>
                <ul class="ml-10 space-y-2 text-gray-600 list-disc">
                    <li><strong class="text-gray-800">Productos:</strong> Ver lista completa, buscar, filtrar por categoría/marca</li>
                    <li><strong class="text-gray-800">Categorías y Marcas:</strong> Administrar clasificaciones de productos</li>
                    <li><strong class="text-gray-800">Entrada por Escáner:</strong> Usa la pistola para buscar y agregar stock rápidamente</li>
                    <li><strong class="text-gray-800">Ajustar Stock:</strong> Entradas, salidas y ajustes manuales con motivo</li>
                </ul>
            </div>
            
            <!-- Ventas -->
            <div class="space-y-3">
                <h4 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                    <span class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center text-yellow-600">🛒</span>
                    Ventas
                </h4>
                <ul class="ml-10 space-y-2 text-gray-600 list-disc">
                    <li><strong class="text-gray-800">Punto de Venta:</strong> Agrega productos por código o nombre, carrito en tiempo real</li>
                    <li><strong class="text-gray-800">Múltiples métodos de pago:</strong> Efectivo, tarjeta, transferencia</li>
                    <li><strong class="text-gray-800">Tickets:</strong> Genera e imprime tickets de venta</li>
                    <li><strong class="text-gray-800">Historial:</strong> Consulta todas las ventas realizadas</li>
                </ul>
            </div>
            
            <!-- Reportes -->
            <div class="space-y-3">
                <h4 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                    <span class="w-8 h-8 bg-purple-100 rounded-lg flex items-center justify-center text-purple-600">📈</span>
                    Reportes
                </h4>
                <ul class="ml-10 space-y-2 text-gray-600 list-disc">
                    <li><strong class="text-gray-800">Ventas:</strong> Reporte detallado con filtros por fecha, usuario, método de pago</li>
                    <li><strong class="text-gray-800">Productos más vendidos:</strong> Ranking por unidades e ingresos</li>
                    <li><strong class="text-gray-800">Cortes de Caja:</strong> Abrir/cerrar caja y ver historial de cortes</li>
                </ul>
            </div>
            
            <!-- Usuarios -->
            <div class="space-y-3">
                <h4 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                    <span class="w-8 h-8 bg-red-100 rounded-lg flex items-center justify-center text-red-600">👥</span>
                    Usuarios (Solo Administradores)
                </h4>
                <ul class="ml-10 space-y-2 text-gray-600 list-disc">
                    <li><strong class="text-gray-800">Gestionar usuarios:</strong> Crear, editar, activar/desactivar</li>
                    <li><strong class="text-gray-800">Roles:</strong> Super Admin (acceso total), Admin (gestión), Cajero (solo ventas)</li>
                </ul>
            </div>
            
            <!-- Configuración -->
            <div class="space-y-3">
                <h4 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                    <span class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center text-gray-600">⚙️</span>
                    Configuración
                </h4>
                <ul class="ml-10 space-y-2 text-gray-600 list-disc">
                    <li><strong class="text-gray-800">Mi Perfil:</strong> Actualizar tu información personal</li>
                    <li><strong class="text-gray-800">Cambiar Contraseña:</strong> Actualizar tu password</li>
                    <li><strong class="text-gray-800">Configuración Empresa:</strong> Datos del negocio y logo (Super Admin)</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Contenido: Preguntas Frecuentes -->
<div id="tab-faq" class="tab-content hidden">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-question-circle text-primary"></i>
                Preguntas Frecuentes
            </h3>
        </div>
        
        <div class="p-6 space-y-3">
            <!-- FAQ 1 -->
            <div class="border border-gray-200 rounded-lg overflow-hidden">
                <button onclick="toggleFAQ(this)" class="w-full px-4 py-3 bg-gray-50 text-left flex items-center justify-between hover:bg-gray-100 transition-colors">
                    <span class="font-medium text-gray-800">¿Cómo agrego un nuevo producto?</span>
                    <i class="fas fa-chevron-down text-gray-400 transition-transform"></i>
                </button>
                <div class="faq-answer hidden px-4 py-3 bg-white border-t border-gray-200">
                    <p class="text-gray-600">Ve a <strong class="text-gray-800">Inventario → Productos</strong> y haz clic en el botón <span class="inline-flex items-center gap-1 px-2 py-1 bg-primary text-white rounded-lg text-xs">+ Nuevo Producto</span>. Completa el formulario con código de barras, nombre, precio y stock inicial.</p>
                </div>
            </div>
            
            <!-- FAQ 2 -->
            <div class="border border-gray-200 rounded-lg overflow-hidden">
                <button onclick="toggleFAQ(this)" class="w-full px-4 py-3 bg-gray-50 text-left flex items-center justify-between hover:bg-gray-100 transition-colors">
                    <span class="font-medium text-gray-800">¿Cómo uso el escáner para entrada rápida?</span>
                    <i class="fas fa-chevron-down text-gray-400 transition-transform"></i>
                </button>
                <div class="faq-answer hidden px-4 py-3 bg-white border-t border-gray-200">
                    <p class="text-gray-600">Ve a <strong class="text-gray-800">Inventario → Entrada por Escáner</strong>. Escanea el código de barras con la pistola, el producto se cargará automáticamente. Solo ingresa la cantidad y el motivo.</p>
                </div>
            </div>
            
            <!-- FAQ 3 -->
            <div class="border border-gray-200 rounded-lg overflow-hidden">
                <button onclick="toggleFAQ(this)" class="w-full px-4 py-3 bg-gray-50 text-left flex items-center justify-between hover:bg-gray-100 transition-colors">
                    <span class="font-medium text-gray-800">¿Cómo hago una venta?</span>
                    <i class="fas fa-chevron-down text-gray-400 transition-transform"></i>
                </button>
                <div class="faq-answer hidden px-4 py-3 bg-white border-t border-gray-200">
                    <p class="text-gray-600">Ve a <strong class="text-gray-800">Ventas → Punto de Venta</strong>. Escanea o busca productos, se agregarán al carrito. Puedes ajustar cantidades. Al finalizar, haz clic en "Cobrar" y selecciona el método de pago.</p>
                </div>
            </div>
            
            <!-- FAQ 4 -->
            <div class="border border-gray-200 rounded-lg overflow-hidden">
                <button onclick="toggleFAQ(this)" class="w-full px-4 py-3 bg-gray-50 text-left flex items-center justify-between hover:bg-gray-100 transition-colors">
                    <span class="font-medium text-gray-800">¿Qué hago si un cliente devuelve un producto?</span>
                    <i class="fas fa-chevron-down text-gray-400 transition-transform"></i>
                </button>
                <div class="faq-answer hidden px-4 py-3 bg-white border-t border-gray-200">
                    <p class="text-gray-600">Ve a <strong class="text-gray-800">Inventario → Productos</strong>, busca el producto y haz clic en el icono de <i class="fas fa-cubes text-primary"></i> "Ajustar stock". Selecciona "Entrada" y agrega la cantidad devuelta con el motivo "Devolución".</p>
                </div>
            </div>
            
            <!-- FAQ 5 -->
            <div class="border border-gray-200 rounded-lg overflow-hidden">
                <button onclick="toggleFAQ(this)" class="w-full px-4 py-3 bg-gray-50 text-left flex items-center justify-between hover:bg-gray-100 transition-colors">
                    <span class="font-medium text-gray-800">¿Cómo hago el corte de caja?</span>
                    <i class="fas fa-chevron-down text-gray-400 transition-transform"></i>
                </button>
                <div class="faq-answer hidden px-4 py-3 bg-white border-t border-gray-200">
                    <p class="text-gray-600">Ve a <strong class="text-gray-800">Reportes → Corte de Caja</strong>. Si no hay corte abierto, haz clic en "Abrir Corte" con el monto inicial. Al terminar el turno, haz clic en "Cerrar Corte" e ingresa el monto final.</p>
                </div>
            </div>
            
            <!-- FAQ 6 -->
            <div class="border border-gray-200 rounded-lg overflow-hidden">
                <button onclick="toggleFAQ(this)" class="w-full px-4 py-3 bg-gray-50 text-left flex items-center justify-between hover:bg-gray-100 transition-colors">
                    <span class="font-medium text-gray-800">¿Olvidé mi contraseña?</span>
                    <i class="fas fa-chevron-down text-gray-400 transition-transform"></i>
                </button>
                <div class="faq-answer hidden px-4 py-3 bg-white border-t border-gray-200">
                    <p class="text-gray-600">Solo un Super Administrador puede restablecer contraseñas. Contacta al dueño o encargado del sistema para que te ayude.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Contenido: Soporte Técnico -->
<div id="tab-soporte" class="tab-content hidden">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-headset text-primary"></i>
                Soporte Técnico
            </h3>
        </div>
        
        <div class="p-6">
            <!-- Contacto grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
                <div class="flex items-center gap-4 p-4 bg-blue-50 rounded-lg">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-phone-alt text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Teléfono</p>
                        <p class="font-semibold text-gray-800">+52 (55) 1234-5678</p>
                        <p class="text-xs text-gray-500">Lun-Vie 9am-6pm</p>
                    </div>
                </div>
                
                <div class="flex items-center gap-4 p-4 bg-green-50 rounded-lg">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-envelope text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Email</p>
                        <p class="font-semibold text-gray-800">soporte@ferreteria.com</p>
                        <p class="text-xs text-gray-500">Respuesta 24hrs</p>
                    </div>
                </div>
                
                <div class="flex items-center gap-4 p-4 bg-green-100 rounded-lg">
                    <div class="w-12 h-12 bg-green-200 rounded-lg flex items-center justify-center">
                        <i class="fab fa-whatsapp text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">WhatsApp</p>
                        <p class="font-semibold text-gray-800">+52 (55) 8765-4321</p>
                        <p class="text-xs text-gray-500">Chat en vivo</p>
                    </div>
                </div>
                
                <div class="flex items-center gap-4 p-4 bg-purple-50 rounded-lg">
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-clock text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Horario</p>
                        <p class="font-semibold text-gray-800">9:00 AM - 6:00 PM</p>
                        <p class="text-xs text-gray-500">Hora del Centro</p>
                    </div>
                </div>
            </div>
            
            <!-- Formulario de contacto -->
            <div class="bg-gray-50 rounded-lg p-6">
                <h4 class="text-lg font-semibold text-gray-800 mb-4">Envíanos un mensaje</h4>
                
                <form id="soporteForm" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <input type="text" placeholder="Tu nombre" required
                                   class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                        </div>
                        <div>
                            <input type="email" placeholder="Tu email" required
                                   class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                        </div>
                    </div>
                    
                    <div>
                        <select class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all">
                            <option>Tipo de consulta</option>
                            <option>Problema técnico</option>
                            <option>Duda del sistema</option>
                            <option>Sugerencia</option>
                            <option>Otro</option>
                        </select>
                    </div>
                    
                    <div>
                        <textarea rows="4" placeholder="Describe tu problema o consulta..." required
                                  class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-all"></textarea>
                    </div>
                    
                    <div class="flex items-center justify-between">
                        <p class="text-xs text-gray-500">
                            <i class="fas fa-info-circle mr-1"></i>
                            Este formulario enviará un correo al soporte técnico
                        </p>
                        <button type="submit" 
                                class="px-6 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition-all flex items-center gap-2">
                            <i class="fas fa-paper-plane"></i>
                            Enviar Mensaje
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Contenido: Acerca del Sistema -->
<div id="tab-acerca" class="tab-content hidden">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <i class="fas fa-info-circle text-primary"></i>
                Acerca del Sistema
            </h3>
        </div>
        
        <div class="p-6 text-center">
            <div class="w-24 h-24 mx-auto mb-4 bg-gradient-to-r from-primary to-secondary rounded-full flex items-center justify-center">
                <i class="fas fa-store text-white text-4xl"></i>
            </div>
            
            <h2 class="text-2xl font-bold text-gray-800 mb-2">Sistema de Punto de Venta</h2>
            <p class="text-lg text-primary font-semibold mb-6">Ferretería San José</p>
            
            <p class="text-gray-500 mb-4">Versión 2.0.0</p>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 max-w-2xl mx-auto mb-8">
                <div class="bg-gray-50 rounded-lg p-4 text-left">
                    <p class="text-xs text-gray-500 mb-1">Desarrollado para</p>
                    <p class="font-semibold text-gray-800">Ferretería San José</p>
                </div>
                <div class="bg-gray-50 rounded-lg p-4 text-left">
                    <p class="text-xs text-gray-500 mb-1">Fecha de lanzamiento</p>
                    <p class="font-semibold text-gray-800">Febrero 2026</p>
                </div>
                <div class="bg-gray-50 rounded-lg p-4 text-left">
                    <p class="text-xs text-gray-500 mb-1">Última actualización</p>
                    <p class="font-semibold text-gray-800"><?php echo date('d/m/Y'); ?></p>
                </div>
                <div class="bg-gray-50 rounded-lg p-4 text-left">
                    <p class="text-xs text-gray-500 mb-1">Tecnologías</p>
                    <p class="font-semibold text-gray-800">PHP, MySQL, JavaScript</p>
                </div>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-6 text-left max-w-2xl mx-auto">
                <h4 class="font-semibold text-gray-800 mb-3">Características principales</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <p class="text-gray-600 flex items-center gap-2">
                        <i class="fas fa-check-circle text-green-500"></i>
                        10,000+ productos
                    </p>
                    <p class="text-gray-600 flex items-center gap-2">
                        <i class="fas fa-check-circle text-green-500"></i>
                        Punto de venta rápido
                    </p>
                    <p class="text-gray-600 flex items-center gap-2">
                        <i class="fas fa-check-circle text-green-500"></i>
                        Múltiples roles
                    </p>
                    <p class="text-gray-600 flex items-center gap-2">
                        <i class="fas fa-check-circle text-green-500"></i>
                        Reportes en tiempo real
                    </p>
                    <p class="text-gray-600 flex items-center gap-2">
                        <i class="fas fa-check-circle text-green-500"></i>
                        Cortes de caja
                    </p>
                    <p class="text-gray-600 flex items-center gap-2">
                        <i class="fas fa-check-circle text-green-500"></i>
                        Entrada por escáner
                    </p>
                </div>
            </div>
            
            <div class="mt-8 pt-6 border-t border-gray-200">
                <p class="text-sm text-gray-500">
                    <i class="far fa-copyright mr-1"></i>
                    2026 Ferretería San José. Todos los derechos reservados.
                </p>
                <p class="text-xs text-gray-400 mt-2">
                    Este software es de uso exclusivo para el personal autorizado.
                </p>
            </div>
        </div>
    </div>
</div>

<style>
/* Animaciones */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.tab-content {
    animation: fadeIn 0.3s ease-out;
}

/* Transiciones FAQ */
.faq-answer {
    transition: all 0.3s ease;
}

.fa-chevron-down {
    transition: transform 0.3s ease;
}

.rotate-180 {
    transform: rotate(180deg);
}
</style>

<script>
function showTab(tabName) {
    // Ocultar todos los contenidos
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.add('hidden');
        tab.classList.remove('block');
    });
    
    // Desactivar todos los botones
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active', 'border-primary', 'text-primary');
        btn.classList.add('border-transparent', 'text-gray-500');
    });
    
    // Mostrar el tab seleccionado
    document.getElementById('tab-' + tabName).classList.remove('hidden');
    document.getElementById('tab-' + tabName).classList.add('block');
    
    // Activar el botón clickeado
    event.currentTarget.classList.add('active', 'border-primary', 'text-primary');
    event.currentTarget.classList.remove('border-transparent', 'text-gray-500');
}

function toggleFAQ(button) {
    const answer = button.nextElementSibling;
    const icon = button.querySelector('i');
    
    if (answer.classList.contains('hidden')) {
        answer.classList.remove('hidden');
        icon.classList.add('rotate-180');
    } else {
        answer.classList.add('hidden');
        icon.classList.remove('rotate-180');
    }
}

// Prevenir envío del formulario de soporte
document.getElementById('soporteForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    alert('Mensaje enviado. Te contactaremos pronto.');
    this.reset();
});
</script>

<?php include 'footer.php'; ?>