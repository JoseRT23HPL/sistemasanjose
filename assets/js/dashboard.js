// file: /assets/js/dashboard.js
document.addEventListener('DOMContentLoaded', function() {
    // Toggle sidebar
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
        });
    }
    
    // Cerrar sidebar al hacer clic fuera en móvil
    document.addEventListener('click', function(event) {
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
                sidebar.classList.remove('active');
            }
        }
    });
    
    // Tooltips automáticos
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(element => {
        element.addEventListener('mouseenter', showTooltip);
        element.addEventListener('mouseleave', hideTooltip);
    });
    
    function showTooltip(e) {
        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip';
        tooltip.textContent = e.target.dataset.tooltip;
        document.body.appendChild(tooltip);
        
        const rect = e.target.getBoundingClientRect();
        tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + 'px';
        tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
    }
    
    function hideTooltip() {
        document.querySelector('.tooltip')?.remove();
    }
    
    // Notificaciones
    checkNotifications();
    setInterval(checkNotifications, 60000); // Cada minuto
    
    function checkNotifications() {
        // Aquí iría la lógica para verificar notificaciones
        // Por ejemplo, stock bajo, nuevas ventas, etc.
    }
});
// file: /assets/js/dashboard.js (agregar al final)

// Función para pantalla completa
document.addEventListener('DOMContentLoaded', function() {
    const fullscreenBtn = document.getElementById('fullscreenBtn');
    const fullscreenIcon = document.getElementById('fullscreenIcon');
    
    if (fullscreenBtn) {
        fullscreenBtn.addEventListener('click', toggleFullScreen);
    }
    
    // Búsqueda global
    const globalSearch = document.getElementById('globalSearch');
    if (globalSearch) {
        let searchTimeout;
        globalSearch.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                performSearch(this.value);
            }, 500);
        });
    }
    
    // Marcar notificaciones como leídas
    const markAllRead = document.querySelector('.notification-header span');
    if (markAllRead) {
        markAllRead.addEventListener('click', markAllNotificationsRead);
    }
    
    // Click en notificaciones individuales
    const notificationItems = document.querySelectorAll('.notification-item');
    notificationItems.forEach(item => {
        item.addEventListener('click', function() {
            this.classList.remove('unread');
            updateNotificationBadge();
        });
    });
});

// file: /assets/js/dashboard.js - Función de pantalla completa CORREGIDA

function toggleFullScreen() {
    const icon = document.getElementById('fullscreenIcon');
    const dashboardContainer = document.querySelector('.dashboard-container');
    const contentArea = document.querySelector('.content-area');
    
    if (!document.fullscreenElement) {
        // Entrar en pantalla completa
        document.documentElement.requestFullscreen();
        icon.classList.remove('fa-expand');
        icon.classList.add('fa-compress');
        
        // En lugar de modificar el body, modificamos solo lo necesario
        document.body.style.overflow = 'auto'; // Permitir scroll
        
        // Ajustar alturas para que funcione correctamente
        if (dashboardContainer) {
            dashboardContainer.style.minHeight = '100vh';
        }
        
        if (contentArea) {
            contentArea.style.overflowY = 'auto';
            contentArea.style.maxHeight = 'calc(100vh - 70px)'; // Restar altura del header
        }
        
    } else {
        // Salir de pantalla completa
        if (document.exitFullscreen) {
            document.exitFullscreen();
            icon.classList.remove('fa-compress');
            icon.classList.add('fa-expand');
            
            // Restaurar estilos originales
            document.body.style.overflow = '';
            
            if (dashboardContainer) {
                dashboardContainer.style.minHeight = '';
            }
            
            if (contentArea) {
                contentArea.style.overflowY = '';
                contentArea.style.maxHeight = '';
            }
        }
    }
}

// Detectar cambio de pantalla completa (con tecla ESC)
document.addEventListener('fullscreenchange', function() {
    const icon = document.getElementById('fullscreenIcon');
    const dashboardContainer = document.querySelector('.dashboard-container');
    const contentArea = document.querySelector('.content-area');
    
    if (!document.fullscreenElement) {
        icon.classList.remove('fa-compress');
        icon.classList.add('fa-expand');
        
        // Restaurar estilos originales al salir con ESC
        document.body.style.overflow = '';
        
        if (dashboardContainer) {
            dashboardContainer.style.minHeight = '';
        }
        
        if (contentArea) {
            contentArea.style.overflowY = '';
            contentArea.style.maxHeight = '';
        }
    }
});

