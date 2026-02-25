<?php
// file: /install/paso1.php
require_once '../includes/install_session.php';

// Si ya pasó este paso, redirigir
if ($_SESSION['install_step'] > 1) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';
$auto_detect = null;
$detected_config = [];

// Probar conexión automática con configuraciones comunes
$common_configs = [
    ['host' => 'localhost', 'user' => 'root', 'pass' => ''],
    ['host' => '127.0.0.1', 'user' => 'root', 'pass' => ''],
    ['host' => 'localhost', 'user' => 'root', 'pass' => 'root'],
    ['host' => 'localhost', 'user' => 'ferreteria', 'pass' => '']
];

foreach ($common_configs as $config) {
    $test = @new mysqli($config['host'], $config['user'], $config['pass']);
    if (!$test->connect_error) {
        $auto_detect = true;
        $detected_config = $config;
        $test->close();
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['use_auto']) && $_POST['use_auto'] === 'yes' && $auto_detect) {
        // Usar configuración detectada
        $db_name = 'ferreteria_' . preg_replace('/[^a-z0-9]/', '', strtolower(trim($_POST['db_name'] ?? 'sanjose')));
        if (empty($db_name)) $db_name = 'ferreteria_sanjose';
        
        save_step_data([
            'db_host' => $detected_config['host'],
            'db_user' => $detected_config['user'],
            'db_pass' => $detected_config['pass'],
            'db_name' => $db_name
        ]);
        
        next_step();
        header('Location: paso2.php');
        exit;
        
    } elseif (isset($_POST['test_connection'])) {
        // Probar conexión manual
        $test_host = $_POST['db_host'] ?? '';
        $test_user = $_POST['db_user'] ?? '';
        $test_pass = $_POST['db_pass'] ?? '';
        
        $test = @new mysqli($test_host, $test_user, $test_pass);
        if ($test->connect_error) {
            $error = '❌ No se pudo conectar: ' . $test->connect_error;
        } else {
            $success = '✅ Conexión exitosa! Puedes continuar.';
            $_SESSION['temp_db_config'] = [
                'host' => $test_host,
                'user' => $test_user,
                'pass' => $test_pass
            ];
            $test->close();
        }
        
    } elseif (isset($_POST['continue_manual'])) {
        // Guardar configuración manual
        $db_name = $_POST['db_name'] ?? 'ferreteria_sanjose';
        
        save_step_data([
            'db_host' => $_SESSION['temp_db_config']['host'],
            'db_user' => $_SESSION['temp_db_config']['user'],
            'db_pass' => $_SESSION['temp_db_config']['pass'],
            'db_name' => $db_name
        ]);
        
        next_step();
        header('Location: paso2.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paso 1: Base de Datos - Instalador Profesional</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .header {
            background: #4a5568;
            color: white;
            padding: 30px;
            text-align: center;
            position: relative;
        }
        
        .steps {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            padding: 0 20px;
        }
        
        .step {
            flex: 1;
            text-align: center;
            position: relative;
        }
        
        .step:not(:last-child):after {
            content: '';
            position: absolute;
            top: 15px;
            right: -50%;
            width: 100%;
            height: 2px;
            background: #cbd5e0;
            z-index: 1;
        }
        
        .step.active .step-circle {
            background: #667eea;
            border-color: #667eea;
            color: white;
        }
        
        .step.completed .step-circle {
            background: #48bb78;
            border-color: #48bb78;
            color: white;
        }
        
        .step-circle {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: white;
            border: 2px solid #cbd5e0;
            color: #718096;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            position: relative;
            z-index: 2;
            font-weight: bold;
        }
        
        .step-label {
            color: #718096;
            font-size: 12px;
        }
        
        .step.active .step-label {
            color: #667eea;
            font-weight: 600;
        }
        
        .content {
            padding: 40px;
        }
        
        .auto-detect-card {
            background: #f0f9ff;
            border: 2px solid #48bb78;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .auto-detect-badge {
            background: #48bb78;
            color: white;
            padding: 8px 16px;
            border-radius: 30px;
            display: inline-block;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        
        .auto-detect-card h3 {
            color: #22543d;
            font-size: 24px;
            margin-bottom: 15px;
        }
        
        .config-details {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
            text-align: left;
        }
        
        .config-details p {
            margin: 10px 0;
            color: #2d3748;
        }
        
        .config-details strong {
            color: #48bb78;
            min-width: 100px;
            display: inline-block;
        }
        
        .btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 15px 30px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .btn:hover {
            background: #5a67d8;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102,126,234,0.3);
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid #667eea;
            color: #667eea;
        }
        
        .btn-outline:hover {
            background: #667eea;
            color: white;
        }
        
        .btn-success {
            background: #48bb78;
        }
        
        .btn-success:hover {
            background: #38a169;
        }
        
        .manual-section {
            border-top: 2px dashed #cbd5e0;
            padding-top: 30px;
            margin-top: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #4a5568;
            font-weight: 500;
        }
        
        input, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }
        
        input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background: #fed7d7;
            color: #c53030;
            border-left: 4px solid #c53030;
        }
        
        .alert-success {
            background: #c6f6d5;
            color: #22543d;
            border-left: 4px solid #22543d;
        }
        
        .info-box {
            background: #ebf4ff;
            border-radius: 10px;
            padding: 15px;
            margin: 20px 0;
            border-left: 4px solid #667eea;
        }
        
        .flex {
            display: flex;
            gap: 15px;
        }
        
        .flex input {
            flex: 1;
        }
        
        .btn-small {
            padding: 12px 20px;
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚀 Instalación Profesional</h1>
            <p>Sistema de Punto de Venta - Ferretería San José</p>
            
            <div class="steps">
                <div class="step active">
                    <div class="step-circle">1</div>
                    <div class="step-label">Base de Datos</div>
                </div>
                <div class="step">
                    <div class="step-circle">2</div>
                    <div class="step-label">Datos Empresa</div>
                </div>
                <div class="step">
                    <div class="step-circle">3</div>
                    <div class="step-label">Super Admin</div>
                </div>
            </div>
        </div>
        
        <div class="content">
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($auto_detect): ?>
                <!-- MODO AUTOMÁTICO DETECTADO -->
                <div class="auto-detect-card">
                    <span class="auto-detect-badge">✅ CONFIGURACIÓN DETECTADA</span>
                    <h3>¡Buenas noticias! 🎉</h3>
                    <p>Hemos detectado automáticamente la configuración de tu servidor.</p>
                    
                    <div class="config-details">
                        <p><strong>Servidor:</strong> <?php echo $detected_config['host']; ?></p>
                        <p><strong>Usuario:</strong> <?php echo $detected_config['user']; ?></p>
                        <p><strong>Contraseña:</strong> <?php echo $detected_config['pass'] === '' ? '(vacía)' : '********'; ?></p>
                    </div>
                    
                    <form method="POST">
                        <input type="hidden" name="use_auto" value="yes">
                        
                        <div class="form-group" style="text-align: left;">
                            <label>Nombre para la Base de Datos:</label>
                            <input type="text" name="db_name" value="ferreteria_sanjose" placeholder="ej: ferreteria_sanjose">
                            <p style="color: #718096; font-size: 13px; margin-top: 5px;">
                                Se creará automáticamente si no existe
                            </p>
                        </div>
                        
                        <button type="submit" class="btn btn-success" style="width: 100%;">
                            🚀 Usar esta configuración y continuar
                        </button>
                    </form>
                </div>
                
                <div class="manual-section">
                    <p style="text-align: center; margin-bottom: 20px; color: #718096;">
                        ¿Tienes una configuración diferente?
                    </p>
                    <button onclick="showManual()" class="btn btn-outline" style="width: 100%;">
                        ⚙️ Configurar manualmente
                    </button>
                </div>
                
                <div id="manual-config" style="display: none; margin-top: 30px;">
                    <h3 style="margin-bottom: 20px; color: #2d3748;">Configuración Manual</h3>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label>Host del servidor MySQL:</label>
                            <div class="flex">
                                <input type="text" name="db_host" value="localhost" placeholder="ej: localhost">
                                <button type="submit" name="test_connection" class="btn btn-small btn-outline">
                                    Probar Conexión
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Usuario MySQL:</label>
                            <input type="text" name="db_user" value="root" placeholder="ej: root">
                        </div>
                        
                        <div class="form-group">
                            <label>Contraseña MySQL:</label>
                            <input type="password" name="db_pass" placeholder="Dejar vacío si no hay">
                        </div>
                        
                        <?php if (isset($_SESSION['temp_db_config'])): ?>
                            <div class="info-box">
                                <p style="font-weight: bold; margin-bottom: 10px;">✅ Conexión probada exitosamente</p>
                                
                                <div class="form-group">
                                    <label>Nombre de la base de datos:</label>
                                    <input type="text" name="db_name" value="ferreteria_sanjose" required>
                                </div>
                                
                                <button type="submit" name="continue_manual" class="btn" style="width: 100%;">
                                    Continuar con esta configuración
                                </button>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
                
                <script>
                    function showManual() {
                        document.getElementById('manual-config').style.display = 'block';
                    }
                </script>
                
            <?php else: ?>
                <!-- NO SE DETECTÓ AUTOMÁTICAMENTE - MODO MANUAL OBLIGATORIO -->
                <div class="alert alert-error" style="margin-bottom: 30px;">
                    <strong>⚠️ No pudimos detectar una configuración automática.</strong>
                    <p style="margin-top: 10px;">Por favor ingresa los datos de tu servidor MySQL manualmente.</p>
                </div>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Host del servidor MySQL:</label>
                        <div class="flex">
                            <input type="text" name="db_host" value="localhost" required>
                            <button type="submit" name="test_connection" class="btn btn-small btn-outline">
                                Probar
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Usuario MySQL:</label>
                        <input type="text" name="db_user" value="root" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Contraseña MySQL:</label>
                        <input type="password" name="db_pass">
                    </div>
                    
                    <?php if (isset($_SESSION['temp_db_config'])): ?>
                        <div class="info-box">
                            <p style="color: #22543d; margin-bottom: 15px;">✅ Conexión exitosa! Ahora especifica:</p>
                            
                            <div class="form-group">
                                <label>Nombre de la base de datos:</label>
                                <input type="text" name="db_name" value="ferreteria_sanjose" required>
                            </div>
                            
                            <button type="submit" name="continue_manual" class="btn" style="width: 100%;">
                                Continuar con instalación
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>