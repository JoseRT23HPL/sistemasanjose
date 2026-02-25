<?php
// file: /install/paso3.php
require_once '../includes/install_session.php';

if ($_SESSION['install_step'] != 3) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Todos los campos son obligatorios';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email no válido';
    } elseif ($password !== $confirm) {
        $error = 'Las contraseñas no coinciden';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } else {
        // Guardar datos del admin
        save_step_data([
            'admin' => [
                'username' => $username,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT)
            ]
        ]);
        
        // ¡EJECUTAR LA INSTALACIÓN!
        header('Location: procesar.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paso 3: Super Admin</title>
    <style>
        /* Mismos estilos base */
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
        .content {
            padding: 40px;
        }
        .admin-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            text-align: center;
        }
        .admin-card h3 {
            font-size: 24px;
            margin-bottom: 10px;
        }
        .admin-card p {
            opacity: 0.9;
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
        input {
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
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            background: #fed7d7;
            color: #c53030;
            border-left: 4px solid #c53030;
        }
        .password-strength {
            height: 5px;
            background: #e2e8f0;
            border-radius: 5px;
            margin-top: 10px;
            overflow: hidden;
        }
        .strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.3s;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>👑 Crear Super Administrador</h1>
            <p>La cuenta principal del sistema</p>
            
            <div class="steps">
                <div class="step completed">
                    <div class="step-circle">✓</div>
                    <div class="step-label">Base Datos</div>
                </div>
                <div class="step completed">
                    <div class="step-circle">✓</div>
                    <div class="step-label">Empresa</div>
                </div>
                <div class="step active">
                    <div class="step-circle">3</div>
                    <div class="step-label">Admin</div>
                </div>
            </div>
        </div>
        
        <div class="content">
            <div class="admin-card">
                <h3>🎉 ¡Último paso!</h3>
                <p>Esta será la cuenta con acceso total al sistema. No se puede eliminar.</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" id="adminForm">
                <div class="form-group">
                    <label>Nombre de usuario</label>
                    <input type="text" name="username" required autofocus
                           value="<?php echo $_SESSION['install_config']['admin']['username'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required
                           value="<?php echo $_SESSION['install_config']['admin']['email'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Contraseña</label>
                    <input type="password" name="password" id="password" required minlength="6">
                    <div class="password-strength">
                        <div class="strength-bar" id="strengthBar"></div>
                    </div>
                    <div style="font-size: 12px; margin-top: 5px; color: #718096;">
                        Mínimo 6 caracteres
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Confirmar contraseña</label>
                    <input type="password" name="confirm_password" id="confirm" required>
                    <div id="matchMessage" style="font-size: 12px; margin-top: 5px;"></div>
                </div>
                
                <button type="button" onclick="window.location.href='paso2.php'" class="btn btn-back">
                    ← Volver a datos de empresa
                </button>
                
                <button type="submit" class="btn" id="submitBtn">
                    🚀 Completar instalación
                </button>
            </form>
        </div>
    </div>
    
    <script>
        // Medidor de fortaleza de contraseña
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('strengthBar');
            let strength = 0;
            
            if (password.length >= 6) strength += 25;
            if (password.match(/[a-z]+/)) strength += 25;
            if (password.match(/[A-Z]+/)) strength += 25;
            if (password.match(/[0-9]+/)) strength += 25;
            
            strengthBar.style.width = strength + '%';
            
            if (strength < 50) {
                strengthBar.style.background = '#e53e3e';
            } else if (strength < 75) {
                strengthBar.style.background = '#ecc94b';
            } else {
                strengthBar.style.background = '#48bb78';
            }
        });
        
        // Verificar que las contraseñas coincidan
        document.getElementById('confirm').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirm = this.value;
            const message = document.getElementById('matchMessage');
            
            if (password === confirm) {
                message.innerHTML = '✅ Las contraseñas coinciden';
                message.style.color = '#48bb78';
            } else {
                message.innerHTML = '❌ Las contraseñas no coinciden';
                message.style.color = '#e53e3e';
            }
        });
    </script>
</body>
</html>