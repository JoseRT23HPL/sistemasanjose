<?php
// file: /install/index.php
require_once '../includes/install_session.php';

// Si ya existe config.php, redirigir al login
if (file_exists('../config.php')) {
    header('Location: ../index.php');
    exit;
}

// Redirigir al paso correspondiente
switch ($_SESSION['install_step']) {
    case 1:
        header('Location: paso1.php');
        break;
    case 2:
        header('Location: paso2.php');
        break;
    case 3:
        header('Location: paso3.php');
        break;
    default:
        header('Location: paso1.php');
}
exit;
?>