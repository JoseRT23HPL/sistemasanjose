<?php
// file: /install/instalacion_exitosa.php
$username = $_GET['user'] ?? 'admin';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalación Exitosa</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .success-card {
            background: white;
            border-radius: 20px;
            padding: 50px;
            text-align: center;
            box-shadow: 0 30px 60px rgba(0,0,0,0.3);
            max-width: 500px;
            animation: slideUp 0.5s ease;
        }
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .success-icon {
            width: 80px;
            height: 80px;
            background: #48bb78;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin: 0 auto 30px;
            animation: scaleIn 0.5s ease 0.2s both;
        }
        @keyframes scaleIn {
            from {
                transform: scale(0);
            }
            to {
                transform: scale(1);
            }
        }
        h1 {
            color: #2d3748;
            margin-bottom: 15px;
            font-size: 32px;
        }
        p {
            color: #718096;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        .credentials {
            background: #f7fafc;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 30px;
            text-align: left;
        }
        .credential-item {
            display: flex;
            margin-bottom: 10px;
            padding: 5px 0;
        }
        .credential-label {
            font-weight: 600;
            color: #4a5568;
            width: 100px;
        }
        .credential-value {
            color: #2d3748;
            font-family: monospace;
            background: #edf2f7;
            padding: 2px 8px;
            border-radius: 4px;
            flex: 1;
        }
        .btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 15px 40px;
            font-size: 18px;
            font-weight: 600;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover {
            background: #5a67d8;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102,126,234,0.3);
        }
        .warning {
            font-size: 14px;
            color: #e53e3e;
            margin-top: 20px;
            background: #fed7d7;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #e53e3e;
        }
        .tip {
            font-size: 14px;
            color: #48bb78;
            margin-top: 15px;
            background: #f0fff4;
            padding: 10px;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="success-card">
        <div class="success-icon">✓</div>
        <h1>¡Instalación Completada! 🎉</h1>
        <p>Todo está listo para que comiences a usar tu sistema de punto de venta.</p>
        
        <div class="credentials">
            <div class="credential-item">
                <span class="credential-label">Usuario:</span>
                <span class="credential-value"><?php echo htmlspecialchars($username); ?></span>
            </div>
            <div class="credential-item">
                <span class="credential-label">Contraseña:</span>
                <span class="credential-value">La que elegiste</span>
            </div>
        </div>
        
        <a href="../index.php" class="btn">🚀 Ir al Login</a>
        
        <div class="warning">
            ⚠️ <strong>IMPORTANTE:</strong> Por seguridad, elimina la carpeta <strong>/install/</strong> después de confirmar que todo funciona correctamente.
        </div>
        
        <div class="tip">
            💡 <strong>Tip:</strong> La primera cuenta (Super Admin) no se puede eliminar ni desactivar. Úsala para crear administradores y cajeros.
        </div>
    </div>
</body>
</html>