// Detectar cambio de pantalla completa (con tecla ESC)
document.addEventListener('fullscreenchange', function() {
    const icon = document.getElementById('fullscreenIcon');
    if (!document.fullscreenElement) {
        icon.classList.remove('fa-compress');
        icon.classList.add('fa-expand');
        document.body.classList.remove('fullscreen-mode');
    }
});

// Función de búsqueda global
function performSearch(query) {
    if (query.length < 2) return;
    
    console.log('Buscando:', query);
    // Aquí iría la lógica de búsqueda AJAX
    // Por ahora solo mostramos un mensaje
    showSearchResults(`Buscando "${query}"...`);
}

function showSearchResults(message) {
    // Crear o actualizar dropdown de resultados
    let searchResults = document.querySelector('.search-results');
    
    if (!searchResults) {
        searchResults = document.createElement('div');
        searchResults.className = 'search-results';
        document.querySelector('.search-box').appendChild(searchResults);
    }
    
    searchResults.innerHTML = `
        <div style="padding: 10px; color: var(--gray);">
            ${message}
        </div>
    `;
    
    // Mostrar resultados
    searchResults.style.display = 'block';
    
    // Ocultar después de 3 segundos
    setTimeout(() => {
        searchResults.style.display = 'none';
    }, 3000);
}

// Actualizar contador de notificaciones
function updateNotificationBadge() {
    const unreadCount = document.querySelectorAll('.notification-item.unread').length;
    const badge = document.querySelector('.notification-badge');
    
    if (badge) {
        if (unreadCount > 0) {
            badge.textContent = unreadCount > 9 ? '9+' : unreadCount;
            badge.style.display = 'flex';
        } else {
            badge.style.display = 'none';
        }
    }
}

// Marcar todas las notificaciones como leídas
function markAllNotificationsRead() {
    const unreadItems = document.querySelectorAll('.notification-item.unread');
    unreadItems.forEach(item => {
        item.classList.remove('unread');
    });
    
    updateNotificationBadge();
    
    // Mostrar mensaje de confirmación
    showNotification('Todas las notificaciones marcadas como leídas', 'success');
}

// Función para mostrar notificaciones toast
function showNotification(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast-notification toast-${type}`;
    toast.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(toast);
    
    // Mostrar con animación
    setTimeout(() => toast.classList.add('show'), 10);
    
    // Ocultar después de 3 segundos
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Agregar estilos para los nuevos elementos
const style = document.createElement('style');
style.textContent = `
    /* Estilos para resultados de búsqueda */
    .search-results {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: white;
        border-radius: 10px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        margin-top: 5px;
        z-index: 1000;
        display: none;
    }
    
    /* Estilos para notificaciones toast */
    .toast-notification {
        position: fixed;
        top: 80px;
        right: 20px;
        padding: 15px 25px;
        background: white;
        border-radius: 10px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        display: flex;
        align-items: center;
        gap: 10px;
        z-index: 9999;
        transform: translateX(120%);
        transition: transform 0.3s ease;
        border-left: 4px solid;
    }
    
    .toast-notification.show {
        transform: translateX(0);
    }
    
    .toast-notification.toast-success {
        border-left-color: var(--success);
    }
    
    .toast-notification.toast-success i {
        color: var(--success);
    }
    
    .toast-notification.toast-info {
        border-left-color: var(--primary);
    }
    
    .toast-notification.toast-info i {
        color: var(--primary);
    }
    
    .toast-notification.toast-warning {
        border-left-color: var(--warning);
    }
    
    .toast-notification.toast-warning i {
        color: var(--warning);
    }
    
    .toast-notification.toast-error {
        border-left-color: var(--danger);
    }
    
    .toast-notification.toast-error i {
        color: var(--danger);
    }
    
    .toast-notification i {
        font-size: 1.2rem;
    }
`;

document.head.appendChild(style);