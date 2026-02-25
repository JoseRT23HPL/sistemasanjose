<?php
// file: /includes/install_session.php
session_start();

// Inicializar variables de instalación si no existen
if (!isset($_SESSION['install_step'])) {
    $_SESSION['install_step'] = 1;
    $_SESSION['install_config'] = [
        'db_host' => 'localhost',
        'db_user' => 'root',
        'db_pass' => '',
        'db_name' => '',
        'empresa' => [],
        'admin' => []
    ];
}

// Función para avanzar paso
function next_step() {
    $_SESSION['install_step']++;
}

// Función para retroceder paso
function prev_step() {
    if ($_SESSION['install_step'] > 1) {
        $_SESSION['install_step']--;
    }
}

// Función para guardar datos
function save_step_data($data) {
    $_SESSION['install_config'] = array_merge($_SESSION['install_config'], $data);
}
?>