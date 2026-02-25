<?php
// file: /install/procesar.php
require_once '../includes/install_session.php';

if ($_SESSION['install_step'] != 3 || !isset($_SESSION['install_config']['admin'])) {
    header('Location: index.php');
    exit;
}

$config = $_SESSION['install_config'];
$error = null;

// Mostrar progreso en tiempo real
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalando...</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .progress-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.3);
            width: 500px;
            max-width: 100%;
        }
        h2 {
            color: #2d3748;
            margin-bottom: 20px;
            text-align: center;
        }
        .progress-item {
            margin: 15px 0;
            padding: 10px;
            border-radius: 8px;
            background: #f7fafc;
            border-left: 4px solid #cbd5e0;
            transition: all 0.3s;
        }
        .progress-item.success {
            border-left-color: #48bb78;
            background: #f0fff4;
        }
        .progress-item.error {
            border-left-color: #e53e3e;
            background: #fff5f5;
        }
        .progress-item .status {
            float: right;
            font-weight: bold;
        }
        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-left: 10px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .log {
            background: #1a202c;
            color: #a0aec0;
            padding: 15px;
            border-radius: 8px;
            font-family: monospace;
            font-size: 12px;
            height: 200px;
            overflow-y: auto;
            margin-top: 20px;
        }
        .log .success { color: #48bb78; }
        .log .error { color: #f56565; }
        .log .info { color: #4299e1; }
    </style>
</head>
<body>
    <div class="progress-card">
        <h2>🚀 Instalando tu sistema</h2>
        
        <div id="progress">
            <div class="progress-item" id="step1">
                <span>🔌 Conectando a MySQL...</span>
                <span class="status" id="status1">⏳</span>
            </div>
            <div class="progress-item" id="step2" style="display: none;">
                <span>📦 Creando base de datos...</span>
                <span class="status" id="status2">⏳</span>
            </div>
            <div class="progress-item" id="step3" style="display: none;">
                <span>📊 Creando tablas...</span>
                <span class="status" id="status3">⏳</span>
            </div>
            <div class="progress-item" id="step4" style="display: none;">
                <span>🏢 Guardando datos de empresa...</span>
                <span class="status" id="status4">⏳</span>
            </div>
            <div class="progress-item" id="step5" style="display: none;">
                <span>👑 Creando Super Admin...</span>
                <span class="status" id="status5">⏳</span>
            </div>
            <div class="progress-item" id="step6" style="display: none;">
                <span>📝 Creando categorías y marcas...</span>
                <span class="status" id="status6">⏳</span>
            </div>
            <div class="progress-item" id="step7" style="display: none;">
                <span>⚙️ Generando archivo de configuración...</span>
                <span class="status" id="status7">⏳</span>
            </div>
        </div>
        
        <div class="log" id="log">
            <div>>> Iniciando instalación...</div>
        </div>
    </div>

    <script>
        function updateLog(message, type = 'info') {
            const log = document.getElementById('log');
            const color = type === 'success' ? '#48bb78' : (type === 'error' ? '#f56565' : '#4299e1');
            log.innerHTML += `<div style="color: ${color}">>>> ${message}</div>`;
            log.scrollTop = log.scrollHeight;
        }
        
        function showStep(step) {
            document.getElementById(`step${step}`).style.display = 'block';
        }
        
        function updateStepStatus(step, status, message) {
            const statusEl = document.getElementById(`status${step}`);
            const stepEl = document.getElementById(`step${step}`);
            
            if (status === 'success') {
                statusEl.innerHTML = '✅';
                stepEl.classList.add('success');
                updateLog(message, 'success');
            } else if (status === 'error') {
                statusEl.innerHTML = '❌';
                stepEl.classList.add('error');
                updateLog(message, 'error');
            } else {
                statusEl.innerHTML = '<span class="spinner"></span>';
                updateLog(message, 'info');
            }
            
            if (step < 7) {
                showStep(step + 1);
            }
        }
    </script>

<?php
// Activar mostrar errores
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // PASO 1: Conectar a MySQL
    echo "<script>updateStepStatus(1, 'progress', 'Conectando al servidor MySQL...');</script>";
    $conn = new mysqli($config['db_host'], $config['db_user'], $config['db_pass']);
    echo "<script>updateStepStatus(1, 'success', '✅ Conexión exitosa a MySQL');</script>";
    
    // PASO 2: Crear base de datos
    echo "<script>updateStepStatus(2, 'progress', 'Creando base de datos...');</script>";
    $db_name = $conn->real_escape_string($config['db_name']);
    $conn->query("DROP DATABASE IF EXISTS `$db_name`");
    $conn->query("CREATE DATABASE `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db($db_name);
    echo "<script>updateStepStatus(2, 'success', '✅ Base de datos creada: $db_name');</script>";
    
    // PASO 3: Crear tablas UNA POR UNA (CORREGIDO)
    echo "<script>updateStepStatus(3, 'progress', 'Creando estructura de tablas...');</script>";
    
    $tables_sql = [
        "CREATE TABLE IF NOT EXISTS `empresa` (
            `id` INT PRIMARY KEY DEFAULT 1,
            `nombre` VARCHAR(150) NOT NULL,
            `direccion` TEXT,
            `rfc` VARCHAR(20),
            `telefono` VARCHAR(20),
            `email` VARCHAR(100),
            `logo_url` VARCHAR(255) DEFAULT 'assets/images/logo-default.png',
            `fecha_registro` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        "CREATE TABLE IF NOT EXISTS `usuarios` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `username` VARCHAR(50) UNIQUE NOT NULL,
            `nombre_completo` VARCHAR(100),
            `email` VARCHAR(100) UNIQUE NOT NULL,
            `password` VARCHAR(255) NOT NULL,
            `rol` ENUM('super_admin', 'admin', 'cajero') NOT NULL DEFAULT 'cajero',
            `activo` BOOLEAN DEFAULT TRUE,
            `ultimo_acceso` TIMESTAMP NULL,
            `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        "CREATE TABLE IF NOT EXISTS `categorias` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `nombre` VARCHAR(100) UNIQUE NOT NULL,
            `descripcion` TEXT,
            `activo` BOOLEAN DEFAULT TRUE,
            `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        "CREATE TABLE IF NOT EXISTS `marcas` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `nombre` VARCHAR(100) UNIQUE NOT NULL,
            `activo` BOOLEAN DEFAULT TRUE,
            `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        "CREATE TABLE IF NOT EXISTS `productos` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `codigo_barras` VARCHAR(50) UNIQUE,
            `nombre` VARCHAR(200) NOT NULL,
            `descripcion` TEXT,
            `id_categoria` INT,
            `id_marca` INT,
            `precio_compra` DECIMAL(10,2) DEFAULT 0,
            `precio_venta` DECIMAL(10,2) NOT NULL,
            `stock_actual` INT DEFAULT 0,
            `stock_minimo` INT DEFAULT 5,
            `imagen_url` VARCHAR(255) DEFAULT 'assets/images/product-default.png',
            `activo` BOOLEAN DEFAULT TRUE,
            `fecha_creacion` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`id_categoria`) REFERENCES `categorias`(`id`) ON DELETE SET NULL,
            FOREIGN KEY (`id_marca`) REFERENCES `marcas`(`id`) ON DELETE SET NULL,
            INDEX (`codigo_barras`),
            INDEX (`nombre`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        "CREATE TABLE IF NOT EXISTS `ventas` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `folio` VARCHAR(20) UNIQUE NOT NULL,
            `id_usuario` INT NOT NULL,
            `id_cliente` INT DEFAULT NULL,
            `subtotal` DECIMAL(10,2) NOT NULL,
            `impuesto` DECIMAL(10,2) DEFAULT 0,
            `total` DECIMAL(10,2) NOT NULL,
            `metodo_pago` ENUM('efectivo', 'tarjeta', 'transferencia', 'mixto') DEFAULT 'efectivo',
            `fecha_venta` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`id_usuario`) REFERENCES `usuarios`(`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        "CREATE TABLE IF NOT EXISTS `detalle_ventas` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `id_venta` INT NOT NULL,
            `id_producto` INT NOT NULL,
            `cantidad` INT NOT NULL,
            `precio_unitario` DECIMAL(10,2) NOT NULL,
            `descuento` DECIMAL(10,2) DEFAULT 0,
            `subtotal` DECIMAL(10,2) NOT NULL,
            FOREIGN KEY (`id_venta`) REFERENCES `ventas`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`id_producto`) REFERENCES `productos`(`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        "CREATE TABLE IF NOT EXISTS `movimientos_inventario` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `id_producto` INT NOT NULL,
            `tipo` ENUM('entrada', 'salida', 'ajuste') NOT NULL,
            `cantidad` INT NOT NULL,
            `stock_anterior` INT NOT NULL,
            `stock_nuevo` INT NOT NULL,
            `motivo` VARCHAR(255),
            `id_usuario` INT NOT NULL,
            `fecha_movimiento` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`id_producto`) REFERENCES `productos`(`id`),
            FOREIGN KEY (`id_usuario`) REFERENCES `usuarios`(`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        
        "CREATE TABLE IF NOT EXISTS `cortes_caja` (
            `id` INT PRIMARY KEY AUTO_INCREMENT,
            `id_usuario` INT NOT NULL,
            `fecha_apertura` TIMESTAMP NOT NULL,
            `fecha_cierre` TIMESTAMP NULL,
            `monto_inicial` DECIMAL(10,2) NOT NULL,
            `monto_final` DECIMAL(10,2) DEFAULT 0,
            `ventas_totales` DECIMAL(10,2) DEFAULT 0,
            `observaciones` TEXT,
            FOREIGN KEY (`id_usuario`) REFERENCES `usuarios`(`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    ];
    
    // Ejecutar cada CREATE TABLE individualmente
    foreach ($tables_sql as $index => $sql) {
        try {
            $conn->query($sql);
            echo "<script>updateLog('Tabla " . ($index + 1) . "/" . count($tables_sql) . " creada: " . getTableNameFromSQL($sql) . "', 'success');</script>";
        } catch (Exception $e) {
            echo "<script>updateLog('Error en tabla: " . $e->getMessage() . "', 'error');</script>";
            throw $e;
        }
    }
    
    echo "<script>updateStepStatus(3, 'success', '✅ Tablas creadas correctamente');</script>";
    
    // PASO 4: Insertar datos de la empresa
    echo "<script>updateStepStatus(4, 'progress', 'Guardando información de la empresa...');</script>";
    $stmt = $conn->prepare("INSERT INTO empresa (id, nombre, direccion, rfc, telefono, email) VALUES (1, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", 
        $config['empresa']['nombre'],
        $config['empresa']['direccion'],
        $config['empresa']['rfc'],
        $config['empresa']['telefono'],
        $config['empresa']['email']
    );
    $stmt->execute();
    echo "<script>updateStepStatus(4, 'success', '✅ Datos de empresa guardados: " . $config['empresa']['nombre'] . "');</script>";
    
    // PASO 5: Insertar super admin
    echo "<script>updateStepStatus(5, 'progress', 'Creando Super Administrador...');</script>";
    $stmt = $conn->prepare("INSERT INTO usuarios (username, nombre_completo, email, password, rol) VALUES (?, ?, ?, ?, 'super_admin')");
    $stmt->bind_param("ssss", 
        $config['admin']['username'],
        $config['admin']['username'],
        $config['admin']['email'],
        $config['admin']['password']
    );
    $stmt->execute();
    $admin_id = $conn->insert_id;
    echo "<script>updateStepStatus(5, 'success', '✅ Super Admin creado: " . $config['admin']['username'] . "');</script>";
    
    // PASO 6: Insertar categorías y marcas por defecto
    echo "<script>updateStepStatus(6, 'progress', 'Creando categorías y marcas por defecto...');</script>";
    
    $categorias = ['Ferretería', 'Línea Blanca', 'Mascotas', 'Hogar', 'Jardinería', 'Pinturas', 'Plomería', 'Electricidad'];
    foreach ($categorias as $cat) {
        $conn->query("INSERT INTO categorias (nombre) VALUES ('" . $conn->real_escape_string($cat) . "')");
    }
    echo "<script>updateLog('8 categorías creadas', 'success');</script>";
    
    $marcas = ['Truper', 'Pretul', 'Stanley', 'Whirlpool', 'Philips', 'Genérica', '3M', 'Bosch'];
    foreach ($marcas as $marca) {
        $conn->query("INSERT INTO marcas (nombre) VALUES ('" . $conn->real_escape_string($marca) . "')");
    }
    echo "<script>updateLog('8 marcas creadas', 'success');</script>";
    
    echo "<script>updateStepStatus(6, 'success', '✅ Datos por defecto creados');</script>";
    
    // PASO 7: Crear archivo config.php
    echo "<script>updateStepStatus(7, 'progress', 'Generando archivo de configuración...');</script>";
    
    $config_content = "<?php
// Configuración de base de datos
define('DB_HOST', '{$config['db_host']}');
define('DB_USER', '{$config['db_user']}');
define('DB_PASS', '{$config['db_pass']}');
define('DB_NAME', '{$config['db_name']}');

// Conexión a la base de datos
\$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (\$conn->connect_error) {
    die('Error de conexión: ' . \$conn->connect_error);
}

// Configurar juego de caracteres
\$conn->set_charset('utf8mb4');

// Configuración de la aplicación
define('APP_NAME', '{$config['empresa']['nombre']}');
define('APP_VERSION', '1.0.0');

// URL base de la aplicación
\$protocol = isset(\$_SERVER['HTTPS']) && \$_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
\$host = \$_SERVER['HTTP_HOST'];
\$scriptName = \$_SERVER['SCRIPT_NAME'];
\$baseDir = rtrim(dirname(\$scriptName), '/\\\\');
define('APP_URL', \$protocol . '://' . \$host . \$baseDir);

// Zona horaria
date_default_timezone_set('America/Mexico_City');

// Iniciar sesión si no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Reportar errores (desactivar en producción)
error_reporting(E_ALL);
ini_set('display_errors', 1);
";
    
    if (file_put_contents('../config.php', $config_content)) {
        echo "<script>updateStepStatus(7, 'success', '✅ Archivo de configuración creado');</script>";
    } else {
        throw new Exception("No se pudo crear el archivo config.php");
    }
    
    // TODO EXITOSO
    session_destroy();
    
    // Redirigir a la página de éxito
    echo "<script>
        setTimeout(function() {
            window.location.href = 'instalacion_exitosa.php?user=" . urlencode($config['admin']['username']) . "';
        }, 2000);
    </script>";
    
} catch (Exception $e) {
    echo "<script>
        updateLog('ERROR: " . addslashes($e->getMessage()) . "', 'error');
        updateStepStatus(1, 'error', '❌ Error en la instalación');
    </script>";
    echo "<div style='color: red; margin-top: 20px; padding: 20px; background: #fff5f5; border-radius: 8px;'>";
    echo "<strong>Error:</strong> " . $e->getMessage() . "<br>";
    echo "<strong>Archivo:</strong> " . $e->getFile() . " línea " . $e->getLine() . "<br>";
    echo "</div>";
}

function getTableNameFromSQL($sql) {
    if (preg_match('/CREATE TABLE IF NOT EXISTS `?(\w+)`?/i', $sql, $matches)) {
        return $matches[1];
    }
    return 'desconocida';
}
?>