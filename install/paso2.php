<?php
// file: /install/paso2.php
require_once '../includes/install_session.php';

// Verificar que venimos del paso correcto
if ($_SESSION['install_step'] != 2) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $empresa = [
        'nombre' => $_POST['empresa_nombre'] ?? '',
        'rfc' => $_POST['empresa_rfc'] ?? '',
        'direccion' => $_POST['empresa_direccion'] ?? '',
        'telefono' => $_POST['empresa_telefono'] ?? '',
        'email' => $_POST['empresa_email'] ?? ''
    ];
    
    if (empty($empresa['nombre'])) {
        $error = 'El nombre de la empresa es obligatorio';
    } else {
        save_step_data(['empresa' => $empresa]);
        next_step();
        header('Location: paso3.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paso 2: Datos de la Empresa</title>
    <style>
        /* Mismos estilos que paso1.php */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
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
        }
        .step.completed .step-circle {
            background: #48bb78;
            border-color: #48bb78;
            color: white;
        }
        .step.active .step-circle {
            background: #667eea;
            border-color: #667eea;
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
        .form-group {
            margin-bottom: 25px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #4a5568;
            font-weight: 500;
        }
        input, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }
        input:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        textarea {
            min-height: 100px;
            resize: vertical;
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
            width: 100%;
        }
        .btn:hover {
            background: #5a67d8;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102,126,234,0.3);
        }
        .btn-back {
            background: transparent;
            border: 2px solid #cbd5e0;
            color: #718096;
            margin-bottom: 15px;
        }
        .btn-back:hover {
            background: #f7fafc;
            transform: none;
            box-shadow: none;
        }
        .required:after {
            content: " *";
            color: #e53e3e;
        }
        .info-text {
            font-size: 13px;
            color: #718096;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏢 Datos de la Empresa</h1>
            <p>Cuéntanos sobre el negocio</p>
            
            <div class="steps">
                <div class="step completed">
                    <div class="step-circle">✓</div>
                    <div class="step-label">Base Datos</div>
                </div>
                <div class="step active">
                    <div class="step-circle">2</div>
                    <div class="step-label">Empresa</div>
                </div>
                <div class="step">
                    <div class="step-circle">3</div>
                    <div class="step-label">Admin</div>
                </div>
            </div>
        </div>
        
        <div class="content">
            <form method="POST">
                <div class="form-group">
                    <label class="required">Nombre de la empresa / negocio</label>
                    <input type="text" name="empresa_nombre" placeholder="Ej: Ferretería San José" required 
                           value="<?php echo $_SESSION['install_config']['empresa']['nombre'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>RFC (si tiene)</label>
                    <input type="text" name="empresa_rfc" placeholder="RFC de la empresa o dueño"
                           value="<?php echo $_SESSION['install_config']['empresa']['rfc'] ?? ''; ?>">
                    <div class="info-text">Opcional, se puede agregar después</div>
                </div>
                
                <div class="form-group">
                    <label>Dirección</label>
                    <textarea name="empresa_direccion" placeholder="Dirección completa del negocio"><?php echo $_SESSION['install_config']['empresa']['direccion'] ?? ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Teléfono</label>
                    <input type="tel" name="empresa_telefono" placeholder="Número de contacto"
                           value="<?php echo $_SESSION['install_config']['empresa']['telefono'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="empresa_email" placeholder="correo@empresa.com"
                           value="<?php echo $_SESSION['install_config']['empresa']['email'] ?? ''; ?>">
                </div>
                
                <button type="button" onclick="window.location.href='paso1.php'" class="btn btn-back">
                    ← Volver al paso anterior
                </button>
                
                <button type="submit" class="btn">
                    Continuar → Crear cuenta de administrador
                </button>
            </form>
        </div>
    </div>
</body>
</html>