<?php
// file: /dashboard/footer.php
?>
            </main>
        </div>
    </div>
    
    <!-- Al final del header.php, corrige también el JS -->
    <script src="/sistemasanjose/assets/js/dashboard.js"></script>
    <!-- Scripts para funcionalidad del header y sidebar -->
<script>
    // Esperar a que el DOM esté listo
    document.addEventListener('DOMContentLoaded', function() {
        
        // ===========================================
        // 1. MENÚ HAMBURGUESA - Ocultar/Mostrar Sidebar
        // ===========================================
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        
        if (menuToggle && sidebar && mainContent) {
            menuToggle.addEventListener('click', function() {
                // Alternar clases para ocultar/mostrar sidebar
                sidebar.classList.toggle('-translate-x-full');
                
                // Ajustar el contenido principal
                if (sidebar.classList.contains('-translate-x-full')) {
                    mainContent.classList.remove('ml-64');
                    mainContent.classList.add('ml-0');
                } else {
                    mainContent.classList.remove('ml-0');
                    mainContent.classList.add('ml-64');
                }
                
                // Animar el icono
                const icon = menuToggle.querySelector('i');
                if (sidebar.classList.contains('-translate-x-full')) {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                } else {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-times');
                }
            });
        }
        
        // ===========================================
        // 2. NOTIFICACIONES - Mostrar/Ocultar Dropdown
        // ===========================================
        const notificationBtn = document.getElementById('notificationBtn');
        const notificationDropdown = document.getElementById('notificationDropdown');
        
        if (notificationBtn && notificationDropdown) {
            notificationBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                notificationDropdown.classList.toggle('hidden');
                
                // Cerrar el dropdown de usuario si está abierto
                if (userDropdown && !userDropdown.classList.contains('hidden')) {
                    userDropdown.classList.add('hidden');
                }
            });
        }
        
        // ===========================================
        // 3. MENÚ DE USUARIO - Mostrar/Ocultar Dropdown
        // ===========================================
        const userMenuBtn = document.getElementById('userMenuBtn');
        const userDropdown = document.getElementById('userDropdown');
        
        if (userMenuBtn && userDropdown) {
            userMenuBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                userDropdown.classList.toggle('hidden');
                
                // Cerrar el dropdown de notificaciones si está abierto
                if (notificationDropdown && !notificationDropdown.classList.contains('hidden')) {
                    notificationDropdown.classList.add('hidden');
                }
            });
        }
        
        // ===========================================
        // 4. CERRAR DROPDOWNS AL HACER CLIC FUERA
        // ===========================================
        document.addEventListener('click', function(e) {
            // Cerrar notificaciones si se hace clic fuera
            if (notificationDropdown && !notificationDropdown.classList.contains('hidden')) {
                if (!notificationBtn.contains(e.target) && !notificationDropdown.contains(e.target)) {
                    notificationDropdown.classList.add('hidden');
                }
            }
            
            // Cerrar menú usuario si se hace clic fuera
            if (userDropdown && !userDropdown.classList.contains('hidden')) {
                if (!userMenuBtn.contains(e.target) && !userDropdown.contains(e.target)) {
                    userDropdown.classList.add('hidden');
                }
            }
        });
        
        // ===========================================
        // 5. PANTALLA COMPLETA
        // ===========================================
        const fullscreenBtn = document.getElementById('fullscreenBtn');
        const fullscreenIcon = document.getElementById('fullscreenIcon');
        
        if (fullscreenBtn && fullscreenIcon) {
            fullscreenBtn.addEventListener('click', toggleFullScreen);
        }
        
        // ===========================================
        // 6. BÚSQUEDA GLOBAL (opcional)
        // ===========================================
        const globalSearch = document.getElementById('globalSearch');
        if (globalSearch) {
            globalSearch.addEventListener('input', function() {
                // Aquí puedes implementar búsqueda global si lo deseas
                console.log('Buscando:', this.value);
            });
        }
        
    }); // Fin DOMContentLoaded

    // ===========================================
    // FUNCIÓN PARA PANTALLA COMPLETA
    // ===========================================
    function toggleFullScreen() {
        const icon = document.getElementById('fullscreenIcon');
        
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen().then(() => {
                icon.classList.remove('fa-expand');
                icon.classList.add('fa-compress');
            });
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen().then(() => {
                    icon.classList.remove('fa-compress');
                    icon.classList.add('fa-expand');
                });
            }
        }
    }

    // ===========================================
    // DETECTAR CAMBIOS DE PANTALLA COMPLETA (por si usan ESC)
    // ===========================================
    document.addEventListener('fullscreenchange', function() {
        const icon = document.getElementById('fullscreenIcon');
        if (!document.fullscreenElement) {
            icon.classList.remove('fa-compress');
            icon.classList.add('fa-expand');
        }
    });

    // Soporte para navegadores webkit (Chrome, Safari)
    document.addEventListener('webkitfullscreenchange', function() {
        const icon = document.getElementById('fullscreenIcon');
        if (!document.webkitFullscreenElement) {
            icon.classList.remove('fa-compress');
            icon.classList.add('fa-expand');
        }
    });
</script>

<!-- Estilos adicionales para asegurar el funcionamiento -->
<style>
    /* Clase para ocultar sidebar */
    .-translate-x-full {
        transform: translateX(-100%);
    }
    
    /* Transiciones suaves */
    #sidebar, #mainContent {
        transition: all 0.3s ease;
    }
    
    /* Asegurar que los dropdowns estén por encima */
    #notificationDropdown, #userDropdown {
        z-index: 1000;
    }
    
    /* Estilo para cuando el sidebar está oculto en móvil */
    @media (max-width: 768px) {
        #sidebar {
            transform: translateX(-100%);
        }
        #sidebar:not(.-translate-x-full) {
            transform: translateX(0);
        }
        #mainContent {
            margin-left: 0 !important;
        }
    }
</style>
</body>
</html>